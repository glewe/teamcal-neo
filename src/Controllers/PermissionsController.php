<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\LicenseModel;
use App\Services\PermissionRules;

/**
 * Permissions Controller
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     3.0.0
 */
class PermissionsController extends BaseController
{
  //---------------------------------------------------------------------------
  /**
   * Execute the controller logic.
   *
   * @return void
   */
  public function execute(): void {

    if (!isAllowed($this->CONF['controllers']['permissions']->permission)) {
      $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_not_allowed_subject'], $this->LANG['alert_not_allowed_text'], $this->LANG['alert_not_allowed_help']);
      return;
    }

    // Check License
    $alertData        = [];
    $showAlert        = false;
    $licExpiryWarning = (int) $this->allConfig['licExpiryWarning'];
    $LIC              = new LicenseModel();
    $LIC->check($alertData, $showAlert, (int) $licExpiryWarning, $this->LANG);

    $viewData               = [];
    $viewData['pageHelp']   = $this->allConfig['pageHelp'];
    $viewData['showAlerts'] = $this->allConfig['showAlerts'];

    /** @var array<int, array<string, mixed>> $roles */
    $roles  = $this->roleModel->getAll();
    $scheme = $this->allConfig['permissionScheme'] ?: "Default";
    if (isset($_GET['scheme']) && $this->permissionModel->schemeExists($_GET['scheme'])) {
      $scheme = $_GET['scheme'];
    }

    $modes = ['byperm', 'byrole'];
    $mode  = "byperm";
    if (isset($_GET['mode'])) {
      $mode = $_GET['mode'];
      if (!in_array($mode, $modes)) {
        $mode = 'byperm';
      }
    }

    // The registry in config/config.permissions.php defines the display groups
    // and their order. It replaces the former split between page permissions
    // (from the controllers) and a hardcoded feature-permission list.
    /** @var array<string, array{title: string, description: string, permissions: string[]}> $permissionGroups */
    $permissionGroups = $this->CONF['permissionGroups'] ?? [];

    // Keep permissions from user-added controllers visible and seedable even
    // when they are not part of the shipped registry.
    $registered = [];
    foreach ($permissionGroups as $group) {
      foreach ($group['permissions'] as $perm) {
        $registered[strtolower($perm)] = true;
      }
    }

    /** @var array<string, \App\Core\Controller> $controllers */
    $controllers  = $this->CONF['controllers'] ?? [];
    $unregistered = [];
    foreach ($controllers as $controller) {
      $permission = (string) $controller->permission;
      if ($permission !== '' && !isset($registered[strtolower($permission)])) {
        $unregistered[strtolower($permission)] = $permission;
      }
    }
    if ($unregistered !== []) {
      $permissionGroups['other'] = [
        'title'       => 'perm_group_other_title',
        'description' => 'perm_group_other_desc',
        'permissions' => array_values($unregistered),
      ];
    }

    $perms = [];
    foreach ($permissionGroups as $group) {
      foreach ($group['permissions'] as $perm) {
        $perms[] = $perm;
      }
    }
    $perms = array_values(array_unique($perms));

    /** @var array<string, array{depends?: string[], implies?: string[]}> $permissionRules */
    $permissionRules = $this->CONF['permissionRules'] ?? [];
    $rules           = new PermissionRules($permissionRules);
    $roleIds         = array_map(static fn(array $role): int => (int) $role['id'], $roles);

    $roleNames = [];
    foreach ($roles as $role) {
      $roleNames[(int) $role['id']] = (string) $role['name'];
    }

    $permissionKeys = [];
    foreach ($perms as $permission) {
      $permissionKeys[strtolower($permission)] = $permission;
    }

    // Build the "Requires" labels once for the view.
    $requires = [];
    foreach (array_keys($permissionRules) as $permission) {
      $depends = $rules->depends($permission);
      if ($depends !== []) {
        $requires[$permission] = array_map(
          fn(string $dependency): string => $this->LANG['perm_' . $dependency . '_title'] ?? $dependency,
          $depends
        );
      }
    }

    $inputAlert = [];
    $alertData  = [];
    $showAlert  = false;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
      $_POST = sanitize($_POST);

      if (!$this->validCsrfToken()) {
        $this->renderAlert('warning', $this->LANG['alert_alert_title'], $this->LANG['alert_csrf_invalid_subject'], $this->LANG['alert_csrf_invalid_text'], $this->LANG['alert_csrf_invalid_help']);
        return;
      }

      if (isset($_POST['btn_permActivate'])) {
        $this->configModel->save("permissionScheme", $_POST['sel_scheme']);
        $this->logModel->logEvent("logPermission", $this->userLoggedIn->username, "log_perm_activated", $_POST['sel_scheme']);
        header("Location: index.php?action=permissions&scheme=" . $_POST['sel_scheme']);
        die();
      }
      elseif (isset($_POST['btn_permDelete'])) {
        if ($_POST['sel_scheme'] != "Default") {
          $this->permissionModel->deleteScheme($_POST['sel_scheme']);
          $this->configModel->save("permissionScheme", "Default");
          $this->logModel->logEvent("logPermission", $this->userLoggedIn->username, "log_perm_deleted", $_POST['sel_scheme']);
          header("Location: index.php?action=permissions&scheme=Default");
          die();
        }
      }
      elseif (isset($_POST['btn_permCreate'])) {
        if (!preg_match('/^[a-zA-Z0-9-]*$/', $_POST['txt_newScheme'])) {
          $showAlert            = true;
          $alertData['type']    = 'danger';
          $alertData['title']   = $this->LANG['alert_danger_title'];
          $alertData['subject'] = $this->LANG['alert_input_validation_subject'];
          $alertData['text']    = str_replace('%1%', $_POST['txt_newScheme'], $this->LANG['alert_perm_invalid']);
          $alertData['help']    = '';
        }
        else {
          $scheme = $_POST['txt_newScheme'];
          if ($this->permissionModel->schemeExists($scheme)) {
            $showAlert            = true;
            $alertData['type']    = 'danger';
            $alertData['title']   = $this->LANG['alert_danger_title'];
            $alertData['subject'] = $this->LANG['alert_input_validation_subject'];
            $alertData['text']    = str_replace('%1%', $_POST['txt_newScheme'], $this->LANG['alert_perm_exists']);
            $alertData['help']    = '';
          }
        }

        if (!$showAlert) {
          $this->permissionModel->deleteScheme($scheme);
          $batchData = [];
          foreach ($perms as $perm) {
            foreach ($roles as $role) {
              $allowed     = ($role['id'] == 1) ? 1 : 0;
              $batchData[] = ['scheme' => $scheme, 'permission' => $perm, 'role' => $role['id'], 'allowed' => $allowed];
            }
          }
          $this->permissionModel->setPermissionsBatch($batchData);
          $this->logModel->logEvent("logPermission", $this->userLoggedIn->username, "log_perm_created", $scheme);
          header("Location: index.php?action=permissions&scheme=" . $scheme);
          die();
        }
      }
      elseif (isset($_POST['btn_permReset'])) {
        if ($scheme != "Default") {
          $matrix = $this->matrixFromDatabase("Default", $perms, $roleIds);
          $matrix = $rules->normalize($matrix, $roleIds);
          $matrix = $this->forceAdministrator($matrix, $perms, $roleIds);

          $this->permissionModel->setPermissionsBatch($this->matrixToBatch($scheme, $matrix));
          $this->logModel->logEvent("logPermission", $this->userLoggedIn->username, "log_perm_reset", $scheme);
          header("Location: index.php?action=permissions&scheme=" . $scheme);
          die();
        }
        else {
          $showAlert            = true;
          $alertData['type']    = 'warning';
          $alertData['title']   = $this->LANG['alert_warning_title'];
          $alertData['subject'] = $this->LANG['alert_input_validation_subject'];
          $alertData['text']    = $this->LANG['alert_perm_default'];
          $alertData['help']    = '';
        }
      }
      elseif (isset($_POST['btn_permSave'])) {
        // A save must not turn scheme drift into permanent denies. Seed any
        // missing permission/role rows from Default first, then apply the
        // posted checkboxes only where a row already existed on this page.
        $missing     = $this->permissionModel->getMissingPermissions($scheme, $perms, $roleIds);
        $missingRows = [];
        foreach ($missing as $row) {
          $missingRows[strtolower($row['permission'])][(int) $row['role']] = true;
        }

        $repaired = $this->repairMissingRows($scheme, $perms, $roleIds);

        $matrix = $rules->mergePosted(
          $this->matrixFromDatabase($scheme, $perms, $roleIds),
          $this->matrixFromPost($perms, $roles),
          $missingRows
        );

        $matrix = $rules->normalize($matrix, $roleIds);
        $matrix = $this->forceAdministrator($matrix, $perms, $roleIds);

        if ($repaired) {
          $this->logModel->logEvent("logPermission", $this->userLoggedIn->username, "log_perm_repaired", $scheme);
        }
        $this->permissionModel->setPermissionsBatch($this->matrixToBatch($scheme, $matrix));
        $this->logModel->logEvent("logPermission", $this->userLoggedIn->username, "log_perm_changed", $scheme);
        header("Location: index.php?action=permissions&scheme=" . $scheme);
        die();
      }
      elseif (isset($_POST['btn_permRepair'])) {
        if ($this->repairMissingRows($scheme, $perms, $roleIds)) {
          $this->logModel->logEvent("logPermission", $this->userLoggedIn->username, "log_perm_repaired", $scheme);
        }
        header("Location: index.php?action=permissions&scheme=" . $scheme);
        die();
      }
      elseif (isset($_POST['btn_permResolve'])) {
        // Seed missing rows from Default first, then repair the existing
        // combinations, so both actions leave a complete, consistent scheme.
        $repaired = $this->repairMissingRows($scheme, $perms, $roleIds);

        $before = $this->matrixFromDatabase($scheme, $perms, $roleIds);
        $matrix = $rules->resolve($before, $roleIds);
        $matrix = $this->forceAdministrator($matrix, $perms, $roleIds);
        $changeSummary = $this->describeMatrixChanges(
          $this->matrixChanges($before, $matrix, $perms, $roleIds),
          $roleNames
        );

        if ($repaired) {
          $this->logModel->logEvent("logPermission", $this->userLoggedIn->username, "log_perm_repaired", $scheme);
        }
        $this->permissionModel->setPermissionsBatch($this->matrixToBatch($scheme, $matrix));
        $this->logModel->logEvent(
          "logPermission",
          $this->userLoggedIn->username,
          "log_perm_conflicts",
          $scheme . ($changeSummary !== '' ? ': ' . $changeSummary : '')
        );
        header("Location: index.php?action=permissions&scheme=" . $scheme);
        die();
      }
      elseif (isset($_POST['btn_permSelect'])) {
        header("Location: index.php?action=permissions&scheme=" . $_POST['sel_scheme']);
        die();
      }

      if (isset($_SESSION)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
      }
    }

    if ($showAlert) {
      $viewData['alertData'] = $alertData;
      $viewData['showAlert'] = true;
    }

    $viewData['currentScheme'] = $this->allConfig['permissionScheme'];
    $viewData['mode']          = $mode;

    // Pre-calculate the permission matrix for the view and derive the
    // integrity state (contradictory combinations, rows added in a newer
    // version that this scheme does not have yet).
    $matrix    = $this->matrixFromDatabase($scheme, $perms, $roleIds);
    $conflicts = $rules->conflicts($matrix, $roleIds);

    $conflictCount = 0;
    foreach ($conflicts as $roleConflicts) {
      $conflictCount += count($roleConflicts);
    }

    // Localize the missing permission keys for the inline warning.
    $conflictTitles = [];
    foreach ($conflicts as $permission => $roleConflicts) {
      foreach ($roleConflicts as $roleId => $missingPermissions) {
        foreach ($missingPermissions as $missingPermission) {
          $conflictTitles[$permission][$roleId][] = $this->LANG['perm_' . $missingPermission . '_title'] ?? $missingPermission;
        }
      }
    }

    $missing      = $this->permissionModel->getMissingPermissions($scheme, $perms, $roleIds);
    $missingNames = [];
    foreach ($missing as $row) {
      $missingNames[$row['permission']] = true;
    }

    // Preview what "Resolve conflicts" would change, including rows it would
    // seed from Default. The POST action recomputes the same result.
    $resolveChanges = [];
    if ($conflictCount > 0) {
      $resolvedPreview = $matrix;
      foreach ($missing as $row) {
        $permission = $permissionKeys[strtolower($row['permission'])] ?? strtolower($row['permission']);
        $roleId     = (int) $row['role'];

        $resolvedPreview[$permission][$roleId] = $roleId === 1
          ? true
          : (bool) $this->permissionModel->isAllowed("Default", $row['permission'], $roleId);
      }
      $resolvedPreview = $rules->resolve($resolvedPreview, $roleIds);
      $resolvedPreview = $this->forceAdministrator($resolvedPreview, $perms, $roleIds);

      foreach ($this->matrixChanges($matrix, $resolvedPreview, $perms, $roleIds) as $change) {
        $resolveChanges[] = [
          'permissionTitle' => $this->LANG['perm_' . $change['permission'] . '_title'] ?? $change['permission'],
          'roleName'        => $roleNames[$change['role']] ?? (string) $change['role'],
          'before'          => $change['before'],
          'after'           => $change['after'],
        ];
      }
    }

    $viewData['matrix']                 = $matrix;
    $viewData['permissionGroups']       = $permissionGroups;
    $viewData['permissionRules']        = $permissionRules;
    $viewData['requires']               = $requires;
    $viewData['conflictCount']          = $conflictCount;
    $viewData['conflictTitles']         = $conflictTitles;
    $viewData['missingPermissionCount'] = count($missingNames);
    $viewData['resolveChanges']         = $resolveChanges;
    $viewData['roles']                  = $roles;
    $viewData['schemes']                = $this->permissionModel->getSchemes();
    $viewData['scheme']                 = $scheme;

    $this->render('permissions', $viewData);
  }

  //---------------------------------------------------------------------------
  /**
   * Reads the permission matrix from the posted checkboxes.
   *
   * @param string[]                         $perms Permission keys
   * @param array<int, array<string, mixed>> $roles Role records
   *
   * @return array<string, array<int, bool>> Permission matrix
   */
  private function matrixFromPost(array $perms, array $roles): array {
    $matrix = [];
    foreach ($perms as $permission) {
      foreach ($roles as $role) {
        $roleId                       = (int) $role['id'];
        $field                        = 'chk_' . $permission . '_' . $roleId;
        $matrix[$permission][$roleId] = isset($_POST[$field]) && $_POST[$field];
      }
    }
    return $matrix;
  }

  //---------------------------------------------------------------------------
  /**
   * Reads the permission matrix of a scheme from the database.
   *
   * @param string   $scheme  Scheme name
   * @param string[] $perms   Permission keys
   * @param int[]    $roleIds Role ids
   *
   * @return array<string, array<int, bool>> Permission matrix
   */
  private function matrixFromDatabase(string $scheme, array $perms, array $roleIds): array {
    $matrix = [];
    foreach ($perms as $permission) {
      foreach ($roleIds as $roleId) {
        $matrix[$permission][(int) $roleId] = $this->permissionModel->isAllowed($scheme, $permission, $roleId);
      }
    }
    return $matrix;
  }

  //---------------------------------------------------------------------------
  /**
   * Administrator (role 1) always has every permission.
   *
   * @param array<string, array<int, bool>> $matrix  Permission matrix
   * @param string[]                        $perms   Permission keys
   * @param int[]                           $roleIds Role ids
   *
   * @return array<string, array<int, bool>> Permission matrix
   */
  private function forceAdministrator(array $matrix, array $perms, array $roleIds): array {
    if (!in_array(1, $roleIds, true)) {
      return $matrix;
    }
    foreach ($perms as $permission) {
      $matrix[$permission][1] = true;
    }
    return $matrix;
  }

  //---------------------------------------------------------------------------
  /**
   * Flattens a permission matrix into rows for setPermissionsBatch().
   *
   * @param string                          $scheme Scheme name
   * @param array<string, array<int, bool>> $matrix Permission matrix
   *
   * @return array<int, array{scheme: string, permission: string, role: int, allowed: int}> Batch rows
   */
  private function matrixToBatch(string $scheme, array $matrix): array {
    $batch = [];
    foreach ($matrix as $permission => $roles) {
      foreach ($roles as $roleId => $allowed) {
        $batch[] = [
          'scheme'     => $scheme,
          'permission' => $permission,
          'role'       => (int) $roleId,
          'allowed'    => $allowed ? 1 : 0,
        ];
      }
    }
    return $batch;
  }

  //---------------------------------------------------------------------------
  /**
   * Compares two permission matrices.
   *
   * @param array<string, array<int, bool>> $before  Matrix before the change
   * @param array<string, array<int, bool>> $after   Matrix after the change
   * @param string[]                        $perms   Permission keys
   * @param int[]                           $roleIds Role ids
   *
   * @return array<int, array{permission: string, role: int, before: bool, after: bool}> Changed cells
   */
  private function matrixChanges(array $before, array $after, array $perms, array $roleIds): array {
    $changes = [];
    foreach ($perms as $permission) {
      foreach ($roleIds as $roleId) {
        $roleId = (int) $roleId;
        $was    = !empty($before[$permission][$roleId]);
        $is     = !empty($after[$permission][$roleId]);
        if ($was !== $is) {
          $changes[] = ['permission' => $permission, 'role' => $roleId, 'before' => $was, 'after' => $is];
        }
      }
    }
    return $changes;
  }

  //---------------------------------------------------------------------------
  /**
   * Formats changed cells for the permission log.
   *
   * @param array<int, array{permission: string, role: int, before: bool, after: bool}> $changes   Changed cells
   * @param array<int, string>                                                           $roleNames Role names by id
   *
   * @return string Comma-separated change list
   */
  private function describeMatrixChanges(array $changes, array $roleNames): string {
    $parts = [];
    foreach ($changes as $change) {
      $role    = $roleNames[$change['role']] ?? (string) $change['role'];
      $parts[] = $change['permission'] . '/' . $role . ':' . ($change['before'] ? '1' : '0') . '->' . ($change['after'] ? '1' : '0');
    }
    return implode(', ', $parts);
  }

  //---------------------------------------------------------------------------
  /**
   * Inserts rows a scheme is missing, using the Default scheme values and
   * Administrator = allowed for role 1.
   *
   * @param string   $scheme  Scheme name
   * @param string[] $perms   Permission keys
   * @param int[]    $roleIds Role ids
   *
   * @return bool True when at least one row was inserted
   */
  private function repairMissingRows(string $scheme, array $perms, array $roleIds): bool {
    $missing = $this->permissionModel->getMissingPermissions($scheme, $perms, $roleIds);
    if ($missing === []) {
      return false;
    }

    $batch = [];
    foreach ($missing as $row) {
      $allowed = ((int) $row['role'] === 1)
        ? 1
        : (int) $this->permissionModel->isAllowed("Default", $row['permission'], $row['role']);
      $batch[] = [
        'scheme'     => $scheme,
        'permission' => $row['permission'],
        'role'       => $row['role'],
        'allowed'    => $allowed,
      ];
    }
    $this->permissionModel->setPermissionsBatch($batch);
    return true;
  }
}
