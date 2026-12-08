<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Permission Rules
 *
 * Applies the depends/implies metadata from config/config.permissions.php to a
 * permission matrix (permission => role id => allowed). The rules make
 * contradictory combinations impossible to save and let an existing scheme be
 * repaired when one of its permissions lost a prerequisite.
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.3.0
 */
final class PermissionRules
{
  /** @var array<string, array{depends?: string[], implies?: string[]}> */
  private array $rules;

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param array<string, array{depends?: string[], implies?: string[]}> $rules Permission rules keyed by permission
   */
  public function __construct(array $rules) {
    $this->rules = $rules;
  }

  //---------------------------------------------------------------------------
  /**
   * Applies posted checkbox values to a stored matrix, preserving cells that
   * did not exist before the save. Missing cells have just been seeded from
   * Default: an unchecked box must not overwrite that seed, while checking a
   * missing permission is still honoured.
   *
   * @param array<string, array<int|string, bool>> $stored  Matrix read from the database
   * @param array<string, array<int|string, bool>> $posted  Matrix read from POST
   * @param array<string, array<int|string, bool>> $missing Missing cells keyed by lower-case permission and role id
   *
   * @return array<string, array<int, bool>> Merged matrix
   */
  public function mergePosted(array $stored, array $posted, array $missing): array {
    $merged = [];
    foreach ($stored as $permission => $roles) {
      foreach ($roles as $roleId => $value) {
        $roleId = (int) $roleId;
        $merged[$permission][$roleId] = !empty($missing[strtolower($permission)][$roleId])
          ? (!empty($value) || !empty($posted[$permission][$roleId]))
          : !empty($posted[$permission][$roleId]);
      }
    }

    // Keep posted permissions the stored matrix did not contain at all.
    foreach ($posted as $permission => $roles) {
      if (isset($merged[$permission])) {
        continue;
      }
      foreach ($roles as $roleId => $value) {
        $merged[$permission][(int) $roleId] = !empty($value);
      }
    }
    return $merged;
  }

  //---------------------------------------------------------------------------
  /**
   * Permission keys this permission requires.
   *
   * @param string $permission Permission key
   *
   * @return string[] Required permission keys
   */
  public function depends(string $permission): array {
    return $this->rules[$permission]['depends'] ?? [];
  }

  //---------------------------------------------------------------------------
  /**
   * Normalizes a matrix so every allowed permission also allows what it
   * implies. Prerequisites are deliberately not granted here: an orphaned
   * dependent is reported by conflicts() and only removed by resolve(), so a
   * routine save never expands access on its own.
   *
   * @param array<string, array<int|string, bool>> $matrix  Permission matrix
   * @param int[]                                  $roleIds Role ids to normalize
   *
   * @return array<string, array<int, bool>> Normalized matrix
   */
  public function normalize(array $matrix, array $roleIds): array {
    $normalized = $this->cast($matrix, $roleIds);
    do {
      $changed = false;
      foreach ($this->rules as $permission => $rule) {
        foreach ($roleIds as $roleId) {
          $roleId = (int) $roleId;
          if (empty($normalized[$permission][$roleId])) {
            continue;
          }
          foreach ($rule['implies'] ?? [] as $implied) {
            if (empty($normalized[$implied][$roleId])) {
              $normalized[$implied][$roleId] = true;
              $changed                        = true;
            }
          }
        }
      }
    } while ($changed);
    return $normalized;
  }

  //---------------------------------------------------------------------------
  /**
   * Finds allowed permissions whose prerequisites or implied permissions are
   * not allowed.
   *
   * @param array<string, array<int|string, bool>> $matrix  Permission matrix
   * @param int[]                                  $roleIds Role ids to check
   *
   * @return array<string, array<int, string[]>> Permission => role id => missing permission keys
   */
  public function conflicts(array $matrix, array $roleIds): array {
    $conflicts = [];
    foreach ($this->rules as $permission => $rule) {
      foreach ($roleIds as $roleId) {
        $roleId = (int) $roleId;
        if (empty($matrix[$permission][$roleId])) {
          continue;
        }
        $missing = [];
        foreach (array_merge($rule['depends'] ?? [], $rule['implies'] ?? []) as $required) {
          if (empty($matrix[$required][$roleId])) {
            $missing[] = $required;
          }
        }
        if ($missing !== []) {
          $conflicts[$permission][$roleId] = array_values(array_unique($missing));
        }
      }
    }
    return $conflicts;
  }

  //---------------------------------------------------------------------------
  /**
   * Repairs a matrix: allowed permissions that miss a prerequisite are turned
   * off, then implied permissions are turned on.
   *
   * @param array<string, array<int|string, bool>> $matrix  Permission matrix
   * @param int[]                                  $roleIds Role ids to repair
   *
   * @return array<string, array<int, bool>> Repaired matrix
   */
  public function resolve(array $matrix, array $roleIds): array {
    $resolved = $this->cast($matrix, $roleIds);
    do {
      $changed = false;
      foreach ($this->rules as $permission => $rule) {
        foreach ($roleIds as $roleId) {
          $roleId = (int) $roleId;
          if (empty($resolved[$permission][$roleId])) {
            continue;
          }
          foreach ($rule['depends'] ?? [] as $required) {
            if (empty($resolved[$required][$roleId])) {
              $resolved[$permission][$roleId] = false;
              $changed                        = true;
              continue 2;
            }
          }
        }
      }
    } while ($changed);
    return $this->normalize($resolved, $roleIds);
  }

  //---------------------------------------------------------------------------
  /**
   * Casts the matrix to bool values for the requested roles, keeping any
   * permissions that have no rules.
   *
   * @param array<string, array<int|string, bool>> $matrix  Permission matrix
   * @param int[]                                  $roleIds Role ids to keep
   *
   * @return array<string, array<int, bool>> Cast matrix
   */
  private function cast(array $matrix, array $roleIds): array {
    $cast = [];
    foreach ($matrix as $permission => $roles) {
      foreach ($roleIds as $roleId) {
        $roleId = (int) $roleId;
        $cast[$permission][$roleId] = !empty($roles[$roleId]);
      }
    }
    return $cast;
  }
}
