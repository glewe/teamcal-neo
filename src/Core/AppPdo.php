<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

/**
 * The application's database connection.
 *
 * A PDO with two additions:
 *
 *   - $cache, a RequestCache that models use for repeated lookups. Every
 *     write statement (anything that is not SELECT/SHOW/SET/DESCRIBE/EXPLAIN)
 *     clears it, whether it runs through prepare()/execute(), query() or exec().
 *   - optional profiling: with the Profiler enabled, every statement is
 *     timed and reported to it.
 *
 * Code that receives a plain PDO (tests, tools) keeps working unchanged;
 * models only use the cache when the connection is an AppPdo.
 *
 * @package TeamCal Neo
 * @since   6.1.0
 */
class AppPdo extends PDO
{
  public readonly RequestCache $cache;

  /**
   * @param array<int, mixed>|null $options
   */
  public function __construct(string $dsn, ?string $username = null, ?string $password = null, ?array $options = null) {
    parent::__construct($dsn, $username, $password, $options);
    $this->cache = new RequestCache();
    $this->setAttribute(PDO::ATTR_STATEMENT_CLASS, [AppStatement::class, [$this]]);
  }

  //---------------------------------------------------------------------------
  public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
    $this->noteStatement($query);
    $t      = hrtime(true);
    $result = $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$fetchModeArgs);
    $this->noteExecuted($query, $t);
    return $result;
  }

  //---------------------------------------------------------------------------
  public function exec(string $statement): int|false {
    $this->noteStatement($statement);
    $t      = hrtime(true);
    $result = parent::exec($statement);
    $this->noteExecuted($statement, $t);
    return $result;
  }

  //---------------------------------------------------------------------------
  /**
   * Called before a statement runs: clears the request cache for writes.
   */
  public function noteStatement(string $sql): void {
    if (self::isWrite($sql)) {
      $this->cache->clear();
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Called after a statement ran: reports it to the profiler.
   *
   * @param int $start hrtime(true) taken before the statement
   */
  public function noteExecuted(string $sql, int $start): void {
    if (Profiler::enabled()) {
      Profiler::record($sql, (hrtime(true) - $start) / 1e6);
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Whether a statement can change data. Anything that is not clearly a read counts as a write.
   */
  public static function isWrite(string $sql): bool {
    return !preg_match('/^\s*(?:\(\s*)?(?:SELECT|SHOW|SET|DESCRIBE|DESC|EXPLAIN)\b/i', $sql);
  }
}
