<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\AbsenceModel;
use App\Models\ConfigModel;
use App\Models\LogModel;
use App\Models\UserModel;

/**
 * Absence Request Notifier
 *
 * Writes the log entry of every state change of an absence request and tells
 * the people involved by email: the approvers when a request is filed, the
 * requester when it is approved or declined. AbsenceRequestService calls
 * handle() as its listener.
 *
 * The mailer is given as a callable, so that the class does not depend on the
 * global mail helpers:
 *
 *   mailer(array $profiles, string $template, array $values, array $translated): bool
 *
 * $translated maps the name of a value to the language key of its text, which
 * the mailer resolves in the language of each recipient.
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 6.3.0
 */
class AbsenceRequestNotifier
{
  private LogModel                $logModel;
  private ConfigModel             $configModel;
  private UserModel               $userModel;
  private AbsenceModel            $absenceModel;
  private AbsenceRequestService   $service;

  /** @var callable(array<int, array<string, mixed>>, string, array<string, string|int|float|null>, array<string, string>): bool */
  private $mailer;

  //---------------------------------------------------------------------------
  /**
   * @param LogModel              $logModel     Log
   * @param ConfigModel           $configModel  Config (emailNotifications)
   * @param UserModel             $userModel    Users (addresses of the recipients)
   * @param AbsenceModel          $absenceModel Absence types (confidential)
   * @param AbsenceRequestService $service      Request service (who the approvers are)
   * @param callable              $mailer       Sends one email of the mail catalog to a list of users
   */
  public function __construct(LogModel $logModel, ConfigModel $configModel, UserModel $userModel, AbsenceModel $absenceModel, AbsenceRequestService $service, callable $mailer) {
    $this->logModel     = $logModel;
    $this->configModel  = $configModel;
    $this->userModel    = $userModel;
    $this->absenceModel = $absenceModel;
    $this->service      = $service;
    $this->mailer       = $mailer;
  }

  //---------------------------------------------------------------------------
  /**
   * Logs a state change and sends the emails that belong to it.
   *
   * @param string               $event   One of the AbsenceRequestService::EVENT_ constants
   * @param array<string, mixed> $request The request after the change
   * @param string               $actor   Username of the person who caused it
   *
   * @return void
   */
  public function handle(string $event, array $request, string $actor): void {
    $this->logModel->logEvent('logAbsence', $actor, 'log_request_' . $event, $this->describe($request));

    if (!$this->configModel->read('emailNotifications')) {
      return;
    }
    $requester = (string) $request['username'];

    switch ($event) {
      case AbsenceRequestService::EVENT_REQUESTED:
        $approvers = $this->service->approvers($requester);
        if ($approvers['self'] || $approvers['approvers'] === []) {
          return; // decided at once, or nobody to ask
        }
        $confidential = (bool) $this->absenceModel->isConfidential((int) $request['absence_id']);
        $this->send(
          $approvers['approvers'],
          'request_submitted',
          [
            'fullname' => trim($request['firstname'] . ' ' . $request['lastname']),
            'username' => $requester,
            'absname'  => $confidential ? '' : (string) $request['absence_name'],
            'period'   => $this->period($request),
            'days'     => (string) (float) $request['days'],
            'note'     => (string) $request['note'] !== '' ? (string) $request['note'] : '-',
          ],
          ['kind' => $this->kindKey($request)] + ($confidential ? ['absname' => 'email_request_type_hidden'] : [])
        );
        break;

      case AbsenceRequestService::EVENT_APPROVED:
      case AbsenceRequestService::EVENT_DECLINED:
        if ($actor === $requester || $request['decision_reason'] === AbsenceRequestService::REASON_SELF) {
          return; // nobody to tell
        }
        $this->send(
          [$requester],
          'request_' . $event,
          [
            'absname' => (string) $request['absence_name'],
            'period'  => $this->period($request),
            'decider' => $this->userModel->getFullname($actor),
            'reason'  => (string) $request['decision_reason'] !== '' ? (string) $request['decision_reason'] : '-',
          ],
          ['kind' => $this->kindKey($request)]
        );
        break;
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Sends one email to some users that have an email address.
   *
   * @param list<string>                         $usernames  Recipients
   * @param string                               $template   Name of the email
   * @param array<string, string|int|float|null> $values     Plain text values
   * @param array<string, string>                $translated Value name => language key
   *
   * @return void
   */
  private function send(array $usernames, string $template, array $values, array $translated): void {
    $profiles = [];
    foreach ($usernames as $username) {
      $row = $this->userModel->getByUsername($username)[0] ?? null;
      if ($row !== null && filter_var((string) $row['email'], FILTER_VALIDATE_EMAIL) !== false) {
        $profiles[] = $row;
      }
    }
    if ($profiles !== []) {
      ($this->mailer)($profiles, $template, array_diff_key($values, $translated), $translated);
    }
  }

  //---------------------------------------------------------------------------
  /**
   * The language key of the kind of a request.
   *
   * @param array<string, mixed> $request The request
   *
   * @return string
   */
  private function kindKey(array $request): string {
    return $request['kind'] === 'cancel' ? 'email_request_kind_cancel' : 'email_request_kind_add';
  }

  //---------------------------------------------------------------------------
  /**
   * The period of a request, as text.
   *
   * @param array<string, mixed> $request The request
   *
   * @return string
   */
  private function period(array $request): string {
    return $request['start_day'] === $request['end_day'] ? (string) $request['start_day'] : $request['start_day'] . ' - ' . $request['end_day'];
  }

  //---------------------------------------------------------------------------
  /**
   * The log text of a request: type, period and user, and the reason of a decision.
   *
   * @param array<string, mixed> $request The request
   *
   * @return string
   */
  private function describe(array $request): string {
    $text = $request['absence_name'] . ' ' . $this->period($request) . ' (' . $request['username'] . ')';
    if ($request['kind'] === 'cancel') {
      $text .= ' [cancel]';
    }
    if ((string) $request['decision_reason'] !== '') {
      $text .= ': ' . $request['decision_reason'];
    }
    return $text;
  }
}
