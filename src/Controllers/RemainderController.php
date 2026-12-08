<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;

/**
 * Remainder Controller
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     3.0.0
 */
class RemainderController extends BaseController
{
  /** @var array<string, mixed> */
  private array $viewData = [];

  //---------------------------------------------------------------------------
  /**
   * Execute the controller logic.
   *
   * @return void
   */
  public function execute(): void {

    if (!isAllowed($this->CONF['controllers']['remainder']->permission)) {
      $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_not_allowed_subject'], $this->LANG['alert_not_allowed_text'], $this->LANG['alert_not_allowed_help']);
      return;
    }

    $this->viewData['pageHelp']   = $this->allConfig['pageHelp'];
    $this->viewData['showAlerts'] = $this->allConfig['showAlerts'];
    $this->viewData['search']     = '';
    $this->viewData['year']       = date("Y");
    $this->viewData['groupid']    = $_GET['group'] ?? 'all';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
      $_POST = sanitize($_POST);

      if (!$this->validCsrfToken()) {
        $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_csrf_invalid_subject'], $this->LANG['alert_csrf_invalid_text'], $this->LANG['alert_csrf_invalid_help']);
        return;
      }

      $inputError = false;
      if (isset($_POST['btn_search']) && !formInputValid('txt_search', 'required|alpha_numeric_dash')) {
        $inputError = true;
      }

      if (!$inputError) {
        if (isset($_POST['btn_group'])) {
          if ($this->userLoggedIn->username)
            $this->userOptionModel->save($this->userLoggedIn->username, 'calfilterGroup', $_POST['sel_group']);
          header("Location: index.php?action=remainder&group=" . $_POST['sel_group']);
          die();
        }
        elseif (isset($_POST['btn_search'])) {
          $this->viewData['search'] = $_POST['txt_search'];
        }
        elseif (isset($_POST['btn_year'])) {
          $this->viewData['year'] = $_POST['sel_year'];
        }
        elseif (isset($_POST['btn_reset'])) {
          if ($this->userLoggedIn->username) {
            $this->userOptionModel->deleteUserOption($this->userLoggedIn->username, 'calfilter');
            $this->userOptionModel->deleteUserOption($this->userLoggedIn->username, 'calfilterGroup');
            $this->userOptionModel->deleteUserOption($this->userLoggedIn->username, 'calfilterSearch');
          }
          header("Location: index.php?action=remainder");
          die();
        }
      }
      else {
        $this->renderAlert('danger', $this->LANG['alert_danger_title'], $this->LANG['alert_input'], $this->LANG['abs_alert_save_failed']);
        return;
      }
    }

    if (isset($_GET['search']) && $_GET['search'] == "reset") {
      header("Location: index.php?action=remainder");
      die();
    }

    //
    // Fetch users
    //
    if (!empty($this->viewData['search'])) {
      $users = $this->userModel->getAllLike($this->viewData['search']);
    }
    else {
      $users = $this->userModel->getAllButHidden();
    }

    //
    // Filter users by group and permissions
    //
    $groupid = $this->viewData['groupid'];
    if ($groupid == "all") {
      $this->viewData['group'] = $this->LANG['all'];
      $users                   = array_filter($users, fn($usr) => ($this->userLoggedIn->username == $usr['username'] || $this->userLoggedIn->is_system || $this->userGroupModel->isGroupManagerOfUser($this->userLoggedIn->username, $usr['username'])));
    }
    else {
      $this->viewData['group'] = $this->groupModel->getNameById($groupid);
      $users                   = array_filter($users, function ($usr) use ($groupid) {
        if (!$this->userGroupModel->isMemberOrGuestOfGroup($usr['username'], (string) $groupid))
          return false;
        return ($this->userLoggedIn->is_system || $this->userLoggedIn->username == $usr['username'] || $this->userGroupModel->isGroupManagerOfUser($this->userLoggedIn->username, $usr['username']));
      });
    }

    //
    // Pagination
    //
    $limit = intval($this->allConfig['usersPerPage']);
    if ($limit > 0) {
      $total = count($users);
      $pages = (int) ceil($total / $limit);
      $page  = (int) min($pages, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]));
      if ($page < 1)
        $page = 1;
      $offset                  = ($page - 1) * $limit;
      $users                   = array_slice($users, $offset, $limit);
      $this->viewData['page']  = $page;
      $this->viewData['pages'] = $pages;
    }
    else {
      $this->viewData['page']  = 1;
      $this->viewData['pages'] = 1;
    }

    $this->prepareViewData($users);
    $this->render('remainder', $this->viewData);
  }

  //---------------------------------------------------------------------------
  /**
   * Prepares the view data.
   *
   * @param array<int, array<string, mixed>> $users Array of users to process
   *
   * @return void
   */
  private function prepareViewData(array $users): void {
    $this->viewData['currentYearOnly'] = $this->allConfig['currentYearOnly'];
    $this->viewData['usersPerPage']    = $this->allConfig['usersPerPage'];
    $this->viewData['absences']        = array_filter($this->absenceModel->getAll(), fn($abs) => $abs['show_in_remainder']);
    $this->viewData['allGroups']       = $this->groupModel->getAll();
    $this->viewData['holidays']        = $this->holidayModel->getAllCustom();
    $countFrom                         = $this->viewData['year'] . '0101';
    $countTo                           = $this->viewData['year'] . '1231';
    $row                               = $this->groupModel->getRowById($this->viewData['groupid']);
    $this->viewData['groups']          = ($this->viewData['groupid'] == 'all') ? $this->viewData['allGroups'] : ($row ? $row : []);

    // Need AllowanceModel
    $allowanceModel = new \App\Models\AllowanceModel($this->dbModel->db, $this->CONF);

    $this->viewData['users'] = [];
    $i                       = 0;
    foreach ($users as $user) {
      $this->viewData['users'][$i]['username'] = $user['username'];
      $this->viewData['users'][$i]['dispname'] = (!empty($user['firstname'])) ? $user['lastname'] . ", " . $user['firstname'] . ' (' . $user['username'] . ')' : $user['lastname'] . ' (' . $user['username'] . ')';
      $this->viewData['users'][$i]['role']     = $this->roleModel->getNameById($user['role_id']);
      $this->viewData['users'][$i]['color']    = $this->roleModel->getColorById($user['role_id']);

      // Calculate remainder data for each absence type
      $this->viewData['users'][$i]['absences'] = [];
      foreach ($this->viewData['absences'] as $abs) {
        if ($allowanceModel->find($user['username'], $abs['id'])) {
          $carryover = $allowanceModel->carryover;
          if (!$allowanceModel->allowance) {
            // Zero personal allowance will take over global yearly allowance
            $allowanceModel->allowance = $abs['allowance'];
            $allowanceModel->update();
          }
          $allowance = $allowanceModel->allowance;
        }
        else {
          $carryover = 0;
          $allowance = $abs['allowance'];
        }

        $totalAllowance = $allowance + $carryover;
        $taken          = 0;
        if (!$abs['counts_as_present']) {
          $taken = $this->absenceService->countAbsence($user['username'], (string) $abs['id'], $countFrom, $countTo, false, false);
        }
        $pending   = $abs['counts_as_present'] ? 0.0 : $this->absenceRequestService->pendingDays($user['username'], (int) $abs['id'], (string) $this->viewData['year']);
        $remainder = $allowance + $carryover - ($taken * $abs['factor']) - $pending;

        $this->viewData['users'][$i]['absences'][$abs['id']] = [
          'taken'          => $taken,
          'pending'        => $pending,
          'totalAllowance' => $totalAllowance,
          'remainder'      => $remainder
        ];
      }

      $i++;
    }
  }
}
