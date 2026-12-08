<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * PermissionModel
 *
 * This class provides methods and properties for permissions.
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 3.0.0
 */
class PermissionModel
{
  private PDO    $db;
  private string $table = '';

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param PDO|null             $db   Database object
   * @param array<string, string>|null $conf Configuration array
   */
  public function __construct(?PDO $db = null, ?array $conf = null) {
    if ($db && $conf) {
      $this->db    = $db;
      $this->table = $conf['db_table_permissions'];
    }
    else {
      global $CONF, $dbModel;
      $this->db    = $dbModel->db;
      $this->table = $CONF['db_table_permissions'];
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Delete all records (except default).
   *
   * @return bool Query result
   */
  public function deleteAll(): bool {
    $query = $this->db->prepare("DELETE FROM {$this->table} WHERE scheme <> 'Default'");
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Delete a role from all permission schemes.
   *
   * @param int $role Role ID
   *
   * @return bool Query result
   */
  public function deleteRole(string|int $role): bool {
    $roleId = (int) $role;
    $query  = $this->db->prepare("DELETE FROM {$this->table} WHERE role_id = :role");
    $query->bindParam('role', $roleId, \PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Delete a permission scheme.
   *
   * @param string $scheme Name of the permission scheme
   *
   * @return bool Query result
   */
  public function deleteScheme(string $scheme): bool {
    $query = $this->db->prepare("DELETE FROM {$this->table} WHERE scheme = :scheme");
    $query->bindParam('scheme', $scheme, \PDO::PARAM_STR);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Set multiple permissions in a single batch operation.
   *
   * @param array<int, array<string, mixed>> $batchData Array of permission records to set
   *
   * @return bool Query result
   */
  public function setPermissionsBatch(array $batchData): bool {
    if (empty($batchData)) {
      return false;
    }

    $placeholders = [];
    $values       = [];

    foreach ($batchData as $record) {
      $placeholders[] = '(?, ?, ?, ?)';
      $values[]       = $record['scheme'];
      $values[]       = $record['permission'];
      $values[]       = (int) $record['role'];
      $values[]       = $record['allowed'];
    }

    $sql = "INSERT INTO {$this->table}
             (scheme, permission, role_id, allowed)
             VALUES " . implode(', ', $placeholders) . "
             ON DUPLICATE KEY UPDATE allowed = VALUES(allowed)";

    $query = $this->db->prepare($sql);
    return $query->execute($values);
  }

  //---------------------------------------------------------------------------
  /**
   * Retrieves all permissions for a given scheme.
   *
   * Permission names are returned in lower case so the preloaded list compares
   * the same way as the case-insensitive matrix used by isAllowed().
   *
   * @param string $scheme The name of the permission scheme.
   *
   * @return array<int, array<string, string>> An array of permissions associated with the given scheme.
   */
  public function getPermissions(string $scheme): array {
    $records = [];
    $query   = $this->db->prepare("SELECT permission, role_id AS role FROM {$this->table} WHERE scheme = :scheme AND allowed = :allowed");
    $one     = 1;
    $query->bindParam('scheme', $scheme, \PDO::PARAM_STR);
    $query->bindParam('allowed', $one, \PDO::PARAM_INT);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = [
          'permission' => strtolower((string) $row['permission']),
          'role'       => $row['role'],
        ];
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Find the permission/role rows a scheme does not have yet.
   *
   * Used to repair a scheme that was created before a permission was added.
   * Permission names are compared in lower case, like getPermissions() and
   * the cached isAllowed() matrix.
   *
   * @param string   $scheme      Name of the permission scheme
   * @param string[] $permissions Permission keys that must exist
   * @param int[]    $roleIds     Role ids that must exist for each permission
   *
   * @return array<int, array{permission: string, role: int}> Missing rows
   */
  public function getMissingPermissions(string $scheme, array $permissions, array $roleIds): array {
    $existing = [];
    $query    = $this->db->prepare("SELECT permission, role_id FROM {$this->table} WHERE scheme = :scheme");
    $query->bindParam('scheme', $scheme, \PDO::PARAM_STR);
    $result = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $existing[strtolower((string) $row['permission'])][(int) $row['role_id']] = true;
      }
    }

    $missing = [];
    foreach ($permissions as $permission) {
      $permission = strtolower($permission);
      foreach ($roleIds as $roleId) {
        $roleId = (int) $roleId;
        if (!isset($existing[$permission][$roleId])) {
          $missing[] = ['permission' => $permission, 'role' => $roleId];
        }
      }
    }
    return $missing;
  }

  //---------------------------------------------------------------------------
  /**
   * Read all unique scheme names.
   *
   * @return string[] Array of scheme names
   */
  public function getSchemes(): array {
    $records = [];
    $query   = $this->db->prepare("SELECT DISTINCT scheme FROM {$this->table}");
    $result  = $query->execute();
    if ($result) {
      while ($row = $query->fetch()) {
        $records[] = $row['scheme'];
      }
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given role has a given permission.
   *
   * @param string $scheme Name of the permission scheme
   * @param string $permission Name of the permission
   * @param string $role Role of the permission
   *
   * @return bool True or False
   */
  public function isAllowed(string $scheme, string $permission, string|int $role): bool {
    return $this->schemeMatrix($scheme)[strtolower($permission)][(int) $role] ?? false;
  }

  //---------------------------------------------------------------------------
  /**
   * All permissions of a scheme as [permission (lower case) => [role id => allowed]],
   * read with one query and kept in the request cache on the application connection.
   * Names are compared in lower case, like the case-insensitive database collation.
   *
   * @param string $scheme Name of the permission scheme
   *
   * @return array<string, array<int, bool>>
   */
  private function schemeMatrix(string $scheme): array {
    $load = function () use ($scheme): array {
      $query = $this->db->prepare("SELECT permission, role_id, allowed FROM {$this->table} WHERE scheme = :scheme");
      $query->bindParam('scheme', $scheme, \PDO::PARAM_STR);
      $query->execute();
      $matrix = [];
      while ($row = $query->fetch()) {
        $matrix[strtolower((string) $row['permission'])][(int) $row['role_id']] = (bool) $row['allowed'];
      }
      return $matrix;
    };
    if (!$this->db instanceof \App\Core\AppPdo) {
      return $load();
    }
    return $this->db->cache->remember('perm:' . $this->table . ':' . strtolower($scheme), $load);
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a scheme exists.
   *
   * @param string $scheme Scheme name to look for
   *
   * @return bool True or false
   */
  public function schemeExists(string $scheme): bool {
    $query = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE scheme = :scheme");
    $query->bindParam('scheme', $scheme, \PDO::PARAM_STR);
    $result = $query->execute();
    return $result && $query->fetchColumn() > 0;
  }

  //---------------------------------------------------------------------------
  /**
   * Update/create a permission.
   *
   * @param string $scheme Name of the permission scheme
   * @param string $permission Name of the permission
   * @param string $role Role of the permission
   * @param bool $allowed True or False
   *
   * @return bool Query result
   */
  public function setPermission(string $scheme, string $permission, string|int $role, bool $allowed): bool {
    $roleId = (int) $role;
    $query  = $this->db->prepare("SELECT 1 FROM {$this->table} WHERE scheme = :scheme AND permission = :permission AND role_id = :role");
    $query->bindParam('scheme', $scheme, \PDO::PARAM_STR);
    $query->bindParam('permission', $permission, \PDO::PARAM_STR);
    $query->bindParam('role', $roleId, \PDO::PARAM_INT);
    $result = $query->execute();

    if ($result) {
      if (!$query->fetch()) {
        $query2 = $this->db->prepare("INSERT INTO {$this->table} (scheme, permission, role_id, allowed) VALUES (:scheme, :permission, :role, :allowed)");
      }
      else {
        $query2 = $this->db->prepare("UPDATE {$this->table} SET allowed = :allowed WHERE scheme = :scheme AND permission = :permission AND role_id = :role");
      }
      $query2->bindParam('scheme', $scheme, \PDO::PARAM_STR);
      $query2->bindParam('permission', $permission, \PDO::PARAM_STR);
      $query2->bindParam('role', $roleId, \PDO::PARAM_INT);
      $allowedInt = $allowed ? 1 : 0;
      $query2->bindParam('allowed', $allowedInt, \PDO::PARAM_INT);
      return $query2->execute();
    }
    return false;
  }
}
