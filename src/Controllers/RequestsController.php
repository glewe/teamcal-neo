<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\AbsenceRequestModel;

/**
 * Requests Controller
 *
 * The page of the approval workflow. Everybody sees their own requests (with
 * status and the reason of a decision) and can withdraw open ones. People who
 * may decide requests also get the Pending tab (approve, decline, in bulk)
 * and the History tab, for the users they are responsible for.
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.3.0
 */
class RequestsController extends BaseController
{
  private const TAB_PENDING = 'pending';
  private const TAB_HISTORY = 'history';
  private const TAB_MINE    = 'mine';

  /** Pending rows that get a coverage check; it costs queries per day. */
  private const WARNING_LIMIT = 50;

  /** @var array<string, mixed> */
  private array $viewData = [];

  /** @var array<string, mixed> */
  private array $alert = [];

  //---------------------------------------------------------------------------
  /**
   * Execute the controller logic.
   *
   * @return void
   */
  public function execute(): void {
    if (!isAllowed($this->CONF['controllers']['requests']->permission)) {
      $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_not_allowed_subject'], $this->LANG['alert_not_allowed_text'], $this->LANG['alert_not_allowed_help']);
      return;
    }

    $me        = (string) $this->userLoggedIn->username;
    $isDecider = isAllowed('requestsmanage') || isAllowed('requestsall');
    $tab       = (string) ($_GET['tab'] ?? ($isDecider ? self::TAB_PENDING : self::TAB_MINE));
    if (!in_array($tab, [self::TAB_PENDING, self::TAB_HISTORY, self::TAB_MINE], true) || (!$isDecider && $tab !== self::TAB_MINE)) {
      $tab = $isDecider ? self::TAB_PENDING : self::TAB_MINE;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
      $_POST = sanitize($_POST);
      if (!$this->validCsrfToken()) {
        $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_csrf_invalid_subject'], $this->LANG['alert_csrf_invalid_text'], $this->LANG['alert_csrf_invalid_help']);
        return;
      }
      $this->handlePost($me);
    }

    $this->viewData['pageHelp']   = $this->allConfig['pageHelp'];
    $this->viewData['showAlerts'] = $this->allConfig['showAlerts'];
    $this->viewData['tab']        = $tab;
    $this->viewData['isDecider']  = $isDecider;
    $this->viewData['showAlert']  = $this->alert !== [];
    $this->viewData['alertData']  = $this->alert;

    $this->prepareViewData($me, $tab, $isDecider);
    $this->render('requests', $this->viewData);
  }

  //---------------------------------------------------------------------------
  /**
   * Carries out the action of a submitted form and sets the alert.
   *
   * @param string $me Username of the logged-in user
   *
   * @return void
   */
  private function handlePost(string $me): void {
    $service = $this->absenceRequestService;
    $id      = (int) ($_POST['hidden_id'] ?? 0);

    if (isset($_POST['btn_approve'])) {
      $result = $service->approve($id, $me, trim((string) ($_POST['txt_reason'] ?? '')));
      $this->setResultAlert($result, 'req_alert_approved');
    }
    elseif (isset($_POST['btn_decline'])) {
      $result = $service->decline($id, $me, trim((string) ($_POST['txt_decline_reason'] ?? '')));
      $this->setResultAlert($result, 'req_alert_declined');
    }
    elseif (isset($_POST['btn_cancel']) || isset($_POST['btn_cancel_edit'])) {
      $result = $service->cancel((int) ($_POST['btn_cancel'] ?? $_POST['btn_cancel_edit'] ?? 0), $me);
      if ($result['ok'] && isset($_POST['btn_cancel_edit']) && $result['request'] !== null) {
        $request = $result['request'];
        header('Location: index.php?action=calendaredit&month=' . rawurlencode(substr(str_replace('-', '', (string) $request['start_day']), 0, 6))
          . '&region=1&user=' . rawurlencode((string) $request['username']));
        die();
      }
      $this->setResultAlert($result, 'req_alert_withdrawn');
    }
    elseif (isset($_POST['btn_bulk_approve']) || isset($_POST['btn_bulk_decline'])) {
      $this->handleBulk($me, isset($_POST['btn_bulk_approve']));
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Approves or declines the selected requests with one shared reason.
   *
   * @param string $me      Username of the logged-in user
   * @param bool   $approve true to approve, false to decline
   *
   * @return void
   */
  private function handleBulk(string $me, bool $approve): void {
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['chk_ids'] ?? [])))));
    if ($ids === []) {
      $this->setAlert('warning', 'req_alert_none_selected');
      return;
    }
    $reason = trim((string) ($_POST[$approve ? 'txt_bulk_approve_reason' : 'txt_bulk_decline_reason'] ?? ''));
    if (!$approve && $reason === '') {
      $this->setAlert('danger', 'req_alert_reason_required');
      return;
    }
    $done    = 0;
    $skipped = 0;
    foreach ($ids as $id) {
      $result = $approve ? $this->absenceRequestService->approve($id, $me, $reason) : $this->absenceRequestService->decline($id, $me, $reason);
      $result['ok'] ? $done++ : $skipped++;
    }
    $text = str_replace(['%1%', '%2%'], [(string) $done, (string) $skipped], $this->LANG[$approve ? 'req_alert_bulk_approved' : 'req_alert_bulk_declined']);
    $this->alert = [
      'type'    => $skipped === 0 ? 'success' : 'warning',
      'title'   => $this->LANG[$skipped === 0 ? 'alert_success_title' : 'alert_warning_title'],
      'subject' => $this->LANG['req_title'],
      'text'    => $text,
      'help'    => '',
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Sets the alert for the result of one action.
   *
   * @param array{ok: bool, error: string|null, request: array<string, mixed>|null} $result  Result of the service
   * @param string                                                                 $success Language key of the success text
   *
   * @return void
   */
  private function setResultAlert(array $result, string $success): void {
    if ($result['ok']) {
      $this->setAlert('success', $success);
      return;
    }
    $this->setAlert('danger', 'req_alert_' . ($result['error'] ?? 'failed'));
  }

  //---------------------------------------------------------------------------
  /**
   * @param string $type Alert type
   * @param string $text Language key of the text
   *
   * @return void
   */
  private function setAlert(string $type, string $text): void {
    $this->alert = [
      'type'    => $type,
      'title'   => $this->LANG['alert_' . $type . '_title'],
      'subject' => $this->LANG['req_title'],
      'text'    => $this->LANG[$text] ?? $this->LANG['req_alert_failed'],
      'help'    => '',
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Reads and checks the filter of the list.
   *
   * @param bool $withStatus Whether the status filter applies (not on the Pending tab)
   * @param bool $open       Whether 'requested' is a valid status (own requests)
   *
   * @return array{group: int, user: string, absence: int, from: string, to: string, status: string, invalid: bool}
   */
  private function readFilter(bool $withStatus, bool $open): array {
    $invalid = false;
    $date    = function (string $key) use (&$invalid): string {
      $value = trim((string) ($_GET[$key] ?? ''));
      if ($value === '') {
        return '';
      }
      $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
      if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
        $invalid = true;
        return '';
      }
      return $value;
    };
    $status = $withStatus ? (string) ($_GET['status'] ?? '') : '';
    if ($status !== '' && !in_array($status, $open ? AbsenceRequestModel::STATUSES : [AbsenceRequestModel::STATUS_APPROVED, AbsenceRequestModel::STATUS_DECLINED, AbsenceRequestModel::STATUS_CANCELLED], true)) {
      $status  = '';
      $invalid = true;
    }
    return [
      'group'   => max(0, (int) ($_GET['group'] ?? 0)),
      'user'    => (string) ($_GET['user'] ?? ''),
      'absence' => max(0, (int) ($_GET['absence'] ?? 0)),
      'from'    => $date('from'),
      'to'      => $date('to'),
      'status'  => $status,
      'invalid' => $invalid,
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Builds the data of the view: filter choices, the rows of the tab and the
   * numbers for the tab labels.
   *
   * @param string $me        Username of the logged-in user
   * @param string $tab       The tab to show
   * @param bool   $isDecider Whether the user may decide requests
   *
   * @return void
   */
  private function prepareViewData(string $me, string $tab, bool $isDecider): void {
    $service   = $this->absenceRequestService;
    $filter    = $this->readFilter($tab !== self::TAB_PENDING, $tab === self::TAB_MINE);
    $scopeIds  = $isDecider ? $service->decidableUserIds($me) : [];
    $myId      = (int) $this->userLoggedIn->id;

    $groups = $isDecider ? $service->decidableGroups($me) : [];
    $users  = [];
    if ($isDecider && $tab !== self::TAB_MINE) {
      foreach ($this->userModel->getAll('lastname', 'firstname', 'ASC', false, true) as $user) {
        if ($scopeIds === null || in_array((int) $user['id'], $scopeIds, true)) {
          $users[] = ['id' => (int) $user['id'], 'username' => (string) $user['username'], 'name' => $this->displayName($user)];
        }
      }
    }
    if ($filter['group'] !== 0 && !in_array($filter['group'], array_column($groups, 'id'), true)) {
      $filter['group']   = 0;
      $filter['invalid'] = true;
    }
    if ($filter['user'] !== '' && !in_array($filter['user'], array_column($users, 'username'), true)) {
      $filter['user']    = '';
      $filter['invalid'] = true;
    }

    $query = [
      'absence_id' => $filter['absence'],
      'from'       => $filter['from'],
      'to'         => $filter['to'],
    ];
    if ($tab === self::TAB_MINE) {
      $query['user_ids'] = [$myId];
    }
    else {
      $query['user_ids'] = $scopeIds;
      $query['group_id'] = $filter['group'];
      if ($filter['user'] !== '') {
        foreach ($users as $user) {
          if ($user['username'] === $filter['user']) {
            $query['user_id'] = $user['id'];
          }
        }
      }
    }
    if ($tab === self::TAB_PENDING) {
      $query['status'] = [AbsenceRequestModel::STATUS_REQUESTED];
      $query['order']  = 'oldest';
    }
    elseif ($filter['status'] !== '') {
      $query['status'] = [$filter['status']];
    }
    elseif ($tab === self::TAB_HISTORY) {
      $query['status'] = [AbsenceRequestModel::STATUS_APPROVED, AbsenceRequestModel::STATUS_DECLINED, AbsenceRequestModel::STATUS_CANCELLED];
    }

    $rows = $this->absenceRequestModel->search($query);
    if ($tab === self::TAB_HISTORY) {
      $rows = array_slice($rows, 0, 500);
    }

    $this->viewData['filter']       = $filter;
    $this->viewData['groups']       = $groups;
    $this->viewData['users']        = $users;
    $this->viewData['absenceTypes'] = array_map(
      fn(array $abs): array => ['id' => (int) $abs['id'], 'name' => (string) $abs['name']],
      array_values(array_filter($this->absenceModel->getAll(), fn(array $abs): bool => (int) $abs['approval_required'] === 1))
    );
    $this->viewData['rows']         = $this->buildRows($rows, $me, $tab === self::TAB_PENDING);
    $this->viewData['pendingCount'] = $isDecider ? $service->pendingCount($me) : 0;
    $this->viewData['myOpenCount']  = count($this->absenceRequestModel->getForUser($myId, [AbsenceRequestModel::STATUS_REQUESTED]));
  }

  //---------------------------------------------------------------------------
  /**
   * Gives the requests what the view shows: names, type look, readable
   * reasons, what the viewer may do, coverage warnings.
   *
   * @param list<array<string, mixed>> $requests    Requests as the model returns them
   * @param string                     $me          Username of the logged-in user
   * @param bool                       $withWarnings Whether to add coverage warnings (open requests of a decider)
   *
   * @return list<array<string, mixed>>
   */
  private function buildRows(array $requests, string $me, bool $withWarnings): array {
    $types = [];
    foreach ($this->absenceModel->getAll() as $type) {
      $types[(int) $type['id']] = $type;
    }
    $trusted    = array_filter(array_map('trim', explode(',', (string) ($this->allConfig['trustedRoles'] ?? ''))));
    $viewerRole = $this->userModel->getRole($me);
    $isSystem   = (bool) $this->userLoggedIn->is_system;

    $rows = [];
    $n    = 0;
    foreach ($requests as $request) {
      $type    = $types[(int) $request['absence_id']] ?? [];
      $owner   = (string) $request['username'];
      $visible = empty($type['confidential']) || $isSystem || $owner === $me || in_array($viewerRole, $trusted, true);
      $isOpen  = $request['status'] === AbsenceRequestModel::STATUS_REQUESTED;

      $warnings = [];
      if ($withWarnings && $isOpen && $n++ < self::WARNING_LIMIT) {
        foreach ($this->absenceRequestService->coverageWarnings($request) as $w) {
          $warnings[] = str_replace(
            ['%1%', '%2%', '%3%', '%4%'],
            [(string) $w['day'], (string) $w['group'], (string) $w['value'], (string) $w['limit']],
            $this->LANG[$w['kind'] === 'max' ? 'req_warn_max' : 'req_warn_min']
          );
        }
      }

      $note   = (string) $request['note'];
      $reason = (string) $request['decision_reason'];
      $rows[] = [
        'id'          => $request['id'],
        'username'    => $owner,
        'name'        => $this->displayName(['firstname' => $request['firstname'], 'lastname' => $request['lastname'], 'username' => $owner]),
        'absence'     => $visible ? (string) $request['absence_name'] : $this->LANG['req_absent'],
        'icon'        => $visible ? (string) ($type['icon'] ?? '') : '',
        'color'       => $visible ? (string) ($type['color'] ?? '') : '',
        'bgcolor'     => $visible ? (string) ($type['bgcolor'] ?? '') : '',
        'start'       => (string) $request['start_day'],
        'end'         => (string) $request['end_day'],
        'days'        => rtrim(rtrim(number_format((float) $request['days'], 2, '.', ''), '0'), '.'),
        'kind'        => (string) $request['kind'],
        'status'      => (string) $request['status'],
        'requestedAt' => substr((string) $request['requested_at'], 0, 16),
        'requestedBy' => (string) ($request['requested_by_username'] ?? ''),
        'decidedBy'   => (string) ($request['decided_by_username'] ?? ''),
        'decidedAt'   => $request['decided_at'] ? substr((string) $request['decided_at'], 0, 16) : '',
        'reason'      => match ($reason) {
          \App\Services\AbsenceRequestService::REASON_SELF   => $this->LANG['req_self_approved'],
          \App\Services\AbsenceRequestService::NOTE_DIRECT   => $this->LANG['req_entered_directly'],
          default                                              => $reason,
        },
        'note'        => $note === \App\Services\AbsenceRequestService::NOTE_DIRECT ? $this->LANG['req_entered_directly'] : $note,
        'warnings'    => $warnings,
        'canDecide'   => $isOpen && $this->absenceRequestService->canDecide($me, $request),
        'canWithdraw' => $isOpen && $owner === $me,
        'again'       => $owner === $me && in_array($request['status'], [AbsenceRequestModel::STATUS_DECLINED, AbsenceRequestModel::STATUS_CANCELLED], true)
          ? 'index.php?action=calendaredit&month=' . rawurlencode(substr(str_replace('-', '', (string) $request['start_day']), 0, 6)) . '&region=1&user=' . rawurlencode($owner)
          : '',
      ];
    }
    return $rows;
  }

  //---------------------------------------------------------------------------
  /**
   * @param array<string, mixed> $user Row with firstname, lastname and username
   *
   * @return string
   */
  private function displayName(array $user): string {
    $first = (string) ($user['firstname'] ?? '');
    $last  = (string) ($user['lastname'] ?? '');
    $name  = trim($last . ($first !== '' && $last !== '' ? ', ' : '') . $first);
    return $name === '' ? (string) $user['username'] : $name . ' (' . $user['username'] . ')';
  }
}
