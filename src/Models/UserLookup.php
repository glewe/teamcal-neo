<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\AppPdo;
use PDO;

/**
 * Shared, request-cached access to user rows by username.
 *
 * Many models resolve a username to an id or read a single column (role,
 * hidden flag, e-mail) of the users table. Each lookup used to be its own
 * query, and since models are created many times per request, the same user
 * was read dozens to hundreds of times per page. This class reads a user row
 * once per request and keeps it in the connection's RequestCache (cleared by
 * any write). On a plain PDO (tests, tools) it simply queries every time.
 *
 * @package TeamCal Neo
 * @since   6.1.0
 */
final class UserLookup
{
  //---------------------------------------------------------------------------
  /**
   * The full row of a user, or null if there is none.
   *
   * @param PDO    $db       Connection
   * @param string $table    Users table (live or archive)
   * @param string $username Username
   *
   * @return array<string, mixed>|null
   */
  public static function row(PDO $db, string $table, string $username): ?array {
    $load = static function () use ($db, $table, $username): ?array {
      $query = $db->prepare('SELECT * FROM ' . $table . ' WHERE username = :username');
      $query->execute([':username' => $username]);
      $row = $query->fetch(PDO::FETCH_ASSOC);
      return is_array($row) ? $row : null;
    };
    if (!$db instanceof AppPdo) {
      return $load();
    }
    return $db->cache->remember(self::key($table, $username), $load);
  }

  //---------------------------------------------------------------------------
  /**
   * The id of a user, or null if there is none.
   */
  public static function id(PDO $db, string $table, string $username): ?int {
    $row = self::row($db, $table, $username);
    return $row === null ? null : (int) $row['id'];
  }

  //---------------------------------------------------------------------------
  /**
   * The username of a user id, or null if there is none.
   */
  public static function usernameById(PDO $db, string $table, int $id): ?string {
    $load = static function () use ($db, $table, $id): ?string {
      $query = $db->prepare('SELECT username FROM ' . $table . ' WHERE id = :id');
      $query->bindValue(':id', $id, PDO::PARAM_INT);
      $query->execute();
      $username = $query->fetchColumn();
      return $username === false ? null : (string) $username;
    };
    if (!$db instanceof AppPdo) {
      return $load();
    }
    return $db->cache->remember('username:' . $table . ':' . $id, $load);
  }

  //---------------------------------------------------------------------------
  /**
   * Puts full user rows (SELECT *) into the request cache, so later lookups of
   * these users need no query. Does nothing on a plain PDO.
   *
   * @param PDO                              $db
   * @param string                           $table
   * @param iterable<array<string, mixed>>   $rows
   */
  public static function prime(PDO $db, string $table, iterable $rows): void {
    if (!$db instanceof AppPdo) {
      return;
    }
    foreach ($rows as $row) {
      if (isset($row['username'], $row['id'], $row['role_id'], $row['hidden'])) {
        $db->cache->set(self::key($table, (string) $row['username']), $row);
        $db->cache->set('username:' . $table . ':' . (int) $row['id'], (string) $row['username']);
      }
    }
  }

  //---------------------------------------------------------------------------
  private static function key(string $table, string $username): string {
    return 'user:' . $table . ':' . $username;
  }
}
