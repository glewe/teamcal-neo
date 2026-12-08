<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * AbsenceDayModel
 *
 * Replaces TemplateModel. Manages tcneo_absence_days: one row per assigned
 * (user, day) instead of one row per (user, month) with 31 abs1..abs31
 * columns. A day with no row simply has no absence assigned - there is no
 * "empty template" to pre-create, unlike the old per-month row.
 *
 * The public API takes usernames (matching every caller's existing data),
 * resolving internally to the tcneo_users.id foreign key the table actually
 * stores; resolved ids are cached per request to avoid repeat lookups in
 * day-by-day loops.
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.0.0
 */
class AbsenceDayModel
{
  private PDO    $db;
  private string $table         = '';
  private string $archiveTable  = '';
  private string $usersTable    = '';
  private string $absencesTable = '';

  /** @var array<string, int|null> */
  private array $userIdCache = [];

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param PDO|null                    $db   Database object
   * @param array<string, string>|null  $conf Configuration array
   */
  public function __construct(?PDO $db = null, ?array $conf = null) {
    if ($db !== null && $conf !== null) {
      $this->db            = $db;
      $this->table         = $conf['db_table_absence_days'];
      $this->archiveTable  = $conf['db_table_archive_absence_days'];
      $this->usersTable    = $conf['db_table_users'];
      $this->absencesTable = $conf['db_table_absences'];
    }
    else {
      global $CONF, $dbModel;
      $this->db            = $dbModel->db;
      $this->table         = $CONF['db_table_absence_days'];
      $this->archiveTable  = $CONF['db_table_archive_absence_days'];
      $this->usersTable    = $CONF['db_table_users'];
      $this->absencesTable = $CONF['db_table_absences'];
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Resolves a username to its tcneo_users.id, caching the result. Returns
   * null for an empty username, the '%' all-users wildcard, or an unknown
   * username - callers treat null as "no matching row(s) possible."
   *
   * @param string $username Username to resolve
   *
   * @return int|null Resolved id, or null
   */
  private function resolveUserId(string $username): ?int {
    if ($username === '' || $username === '%') {
      return null;
    }
    if (array_key_exists($username, $this->userIdCache)) {
      return $this->userIdCache[$username];
    }
    $id = UserLookup::id($this->db, $this->usersTable, $username);
    if ($id === null) {
      return null; // do not cache misses - the user may be created later in this request
    }
    return $this->userIdCache[$username] = (int) $id;
  }

  //---------------------------------------------------------------------------
  /**
   * Builds a Y-m-d date string from separate year/month/day parts.
   *
   * @param string     $year  Year (YYYY)
   * @param string|int $month Month (M or MM)
   * @param string|int $day   Day (D or DD)
   *
   * @return string
   */
  private static function toDate(string $year, string|int $month, string|int $day): string {
    return $year . '-' . sprintf('%02d', (int) $month) . '-' . sprintf('%02d', (int) $day);
  }

  //---------------------------------------------------------------------------
  /**
   * Converts a YYYYMMDD (or already-dashed) date string to Y-m-d.
   *
   * @param string $ymd Date as YYYYMMDD or YYYY-MM-DD
   *
   * @return string
   */
  private static function ymdToDate(string $ymd): string {
    $digits = str_replace('-', '', $ymd);
    return substr($digits, 0, 4) . '-' . substr($digits, 4, 2) . '-' . substr($digits, 6, 2);
  }

  //---------------------------------------------------------------------------
  /**
   * Gets the absence ID assigned to a given user on a given day.
   *
   * @param string     $username Username to find
   * @param string     $year     Year (YYYY)
   * @param string|int $month    Month
   * @param string|int $day      Day of month
   *
   * @return int Absence ID, or 0 if none assigned
   */
  public function getAbsence(string $username, string $year, string|int $month, string|int $day): int {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return 0;
    }
    $query = $this->db->prepare('SELECT absence_id FROM ' . $this->table . ' WHERE user_id = :user_id AND day = :day');
    $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $date = self::toDate($year, $month, $day);
    $query->bindParam(':day', $date);
    $query->execute();
    $result = $query->fetchColumn();
    return $result !== false ? (int) $result : 0;
  }

  //---------------------------------------------------------------------------
  /**
   * Sets (or clears, when $absenceId is 0) the absence for a given user on a
   * given day.
   *
   * @param string          $username  Username for update
   * @param string          $year      Year (YYYY)
   * @param string|int      $month     Month
   * @param string|int      $day       Day of month
   * @param string|int      $absenceId Absence ID to set, 0 to clear
   *
   * @return bool Query result
   */
  public function setAbsence(string $username, string $year, string|int $month, string|int $day, string|int $absenceId): bool {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return false;
    }
    return $this->setAbsenceForUserId($userId, self::toDate($year, $month, $day), (int) $absenceId);
  }

  //---------------------------------------------------------------------------
  /**
   * Sets or clears one user's absence for one already-resolved day. Shared
   * by setAbsence() and setMonthMap().
   *
   * @param int    $userId    Resolved tcneo_users.id
   * @param string $date      Y-m-d date
   * @param int    $absenceId Absence ID to set, 0 to clear
   *
   * @return bool Query result
   */
  private function setAbsenceForUserId(int $userId, string $date, int $absenceId): bool {
    if ($absenceId === 0) {
      $query = $this->db->prepare('DELETE FROM ' . $this->table . ' WHERE user_id = :user_id AND day = :day');
      $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
      $query->bindParam(':day', $date);
      return $query->execute();
    }
    $query = $this->db->prepare(
      'INSERT INTO ' . $this->table . ' (user_id, day, absence_id) VALUES (:user_id, :day, :absence_id)
       ON DUPLICATE KEY UPDATE absence_id = VALUES(absence_id)'
    );
    $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $query->bindParam(':day', $date);
    $query->bindParam(':absence_id', $absenceId, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Gets a whole month's absence assignments for a user as [day => absenceId]
   * for every day of the month (0 where nothing is assigned). Replaces
   * TemplateModel::getTemplate() + reading $T->abs1..abs31.
   *
   * @param string     $username Username to find
   * @param string     $year     Year (YYYY)
   * @param string|int $month    Month
   *
   * @return array<int, int> [day => absenceId]
   */
  public function getMonthMap(string $username, string $year, string|int $month): array {
    $daysInMonth = (int) date('t', (int) strtotime(self::toDate($year, $month, 1)));
    $map         = array_fill(1, $daysInMonth, 0);

    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return $map;
    }

    // On the application connection the user's whole year is read once per
    // request (the year view, the calendar editor and the statistics ask for
    // many months); any write clears it.
    $db = $this->db;
    if ($db instanceof \App\Core\AppPdo) {
      $this->loadYearOfAllUsersIfListed($userId, $year);
      $yearMap = $db->cache->remember(
        'absyear:' . $this->table . ':' . $userId . ':' . $year,
        function () use ($db, $userId, $year): array {
          if ($db->cache->get('absyear:' . $this->table . ':all:' . $year) === true) {
            return []; // the whole year of all users is loaded and this user has no absence in it
          }
          $query = $this->db->prepare('SELECT day, absence_id FROM ' . $this->table . ' WHERE user_id = :user_id AND day BETWEEN :start AND :end');
          $query->execute([':user_id' => $userId, ':start' => self::toDate($year, 1, 1), ':end' => self::toDate($year, 12, 31)]);
          $months = [];
          while ($row = $query->fetch()) {
            $day = (string) $row['day'];
            $months[(int) substr($day, 5, 2)][(int) substr($day, 8, 2)] = (int) $row['absence_id'];
          }
          return $months;
        }
      );
      return array_replace($map, $yearMap[(int) $month] ?? []);
    }

    $start = self::toDate($year, $month, 1);
    $end   = self::toDate($year, $month, $daysInMonth);
    $query = $this->db->prepare('SELECT day, absence_id FROM ' . $this->table . ' WHERE user_id = :user_id AND day BETWEEN :start AND :end');
    $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $query->bindParam(':start', $start);
    $query->bindParam(':end', $end);
    $query->execute();
    while ($row = $query->fetch()) {
      $day        = (int) substr((string) $row['day'], 8, 2);
      $map[$day]  = (int) $row['absence_id'];
    }
    return $map;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets a whole month's absence assignments for many users with one query
   * per 500 users, as [userId => [day => absenceId]] with every day of the
   * month present (0 where nothing is assigned). The set-based form of
   * getMonthMap() for the calendar views.
   *
   * @param array<int, int> $userIds Users (tcneo_users.id)
   * @param string          $year    Year (YYYY)
   * @param string|int      $month   Month
   *
   * @return array<int, array<int, int>> [userId => [day => absenceId]]
   */
  public function getMonthMaps(array $userIds, string $year, string|int $month): array {
    $daysInMonth = (int) date('t', (int) strtotime(self::toDate($year, $month, 1)));
    $empty       = array_fill(1, $daysInMonth, 0);
    $userIds     = array_values(array_unique(array_map('intval', $userIds)));
    $maps        = array_fill_keys($userIds, $empty);
    $start       = self::toDate($year, $month, 1);
    $end         = self::toDate($year, $month, $daysInMonth);
    foreach (array_chunk($userIds, 500) as $chunk) {
      $query = $this->db->prepare(
        'SELECT user_id, day, absence_id FROM ' . $this->table
        . ' WHERE user_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ') AND day BETWEEN ? AND ?'
      );
      $query->execute([...$chunk, $start, $end]);
      while ($row = $query->fetch()) {
        $maps[(int) $row['user_id']][(int) substr((string) $row['day'], 8, 2)] = (int) $row['absence_id'];
      }
    }
    return $maps;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets the absence assignments of many users for an arbitrary date range,
   * as [userId => ['Y-m-d' => absenceId]] with one query per 500 users. The
   * sparse range form of getMonthMap()/getMonthMaps(): days without an
   * assignment have no key. Used by the home dashboard, whose windows do not
   * align with month boundaries.
   *
   * @param array<int, int> $userIds Users (tcneo_users.id)
   * @param string          $start   Range start (YYYYMMDD or YYYY-MM-DD)
   * @param string          $end     Range end (YYYYMMDD or YYYY-MM-DD)
   *
   * @return array<int, array<string, int>> [userId => ['Y-m-d' => absenceId]]
   */
  public function getRangeMaps(array $userIds, string $start, string $end): array {
    $start   = self::ymdToDate($start);
    $end     = self::ymdToDate($end);
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    $maps    = array_fill_keys($userIds, []);
    foreach (array_chunk($userIds, 500) as $chunk) {
      $query = $this->db->prepare(
        'SELECT user_id, day, absence_id FROM ' . $this->table
        . ' WHERE user_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ') AND day BETWEEN ? AND ?'
      );
      $query->execute([...$chunk, $start, $end]);
      while ($row = $query->fetch()) {
        $maps[(int) $row['user_id']][(string) $row['day']] = (int) $row['absence_id'];
      }
    }
    return $maps;
  }

  //---------------------------------------------------------------------------
  /**
   * Counts the absence days of many users in a date range with one query per
   * 500 users, as [userId => [absenceId => count]]. On the application
   * connection the result is also kept in the request cache, so that
   * countAbsence() answers for these users and this range without a query;
   * users whose counts are still cached are not read again.
   *
   * @param array<int, int> $userIds  Users (tcneo_users.id)
   * @param string          $startYmd Range start, YYYYMMDD (or YYYY-MM-DD)
   * @param string          $endYmd   Range end, YYYYMMDD (or YYYY-MM-DD)
   *
   * @return array<int, array<int, int>> [userId => [absenceId => count]]
   */
  public function countByUser(array $userIds, string $startYmd, string $endYmd): array {
    $start   = self::ymdToDate($startYmd);
    $end     = self::ymdToDate($endYmd);
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    $isApp   = $this->db instanceof \App\Core\AppPdo;
    $cached  = $isApp ? (array) $this->db->cache->get($this->countCacheKey($start, $end), []) : [];
    $allDone = $isApp && $this->db->cache->get($this->countCacheKey($start, $end) . ':all') === true;
    $missing = $allDone ? [] : array_values(array_filter($userIds, fn(int $id) => !isset($cached[$id])));
    $counts  = array_fill_keys($missing, []);
    foreach (array_chunk($missing, 500) as $chunk) {
      $query = $this->db->prepare(
        'SELECT user_id, absence_id, COUNT(*) AS cnt FROM ' . $this->table
        . ' WHERE user_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ') AND day BETWEEN ? AND ?'
        . ' GROUP BY user_id, absence_id'
      );
      $query->execute([...$chunk, $start, $end]);
      while ($row = $query->fetch()) {
        $counts[(int) $row['user_id']][(int) $row['absence_id']] = (int) $row['cnt'];
      }
    }
    if ($isApp && $counts !== []) {
      $cached = array_replace($cached, $counts);
      $this->db->cache->set($this->countCacheKey($start, $end), $cached);
    }
    $all = array_replace(array_fill_keys($userIds, []), $cached, $counts);
    return array_intersect_key($all, array_flip($userIds));
  }

  //---------------------------------------------------------------------------
  /**
   * Counts absence days per calendar month for many users with one query per
   * 500 users.
   *
   * @param array<int, int> $userIds        Users (tcneo_users.id)
   * @param string          $year           Year (YYYY)
   * @param array<int, int> $absenceIds     Only these absence types; empty means all
   * @param bool            $excludePresent Exclude types that count as present
   *
   * @return array<int, int> [month (1-12) => count]
   */
  public function countMonthly(array $userIds, string $year, array $absenceIds = [], bool $excludePresent = false): array {
    $start      = self::toDate($year, 1, 1);
    $end        = self::toDate($year, 12, 31);
    $userIds    = array_values(array_unique(array_map('intval', $userIds)));
    $absenceIds = array_values(array_unique(array_map('intval', $absenceIds)));
    $counts     = array_fill(1, 12, 0);
    foreach (array_chunk($userIds, 500) as $chunk) {
      $sql = 'SELECT MONTH(t.day) AS month, COUNT(*) AS cnt FROM ' . $this->table . ' t';
      if ($excludePresent) {
        $sql .= ' INNER JOIN ' . $this->absencesTable . ' a ON a.id = t.absence_id AND a.counts_as_present = 0';
      }
      $sql   .= ' WHERE t.user_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ') AND t.day BETWEEN ? AND ?';
      $params = [...$chunk, $start, $end];
      if ($absenceIds !== []) {
        $sql   .= ' AND t.absence_id IN (' . implode(',', array_fill(0, count($absenceIds), '?')) . ')';
        $params = [...$params, ...$absenceIds];
      }
      $sql  .= ' GROUP BY MONTH(t.day)';
      $query = $this->db->prepare($sql);
      $query->execute($params);
      while ($row = $query->fetch()) {
        $counts[(int) $row['month']] += (int) $row['cnt'];
      }
    }
    return $counts;
  }

  //---------------------------------------------------------------------------
  /**
   * Monthly absence days for the dashboard trend plus the viewer's whole-year
   * per-type counts, in one UNION query (one statement per 500 users).
   *
   * The team part excludes types that count as present; the viewer part keeps
   * every type so the allowance summary can use the seeded count cache.
   *
   * @param array<int, int> $userIds  Users in dashboard scope
   * @param int             $viewerId Logged-in user
   * @param string          $year     Year (YYYY)
   *
   * @return array{months: array<int, int>, viewerTypes: array<int, int>}
   */
  public function countTrends(array $userIds, int $viewerId, string $year): array {
    $start   = self::toDate($year, 1, 1);
    $end     = self::toDate($year, 12, 31);
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    $parts   = [];
    $params  = [];
    foreach (array_chunk($userIds, 500) as $chunk) {
      $parts[] = 'SELECT MONTH(t.day) AS month, 0 AS absence_id, COUNT(*) AS cnt FROM ' . $this->table . ' t'
        . ' INNER JOIN ' . $this->absencesTable . ' a ON a.id = t.absence_id AND a.counts_as_present = 0'
        . ' WHERE t.user_id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ') AND t.day BETWEEN ? AND ?'
        . ' GROUP BY MONTH(t.day)';
      $params  = [...$params, ...$chunk, $start, $end];
    }
    if ($viewerId > 0) {
      $parts[] = 'SELECT 0 AS month, t.absence_id, COUNT(*) AS cnt FROM ' . $this->table . ' t'
        . ' WHERE t.user_id = ? AND t.day BETWEEN ? AND ? GROUP BY t.absence_id';
      $params  = [...$params, $viewerId, $start, $end];
    }
    $months      = array_fill(1, 12, 0);
    $viewerTypes = [];
    if ($parts !== []) {
      $query = $this->db->prepare(implode(' UNION ALL ', $parts));
      $query->execute($params);
      while ($row = $query->fetch()) {
        $month = (int) $row['month'];
        if ($month > 0) {
          $months[$month] += (int) $row['cnt'];
        }
        else {
          $viewerTypes[(int) $row['absence_id']] = (int) $row['cnt'];
        }
      }
    }
    if ($viewerId > 0 && $this->db instanceof \App\Core\AppPdo) {
      // Seed the whole-year cache countByUser()/countAbsence() use for the
      // viewer. The team trend read cannot provide the per-type detail the
      // allowance summary needs, so the viewer is counted in the same UNION.
      $key          = $this->countCacheKey($start, $end);
      $cached       = (array) $this->db->cache->get($key, []);
      $cached[$viewerId] = $viewerTypes;
      $this->db->cache->set($key, $cached);
    }
    return ['months' => $months, 'viewerTypes' => $viewerTypes];
  }

  //---------------------------------------------------------------------------
  private function countCacheKey(string $start, string $end): string {
    return 'adcount:' . $this->table . ':' . $start . ':' . $end;
  }

  /**
   * After this many different users were counted one by one for the same
   * range in a request, countAbsence() counts the range for all users at once.
   */
  private const COUNT_ALL_AFTER_USERS = 3;

  //---------------------------------------------------------------------------
  /**
   * A count from the request cache (application connection only), or null
   * when it has to be queried.
   *
   * The counts come from countByUser() or countAllUsers(). Pages that count
   * per user in loops (statistics, remainder, absence summaries of many users)
   * used to run one COUNT per user, absence type and period. So when a range
   * is asked for the third different user, this counts the whole range for
   * all users with one GROUP BY and answers every further count from that.
   * Pages about one user never reach that point and keep their single counts.
   *
   * @param int    $userId    User
   * @param int    $absenceId Absence type
   * @param string $start     Range start (Y-m-d)
   * @param string $end       Range end (Y-m-d)
   */
  private function cachedCount(int $userId, int $absenceId, string $start, string $end): ?int {
    /** @var \App\Core\AppPdo $db */
    $db     = $this->db;
    $key    = $this->countCacheKey($start, $end);
    $counts = (array) $db->cache->get($key, []);
    if (isset($counts[$userId])) {
      return (int) ($counts[$userId][$absenceId] ?? 0);
    }
    if ($db->cache->get($key . ':all') === true) {
      return 0; // the whole range is counted and this user has no absence in it
    }
    $askedFor          = (array) $db->cache->get($key . ':asked', []);
    $askedFor[$userId] = true;
    $db->cache->set($key . ':asked', $askedFor);
    if (count($askedFor) < self::COUNT_ALL_AFTER_USERS) {
      return null;
    }
    $counts = $this->countAllUsers($start, $end);
    return (int) ($counts[$userId][$absenceId] ?? 0);
  }

  //---------------------------------------------------------------------------
  /**
   * Counts the absence days of all users in a date range with one query, as
   * [userId => [absenceId => count]] (users without absences are left out).
   * On the application connection the result is kept in the request cache
   * for countAbsence().
   *
   * @param string $startYmd Range start, YYYYMMDD (or YYYY-MM-DD)
   * @param string $endYmd   Range end, YYYYMMDD (or YYYY-MM-DD)
   *
   * @return array<int, array<int, int>> [userId => [absenceId => count]]
   */
  public function countAllUsers(string $startYmd, string $endYmd): array {
    $start = self::ymdToDate($startYmd);
    $end   = self::ymdToDate($endYmd);
    $query = $this->db->prepare('SELECT user_id, absence_id, COUNT(*) AS cnt FROM ' . $this->table . ' WHERE day BETWEEN ? AND ? GROUP BY user_id, absence_id');
    $query->execute([$start, $end]);
    $counts = [];
    while ($row = $query->fetch()) {
      $counts[(int) $row['user_id']][(int) $row['absence_id']] = (int) $row['cnt'];
    }
    if ($this->db instanceof \App\Core\AppPdo) {
      $key = $this->countCacheKey($start, $end);
      $this->db->cache->set($key, $counts);
      $this->db->cache->set($key . ':all', true);
    }
    return $counts;
  }

  //---------------------------------------------------------------------------
  /**
   * getMonthMap() reads a user's whole year once per request. When the third
   * different user's year is asked for (statistics and other pages that loop
   * over users), this reads the year of all users with one query instead.
   * Pages about one user keep their single read.
   */
  private function loadYearOfAllUsersIfListed(int $userId, string $year): void {
    /** @var \App\Core\AppPdo $db */
    $db      = $this->db;
    $userKey = 'absyear:' . $this->table . ':' . $userId . ':' . $year;
    $allKey  = 'absyear:' . $this->table . ':all:' . $year;
    if ($db->cache->has($userKey) || $db->cache->get($allKey) === true) {
      return;
    }
    $asked          = (array) $db->cache->get($allKey . ':asked', []);
    $asked[$userId] = true;
    $db->cache->set($allKey . ':asked', $asked);
    if (count($asked) < 3) {
      return;
    }
    $query = $db->prepare('SELECT user_id, day, absence_id FROM ' . $this->table . ' WHERE day BETWEEN :start AND :end');
    $query->execute([':start' => self::toDate($year, 1, 1), ':end' => self::toDate($year, 12, 31)]);
    $years = [];
    while ($row = $query->fetch()) {
      $day = (string) $row['day'];
      $years[(int) $row['user_id']][(int) substr($day, 5, 2)][(int) substr($day, 8, 2)] = (int) $row['absence_id'];
    }
    foreach ($years as $id => $months) {
      $db->cache->set('absyear:' . $this->table . ':' . $id . ':' . $year, $months);
    }
    $db->cache->set($allKey, true);
  }

  //---------------------------------------------------------------------------
  /**
   * Bulk-sets a whole month's absences for a user from a [day => absenceId]
   * map (0 clears that day). Wrapped in a transaction so a partial failure
   * can't leave the month half-saved. Replaces setting $T->abs1..abs31 then
   * calling TemplateModel::update().
   *
   * @param string             $username      Username for update
   * @param string             $year          Year (YYYY)
   * @param string|int         $month         Month
   * @param array<int, mixed>  $dayToAbsence  [day => absenceId]
   *
   * @return bool True if every day saved successfully
   */
  public function setMonthMap(string $username, string $year, string|int $month, array $dayToAbsence): bool {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return false;
    }
    $this->db->beginTransaction();
    try {
      $ok = true;
      foreach ($dayToAbsence as $day => $absenceId) {
        $date = self::toDate($year, $month, (int) $day);
        $ok   = $this->setAbsenceForUserId($userId, $date, (int) $absenceId) && $ok;
      }
      if ($ok) {
        $this->db->commit();
      }
      else {
        $this->db->rollBack();
      }
      return $ok;
    } catch (\Throwable $e) {
      $this->db->rollBack();
      throw $e;
    }
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether a given user has a given absence anywhere in a given
   * month.
   *
   * @param string     $username  Username to find
   * @param string     $year      Year (YYYY)
   * @param string|int $month     Month
   * @param string|int $absenceId Absence ID to find
   *
   * @return bool
   */
  public function hasAbsence(string $username, string $year, string|int $month, string|int $absenceId): bool {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return false;
    }
    $daysInMonth = (int) date('t', (int) strtotime(self::toDate($year, $month, 1)));
    $start       = self::toDate($year, $month, 1);
    $end         = self::toDate($year, $month, $daysInMonth);
    $query       = $this->db->prepare(
      'SELECT 1 FROM ' . $this->table . ' WHERE user_id = :user_id AND absence_id = :absence_id AND day BETWEEN :start AND :end LIMIT 1'
    );
    $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $absenceIdInt = (int) $absenceId;
    $query->bindParam(':absence_id', $absenceIdInt, PDO::PARAM_INT);
    $query->bindParam(':start', $start);
    $query->bindParam(':end', $end);
    $query->execute();
    return (bool) $query->fetchColumn();
  }

  //---------------------------------------------------------------------------
  /**
   * Counts a specific absence for a user (or, with username '%', every
   * user) across an arbitrary date range. Unlike TemplateModel::countAbsence
   * (limited to a single month's row), this queries the range directly -
   * callers no longer need to split a range into per-month calls.
   *
   * @param string     $username  Username to find, or '%' for all users
   * @param string|int $absenceId Absence ID
   * @param string     $startYmd  Range start, YYYYMMDD (or YYYY-MM-DD)
   * @param string     $endYmd    Range end, YYYYMMDD (or YYYY-MM-DD)
   *
   * @return int
   */
  public function countAbsence(string $username, string|int $absenceId, string $startYmd, string $endYmd): int {
    $params = [
      ':absence_id' => (int) $absenceId,
      ':start'      => self::ymdToDate($startYmd),
      ':end'        => self::ymdToDate($endYmd),
    ];
    $sql = 'SELECT COUNT(*) FROM ' . $this->table . ' WHERE absence_id = :absence_id AND day BETWEEN :start AND :end';
    if ($username !== '%' && $username !== '') {
      $userId = $this->resolveUserId($username);
      if ($userId === null) {
        return 0;
      }
      if ($this->db instanceof \App\Core\AppPdo) {
        $cached = $this->cachedCount($userId, (int) $absenceId, $params[':start'], $params[':end']);
        if ($cached !== null) {
          return $cached;
        }
      }
      $sql              .= ' AND user_id = :user_id';
      $params[':user_id'] = $userId;
    }
    $query = $this->db->prepare($sql);
    $query->execute($params);
    return (int) $query->fetchColumn();
  }

  //---------------------------------------------------------------------------
  /**
   * Counts weekday absences (excluding absence types that count as present)
   * for a user (or, with username '%', every user) across a date range.
   *
   * @param string $username Username to find, or '%' for all users
   * @param string $startYmd Range start, YYYYMMDD (or YYYY-MM-DD)
   * @param string $endYmd   Range end, YYYYMMDD (or YYYY-MM-DD)
   *
   * @return int
   */
  public function countAllAbsences(string $username, string $startYmd, string $endYmd): int {
    return $this->countAllAbsencesFiltered($username, $startYmd, $endYmd, false);
  }

  //---------------------------------------------------------------------------
  /**
   * Counts weekend absences (excluding absence types that count as present)
   * for a user (or, with username '%', every user) across a date range.
   *
   * @param string $username Username to find, or '%' for all users
   * @param string $startYmd Range start, YYYYMMDD (or YYYY-MM-DD)
   * @param string $endYmd   Range end, YYYYMMDD (or YYYY-MM-DD)
   *
   * @return int
   */
  public function countAllAbsencesWe(string $username, string $startYmd, string $endYmd): int {
    return $this->countAllAbsencesFiltered($username, $startYmd, $endYmd, true);
  }

  //---------------------------------------------------------------------------
  /**
   * Shared implementation for countAllAbsences()/countAllAbsencesWe().
   * MySQL/MariaDB DAYOFWEEK(): 1=Sunday..7=Saturday, so weekend is (1, 7).
   *
   * @param string $username    Username to find, or '%' for all users
   * @param string $startYmd    Range start, YYYYMMDD (or YYYY-MM-DD)
   * @param string $endYmd      Range end, YYYYMMDD (or YYYY-MM-DD)
   * @param bool   $weekendOnly True for weekend-only, false for weekday-only
   *
   * @return int
   */
  private function countAllAbsencesFiltered(string $username, string $startYmd, string $endYmd, bool $weekendOnly): int {
    $params = [
      ':start' => self::ymdToDate($startYmd),
      ':end'   => self::ymdToDate($endYmd),
    ];
    $dowCondition = $weekendOnly ? 'DAYOFWEEK(t.day) IN (1, 7)' : 'DAYOFWEEK(t.day) NOT IN (1, 7)';
    $sql          = 'SELECT COUNT(*) FROM ' . $this->table . ' t
                      INNER JOIN ' . $this->absencesTable . ' a ON a.id = t.absence_id
                      WHERE t.day BETWEEN :start AND :end AND a.counts_as_present = 0 AND ' . $dowCondition;
    if ($username !== '%' && $username !== '') {
      $userId = $this->resolveUserId($username);
      if ($userId === null) {
        return 0;
      }
      $sql                .= ' AND t.user_id = :user_id';
      $params[':user_id']  = $userId;
    }
    $query = $this->db->prepare($sql);
    $query->execute($params);
    return (int) $query->fetchColumn();
  }

  //---------------------------------------------------------------------------
  /**
   * Replaces every occurrence of one absence ID with another across all
   * users. Passing 0 as the new ID deletes the affected rows instead (a
   * "none" assignment has no row in this table's sparse shape). Used when an
   * absence type is deleted, so no dangling references remain.
   *
   * @param string|int $oldAbsenceId Absence ID to replace
   * @param string|int $newAbsenceId Absence ID to replace it with, or 0 to clear
   *
   * @return bool
   */
  public function replaceAbsenceId(string|int $oldAbsenceId, string|int $newAbsenceId): bool {
    $old = (int) $oldAbsenceId;
    $new = (int) $newAbsenceId;
    if ($new === 0) {
      $query = $this->db->prepare('DELETE FROM ' . $this->table . ' WHERE absence_id = :old');
      $query->bindParam(':old', $old, PDO::PARAM_INT);
      return $query->execute();
    }
    $query = $this->db->prepare('UPDATE ' . $this->table . ' SET absence_id = :new WHERE absence_id = :old');
    $query->bindParam(':new', $new, PDO::PARAM_INT);
    $query->bindParam(':old', $old, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Checks whether any row exists for a given user.
   *
   * @param string $username Username to find
   * @param bool   $archive  Whether to check the archive table
   *
   * @return bool
   */
  public function exists(string $username, bool $archive = false): bool {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return false;
    }
    $table = $archive ? $this->archiveTable : $this->table;
    $query = $this->db->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE user_id = :user_id');
    $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $query->execute();
    return (bool) $query->fetchColumn();
  }

  //---------------------------------------------------------------------------
  /**
   * Archives all rows for a given user (copies live rows to the archive
   * table; the live rows are removed separately via deleteByUser()).
   *
   * @param string $username Username to archive
   *
   * @return bool Query result
   */
  public function archive(string $username): bool {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return false;
    }
    $query = $this->db->prepare('INSERT INTO ' . $this->archiveTable . ' SELECT t.* FROM ' . $this->table . ' t WHERE t.user_id = :user_id');
    $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Restores all archived rows for a given user back into the live table.
   *
   * @param string $username Username to restore
   *
   * @return bool Query result
   */
  public function restore(string $username): bool {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return false;
    }
    $query = $this->db->prepare('INSERT INTO ' . $this->table . ' SELECT a.* FROM ' . $this->archiveTable . ' a WHERE a.user_id = :user_id');
    $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all rows for a given user.
   *
   * @param string $username Username to delete all records of
   * @param bool   $archive  Whether to delete from the archive table
   *
   * @return bool Query result
   */
  public function deleteByUser(string $username, bool $archive = false): bool {
    $userId = $this->resolveUserId($username);
    if ($userId === null) {
      return false;
    }
    $table = $archive ? $this->archiveTable : $this->table;
    $query = $this->db->prepare('DELETE FROM ' . $table . ' WHERE user_id = :user_id');
    $query->bindParam(':user_id', $userId, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all rows across all users.
   *
   * @param bool $archive Whether to use the archive table
   *
   * @return bool Query result
   */
  public function deleteAll(bool $archive = false): bool {
    $table  = $archive ? $this->archiveTable : $this->table;
    $query  = $this->db->prepare('SELECT COUNT(*) FROM ' . $table);
    $result = $query->execute();
    if ($result && $query->fetchColumn()) {
      $stmt = $this->db->prepare('TRUNCATE TABLE ' . $table);
      return $stmt->execute();
    }
    return false;
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all rows dated strictly before the first day of a given
   * year/month, across all users.
   *
   * Note: the equivalent TemplateModel::deleteBefore() actually matched an
   * exact year/month instead of "before" it, despite the name and its use
   * in an admin "delete data older than..." cleanup form - fixed here to
   * match the documented/intended behavior.
   *
   * @param string     $year  Year (YYYY)
   * @param string|int $month Month
   *
   * @return bool Query result
   */
  public function deleteBefore(string $year, string|int $month): bool {
    $cutoff = self::toDate($year, $month, 1);
    $query  = $this->db->prepare('DELETE FROM ' . $this->table . ' WHERE day < :cutoff');
    $query->bindParam(':cutoff', $cutoff);
    return $query->execute();
  }
}
