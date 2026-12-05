<?php
declare(strict_types=1);

/**
 * TeamCal Neo migration script: 6.1.x -> 6.2.0
 *
 * 6.2.0 has one page layout, so the menu position setting is gone. The script
 * deletes its stored values:
 *
 *   config:               the row "defaultMenu"
 *   user_option:          the option "defaultMenu" of all users
 *   archive_user_option:  the option "defaultMenu" of all archived users
 *
 * It also adds the new setting "colorScheme" with the value "classic". A value
 * that is already stored is kept.
 *
 * The deletes are cleanup only: 6.2.0 ignores rows that are left behind.
 *
 * Usage (run from the application root):
 *
 *   php sql/migrate_6.1.x_to_6.2.0.php --dry-run          Check only, change nothing
 *   php sql/migrate_6.1.x_to_6.2.0.php --confirm-backup   Migrate
 *
 * The script is idempotent: every step checks whether it is still needed, so
 * running it again does nothing. It refuses to run on a database that is not
 * a 6.1.x database. Rollback: restore the backup made before.
 *
 * @package TeamCal Neo
 * @since   6.2.0
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit("This script must be run from the command line.\n");
}

$root = dirname(__DIR__);
$opts = getopt('', ['confirm-backup', 'dry-run', 'help']);

if (isset($opts['help']) || (!isset($opts['dry-run']) && !isset($opts['confirm-backup']))) {
  echo <<<TXT
  TeamCal Neo migration 6.1.x -> 6.2.0

    php sql/migrate_6.1.x_to_6.2.0.php --dry-run
        Checks the database and lists the changes. Changes nothing.

    php sql/migrate_6.1.x_to_6.2.0.php --confirm-backup
        Applies the changes. Only use this after you have made a full
        database backup - the flag is your confirmation that you did.

  TXT;
  exit(isset($opts['help']) ? 0 : 1);
}
$dryRun = isset($opts['dry-run']);

//-----------------------------------------------------------------------------
// Bootstrap: database credentials from .env / config.db.php
//-----------------------------------------------------------------------------
define('VALID_ROOT', 1);
$CONF = [];
if (is_file($root . '/vendor/autoload.php')) {
  require $root . '/vendor/autoload.php';
}
if (is_file($root . '/.env') && class_exists('Dotenv\Dotenv')) {
  Dotenv\Dotenv::createImmutable($root)->safeLoad();
}
require $root . '/config/config.db.php';

$P   = (string) $CONF['db_table_prefix'];
$dsn = 'mysql:' . (!empty($CONF['db_socket'])
    ? 'unix_socket=' . $CONF['db_socket']
    : 'host=' . $CONF['db_server'] . (!empty($CONF['db_port']) ? ';port=' . $CONF['db_port'] : ''))
  . ';dbname=' . $CONF['db_name'] . ';charset=utf8mb4';

try {
  $db = new PDO($dsn, (string) $CONF['db_user'], (string) $CONF['db_pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
  ]);
}
catch (PDOException $e) {
  fwrite(STDERR, 'Cannot connect to the database: ' . $e->getMessage() . "\n");
  exit(1);
}

//-----------------------------------------------------------------------------
// Helpers
//-----------------------------------------------------------------------------

function tableExists(PDO $db, string $table): bool {
  $q = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
  $q->execute([$table]);
  return (int) $q->fetchColumn() > 0;
}

/** @return list<string> Columns of an index in order, [] if the index does not exist */
function indexColumns(PDO $db, string $table, string $index): array {
  $q = $db->prepare('SELECT column_name FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? ORDER BY seq_in_index');
  $q->execute([$table, $index]);
  return array_map('strval', $q->fetchAll(PDO::FETCH_COLUMN));
}

function rowCount(PDO $db, string $table, string $column): int {
  return (int) $db->query("SELECT COUNT(*) FROM `$table` WHERE `$column` = 'defaultMenu'")->fetchColumn();
}

//-----------------------------------------------------------------------------
// 1. Is this a 6.1.x database?
//-----------------------------------------------------------------------------
echo "TeamCal Neo migration 6.1.x -> 6.2.0" . ($dryRun ? ' (dry run)' : '') . "\n";
echo "Database: {$CONF['db_name']}, table prefix: '$P'\n\n";

$problems = [];
foreach (['users', 'absence_days', 'config', 'user_option', 'archive_user_option'] as $table) {
  if (!tableExists($db, $P . $table)) {
    $problems[] = "Table {$P}$table is missing. This does not look like a TeamCal Neo 6.1.x database (check DB_PREFIX in .env).";
  }
}
if ($problems === [] && indexColumns($db, $P . 'absence_days', 'idx_day_user_absence') === []) {
  $problems[] = 'The 6.1 index of the absence days is missing. Upgrade the database to 6.1.0 first (sql/migrate_6.0.x_to_6.1.0.php, see doc/UPGRADEINFO.md).';
}
if ($problems !== []) {
  fwrite(STDERR, "Pre-flight check failed, nothing was changed:\n  - " . implode("\n  - ", $problems) . "\n");
  exit(1);
}
echo "Pre-flight checks passed: 6.1.x schema found.\n\n";

//-----------------------------------------------------------------------------
// 2. Steps. Each step says whether it is still needed; the SQL runs only then.
//-----------------------------------------------------------------------------
$steps = [];
foreach (['config' => 'name', 'user_option' => 'option', 'archive_user_option' => 'option'] as $table => $column) {
  $steps[] = [
    'title'  => "Delete the removed setting defaultMenu from {$P}$table",
    'needed' => fn() => rowCount($db, $P . $table, $column) > 0,
    'sql'    => fn() => "DELETE FROM `{$P}$table` WHERE `$column` = 'defaultMenu'",
  ];
}

$configTable = "{$P}config";
$steps[] = [
  'title'  => "Add the new setting colorScheme to $configTable",
  'needed' => fn() => (int) $db->query("SELECT COUNT(*) FROM `$configTable` WHERE `name` = 'colorScheme'")->fetchColumn() === 0,
  'sql'    => fn() => "INSERT INTO `$configTable` (`name`, `value`) VALUES ('colorScheme', 'classic')",
];

$pending = 0;
foreach ($steps as $i => $step) {
  $needed = ($step['needed'])();
  printf("%d. %s: %s\n", $i + 1, $step['title'], $needed ? ($dryRun ? 'needed' : 'applying ...') : 'already done');
  if (!$needed) {
    continue;
  }
  $pending++;
  if ($dryRun) {
    continue;
  }
  try {
    $db->exec(($step['sql'])());
  }
  catch (PDOException $e) {
    fwrite(STDERR, "   FAILED: " . $e->getMessage() . "\n   The steps before this one were applied. Fix the cause and run the script again; restore the backup if needed.\n");
    exit(1);
  }
  if (($step['needed'])()) {
    fwrite(STDERR, "   FAILED: the change is not visible in the database after applying it.\n");
    exit(1);
  }
  echo "   done\n";
}

echo "\n";
if ($dryRun) {
  echo $pending === 0 ? "Dry run - nothing was changed. The database is already up to date.\n" : "Dry run - nothing was changed. $pending step(s) to apply with --confirm-backup.\n";
}
else {
  echo $pending === 0 ? "Nothing to do. The database is already up to date.\n" : "Migration to 6.2.0 complete ($pending step(s) applied).\n";
}
exit(0);
