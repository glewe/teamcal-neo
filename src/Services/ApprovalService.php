<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\AbsenceRequestModel;

/**
 * ApprovalService
 *
 * The rules of the approval workflow, without any database or session access
 * so they can be tested on their own: which status changes are allowed, who
 * may decide a request, how the days a user changed in the month editor
 * become requests, and how allowance and coverage are counted.
 *
 * AbsenceRequestService applies these rules to the database.
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.3.0
 */
final class ApprovalService
{
  /** @var array<string, list<string>> Allowed status changes. Decided requests are final. */
  private const TRANSITIONS = [
    AbsenceRequestModel::STATUS_REQUESTED => [
      AbsenceRequestModel::STATUS_APPROVED,
      AbsenceRequestModel::STATUS_DECLINED,
      AbsenceRequestModel::STATUS_CANCELLED,
    ],
  ];

  //---------------------------------------------------------------------------
  /**
   * Whether a request may change from one status to another.
   *
   * @param string $from Current status
   * @param string $to   New status
   *
   * @return bool
   */
  public function canTransition(string $from, string $to): bool {
    return in_array($to, self::TRANSITIONS[$from] ?? [], true);
  }

  //---------------------------------------------------------------------------
  /**
   * Turns the days a user changed in one month into requests: runs of
   * consecutive days with the same absence type become one request (one date
   * range, one type). A gap, or another type, starts a new request. Days of
   * different months are never joined; the editor works on one month.
   *
   * @param string                 $year         Year (YYYY)
   * @param string                 $month        Month (MM)
   * @param array<int, int|string> $dayToAbsence [day of month => absence type id]; 0 and '0' are ignored
   *
   * @return list<array{absence_id: int, start_day: string, end_day: string, days: list<string>}> Runs in date order, dates as Y-m-d
   */
  public function groupRuns(string $year, string $month, array $dayToAbsence): array {
    $days = array_filter(array_map('intval', $dayToAbsence), fn(int $absenceId): bool => $absenceId > 0);
    ksort($days);
    $runs = [];
    $run  = null;
    $prev = null;
    foreach ($days as $day => $absenceId) {
      $date = sprintf('%04d-%02d-%02d', (int) $year, (int) $month, (int) $day);
      if ($run !== null && $prev === $day - 1 && $run['absence_id'] === $absenceId) {
        $run['end_day'] = $date;
        $run['days'][]  = $date;
      }
      else {
        if ($run !== null) {
          $runs[] = $run;
        }
        $run = ['absence_id' => $absenceId, 'start_day' => $date, 'end_day' => $date, 'days' => [$date]];
      }
      $prev = (int) $day;
    }
    if ($run !== null) {
      $runs[] = $run;
    }
    return $runs;
  }

  //---------------------------------------------------------------------------
  /**
   * The number of days a request counts against the allowance: its days times
   * the factor of the absence type (0.5 for a half day type).
   *
   * @param int   $dayCount Number of days in the request
   * @param float $factor   Factor of the absence type
   *
   * @return float
   */
  public function allowanceDays(int $dayCount, float $factor): float {
    return round($dayCount * $factor, 2);
  }

  //---------------------------------------------------------------------------
  /**
   * Who decides the requests of a user.
   *
   * Any manager of any of the user's groups (first decision wins). A manager's
   * own request goes to another manager; a manager without a co-manager
   * decides their own request (self-approval, the caller logs it as such).
   * A user without a manager is handled by the global approvers (everyone with
   * the right to decide all requests), so a request never gets stuck; the same
   * self-approval rule applies to a single global approver.
   *
   * @param string                $requester       Username of the requester
   * @param list<list<string>>    $groupManagers   Managers of each group the requester is in
   * @param list<string>          $globalApprovers Users who may decide all requests
   *
   * @return array{approvers: list<string>, self: bool} The usernames to ask; self = the requester decides their own request
   */
  public function resolveApprovers(string $requester, array $groupManagers, array $globalApprovers): array {
    $managers = [];
    foreach ($groupManagers as $list) {
      foreach ($list as $username) {
        $managers[$username] = true;
      }
    }
    $others = array_values(array_filter(array_keys($managers), fn(string $u): bool => $u !== $requester));
    if ($others !== []) {
      return ['approvers' => $others, 'self' => false];
    }
    if (isset($managers[$requester])) {
      return ['approvers' => [], 'self' => true];
    }
    $global = array_values(array_unique(array_filter($globalApprovers, fn(string $u): bool => $u !== $requester)));
    if ($global !== []) {
      return ['approvers' => $global, 'self' => false];
    }
    return ['approvers' => [], 'self' => in_array($requester, $globalApprovers, true)];
  }

  //---------------------------------------------------------------------------
  /**
   * Whether someone may decide a request.
   *
   * With the right to decide all requests, anybody's. With the right to decide
   * the requests of managed groups, those of users in a group the person
   * manages. Never the own request, except when resolveApprovers() found nobody
   * else (self-approval).
   *
   * @param bool $hasAll       The person may decide all requests
   * @param bool $hasManage    The person may decide requests of managed groups
   * @param bool $managesUser  The person is a manager of the requester
   * @param bool $isRequester  The person is the requester
   * @param bool $selfApproval resolveApprovers() found nobody else for the requester
   *
   * @return bool
   */
  public function canDecide(bool $hasAll, bool $hasManage, bool $managesUser, bool $isRequester, bool $selfApproval): bool {
    if ($isRequester) {
      return $selfApproval && ($hasAll || $hasManage);
    }
    return $hasAll || ($hasManage && $managesUser);
  }

  //---------------------------------------------------------------------------
  /**
   * What is left of an allowance after the approved and the pending days.
   * Pending days reserve allowance.
   *
   * @param float $total   Allowance plus carryover
   * @param float $taken   Days taken (approved)
   * @param float $pending Days of open requests
   *
   * @return float
   */
  public function remainingAllowance(float $total, float $taken, float $pending): float {
    return round($total - $taken - $pending, 2);
  }

  //---------------------------------------------------------------------------
  /**
   * Whether a request would use more than the allowance. A type without
   * allowance ($total of 0) is unlimited.
   *
   * @param float $total   Allowance plus carryover
   * @param float $taken   Days taken (approved)
   * @param float $pending Days of other open requests
   * @param float $days    Days of the new request
   *
   * @return bool
   */
  public function exceedsAllowance(float $total, float $taken, float $pending, float $days): bool {
    return $total > 0 && $this->remainingAllowance($total, $taken, $pending) - $days < 0;
  }

  //---------------------------------------------------------------------------
  /**
   * The coverage rules a request would break on one day. A warning, never a
   * block (Q11): the manager decides.
   *
   * @param list<array{group: string, members: int, absent: int, maxAbsent: int, minPresent: int}> $groups One entry per group of the requester;
   *        absent = absent members including the requester and, depending on the absence type, open requests
   *
   * @return list<array{group: string, kind: string, limit: int, value: int}> kind is 'max' (too many absent) or 'min' (too few present)
   */
  public function coverageBreaches(array $groups): array {
    $breaches = [];
    foreach ($groups as $g) {
      if ($g['absent'] > $g['maxAbsent']) {
        $breaches[] = ['group' => $g['group'], 'kind' => 'max', 'limit' => $g['maxAbsent'], 'value' => $g['absent']];
      }
      $present = $g['members'] - $g['absent'];
      if ($present < $g['minPresent']) {
        $breaches[] = ['group' => $g['group'], 'kind' => 'min', 'limit' => $g['minPresent'], 'value' => $present];
      }
    }
    return $breaches;
  }
}
