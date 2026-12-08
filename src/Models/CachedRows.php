<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\AppPdo;

/**
 * Request-cached rows of a small reference table (absence types, holiday
 * types, roles, groups, regions), for models with $db and $table properties.
 *
 * The attribute getters of these models (getColor($id), getName($id), ...)
 * used to run one query per call, and the calendar calls them for every user
 * and day. With this trait the whole table is read once per request and kept
 * in the connection's RequestCache, which any write clears. On a plain PDO
 * (tests, tools) the row is read with one query per call, as before.
 *
 * @package TeamCal Neo
 * @since   6.1.0
 */
trait CachedRows
{
  //---------------------------------------------------------------------------
  /**
   * The row with the given id, or null if there is none.
   *
   * The id is compared as an integer, like MySQL compares a string with the
   * integer id column ('3' and 3 find the same row, 'abc' finds none).
   *
   * @param string|int $id Row id
   *
   * @return array<string, mixed>|null
   */
  protected function cachedRow(string|int $id): ?array {
    if (!$this->db instanceof AppPdo) {
      $query = $this->db->prepare('SELECT * FROM ' . $this->table . ' WHERE id = :id');
      $query->bindValue(':id', $id);
      $query->execute();
      $row = $query->fetch(\PDO::FETCH_ASSOC);
      return is_array($row) ? $row : null;
    }
    return $this->cachedRows()[(int) $id] ?? null;
  }

  //---------------------------------------------------------------------------
  /**
   * Seeds the request cache from rows that were read for another purpose, so
   * cachedRow()/cachedRows() do not read the same table again.
   *
   * @param array<int, array<string, mixed>> $rows Rows with an id column
   */
  public function primeRows(array $rows): void {
    if (!$this->db instanceof AppPdo) {
      return;
    }
    $byId = [];
    foreach ($rows as $row) {
      $byId[(int) $row['id']] = $row;
    }
    $this->db->cache->set('rows:' . $this->table, $byId);
  }

  //---------------------------------------------------------------------------
  /**
   * All rows of the table keyed by id (application connection only).
   *
   * @return array<int, array<string, mixed>>
   */
  protected function cachedRows(): array {
    /** @var AppPdo $db */
    $db = $this->db;
    return $db->cache->remember('rows:' . $this->table, function () use ($db): array {
      $rows = [];
      foreach (\App\Core\Db::query($db, 'SELECT * FROM ' . $this->table)->fetchAll(\PDO::FETCH_ASSOC) as $row) {
        $rows[(int) $row['id']] = $row;
      }
      return $rows;
    });
  }
}
