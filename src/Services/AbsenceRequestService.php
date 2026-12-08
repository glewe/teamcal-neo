<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\AbsenceDayModel;
use App\Models\AbsenceModel;
use App\Models\AbsenceRequestModel;
use App\Models\ConfigModel;
use App\Models\GroupModel;
use App\Models\PermissionModel;
use App\Models\UserGroupModel;
use App\Models\UserLookup;
use App\Models\UserModel;
use DateTimeImmutable;
use PDO;

/**
 * AbsenceRequestService
 *
 * Applies the rules of ApprovalService to the database: files requests,
 * decides them and, when a request is approved, writes its days to the
 * calendar (tcneo_absence_days). A decision and the calendar change happen in
 * one database transaction.
 *
 * Mails and log entries are not written here; the callers do that once they
 * know what happened (see the result arrays).
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.3.0
 */
class AbsenceRequestService
{
  /** Note of a request that a manager entered directly, without a request by the user (Q10). */
  public const NOTE_DIRECT = 'entered directly';

  /** Decision reason of a request that the requester decided because nobody else could (Q8). */
  public const REASON_SELF = 'self-approved';

  private PDO                 $db;
  private string              $usersTable;
  private AbsenceRequestModel $requestModel;
  private AbsenceDayModel     $absenceDayModel;
  private AbsenceModel        $absenceModel;
  private ConfigModel         $configModel;
  private GroupModel          $groupModel;
  private PermissionModel     $permissionModel;
  private UserGroupModel      $userGroupModel;
  private UserModel           $userModel;
  private ApprovalService     $approval;

  /** @var array<string, bool> "role:permission" => allowed, kept for the request */
  private array $roleCache = [];

  /** @var (callable(string, array<string, mixed>, string): void)|null */
  private $listener = null;

  public const EVENT_REQUESTED = 'requested';
  public const EVENT_APPROVED  = 'approved';
  public const EVENT_DECLINED  = 'declined';
  public const EVENT_CANCELLED = 'cancelled';

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param PDO                  $db              Database connection (for transactions)
   * @param array<string,string> $conf            Configuration array
   * @param AbsenceRequestModel  $requestModel    Request model
   * @param AbsenceDayModel      $absenceDayModel Absence day model
   * @param AbsenceModel         $absenceModel    Absence type model
   * @param ConfigModel          $configModel     Config model
   * @param GroupModel           $groupModel      Group model
   * @param PermissionModel      $permissionModel Permission model
   * @param UserGroupModel       $userGroupModel  User group model
   * @param UserModel            $userModel       User model
   * @param ApprovalService      $approval        The rules
   */
  public function __construct(
    PDO $db,
    array $conf,
    AbsenceRequestModel $requestModel,
    AbsenceDayModel $absenceDayModel,
    AbsenceModel $absenceModel,
    ConfigModel $configModel,
    GroupModel $groupModel,
    PermissionModel $permissionModel,
    UserGroupModel $userGroupModel,
    UserModel $userModel,
    ApprovalService $approval
  ) {
    $this->db              = $db;
    $this->usersTable      = $conf['db_table_users'];
    $this->requestModel    = $requestModel;
    $this->absenceDayModel = $absenceDayModel;
    $this->absenceModel    = $absenceModel;
    $this->configModel     = $configModel;
    $this->groupModel      = $groupModel;
    $this->permissionModel = $permissionModel;
    $this->userGroupModel  = $userGroupModel;
    $this->userModel       = $userModel;
    $this->approval        = $approval;
  }

  //---------------------------------------------------------------------------
  /**
   * Sets who is told about the state changes of requests (log and emails).
   * The listener gets the event (one of the EVENT_ constants), the request as
   * the model returns it after the change, and the username of the person who
   * caused it. A failing listener never breaks the change.
   *
   * @param (callable(string, array<string, mixed>, string): void)|null $listener The listener
   *
   * @return void
   */
  public function setListener(?callable $listener): void {
    $this->listener = $listener;
  }

  //---------------------------------------------------------------------------
  /**
   * Tells the listener about a state change.
   *
   * @param string               $event   One of the EVENT_ constants
   * @param array<string, mixed> $request The request after the change
   * @param string               $actor   Username of the person who caused it
   *
   * @return void
   */
  private function notify(string $event, array $request, string $actor): void {
    if ($this->listener === null) {
      return;
    }
    try {
      ($this->listener)($event, $request, $actor);
    }
    catch (\Throwable $e) {
      // The change is made; telling somebody about it must not undo it
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Whether the role of a user has a permission in the active scheme.
   *
   * @param string $username   Username
   * @param string $permission Permission key
   *
   * @return bool
   */
  public function userHasPermission(string $username, string $permission): bool {
    $role = $this->userModel->getRole($username);
    if ($role === '') {
      return false;
    }
    $key = $role . ':' . $permission;
    if (!isset($this->roleCache[$key])) {
      $scheme                = $this->configModel->read('permissionScheme') ?: 'Default';
      $this->roleCache[$key] = $this->permissionModel->isAllowed($scheme, $permission, $role);
    }
    return $this->roleCache[$key];
  }

  //---------------------------------------------------------------------------
  /**
   * Who decides the requests of a user: the managers of the user's groups who
   * may decide at all, or the users who may decide all requests when there is
   * none. See ApprovalService::resolveApprovers().
   *
   * @param string $requester Username of the requester
   *
   * @return array{approvers: list<string>, self: bool}
   */
  public function approvers(string $requester): array {
    $groupManagers = [];
    foreach ($this->userGroupModel->getAllforUser($requester) as $membership) {
      $managers = [];
      foreach ($this->userGroupModel->getGroupManagers((string) $membership['groupid']) as $manager) {
        if ($this->userHasPermission($manager, 'requestsmanage') || $this->userHasPermission($manager, 'requestsall')) {
          $managers[] = $manager;
        }
      }
      $groupManagers[] = $managers;
    }
    $global = [];
    foreach ($this->userModel->getAll('lastname', 'firstname', 'ASC', false, true) as $user) {
      if ($this->userHasPermission((string) $user['username'], 'requestsall')) {
        $global[] = (string) $user['username'];
      }
    }
    return $this->approval->resolveApprovers($requester, $groupManagers, $global);
  }

  //---------------------------------------------------------------------------
  /**
   * The users whose requests a person may decide: everybody with the right to
   * decide all requests, the members and guests of the managed groups with the
   * right for managed groups. The person's own requests are left out; they are
   * decided by somebody else, or at once when nobody else can.
   *
   * @param string $username Username of the person who decides
   *
   * @return list<int>|null tcneo_users.id of the users; null for all users, [] for nobody
   */
  public function decidableUserIds(string $username): ?array {
    $own = $this->userId($username);
    if ($this->userHasPermission($username, 'requestsall')) {
      return null;
    }
    if (!$this->userHasPermission($username, 'requestsmanage')) {
      return [];
    }
    $ids = [];
    foreach ($this->userGroupModel->getManagerships($username) as $groupId) {
      foreach ($this->userGroupModel->getAllforGroupPlusGuests((string) $groupId) as $row) {
        $id = (int) $row['user_id'];
        if ($id !== $own) {
          $ids[$id] = $id;
        }
      }
    }
    return array_values($ids);
  }

  //---------------------------------------------------------------------------
  /**
   * The groups a person may filter the requests by: all of them with the right
   * to decide all requests, the managed ones with the right for managed groups.
   *
   * @param string $username Username of the person who decides
   *
   * @return list<array{id: int, name: string}>
   */
  public function decidableGroups(string $username): array {
    $ids = null;
    if (!$this->userHasPermission($username, 'requestsall')) {
      if (!$this->userHasPermission($username, 'requestsmanage')) {
        return [];
      }
      $ids = array_map('intval', $this->userGroupModel->getManagerships($username));
    }
    $groups = [];
    foreach ($this->groupModel->getAll() as $group) {
      if ($ids === null || in_array((int) $group['id'], $ids, true)) {
        $groups[] = ['id' => (int) $group['id'], 'name' => (string) $group['name']];
      }
    }
    return $groups;
  }

  //---------------------------------------------------------------------------
  /**
   * How many open requests wait for the decision of a person (the navbar badge).
   *
   * @param string $username Username of the person who decides
   *
   * @return int
   */
  public function pendingCount(string $username): int {
    $scope = $this->decideScope($username);
    return $scope === null ? 0 : $this->requestModel->countPending(null, $scope['exclude'], $scope['managed_by']);
  }

  //---------------------------------------------------------------------------
  /**
   * The open requests a person may decide, oldest first (the Pending tab and
   * the dashboard).
   *
   * @param string $username Username of the person who decides
   *
   * @return list<array<string, mixed>>
   */
  public function pendingFor(string $username): array {
    $scope = $this->decideScope($username);
    if ($scope === null) {
      return [];
    }
    return $this->requestModel->search([
      'exclude_user_id' => $scope['exclude'],
      'managed_by'      => $scope['managed_by'],
      'status'          => [AbsenceRequestModel::STATUS_REQUESTED],
      'order'           => 'oldest',
    ]);
  }

  //---------------------------------------------------------------------------
  /**
   * Which requests a person decides, as filter values: all but their own
   * (the right to decide all requests) or those of the groups they manage,
   * without querying the group members. Null when they decide nothing.
   *
   * @param string $username Username of the person who decides
   *
   * @return array{exclude: int|null, managed_by: int|null}|null
   */
  private function decideScope(string $username): ?array {
    $own = $this->userId($username);
    if ($this->userHasPermission($username, 'requestsall')) {
      return ['exclude' => $own, 'managed_by' => null];
    }
    if ($own !== null && $this->userHasPermission($username, 'requestsmanage')) {
      return ['exclude' => $own, 'managed_by' => $own];
    }
    return null;
  }

  //---------------------------------------------------------------------------
  /**
   * Whether a user may decide a request.
   *
   * @param string               $decider Username of the person who decides
   * @param array<string, mixed> $request The request (as the model returns it)
   *
   * @return bool
   */
  public function canDecide(string $decider, array $request): bool {
    $requester   = (string) $request['username'];
    $isRequester = $decider === $requester;
    return $this->approval->canDecide(
      $this->userHasPermission($decider, 'requestsall'),
      $this->userHasPermission($decider, 'requestsmanage'),
      !$isRequester && $this->userGroupModel->isGroupManagerOfUser($decider, $requester),
      $isRequester,
      $isRequester && $this->approvers($requester)['self']
    );
  }

  //---------------------------------------------------------------------------
  /**
   * Files a request. If nobody but the requester can decide it (a manager
   * without a co-manager), it is approved at once and recorded as
   * self-approved.
   *
   * @param string      $requester Username of the user the absence is for
   * @param string      $by        Username of the person who files it
   * @param string      $kind      'add' or 'cancel'
   * @param int         $absenceId Absence type
   * @param string      $start     First day, Y-m-d
   * @param string      $end       Last day, Y-m-d
   * @param int         $dayCount  Number of days in the range
   * @param int|null    $cancels   For a cancellation: the approved request it cancels
   * @param string      $note      Note of the requester
   *
   * @return array{id: int, status: string, auto: bool} id 0 if the request could not be created
   */
  public function submit(string $requester, string $by, string $kind, int $absenceId, string $start, string $end, int $dayCount, ?int $cancels = null, string $note = ''): array {
    $userId = $this->userId($requester);
    if ($userId === null) {
      return ['id' => 0, 'status' => '', 'auto' => false];
    }
    $id = $this->requestModel->create([
      'user_id'            => $userId,
      'absence_id'         => $absenceId,
      'kind'               => $kind,
      'cancels_request_id' => $cancels,
      'start_day'          => $start,
      'end_day'            => $end,
      'days'               => $this->approval->allowanceDays($dayCount, (float) $this->absenceModel->getFactor($absenceId)),
      'requested_by'       => $this->userId($by),
      'note'               => mb_substr($note, 0, 255),
    ]);
    if ($id === 0) {
      return ['id' => 0, 'status' => '', 'auto' => false];
    }
    $filed = $this->requestModel->getById($id);
    if ($filed !== null) {
      $this->notify(self::EVENT_REQUESTED, $filed, $by);
    }
    if ($this->approvers($requester)['self']) {
      $result = $this->approve($id, $requester, self::REASON_SELF);
      if ($result['ok']) {
        return ['id' => $id, 'status' => AbsenceRequestModel::STATUS_APPROVED, 'auto' => true];
      }
    }
    return ['id' => $id, 'status' => AbsenceRequestModel::STATUS_REQUESTED, 'auto' => false];
  }

  //---------------------------------------------------------------------------
  /**
   * Whether a day of a user already waits for the decision of a request.
   *
   * @param string $username Username
   * @param string $date     Y-m-d
   * @param string $kind     'add' or 'cancel'
   *
   * @return bool
   */
  public function hasOpenRequest(string $username, string $date, string $kind): bool {
    $userId = $this->userId($username);
    return $userId !== null && $this->requestModel->getOpenOverlapping($userId, $date, $date, $kind) !== [];
  }

  //---------------------------------------------------------------------------
  /**
   * The days of a month that wait for a decision: to be added to a user's
   * calendar, or to be removed from it.
   *
   * @param string $username Calendar owner
   * @param string $year     Year (YYYY)
   * @param string $month    Month (MM)
   * @param string $kind     'add' or 'cancel'
   *
   * @return array<int, int> [day => absence type]
   */
  public function pendingMonthMap(string $username, string $year, string $month, string $kind = AbsenceRequestModel::KIND_ADD): array {
    $userId = $this->userId($username);
    return $userId === null ? [] : ($this->requestModel->getOpenMonthMaps([$userId], $year, $month, $kind)[$userId] ?? []);
  }

  //---------------------------------------------------------------------------
  /**
   * Files the changes a user made in the month editor: the days of
   * approval-required types become requests, runs of consecutive days one
   * request each (ApprovalService::groupRuns()). A run that touches a day that
   * already waits for a decision is skipped.
   *
   * @param string                 $username   User whose calendar was edited
   * @param string                 $by         Logged in user
   * @param string                 $year       Year (YYYY)
   * @param string                 $month      Month (MM)
   * @param array<int, int|string> $addDays    [day => absence type] to add
   * @param array<int, int|string> $cancelDays [day => absence type] approved absences to remove
   *
   * @return array{created: list<array{id: int, status: string, auto: bool, kind: string, absence_id: int, start_day: string, end_day: string}>, skipped: list<array{days: list<string>, absence_id: int, kind: string}>}
   */
  public function submitMonthChanges(string $username, string $by, string $year, string $month, array $addDays, array $cancelDays): array {
    $result = ['created' => [], 'skipped' => []];
    $userId = $this->userId($username);
    if ($userId === null) {
      return $result;
    }
    $sets = [AbsenceRequestModel::KIND_ADD => $addDays, AbsenceRequestModel::KIND_CANCEL => $cancelDays];
    foreach ($sets as $kind => $dayMap) {
      foreach ($this->approval->groupRuns($year, $month, $dayMap) as $run) {
        if ($this->requestModel->getOpenOverlapping($userId, $run['start_day'], $run['end_day'], $kind) !== []) {
          $result['skipped'][] = ['days' => $run['days'], 'absence_id' => $run['absence_id'], 'kind' => $kind];
          continue;
        }
        $cancels = null;
        if ($kind === AbsenceRequestModel::KIND_CANCEL) {
          $cancels = $this->approvedRequestCovering($userId, $run['absence_id'], $run['start_day'], $run['end_day']);
        }
        $filed = $this->submit($username, $by, $kind, $run['absence_id'], $run['start_day'], $run['end_day'], count($run['days']), $cancels);
        if ($filed['id'] > 0) {
          $result['created'][] = $filed + ['kind' => $kind, 'absence_id' => $run['absence_id'], 'start_day' => $run['start_day'], 'end_day' => $run['end_day']];
        }
      }
    }
    return $result;
  }

  //---------------------------------------------------------------------------
  /**
   * Records what a manager entered directly into a user's calendar: an
   * approved request per run of days of an approval-required type, decided by
   * the manager, so the history is complete (Q10). The days themselves are
   * written by the caller. Types without approval leave no request row (Q13).
   *
   * @param string                 $username Calendar owner
   * @param string                 $decider  Logged in user who made the change
   * @param string                 $year     Year (YYYY)
   * @param string                 $month    Month (MM)
   * @param array<int, int|string> $before   [day => absence type] before the change
   * @param array<int, int|string> $after    [day => absence type] after the change
   *
   * @return int Number of request rows created
   */
  public function recordDirectEntries(string $username, string $decider, string $year, string $month, array $before, array $after): int {
    $userId    = $this->userId($username);
    $deciderId = $this->userId($decider);
    if ($userId === null) {
      return 0;
    }
    $added   = [];
    $removed = [];
    foreach ($after as $day => $absenceId) {
      $old = (int) ($before[$day] ?? 0);
      $new = (int) $absenceId;
      if ($old === $new) {
        continue;
      }
      if ($new > 0 && $this->absenceModel->getApprovalRequired($new)) {
        $added[(int) $day] = $new;
      }
      if ($old > 0 && $this->absenceModel->getApprovalRequired($old)) {
        $removed[(int) $day] = $old;
      }
    }
    $count = 0;
    foreach ([AbsenceRequestModel::KIND_ADD => $added, AbsenceRequestModel::KIND_CANCEL => $removed] as $kind => $dayMap) {
      foreach ($this->approval->groupRuns($year, $month, $dayMap) as $run) {
        $id = $this->requestModel->create([
          'user_id'            => $userId,
          'absence_id'         => $run['absence_id'],
          'kind'               => $kind,
          'cancels_request_id' => $kind === AbsenceRequestModel::KIND_CANCEL ? $this->approvedRequestCovering($userId, $run['absence_id'], $run['start_day'], $run['end_day']) : null,
          'start_day'          => $run['start_day'],
          'end_day'            => $run['end_day'],
          'days'               => $this->approval->allowanceDays(count($run['days']), (float) $this->absenceModel->getFactor($run['absence_id'])),
          'status'             => AbsenceRequestModel::STATUS_APPROVED,
          'requested_by'       => $deciderId,
          'decided_by'         => $deciderId,
          'decision_reason'    => self::NOTE_DIRECT,
          'note'               => self::NOTE_DIRECT,
        ]);
        if ($id > 0) {
          $count++;
        }
      }
    }
    return $count;
  }

  //---------------------------------------------------------------------------
  /**
   * Approves a request and writes it to the calendar (or, for a cancellation,
   * removes its days), in one transaction.
   *
   * @param int    $id      Request id
   * @param string $decider Username of the person who decides
   * @param string $reason  Optional reason
   *
   * @return array{ok: bool, error: string|null, request: array<string, mixed>|null} error: not_found, not_pending, not_allowed or failed
   */
  public function approve(int $id, string $decider, string $reason = ''): array {
    return $this->decide($id, $decider, AbsenceRequestModel::STATUS_APPROVED, $reason);
  }

  //---------------------------------------------------------------------------
  /**
   * Declines a request. The calendar is not touched.
   *
   * @param int    $id      Request id
   * @param string $decider Username of the person who decides
   * @param string $reason  The reason; mandatory
   *
   * @return array{ok: bool, error: string|null, request: array<string, mixed>|null} error: not_found, not_pending, not_allowed, reason_required or failed
   */
  public function decline(int $id, string $decider, string $reason): array {
    return $this->decide($id, $decider, AbsenceRequestModel::STATUS_DECLINED, trim($reason));
  }

  //---------------------------------------------------------------------------
  /**
   * The requester withdraws an open request.
   *
   * @param int    $id       Request id
   * @param string $username The person who withdraws; must be the requester
   *
   * @return array{ok: bool, error: string|null, request: array<string, mixed>|null} error: not_found, not_pending, not_allowed or failed
   */
  public function cancel(int $id, string $username): array {
    $request = $this->requestModel->getById($id);
    if ($request === null) {
      return ['ok' => false, 'error' => 'not_found', 'request' => null];
    }
    if ($request['username'] !== $username) {
      return ['ok' => false, 'error' => 'not_allowed', 'request' => $request];
    }
    if (!$this->approval->canTransition((string) $request['status'], AbsenceRequestModel::STATUS_CANCELLED)) {
      return ['ok' => false, 'error' => 'not_pending', 'request' => $request];
    }
    if (!$this->requestModel->transition($id, AbsenceRequestModel::STATUS_CANCELLED, $this->userId($username))) {
      return ['ok' => false, 'error' => 'not_pending', 'request' => $request];
    }
    $after = $this->requestModel->getById($id);
    if ($after !== null) {
      $this->notify(self::EVENT_CANCELLED, $after, $username);
    }
    return ['ok' => true, 'error' => null, 'request' => $after];
  }

  //---------------------------------------------------------------------------
  /**
   * The coverage rules a request would break, per day and group, for the
   * manager who decides. A warning only (Q11). Counts the approved absences of
   * the group's members, their open requests of types that count toward
   * coverage, and the requester.
   *
   * @param array<string, mixed> $request The request
   *
   * @return list<array{day: string, group: string, kind: string, limit: int, value: int}> kind: max or min
   */
  public function coverageWarnings(array $request): array {
    if ($request['kind'] !== AbsenceRequestModel::KIND_ADD || $this->absenceModel->getCountsAsPresent((int) $request['absence_id'])) {
      return [];
    }
    $warnings  = [];
    $memberships = $this->userGroupModel->getAllforUser((string) $request['username']);
    foreach ($this->dates((string) $request['start_day'], (string) $request['end_day']) as $date) {
      $ymd     = $date->format('Ymd');
      $weekend = (int) $date->format('N') >= 6;
      $groups  = [];
      foreach ($memberships as $membership) {
        $groupId = (string) $membership['groupid'];
        $members = $this->userGroupModel->getAllforGroup($groupId);
        $others  = array_values(array_filter($members, fn(array $m): bool => (int) $m['user_id'] !== (int) $request['user_id']));
        $absent  = 1; // the requester
        foreach ($others as $member) {
          $absent += $weekend
            ? $this->absenceDayModel->countAllAbsencesWe((string) $member['username'], $ymd, $ymd)
            : $this->absenceDayModel->countAllAbsences((string) $member['username'], $ymd, $ymd);
        }
        $absent += $this->requestModel->countOpenOnDay(array_map(fn(array $m): int => (int) $m['user_id'], $others), $date->format('Y-m-d'), (int) $request['id']);
        $groups[] = [
          'group'      => (string) $this->groupModel->getNameById($groupId),
          'members'    => count($members),
          'absent'     => $absent,
          'maxAbsent'  => (int) ($weekend ? $this->groupModel->getMaxAbsentWe($groupId) : $this->groupModel->getMaxAbsent($groupId)),
          'minPresent' => (int) ($weekend ? $this->groupModel->getMinPresentWe($groupId) : $this->groupModel->getMinPresent($groupId)),
        ];
      }
      foreach ($this->approval->coverageBreaches($groups) as $breach) {
        $warnings[] = ['day' => $date->format('Y-m-d')] + $breach;
      }
    }
    return $warnings;
  }

  //---------------------------------------------------------------------------
  /**
   * How many of the given users have an open request on a day that counts
   * toward coverage (the absence type's switch is on and it does not count as
   * present).
   *
   * @param list<int> $userIds tcneo_users.id
   * @param string    $day     Y-m-d
   *
   * @return int
   */
  public function openAbsentOnDay(array $userIds, string $day): int {
    return $this->requestModel->countOpenOnDay($userIds, $day);
  }

  //---------------------------------------------------------------------------
  /**
   * The days that open requests of a user reserve from the allowance of an
   * absence type in a year.
   *
   * @param string $username  Username
   * @param int    $absenceId Absence type
   * @param string $year      Year (YYYY)
   *
   * @return float
   */
  public function pendingDays(string $username, int $absenceId, string $year): float {
    $userId = $this->userId($username);
    if ($userId === null) {
      return 0.0;
    }
    return $this->requestModel->sumPendingDays($userId, $absenceId, $year . '-01-01', $year . '-12-31');
  }

  //---------------------------------------------------------------------------
  /**
   * Decides a request: checks the rule, then moves the status and changes the
   * calendar in one transaction.
   *
   * @param int    $id      Request id
   * @param string $decider Username of the person who decides
   * @param string $status  approved or declined
   * @param string $reason  Reason
   *
   * @return array{ok: bool, error: string|null, request: array<string, mixed>|null}
   */
  private function decide(int $id, string $decider, string $status, string $reason): array {
    $request = $this->requestModel->getById($id);
    if ($request === null) {
      return ['ok' => false, 'error' => 'not_found', 'request' => null];
    }
    if (!$this->approval->canTransition((string) $request['status'], $status)) {
      return ['ok' => false, 'error' => 'not_pending', 'request' => $request];
    }
    if (!$this->canDecide($decider, $request)) {
      return ['ok' => false, 'error' => 'not_allowed', 'request' => $request];
    }
    if ($status === AbsenceRequestModel::STATUS_DECLINED && $reason === '') {
      return ['ok' => false, 'error' => 'reason_required', 'request' => $request];
    }

    $ownTransaction = !$this->db->inTransaction();
    if ($ownTransaction) {
      $this->db->beginTransaction();
    }
    try {
      if (!$this->requestModel->transition($id, $status, $this->userId($decider), $reason)) {
        // Somebody else decided first
        if ($ownTransaction) {
          $this->db->rollBack();
        }
        return ['ok' => false, 'error' => 'not_pending', 'request' => $this->requestModel->getById($id)];
      }
      if ($status === AbsenceRequestModel::STATUS_APPROVED && !$this->writeCalendar($request)) {
        throw new \RuntimeException('The calendar could not be written.');
      }
      if ($ownTransaction) {
        $this->db->commit();
      }
    }
    catch (\Throwable $e) {
      if ($ownTransaction && $this->db->inTransaction()) {
        $this->db->rollBack();
      }
      return ['ok' => false, 'error' => 'failed', 'request' => $request];
    }
    $after = $this->requestModel->getById($id);
    if ($after !== null) {
      $this->notify($status === AbsenceRequestModel::STATUS_APPROVED ? self::EVENT_APPROVED : self::EVENT_DECLINED, $after, $decider);
    }
    return ['ok' => true, 'error' => null, 'request' => $after];
  }

  //---------------------------------------------------------------------------
  /**
   * Writes an approved request to the calendar. An 'add' request sets its type
   * on every day of its range and replaces what was there. A 'cancel' request
   * clears the days of its range that still hold its type.
   *
   * @param array<string, mixed> $request The request
   *
   * @return bool False if a day could not be written
   */
  private function writeCalendar(array $request): bool {
    $username  = (string) $request['username'];
    $absenceId = (int) $request['absence_id'];
    $ok        = true;
    foreach ($this->dates((string) $request['start_day'], (string) $request['end_day']) as $date) {
      [$y, $m, $d] = [$date->format('Y'), $date->format('m'), $date->format('d')];
      if ($request['kind'] === AbsenceRequestModel::KIND_ADD) {
        $ok = $this->absenceDayModel->setAbsence($username, $y, $m, $d, $absenceId) && $ok;
      }
      elseif ($this->absenceDayModel->getAbsence($username, $y, $m, $d) === $absenceId) {
        $ok = $this->absenceDayModel->setAbsence($username, $y, $m, $d, 0) && $ok;
      }
    }
    return $ok;
  }

  //---------------------------------------------------------------------------
  /**
   * The approved 'add' request of a user and type that covers a date range, the
   * one a cancellation refers to.
   *
   * @param int    $userId    tcneo_users.id
   * @param int    $absenceId Absence type
   * @param string $start     First day
   * @param string $end       Last day
   *
   * @return int|null Request id, null if there is none
   */
  private function approvedRequestCovering(int $userId, int $absenceId, string $start, string $end): ?int {
    $found = $this->requestModel->search([
      'user_ids' => [$userId], 'absence_id' => $absenceId, 'status' => [AbsenceRequestModel::STATUS_APPROVED],
      'kind' => AbsenceRequestModel::KIND_ADD, 'from' => $start, 'to' => $end, 'limit' => 1,
    ]);
    return $found === [] ? null : (int) $found[0]['id'];
  }

  //---------------------------------------------------------------------------
  /**
   * @param string $username Username
   *
   * @return int|null tcneo_users.id
   */
  private function userId(string $username): ?int {
    return UserLookup::id($this->db, $this->usersTable, $username);
  }

  //---------------------------------------------------------------------------
  /**
   * @param string $start First day, Y-m-d
   * @param string $end   Last day, Y-m-d
   *
   * @return list<DateTimeImmutable> Every day from start to end
   */
  private function dates(string $start, string $end): array {
    $dates = [];
    $day   = new DateTimeImmutable($start);
    $last  = new DateTimeImmutable($end);
    while ($day <= $last) {
      $dates[] = $day;
      $day     = $day->modify('+1 day');
    }
    return $dates;
  }
}
