<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\AppPdo;
use PDO;

/**
 * AbsenceRequestModel
 *
 * Manages tcneo_absence_requests, the approval workflow. One row is one
 * request: a date range, one absence type and one decision. The calendar
 * (tcneo_absence_days) only holds approved days; an approved request is
 * written there by the approval logic, not by this model.
 *
 * The model is a plain data layer. Which transitions are allowed and who may
 * decide is the business of ApprovalService; the model only guards against two
 * people deciding the same request at once ({@see transition()}).
 *
 * The public API works with tcneo_users.id values. Callers that have a
 * username resolve it with UserLookup::id().
 *
 * @author    George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link      https://www.lewe.com
 *
 * @package   TeamCal Neo
 * @since     6.3.0
 */
class AbsenceRequestModel
{
  public const KIND_ADD    = 'add';
  public const KIND_CANCEL = 'cancel';

  public const STATUS_REQUESTED = 'requested';
  public const STATUS_APPROVED  = 'approved';
  public const STATUS_DECLINED  = 'declined';
  public const STATUS_CANCELLED = 'cancelled';

  /** @var list<string> */
  public const KINDS = [self::KIND_ADD, self::KIND_CANCEL];

  /** @var list<string> */
  public const STATUSES = [self::STATUS_REQUESTED, self::STATUS_APPROVED, self::STATUS_DECLINED, self::STATUS_CANCELLED];

  private PDO    $db;
  private string $table          = '';
  private string $usersTable     = '';
  private string $absencesTable  = '';
  private string $userGroupTable = '';

  /** Columns of a request row that create() takes from its argument. */
  private const INSERT_COLUMNS = [
    'user_id', 'absence_id', 'kind', 'cancels_request_id', 'start_day', 'end_day', 'start_half', 'end_half', 'days',
    'status', 'requested_by', 'decided_by', 'decided_at', 'decision_reason', 'note',
  ];

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param PDO|null                   $db   Database object
   * @param array<string, string>|null $conf Configuration array
   */
  public function __construct(?PDO $db = null, ?array $conf = null) {
    if ($db !== null && $conf !== null) {
      $this->db = $db;
    }
    else {
      global $CONF, $dbModel;
      $this->db = $dbModel->db;
      $conf     = $CONF;
    }
    $this->table          = $conf['db_table_absence_requests'];
    $this->usersTable     = $conf['db_table_users'];
    $this->absencesTable  = $conf['db_table_absences'];
    $this->userGroupTable = $conf['db_table_user_group'];
  }

  //---------------------------------------------------------------------------
  /**
   * Creates a request.
   *
   * Required: user_id, absence_id, start_day, end_day (Y-m-d). All other
   * columns default to the table defaults: kind 'add', status 'requested',
   * both half-day flags off, no decision. A request that is created already
   * decided (a manager entering an absence directly) passes status,
   * decided_by, decided_at and decision_reason.
   *
   * @param array<string, int|string|float|null> $data Column => value
   *
   * @return int The id of the new request, 0 if it could not be created
   */
  public function create(array $data): int {
    $columns = [];
    foreach (self::INSERT_COLUMNS as $column) {
      if (array_key_exists($column, $data)) {
        $columns[] = $column;
      }
    }
    foreach (['user_id', 'absence_id', 'start_day', 'end_day'] as $required) {
      if (!in_array($required, $columns, true)) {
        return 0;
      }
    }
    // A request that is created already decided gets the decision time of the database, like transition()
    $decidedNow = ($data['status'] ?? self::STATUS_REQUESTED) !== self::STATUS_REQUESTED && !array_key_exists('decided_at', $data);
    $values     = array_map(fn(string $column): string => ':' . $column, $columns);
    if ($decidedNow) {
      $columns[] = 'decided_at';
      $values[]  = 'current_timestamp()';
    }
    $sql   = 'INSERT INTO ' . $this->table . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ')';
    $query = $this->db->prepare($sql);
    foreach ($columns as $column) {
      if (array_key_exists($column, $data)) {
        $query->bindValue(':' . $column, $data[$column]);
      }
    }
    if (!$query->execute()) {
      return 0;
    }
    return (int) $this->db->lastInsertId();
  }

  //---------------------------------------------------------------------------
  /**
   * Gets one request with the names needed to display it.
   *
   * @param int $id Request id
   *
   * @return array<string, mixed>|null The request, null if there is none
   */
  public function getById(int $id): ?array {
    $query = $this->db->prepare($this->selectSql() . ' WHERE r.id = :id');
    $query->bindValue(':id', $id, PDO::PARAM_INT);
    $query->execute();
    $row = $query->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $this->normalize($row) : null;
  }

  //---------------------------------------------------------------------------
  /**
   * Moves a request from 'requested' to a decided status.
   *
   * Only a request that is still 'requested' is changed, in one statement, so
   * when two managers decide at the same time the first one wins and the
   * second gets false. Whether the move is allowed at all (and by whom) is
   * decided by ApprovalService before this is called.
   *
   * @param int         $id     Request id
   * @param string      $status New status: approved, declined or cancelled
   * @param int|null    $by     tcneo_users.id of the person who decides (null: nobody, e.g. the user was deleted)
   * @param string      $reason Reason; mandatory for a decline (checked by the caller)
   *
   * @return bool True if this call changed the request
   */
  public function transition(int $id, string $status, ?int $by, string $reason = ''): bool {
    if (!in_array($status, [self::STATUS_APPROVED, self::STATUS_DECLINED, self::STATUS_CANCELLED], true)) {
      return false;
    }
    $query = $this->db->prepare(
      'UPDATE ' . $this->table . ' SET status = :status, decided_by = :by, decided_at = current_timestamp(), decision_reason = :reason
       WHERE id = :id AND status = :requested'
    );
    $query->bindValue(':status', $status);
    $query->bindValue(':by', $by, $by === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $query->bindValue(':reason', mb_substr($reason, 0, 255));
    $query->bindValue(':id', $id, PDO::PARAM_INT);
    $query->bindValue(':requested', self::STATUS_REQUESTED);
    $query->execute();
    return $query->rowCount() === 1;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets the requests of one user, newest first.
   *
   * @param int               $userId   tcneo_users.id
   * @param list<string>|null $statuses Only these statuses, null for all
   *
   * @return list<array<string, mixed>>
   */
  public function getForUser(int $userId, ?array $statuses = null): array {
    return $this->search(['user_ids' => [$userId], 'status' => $statuses]);
  }

  //---------------------------------------------------------------------------
  /**
   * Gets the open requests (status 'requested') of the given users, oldest
   * first, the order a manager works through them.
   *
   * @param list<int>|null $userIds The users an approver may decide for; null for all users
   *
   * @return list<array<string, mixed>>
   */
  public function getPending(?array $userIds): array {
    return $this->search(['user_ids' => $userIds, 'status' => [self::STATUS_REQUESTED], 'order' => 'oldest']);
  }

  //---------------------------------------------------------------------------
  /**
   * Gets requests by filter, newest first. This is the list behind the
   * Pending and History tabs of the Requests page.
   *
   * Filter keys (all optional):
   *   user_ids   list<int>|null  Only these users; null for all, [] finds nothing
   *   user_id    int             One user (within user_ids)
   *   exclude_user_id int        Leave this user out (the approver's own requests)
   *   managed_by int             Only users who are in a group this user (tcneo_users.id) manages
   *   group_id   int             Only users who are in this group
   *   absence_id int             One absence type
   *   status     list<string>|null  Only these statuses
   *   kind       string          'add' or 'cancel'
   *   from, to   string          Y-m-d; requests that overlap this range
   *   order      string          'newest' (default) or 'oldest' (by request time)
   *   limit      int             Maximum rows
   *
   * @param array<string, mixed> $filter Filter
   *
   * @return list<array<string, mixed>>
   */
  public function search(array $filter = []): array {
    $where  = [];
    $params = [];

    $userIds = $filter['user_ids'] ?? null;
    if (is_array($userIds)) {
      if ($userIds === []) {
        return [];
      }
      $where[] = 'r.user_id IN (' . implode(', ', array_map('intval', $userIds)) . ')';
    }
    if (!empty($filter['user_id'])) {
      $where[]            = 'r.user_id = :user_id';
      $params[':user_id'] = (int) $filter['user_id'];
    }
    if (!empty($filter['exclude_user_id'])) {
      $where[]                    = 'r.user_id <> :exclude_user_id';
      $params[':exclude_user_id'] = (int) $filter['exclude_user_id'];
    }
    if (!empty($filter['managed_by'])) {
      $where[]               = 'r.user_id IN (SELECT m.user_id FROM ' . $this->userGroupTable . ' m WHERE m.group_id IN (SELECT mg.group_id FROM ' . $this->userGroupTable . " mg WHERE mg.user_id = :managed_by AND mg.type = 'manager'))";
      $params[':managed_by'] = (int) $filter['managed_by'];
    }
    if (!empty($filter['group_id'])) {
      $where[]             = 'r.user_id IN (SELECT ug.user_id FROM ' . $this->userGroupTable . ' ug WHERE ug.group_id = :group_id)';
      $params[':group_id'] = (int) $filter['group_id'];
    }
    if (!empty($filter['absence_id'])) {
      $where[]               = 'r.absence_id = :absence_id';
      $params[':absence_id'] = (int) $filter['absence_id'];
    }
    if (isset($filter['status']) && is_array($filter['status'])) {
      $statuses = array_values(array_intersect(self::STATUSES, $filter['status']));
      if ($statuses === []) {
        return [];
      }
      $where[] = "r.status IN ('" . implode("', '", $statuses) . "')";
    }
    if (isset($filter['kind']) && in_array($filter['kind'], self::KINDS, true)) {
      $where[]         = 'r.kind = :kind';
      $params[':kind'] = $filter['kind'];
    }
    if (!empty($filter['from'])) {
      $where[]         = 'r.end_day >= :from';
      $params[':from'] = (string) $filter['from'];
    }
    if (!empty($filter['to'])) {
      $where[]       = 'r.start_day <= :to';
      $params[':to'] = (string) $filter['to'];
    }

    $sql = $this->selectSql();
    if ($where !== []) {
      $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= (($filter['order'] ?? 'newest') === 'oldest') ? ' ORDER BY r.requested_at ASC, r.id ASC' : ' ORDER BY r.requested_at DESC, r.id DESC';
    if (!empty($filter['limit'])) {
      $sql .= ' LIMIT ' . max(1, (int) $filter['limit']);
    }

    $query = $this->db->prepare($sql);
    foreach ($params as $name => $value) {
      $query->bindValue($name, $value);
    }
    $query->execute();
    $rows = [];
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
      $rows[] = $this->normalize($row);
    }
    return $rows;
  }

  //---------------------------------------------------------------------------
  /**
   * Counts the open requests of the given users, for the navbar badge.
   *
   * The count is kept for the rest of the request (any write clears it), so
   * the navbar and the page can both ask without a second query.
   *
   * @param list<int>|null $userIds The users an approver may decide for; null for all users, [] gives 0
   * @param int|null       $exclude   A user to leave out (the approver, when $userIds is null)
   * @param int|null       $managedBy Only users of the groups this user manages (tcneo_users.id)
   *
   * @return int
   */
  public function countPending(?array $userIds, ?int $exclude = null, ?int $managedBy = null): int {
    if ($userIds === []) {
      return 0;
    }
    $load = function () use ($userIds, $exclude, $managedBy): int {
      $sql = 'SELECT COUNT(*) FROM ' . $this->table . ' WHERE status = :requested';
      if ($userIds !== null) {
        $sql .= ' AND user_id IN (' . implode(', ', array_map('intval', $userIds)) . ')';
      }
      if ($exclude !== null) {
        $sql .= ' AND user_id <> ' . $exclude;
      }
      if ($managedBy !== null) {
        $sql .= ' AND user_id IN (SELECT m.user_id FROM ' . $this->userGroupTable . ' m WHERE m.group_id IN (SELECT mg.group_id FROM ' . $this->userGroupTable . " mg WHERE mg.user_id = " . $managedBy . " AND mg.type = 'manager'))";
      }
      $query = $this->db->prepare($sql);
      $query->bindValue(':requested', self::STATUS_REQUESTED);
      $query->execute();
      return (int) $query->fetchColumn();
    };
    if (!$this->db instanceof AppPdo) {
      return $load();
    }
    $ids = $userIds === null ? 'all' : implode(',', array_map('intval', $userIds));
    return (int) $this->db->cache->remember('absreq:pending:' . $this->table . ':' . $ids . ':' . (string) $exclude . ':' . (string) $managedBy, $load);
  }

  //---------------------------------------------------------------------------
  /**
   * Gets the open requests of a user that overlap a date range, to refuse a
   * second request for days that are already waiting for a decision.
   *
   * @param int         $userId tcneo_users.id
   * @param string      $from   First day, Y-m-d
   * @param string      $to     Last day, Y-m-d
   * @param string|null $kind   Only 'add' or 'cancel' requests, null for both
   *
   * @return list<array<string, mixed>>
   */
  public function getOpenOverlapping(int $userId, string $from, string $to, ?string $kind = null): array {
    return $this->search([
      'user_ids' => [$userId], 'status' => [self::STATUS_REQUESTED], 'from' => $from, 'to' => $to, 'kind' => $kind, 'order' => 'oldest',
    ]);
  }

  //---------------------------------------------------------------------------
  /**
   * The days that open 'add' requests of a user reserve from an allowance:
   * the allowance days of the requests that start in the period.
   *
   * @param int      $userId    tcneo_users.id
   * @param int|null $absenceId Absence type, null for all types
   * @param string   $from      First day of the period, Y-m-d
   * @param string   $to        Last day of the period, Y-m-d
   *
   * @return float
   */
  public function sumPendingDays(int $userId, ?int $absenceId, string $from, string $to): float {
    $sums = $this->getPendingSums($userId, $from, $to);
    return $absenceId === null ? array_sum($sums) : ($sums[$absenceId] ?? 0.0);
  }

  //---------------------------------------------------------------------------
  /**
   * The days that open 'add' requests of a user reserve, per absence type. Kept
   * for the rest of the request, and filled for many users at once by
   * preloadPendingSums(), so the calendar needs no query per user.
   *
   * @param int    $userId tcneo_users.id
   * @param string $from   First day of the period, Y-m-d
   * @param string $to     Last day of the period, Y-m-d
   *
   * @return array<int, float> [absence type id => days]
   */
  public function getPendingSums(int $userId, string $from, string $to): array {
    $load = function () use ($userId, $from, $to): array {
      $query = $this->db->prepare(
        'SELECT absence_id, SUM(days) AS days FROM ' . $this->table . '
         WHERE user_id = :user_id AND kind = :kind AND status = :requested AND start_day BETWEEN :from AND :to
         GROUP BY absence_id'
      );
      $query->bindValue(':user_id', $userId, PDO::PARAM_INT);
      $query->bindValue(':kind', self::KIND_ADD);
      $query->bindValue(':requested', self::STATUS_REQUESTED);
      $query->bindValue(':from', $from);
      $query->bindValue(':to', $to);
      $query->execute();
      $sums = [];
      while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $sums[(int) $row['absence_id']] = (float) $row['days'];
      }
      return $sums;
    };
    if (!$this->db instanceof AppPdo) {
      return $load();
    }
    return (array) $this->db->cache->remember($this->sumsKey($userId, $from, $to), $load);
  }

  //---------------------------------------------------------------------------
  /**
   * Reads the pending sums of many users with one query (per 500 users), for
   * getPendingSums() and sumPendingDays() to answer without a query.
   *
   * @param list<int> $userIds tcneo_users.id
   * @param string    $from    First day of the period, Y-m-d
   * @param string    $to      Last day of the period, Y-m-d
   *
   * @return void
   */
  public function preloadPendingSums(array $userIds, string $from, string $to): void {
    if (!$this->db instanceof AppPdo || $userIds === []) {
      return;
    }
    $cache   = $this->db->cache;
    $missing = array_values(array_filter(
      array_unique(array_map('intval', $userIds)),
      fn(int $id): bool => !$cache->has($this->sumsKey($id, $from, $to))
    ));
    foreach (array_chunk($missing, 500) as $chunk) {
      $rows  = array_fill_keys($chunk, []);
      $query = $this->db->prepare(
        'SELECT user_id, absence_id, SUM(days) AS days FROM ' . $this->table . '
         WHERE kind = :kind AND status = :requested AND start_day BETWEEN :from AND :to AND user_id IN (' . implode(',', $chunk) . ')
         GROUP BY user_id, absence_id'
      );
      $query->bindValue(':kind', self::KIND_ADD);
      $query->bindValue(':requested', self::STATUS_REQUESTED);
      $query->bindValue(':from', $from);
      $query->bindValue(':to', $to);
      $query->execute();
      while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $rows[(int) $row['user_id']][(int) $row['absence_id']] = (float) $row['days'];
      }
      foreach ($rows as $id => $sums) {
        $cache->set($this->sumsKey($id, $from, $to), $sums);
      }
    }
  }

  //---------------------------------------------------------------------------
  private function sumsKey(int $userId, string $from, string $to): string {
    return 'absreq:sums:' . $this->table . ':' . $userId . ':' . $from . ':' . $to;
  }

  //---------------------------------------------------------------------------
  /**
   * Counts the users of a list who have an open 'add' request that covers a
   * day and whose absence type counts toward coverage while pending (and does
   * not count as present).
   *
   * @param list<int> $userIds   tcneo_users.id of the group members
   * @param string    $day       Y-m-d
   * @param int|null  $excludeId A request to leave out (the one being looked at)
   *
   * @return int Number of users
   */
  public function countOpenOnDay(array $userIds, string $day, ?int $excludeId = null): int {
    if ($userIds === []) {
      return 0;
    }
    $sql = 'SELECT COUNT(DISTINCT r.user_id) FROM ' . $this->table . ' r JOIN ' . $this->absencesTable . ' a ON a.id = r.absence_id
            WHERE r.user_id IN (' . implode(', ', array_map('intval', $userIds)) . ')
              AND r.kind = :kind AND r.status = :requested AND :day BETWEEN r.start_day AND r.end_day
              AND a.pending_coverage = 1 AND a.counts_as_present = 0';
    if ($excludeId !== null) {
      $sql .= ' AND r.id <> :exclude';
    }
    $query = $this->db->prepare($sql);
    $query->bindValue(':kind', self::KIND_ADD);
    $query->bindValue(':requested', self::STATUS_REQUESTED);
    $query->bindValue(':day', $day);
    if ($excludeId !== null) {
      $query->bindValue(':exclude', $excludeId, PDO::PARAM_INT);
    }
    $query->execute();
    return (int) $query->fetchColumn();
  }

  //---------------------------------------------------------------------------
  /**
   * The days of a month that open requests to add an absence cover, for the
   * calendar overlay: one query for all the users shown. Where two open
   * requests cover the same day, the older one is shown.
   *
   * @param list<int> $userIds tcneo_users.id of the users shown
   * @param string    $year    Year (YYYY)
   * @param string    $month   Month (MM)
   *
   * @return array<int, array<int, int>> [user id => [day of month => absence type id]]
   */
  public function getOpenMonthMaps(array $userIds, string $year, string $month, string $kind = self::KIND_ADD): array {
    if ($userIds === []) {
      return [];
    }
    $load = function () use ($userIds, $year, $month, $kind): array {
      $first = sprintf('%04d-%02d-01', (int) $year, (int) $month);
      $last  = date('Y-m-t', (int) strtotime($first));
      $query = $this->db->prepare(
        'SELECT user_id, absence_id, start_day, end_day FROM ' . $this->table . '
         WHERE status = :requested AND kind = :kind AND start_day <= :last AND end_day >= :first
           AND user_id IN (' . implode(', ', array_map('intval', $userIds)) . ')
         ORDER BY requested_at DESC, id DESC'
      );
      $query->bindValue(':requested', self::STATUS_REQUESTED);
      $query->bindValue(':kind', $kind);
      $query->bindValue(':first', $first);
      $query->bindValue(':last', $last);
      $query->execute();
      $maps = [];
      while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $from = max((string) $row['start_day'], $first);
        $to   = min((string) $row['end_day'], $last);
        for ($day = (int) substr($from, 8, 2), $end = (int) substr($to, 8, 2); $day <= $end; $day++) {
          $maps[(int) $row['user_id']][$day] = (int) $row['absence_id']; // newest first, so the oldest request wins
        }
      }
      foreach ($maps as &$days) {
        ksort($days);
      }
      return $maps;
    };
    if (!$this->db instanceof AppPdo) {
      return $load();
    }
    return (array) $this->db->cache->remember('absreq:month:' . $this->table . ':' . $kind . ':' . $year . $month . ':' . implode(',', array_map('intval', $userIds)), $load);
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes the decided requests that end before a month (database
   * maintenance, together with the absence days before that month). Open
   * requests are kept.
   *
   * @param string     $year  Year (YYYY)
   * @param string|int $month Month; requests that end before its first day are deleted
   *
   * @return bool
   */
  public function deleteBefore(string $year, string|int $month): bool {
    $query = $this->db->prepare('DELETE FROM ' . $this->table . ' WHERE status <> :requested AND end_day < :day');
    $query->bindValue(':requested', self::STATUS_REQUESTED);
    $query->bindValue(':day', sprintf('%04d-%02d-01', (int) $year, (int) $month));
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes the requests of an absence type (when the type is deleted; the
   * foreign key would refuse it otherwise).
   *
   * @param int $absenceId Absence type
   *
   * @return bool
   */
  public function deleteByAbsence(int $absenceId): bool {
    $query = $this->db->prepare('DELETE FROM ' . $this->table . ' WHERE absence_id = :id');
    $query->bindValue(':id', $absenceId, PDO::PARAM_INT);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all requests (database maintenance: all absence days are deleted).
   *
   * @return bool
   */
  public function deleteAll(): bool {
    // A cancellation request points at the request it cancels: delete in one statement
    return $this->db->exec('DELETE FROM ' . $this->table) !== false;
  }

  //---------------------------------------------------------------------------
  /**
   * The SELECT of a request with the names of the user, the absence type and
   * the people involved.
   *
   * @return string
   */
  private function selectSql(): string {
    return 'SELECT r.*, u.username, u.firstname, u.lastname, a.name AS absence_name,
              rb.username AS requested_by_username, db.username AS decided_by_username
            FROM ' . $this->table . ' r
            JOIN ' . $this->usersTable . ' u ON u.id = r.user_id
            JOIN ' . $this->absencesTable . ' a ON a.id = r.absence_id
            LEFT JOIN ' . $this->usersTable . ' rb ON rb.id = r.requested_by
            LEFT JOIN ' . $this->usersTable . ' db ON db.id = r.decided_by';
  }

  //---------------------------------------------------------------------------
  /**
   * Gives the numeric columns of a row their PHP types.
   *
   * @param array<string, mixed> $row Row as read
   *
   * @return array<string, mixed>
   */
  private function normalize(array $row): array {
    foreach (['id', 'user_id', 'absence_id', 'start_half', 'end_half'] as $column) {
      $row[$column] = (int) $row[$column];
    }
    foreach (['cancels_request_id', 'requested_by', 'decided_by'] as $column) {
      $row[$column] = $row[$column] === null ? null : (int) $row[$column];
    }
    $row['days'] = (float) $row['days'];
    return $row;
  }
}
