<?php
declare(strict_types=1);

namespace App\Core;

use PDOStatement;

/**
 * Statement class of AppPdo: lets the connection clear its request cache
 * before a write and time the statement for the profiler.
 *
 * @package TeamCal Neo
 * @since   6.1.0
 */
class AppStatement extends PDOStatement
{
  /** PDO requires a non-public constructor for statement classes. */
  protected function __construct(private readonly AppPdo $connection) {
  }

  /**
   * @param array<int|string, mixed>|null $params
   */
  public function execute(?array $params = null): bool {
    $this->connection->noteStatement($this->queryString);
    $t      = hrtime(true);
    $result = parent::execute($params);
    $this->connection->noteExecuted($this->queryString, $t);
    return $result;
  }
}
