<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Request profiler (development only).
 *
 * Enabled with APP_PROFILE=1 in .env. When enabled, the database connection
 * (AppPdo) reports every executed statement here. At the end
 * of the request the profiler adds:
 *
 *   - a response header  X-TCN-Profile: q=<queries>;db=<ms>;t=<ms>;mem=<MB>
 *   - for HTML responses, a trailing comment  <!-- TCN-PROFILE {json} -->
 *     with the statements grouped by their normalised SQL (numbers and
 *     strings replaced by ?), so N+1 patterns show up as a high count.
 *
 * tools/profile.php reads both. With APP_PROFILE unset the profiler does
 * nothing.
 *
 * @package TeamCal Neo
 * @since   6.1.0
 */
final class Profiler
{
  private static bool  $enabled = false;
  private static float $start   = 0.0;
  private static float $dbTime  = 0.0;
  private static float $renderTime = 0.0;
  private static int   $count   = 0;

  /** @var array<string, array{n: int, ms: float, sql: string}> Statements grouped by normalised SQL */
  private static array $groups = [];

  //---------------------------------------------------------------------------
  /**
   * Turn the profiler on for this request.
   *
   * @param float $start Request start time (microtime(true))
   */
  public static function enable(float $start): void {
    if (self::$enabled) {
      return;
    }
    self::$enabled = true;
    self::$start   = $start;
    if (PHP_SAPI !== 'cli') {
      ob_start();
      register_shutdown_function([self::class, 'emit']);
    }
  }

  //---------------------------------------------------------------------------
  public static function enabled(): bool {
    return self::$enabled;
  }

  //---------------------------------------------------------------------------
  /**
   * Record one executed statement.
   *
   * @param string $sql SQL text as prepared
   * @param float  $ms  Execution time in milliseconds
   */
  public static function record(string $sql, float $ms): void {
    self::$count++;
    self::$dbTime += $ms;
    $key = self::normalise($sql);
    if (!isset(self::$groups[$key])) {
      self::$groups[$key] = ['n' => 0, 'ms' => 0.0, 'sql' => $key];
    }
    self::$groups[$key]['n']++;
    self::$groups[$key]['ms'] += $ms;
  }

  //---------------------------------------------------------------------------
  /**
   * Record the time of one template render (TemplateEngine::render()).
   *
   * @param float $ms Render time in milliseconds (includes queries run from the template)
   */
  public static function recordRender(float $ms): void {
    self::$renderTime += $ms;
  }

  //---------------------------------------------------------------------------
  /**
   * Summary of the request so far.
   *
   * @param int $top Number of statement groups to include, ordered by count
   *
   * @return array{queries: int, distinct: int, db_ms: float, render_ms: float, total_ms: float, mem_mb: float, top: list<array{n: int, ms: float, sql: string}>}
   */
  public static function summary(int $top = 20): array {
    $groups = array_values(self::$groups);
    usort($groups, fn(array $a, array $b) => [$b['n'], $b['ms']] <=> [$a['n'], $a['ms']]);
    $groups = array_map(fn(array $g) => ['n' => $g['n'], 'ms' => round($g['ms'], 2), 'sql' => $g['sql']], array_slice($groups, 0, $top));
    return [
      'queries'   => self::$count,
      'distinct'  => count(self::$groups),
      'db_ms'     => round(self::$dbTime, 2),
      'render_ms' => round(self::$renderTime, 2),
      'total_ms' => round((microtime(true) - self::$start) * 1000, 2),
      'mem_mb'   => round(memory_get_peak_usage() / 1048576, 2),
      'top'      => $groups,
    ];
  }

  //---------------------------------------------------------------------------
  /**
   * Shutdown handler: add the header and, for HTML, the trailing comment.
   */
  public static function emit(): void {
    $s = self::summary();
    if (!headers_sent()) {
      header(sprintf('X-TCN-Profile: q=%d;db=%.1f;tpl=%.1f;t=%.1f;mem=%.1f', $s['queries'], $s['db_ms'], $s['render_ms'], $s['total_ms'], $s['mem_mb']));
    }
    $isHtml = true;
    foreach (headers_list() as $h) {
      if (stripos($h, 'Content-Type:') === 0 && stripos($h, 'text/html') === false) {
        $isHtml = false;
      }
    }
    if ($isHtml) {
      echo "\n<!-- TCN-PROFILE " . str_replace('--', '- -', (string) json_encode($s, JSON_UNESCAPED_SLASHES)) . " -->\n";
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Replace literals so statements that differ only in their values group together.
   */
  public static function normalise(string $sql): string {
    $sql = (string) preg_replace("/'(?:[^'\\\\]|\\\\.)*'/s", '?', $sql);
    $sql = (string) preg_replace('/\b\d+(?:\.\d+)?\b/', '?', $sql);
    $sql = (string) preg_replace('/\(\s*\?(?:\s*,\s*\?)+\s*\)/', '(?+)', $sql);
    return trim((string) preg_replace('/\s+/', ' ', $sql));
  }
}
