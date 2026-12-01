<?php
declare(strict_types=1);

namespace App\Core;

/**
 * In-memory cache for one request, attached to the database connection (AppPdo).
 *
 * Models put reference data here (users by name, options, roles, absence
 * types, holidays, permissions, ...) instead of querying the same rows again
 * for every lookup. Every write statement on the connection clears the whole
 * cache, so a value is never older than the last INSERT/UPDATE/DELETE of the
 * request. That is coarse, but safe: writes are rare in page requests, and
 * after one the data is simply loaded again.
 *
 * @package TeamCal Neo
 * @since   6.1.0
 */
final class RequestCache
{
  /** @var array<string, mixed> */
  private array $items = [];

  private int $hits   = 0;
  private int $misses = 0;

  //---------------------------------------------------------------------------
  /**
   * Returns the cached value for $key, or computes, stores and returns it.
   *
   * @template T
   * @param string     $key
   * @param callable():T $load
   *
   * @return T
   */
  public function remember(string $key, callable $load): mixed {
    if (array_key_exists($key, $this->items)) {
      $this->hits++;
      return $this->items[$key];
    }
    $this->misses++;
    return $this->items[$key] = $load();
  }

  //---------------------------------------------------------------------------
  public function has(string $key): bool {
    return array_key_exists($key, $this->items);
  }

  //---------------------------------------------------------------------------
  /**
   * The cached value for $key, or $default when there is none.
   */
  public function get(string $key, mixed $default = null): mixed {
    if (array_key_exists($key, $this->items)) {
      $this->hits++;
      return $this->items[$key];
    }
    return $default;
  }

  //---------------------------------------------------------------------------
  public function set(string $key, mixed $value): void {
    $this->items[$key] = $value;
  }

  //---------------------------------------------------------------------------
  public function clear(): void {
    $this->items = [];
  }

  //---------------------------------------------------------------------------
  /**
   * @return array{items: int, hits: int, misses: int}
   */
  public function stats(): array {
    return ['items' => count($this->items), 'hits' => $this->hits, 'misses' => $this->misses];
  }
}
