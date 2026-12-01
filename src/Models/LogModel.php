<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use App\Models\ConfigModel;

/**
 * LogModel
 *
 * This class provides methods and properties for application log messages.
 *
 * @author George Lewe <george@lewe.com>
 * @copyright Copyright (c) 2014-2026 by George Lewe
 * @link https://www.lewe.com
 *
 * @package TeamCal Neo
 * @since 3.0.0
 */
class LogModel
{
  public ?int    $id        = null;
  public ?string $type      = null;
  public string  $timestamp = '';
  public string  $user      = '';
  public string  $event     = '';

  private PDO          $db;
  private string       $table = '';
  private ?ConfigModel $configModel     = null;

  //---------------------------------------------------------------------------
  /**
   * Constructor.
   *
   * @param PDO|null             $db
   * @param array<string, string>|null $conf
   * @param ConfigModel|null     $configObj
   */
  public function __construct(?PDO $db = null, ?array $conf = null, ?ConfigModel $configObj = null) {
    global $configModel, $CONF, $dbModel;

    $this->configModel     = $configObj ?? $configModel;
    $this->db    = $db ?? $dbModel->db;
    $this->table = $conf['db_table_log'] ?? $CONF['db_table_log'];
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes log records by date range.
   *
   * @param string $from ISO formatted start date
   * @param string $to   ISO formatted end date
   *
   * @return boolean Query result
   */
  public function delete(string $from = '', string $to = ''): bool {
    $query = $this->db->prepare('DELETE FROM ' . $this->table . ' WHERE (timestamp >= :from AND timestamp <= :to)');
    $query->bindParam(':from', $from);
    $query->bindParam(':to', $to);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Deletes all records.
   *
   * @return boolean Query result
   */
  public function deleteAll(): bool {
    $query = $this->db->prepare('TRUNCATE TABLE ' . $this->table);
    return $query->execute();
  }

  //---------------------------------------------------------------------------
  /**
   * Reads records by date range.
   *
   * @param string $sort           Sort order (ASC or DESC)
   * @param string $from           ISO formatted start date
   * @param string $to             ISO formatted end date
   * @param string $logtype        Type to search for
   * @param string $logsearchuser  User to search for
   * @param string $logsearchevent Event to search for
   *
   * @return array<int, array<string, mixed>> Array of records
   */
  public function read(string $sort = 'DESC', string $from = '', string $to = '', string $logtype = '%', string $logsearchuser = '%', string $logsearchevent = '%'): array {
    $records = array();
    $sort    = strtoupper($sort) === 'ASC' ? 'ASC' : 'DESC';
    $query   = $this->db->prepare('SELECT * FROM ' . $this->table . ' WHERE (timestamp >= :from AND timestamp <= :to AND type LIKE :type AND user LIKE :user AND event LIKE :event) ORDER BY timestamp ' . $sort);
    $query->bindParam(':from', $from);
    $query->bindParam(':to', $to);
    $query->bindParam(':type', $logtype);
    $query->bindParam(':user', $logsearchuser);
    $query->bindParam(':event', $logsearchevent);
    $query->execute();
    while ($row = $query->fetch()) {
      $records[] = $row;
    }
    return $records;
  }

  //---------------------------------------------------------------------------
  /**
   * Counts the records that match a filter (and an optional search term).
   *
   * @param array{from: string, to: string, type: string, user: string, event: string} $filter LIKE patterns as for read()
   * @param string[] $types  Types shown (e.g. 'logUser'); records of other types are left out
   * @param string   $search Text to find in any column, '' for none
   *
   * @return int
   */
  public function countEvents(array $filter, array $types, string $search = ''): int {
    [$where, $params] = $this->eventsWhere($filter, $types, $search);
    $query            = $this->db->prepare('SELECT COUNT(*) FROM ' . $this->table . ' WHERE ' . $where);
    $query->execute($params);
    return (int) $query->fetchColumn();
  }

  //---------------------------------------------------------------------------
  /**
   * Reads one page of the records that match a filter, for the log page's
   * server-side table.
   *
   * @param array{from: string, to: string, type: string, user: string, event: string} $filter LIKE patterns as for read()
   * @param string[] $types   Types shown (e.g. 'logUser')
   * @param string   $search  Text to find in any column, '' for none
   * @param string   $orderBy Column: timestamp, type, user, ip or event
   * @param string   $dir     ASC or DESC
   * @param int      $offset  First record (0-based)
   * @param int      $limit   Number of records
   *
   * @return array<int, array<string, mixed>>
   */
  public function readEvents(array $filter, array $types, string $search, string $orderBy, string $dir, int $offset, int $limit): array {
    if (!in_array($orderBy, ['timestamp', 'type', 'user', 'ip', 'event'], true)) {
      $orderBy = 'timestamp';
    }
    $dir              = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';
    [$where, $params] = $this->eventsWhere($filter, $types, $search);
    $sql              = 'SELECT * FROM ' . $this->table . ' WHERE ' . $where . ' ORDER BY `' . $orderBy . '` ' . $dir . ', id ' . $dir
      . ' LIMIT ' . max(0, $offset) . ', ' . max(1, min(1000, $limit));
    $query            = $this->db->prepare($sql);
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
  }

  //---------------------------------------------------------------------------
  /**
   * WHERE clause and parameters for countEvents()/readEvents().
   *
   * @param array{from: string, to: string, type: string, user: string, event: string} $filter
   * @param string[] $types
   *
   * @return array{0: string, 1: array<int, string>}
   */
  private function eventsWhere(array $filter, array $types, string $search): array {
    if ($types === []) {
      return ['1 = 0', []];
    }
    $where  = 'timestamp >= ? AND timestamp <= ? AND type LIKE ? AND user LIKE ? AND event LIKE ?'
      . ' AND type IN (' . implode(',', array_fill(0, count($types), '?')) . ')';
    $params = [$filter['from'], $filter['to'], $filter['type'], $filter['user'], $filter['event'], ...array_values($types)];
    if ($search !== '') {
      $like   = '%' . addcslashes($search, '%_\\') . '%';
      $where .= ' AND (timestamp LIKE ? OR type LIKE ? OR user LIKE ? OR ip LIKE ? OR event LIKE ?)';
      array_push($params, $like, $like, $like, $like, $like);
    }
    return [$where, $params];
  }

  //---------------------------------------------------------------------------
  /**
   * Creates a log record.
   *
   * @param string $type   Log type
   * @param string $user   Username
   * @param string $event  Event
   * @param string $object Additional object info
   *
   * @return boolean Query result
   */
  public function logEvent(string $type, string $user, string $event, string $object = ''): bool {
    global $LANG;
    $loglang = $this->configModel?->read("logLanguage") ?? '';
    if (empty($loglang)) {
      $loglang = 'english';
    }
    require_once WEBSITE_ROOT . '/src/Helpers/LanguageLoader.php';
    \App\Helpers\LanguageLoader::loadForController('log');
    $myEvent = (isset($LANG[$event]) ? $LANG[$event] : $event) . $object;
    if ($this->configModel?->read($type)) {
      $ts    = date("YmdHis");
      $ip    = $this->getClientIp();
      $query = $this->db->prepare('INSERT INTO ' . $this->table . ' (type, timestamp, ip, user, event) VALUES (:type, :timestamp, :ip, :user, :event)');
      $query->bindParam(':type', $type);
      $query->bindParam(':timestamp', $ts);
      $query->bindParam(':ip', $ip);
      $query->bindParam(':user', $user);
      $query->bindParam(':event', $myEvent);
      return $query->execute();
    }
    return false;
  }

  //---------------------------------------------------------------------------
  /**
   * Generates test log records with random data.
   *
   * @param int $count Number of test records to create
   *
   * @return boolean Query result
   */
  public function generateTestLogs(int $count): bool {
    $logTypes = ['logLogin', 'logUser', 'logCalendar', 'logConfig', 'logDatabase', 'logGroup', 'logImport', 'logLog', 'logMessage', 'logMonth', 'logMessage', 'logPermission', 'logRegion', 'logRegistration', 'logRole', 'logUpload'];
    $users    = ['admin', 'ccarl', 'dduck', 'einstein', 'sgonzales', 'phead', 'blightyear', 'mmouse', 'sman', 'mimouse'];
    $messages = [
      'User logged in',
      'User logged out',
      'Calendar updated',
      'Configuration changed',
      'Database operation',
      'Group modified',
      'Import completed',
      'Log accessed',
      'Message sent',
      'Month view accessed',
      'News posted',
      'Permission changed',
      'Region updated',
      'User registered',
      'Role assigned',
      'File uploaded'
    ];

    for ($i = 0; $i < $count; $i++) {
      $type      = $logTypes[array_rand($logTypes)];
      // NOSONAR - rand() is safe here: only used for generating non-sensitive test data
      $timestamp = date("YmdHis", (int) strtotime('-' . rand(0, 365) . ' days'));
      // NOSONAR - rand() is safe here: only used for generating non-sensitive test data
      $ip        = rand(1, 255) . '.' . rand(0, 255) . '.' . rand(0, 255) . '.' . rand(0, 255);
      $user      = $users[array_rand($users)];
      $event     = $messages[array_rand($messages)];

      $query = $this->db->prepare('INSERT INTO ' . $this->table . ' (type, timestamp, ip, user, event) VALUES (:type, :timestamp, :ip, :user, :event)');
      $query->bindParam(':type', $type);
      $query->bindParam(':timestamp', $timestamp);
      $query->bindParam(':ip', $ip);
      $query->bindParam(':user', $user);
      $query->bindParam(':event', $event);
      if (!$query->execute()) {
        return false;
      }
    }
    return true;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets event statistics grouped by date or hour and type.
   *
   * @param string   $from        ISO formatted start date
   * @param string   $to          ISO formatted end date
   * @param string[] $typeArray   Array of event types to include (e.g., ['Login', 'User'])
   * @param string   $granularity 'day' or 'hour'
   *
   * @return array<int, array<string, mixed>> Array of statistics with date/hour and counts per type
   */
  public function getStatistics(string $from = '', string $to = '', array $typeArray = [], string $granularity = 'day'): array {
    $stats = [];

    //
    // Build the type filter. Placeholder names are built from a re-indexed,
    // sequential-integer key (never the caller-supplied array's own keys),
    // since those keys land in the raw SQL text, not a bound value -
    // callers pass $_POST array data straight through (e.g. LogController's
    // $_POST['chk_statsTypes']), and PHP array keys from a POST field can
    // contain arbitrary attacker-chosen strings.
    //
    $typeFilter = '';
    $typeValues = [];
    $typeArrayValues = array_values($typeArray);
    if (!empty($typeArrayValues)) {
      $typePlaceholders = [];
      foreach ($typeArrayValues as $index => $type) {
        $placeholder = ':type' . $index;
        $typePlaceholders[] = $placeholder;
        $typeValues[$placeholder] = 'log' . $type;
      }
      $typeFilter = ' AND type IN (' . implode(', ', $typePlaceholders) . ')';
    }

    //
    // Whitelist the granularity value - it only ever selects between two
    // fixed SQL fragments, but validate explicitly rather than relying on
    // an implicit "anything but 'hour' means 'day'" fallback.
    //
    $allowedGranularities = ['day', 'hour'];
    if (!in_array($granularity, $allowedGranularities, true)) {
      $granularity = 'day';
    }

    $groupSql  = 'DATE(timestamp)';
    $formatSql = 'DATE(timestamp)';

    if ($granularity === 'hour') {
      $groupSql  = 'DATE_FORMAT(timestamp, \'%Y-%m-%d %H:00\')';
      $formatSql = 'DATE_FORMAT(timestamp, \'%Y-%m-%d %H:00\')';
    }

    //
    // Query to get counts grouped by date/hour and type
    //
    $sql = 'SELECT ' . $formatSql . ' as date, type, COUNT(*) as count 
            FROM ' . $this->table . ' 
            WHERE (timestamp >= :from AND timestamp <= :to)' . $typeFilter . '
            GROUP BY ' . $groupSql . ', type 
            ORDER BY ' . $groupSql . ' ASC';

    $query = $this->db->prepare($sql);
    $query->bindParam(':from', $from);
    $query->bindParam(':to', $to);

    foreach ($typeValues as $placeholder => $value) {
      $query->bindValue($placeholder, $value);
    }

    $query->execute();
    
    while ($row = $query->fetch()) {
      $stats[] = $row;
    }
    
    return $stats;
  }

  //---------------------------------------------------------------------------
  /**
   * Gets the earliest timestamp from the log table.
   *
   * @return string Earliest timestamp or '2004-01-01 00:00:00' as fallback
   */
  public function getMinTimestamp(): string {
    $sql = 'SELECT MIN(timestamp) as min_ts FROM ' . $this->table;
    $row = \App\Core\Db::query($this->db, $sql)->fetch(PDO::FETCH_ASSOC);
    return is_array($row) && $row['min_ts'] !== null ? (string) $row['min_ts'] : '2004-01-01 00:00:00';
  }

  //---------------------------------------------------------------------------
  /**
   * Determines the current client IP address.
   *
   * @return string
   */
  private function getClientIp(): string {
    if (getenv('HTTP_CLIENT_IP')) {
      $ipaddress = getenv('HTTP_CLIENT_IP');
    }
    elseif (getenv('HTTP_X_FORWARDED_FOR')) {
      $ipaddress = getenv('HTTP_X_FORWARDED_FOR');
    }
    elseif (getenv('HTTP_X_FORWARDED')) {
      $ipaddress = getenv('HTTP_X_FORWARDED');
    }
    elseif (getenv('HTTP_FORWARDED_FOR')) {
      $ipaddress = getenv('HTTP_FORWARDED_FOR');
    }
    elseif (getenv('HTTP_FORWARDED')) {
      $ipaddress = getenv('HTTP_FORWARDED');
    }
    elseif (getenv('REMOTE_ADDR')) {
      $ipaddress = getenv('REMOTE_ADDR');
    }
    else {
      $ipaddress = 'UNKNOWN';
    }
    return (string) $ipaddress;
  }
}
