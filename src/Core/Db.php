<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Small typed helpers around PDO.
 *
 * PDO::query() returns false on failure unless the connection throws
 * exceptions, which every connection of the application does
 * (PDO::ERRMODE_EXCEPTION). These helpers make that explicit for code and
 * static analysis: they return a statement or throw.
 *
 * @package TeamCal Neo
 * @since   6.1.0
 */
final class Db
{
  //---------------------------------------------------------------------------
  /**
   * Runs a query without parameters and returns its statement.
   *
   * @throws RuntimeException When the query fails on a connection that does not throw itself
   */
  public static function query(PDO $db, string $sql): PDOStatement {
    $statement = $db->query($sql);
    if ($statement === false) {
      throw new RuntimeException('Query failed: ' . $sql);
    }
    return $statement;
  }
}
