<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Services\PasswordTokenService;



/**
 * Password Request Controller
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     3.0.0
 */
class PasswordRequestController extends BaseController
{
  //---------------------------------------------------------------------------
  /**
   * Execute the controller logic.
   *
   * @return void
   */
  public function execute(): void {

    $viewData                  = [];
    $viewData['pageHelp']      = $this->allConfig['pageHelp'];
    $viewData['showAlerts']    = $this->allConfig['showAlerts'];
    $viewData['email']         = '';
    $viewData['multipleUsers'] = false;

    $tokenService = new PasswordTokenService($this->userOptionModel);
    $alertData    = [];
    $showAlert    = false;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
      $_POST = sanitize($_POST);

      if (!$this->validCsrfToken()) {
        $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_csrf_invalid_subject'], $this->LANG['alert_csrf_invalid_text'], $this->LANG['alert_csrf_invalid_help']);
        return;
      }

      $inputError = false;
      if (!formInputValid('txt_email', 'required|email')) {
        $inputError = true;
      }

      if (!$inputError) {
        $email             = $_POST['txt_email'];
        $viewData['email'] = $email;

        if (isset($_POST['btn_request_password'])) {
          if ($pwdUsers = $this->userModel->getAllForEmail($email)) {
            if (count($pwdUsers) === 1 && $tokenService->recentlyIssued((string) $pwdUsers[0]['username'])) {
              // Same answer as a sent mail, but no new token or mail (no mail bombing)
              $showAlert            = true;
              $alertData['type']    = 'success';
              $alertData['title']   = $this->LANG['alert_success_title'];
              $alertData['subject'] = $this->LANG['pwdreq_title'];
              $alertData['text']    = $this->LANG['pwdreq_alert_success'];
              $alertData['help']    = '';
            }
            elseif (count($pwdUsers) === 1) {
              $token     = $tokenService->create((string) $pwdUsers[0]['username']);
              $mailError = '';
              sendPasswordResetMail($pwdUsers[0]['email'], $pwdUsers[0]['username'], $pwdUsers[0]['lastname'], $pwdUsers[0]['firstname'], $token, $mailError);
              $this->logModel->logEvent("logUser", $this->userLoggedIn->username, "log_user_pwd_request", $pwdUsers[0]['username']);

              $showAlert            = true;
              $alertData['type']    = (empty($mailError)) ? 'success' : 'warning';
              $alertData['title']   = (empty($mailError)) ? $this->LANG['alert_success_title'] : $this->LANG['alert_warning_title'];
              $alertData['subject'] = $this->LANG['pwdreq_title'];
              $alertData['text']    = $this->LANG['pwdreq_alert_success'];
              if (!empty($mailError)) {
                $alertData['text'] .= '<br><br><strong>' . $this->LANG['log_email_error'] . '</strong><br>' . $mailError;
              }
              $alertData['help'] = (empty($mailError)) ? '' : $this->LANG['contact_administrator'];
            }
            else {
              // The chosen account must be one of the accounts of this e-mail address
              $chosen = (string) ($_POST['opt_user'] ?? '');
              if ($chosen !== '' && in_array($chosen, array_column($pwdUsers, 'username'), true) && $tokenService->recentlyIssued($chosen)) {
                $showAlert            = true;
                $alertData['type']    = 'success';
                $alertData['title']   = $this->LANG['alert_success_title'];
                $alertData['subject'] = $this->LANG['pwdreq_title'];
                $alertData['text']    = $this->LANG['pwdreq_alert_success'];
                $alertData['help']    = '';
              }
              elseif ($chosen !== '' && in_array($chosen, array_column($pwdUsers, 'username'), true)) {
                $this->userModel->findByName($chosen);
                $token     = $tokenService->create($this->userModel->username);
                $mailError = '';
                sendPasswordResetMail($this->userModel->email, $this->userModel->username, $this->userModel->lastname, $this->userModel->firstname, $token, $mailError);
                $this->logModel->logEvent("logUser", $this->userLoggedIn->username, "log_user_pwd_request", $this->userModel->username);

                $showAlert            = true;
                $alertData['type']    = (empty($mailError)) ? 'success' : 'warning';
                $alertData['title']   = (empty($mailError)) ? $this->LANG['alert_success_title'] : $this->LANG['alert_warning_title'];
                $alertData['subject'] = $this->LANG['pwdreq_title'];
                $alertData['text']    = $this->LANG['pwdreq_alert_success'];
                if (!empty($mailError)) {
                  $alertData['text'] .= '<br><br><strong>' . $this->LANG['log_email_error'] . '</strong><br>' . $mailError;
                }
                $alertData['help'] = (empty($mailError)) ? '' : $this->LANG['contact_administrator'];
              }
              else {
                $viewData['multipleUsers'] = true;
                $viewData['pwdUsers']      = $pwdUsers;
              }
            }
          }
          else {
            $showAlert            = true;
            $alertData['type']    = 'warning';
            $alertData['title']   = $this->LANG['alert_warning_title'];
            $alertData['subject'] = $this->LANG['pwdreq_alert_notfound'];
            $alertData['text']    = $this->LANG['pwdreq_alert_notfound_text'];
            $alertData['help']    = '';
          }
        }

        if (isset($_SESSION)) {
          $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
      }
      else {
        $showAlert            = true;
        $alertData['type']    = 'danger';
        $alertData['title']   = $this->LANG['alert_danger_title'];
        $alertData['subject'] = $this->LANG['alert_input'];
        $alertData['text']    = $this->LANG['pwdreq_alert_failed'];
        $alertData['help']    = '';
      }
    }

    if ($showAlert) {
      $viewData['alertData'] = $alertData;
      $viewData['showAlert'] = true;
    }

    $this->render('passwordrequest', $viewData);
  }
}
