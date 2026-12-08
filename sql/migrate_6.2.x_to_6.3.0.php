<?php
declare(strict_types=1);

/**
 * TeamCal Neo migration script: 6.2.x -> 6.3.0
 *
 * 6.3.0 adds the approval workflow and splits the administration permission.
 * The script
 *
 *   - creates the table absence_requests (requests, decisions, reasons)
 *   - adds the column absences.pending_coverage ("pending requests count
 *     toward coverage" per absence type, default yes)
 *   - adds the permissions requestsview, requestsmanage and requestsall to
 *     every permission scheme and role: requestsview for all roles except
 *     Public, requestsmanage for the Administrator and for every role that
 *     may edit the calendars of the groups it manages
 *     (calendareditgroupmanaged), requestsall for the Administrator only.
 *     Permissions that are already stored are kept.
 *   - adds the permissions adminconfig, adminusers, admindatabase, adminlog,
 *     adminpermissions, admininfo and adminallowances to every permission
 *     scheme and role, copying the role's existing "admin" grant so no one
 *     loses access. The "admin" permission stays as the umbrella.
 *
 * Existing data is not changed. Absences that were entered before the
 * upgrade, including the ones marked with the "not approved" daynote, stay
 * as they are. Absence types with "approval required" use the request flow
 * from 6.3.0 on instead of writing the days directly; the script lists them.
 *
 * Usage (run from the application root):
 *
 *   php sql/migrate_6.2.x_to_6.3.0.php --dry-run          Check only, change nothing
 *   php sql/migrate_6.2.x_to_6.3.0.php --confirm-backup   Migrate
 *
 * The script is idempotent: every step checks whether it is still needed, so
 * running it again does nothing. It refuses to run on a database that is not
 * a 6.2.x database. Rollback: restore the backup made before.
 *
 * @package TeamCal Neo
 * @since   6.3.0
 */

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit("This script must be run from the command line.\n");
}

$root = dirname(__DIR__);
$opts = getopt('', ['confirm-backup', 'dry-run', 'help']);

if (isset($opts['help']) || (!isset($opts['dry-run']) && !isset($opts['confirm-backup']))) {
  echo <<<TXT
  TeamCal Neo migration 6.2.x -> 6.3.0

    php sql/migrate_6.2.x_to_6.3.0.php --dry-run
        Checks the database and lists the changes. Changes nothing.

    php sql/migrate_6.2.x_to_6.3.0.php --confirm-backup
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

function columnExists(PDO $db, string $table, string $column): bool {
  $q = $db->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
  $q->execute([$table, $column]);
  return (int) $q->fetchColumn() > 0;
}

//-----------------------------------------------------------------------------
// 1. Is this a 6.2.x database?
//-----------------------------------------------------------------------------
echo "TeamCal Neo migration 6.2.x -> 6.3.0" . ($dryRun ? ' (dry run)' : '') . "\n";
echo "Database: {$CONF['db_name']}, table prefix: '$P'\n\n";

$problems = [];
foreach (['users', 'roles', 'absences', 'absence_days', 'permissions', 'config'] as $table) {
  if (!tableExists($db, $P . $table)) {
    $problems[] = "Table {$P}$table is missing. This does not look like a TeamCal Neo 6.2.x database (check DB_PREFIX in .env).";
  }
}
if ($problems === []) {
  $q = $db->prepare("SELECT COUNT(*) FROM `{$P}config` WHERE `name` = 'colorScheme'");
  $q->execute();
  if ((int) $q->fetchColumn() === 0) {
    $problems[] = 'The 6.2 setting colorScheme is missing. Upgrade the database to 6.2.0 first (sql/migrate_6.1.x_to_6.2.0.php).';
  }
}
if ($problems !== []) {
  fwrite(STDERR, "Pre-flight check failed, nothing was changed:\n  - " . implode("\n  - ", $problems) . "\n");
  exit(1);
}
echo "Pre-flight checks passed: 6.2.x schema found.\n\n";

//-----------------------------------------------------------------------------
// 2. Steps. Each step says whether it is still needed; the SQL runs only then.
//-----------------------------------------------------------------------------
$requests = "{$P}absence_requests";
$perms    = "{$P}permissions";
$roles    = "{$P}roles";

/** Number of (scheme, role) pairs that lack the given permission. */
$missingPermission = function (string $permission) use ($db, $perms, $roles): int {
  $q = $db->prepare(
    "SELECT COUNT(*) FROM (SELECT DISTINCT `scheme` FROM `$perms`) s CROSS JOIN `$roles` r
     WHERE NOT EXISTS (SELECT 1 FROM `$perms` p WHERE p.`scheme` = s.`scheme` AND p.`role_id` = r.`id` AND p.`permission` = ?)"
  );
  $q->execute([$permission]);
  return (int) $q->fetchColumn();
};

/** INSERT ... SELECT that adds a permission for every scheme and role; $allowed is a SQL expression. */
$addPermission = fn(string $permission, string $allowed): string =>
  "INSERT IGNORE INTO `$perms` (`scheme`, `permission`, `role_id`, `allowed`)
   SELECT s.`scheme`, '$permission', r.`id`, $allowed
   FROM (SELECT DISTINCT `scheme` FROM `$perms`) s CROSS JOIN `$roles` r";

/** INSERT ... SELECT that adds a permission for every scheme and role, copying the role's "admin" grant. */
$copyAdminGrant = fn(string $permission): string =>
  "INSERT IGNORE INTO `$perms` (`scheme`, `permission`, `role_id`, `allowed`)
   SELECT s.`scheme`, '$permission', r.`id`,
     COALESCE((SELECT p.`allowed` FROM `$perms` p
       WHERE p.`scheme` = s.`scheme` AND p.`permission` = 'admin' AND p.`role_id` = r.`id` LIMIT 1), 0)
   FROM (SELECT DISTINCT `scheme` FROM `$perms`) s CROSS JOIN `$roles` r";

$steps = [];
$steps[] = [
  'title'  => "Create the table $requests",
  'needed' => fn() => !tableExists($db, $requests),
  'sql'    => fn() => <<<SQL
    CREATE TABLE `$requests` (
      `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      `user_id` int(10) unsigned NOT NULL,
      `absence_id` int(10) unsigned NOT NULL,
      `kind` enum('add', 'cancel') NOT NULL DEFAULT 'add',
      `cancels_request_id` bigint(20) unsigned DEFAULT NULL,
      `start_day` date NOT NULL,
      `end_day` date NOT NULL,
      `start_half` tinyint(1) NOT NULL DEFAULT 0,
      `end_half` tinyint(1) NOT NULL DEFAULT 0,
      `days` decimal(6, 2) NOT NULL DEFAULT 0.00,
      `status` enum('requested', 'approved', 'declined', 'cancelled') NOT NULL DEFAULT 'requested',
      `requested_by` int(10) unsigned DEFAULT NULL,
      `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
      `decided_by` int(10) unsigned DEFAULT NULL,
      `decided_at` timestamp NULL DEFAULT NULL,
      `decision_reason` varchar(255) NOT NULL DEFAULT '',
      `note` varchar(255) NOT NULL DEFAULT '',
      PRIMARY KEY (`id`),
      KEY `idx_status_user` (`status`, `user_id`),
      KEY `idx_user_start` (`user_id`, `start_day`),
      KEY `idx_absence` (`absence_id`),
      KEY `idx_cancels` (`cancels_request_id`),
      KEY `idx_requested_by` (`requested_by`),
      KEY `idx_decided_by` (`decided_by`),
      CONSTRAINT `chk_ar_range` CHECK (`end_day` >= `start_day`),
      CONSTRAINT `fk_ar_user` FOREIGN KEY (`user_id`) REFERENCES `{$P}users` (`id`) ON DELETE CASCADE,
      CONSTRAINT `fk_ar_absence` FOREIGN KEY (`absence_id`) REFERENCES `{$P}absences` (`id`) ON DELETE RESTRICT,
      CONSTRAINT `fk_ar_cancels` FOREIGN KEY (`cancels_request_id`) REFERENCES `$requests` (`id`) ON DELETE SET NULL,
      CONSTRAINT `fk_ar_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `{$P}users` (`id`) ON DELETE SET NULL,
      CONSTRAINT `fk_ar_decided_by` FOREIGN KEY (`decided_by`) REFERENCES `{$P}users` (`id`) ON DELETE SET NULL
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
    SQL,
];

$steps[] = [
  'title'  => "Add the column pending_coverage to {$P}absences",
  'needed' => fn() => !columnExists($db, "{$P}absences", 'pending_coverage'),
  'sql'    => fn() => "ALTER TABLE `{$P}absences` ADD COLUMN `pending_coverage` tinyint(1) NOT NULL DEFAULT 1 AFTER `takeover`",
];

$steps[] = [
  'title'  => 'Add the permission requestsview (all roles except Public)',
  'needed' => fn() => $missingPermission('requestsview') > 0,
  'sql'    => fn() => $addPermission('requestsview', 'IF(r.`id` = 3, 0, 1)'),
];

$steps[] = [
  'title'  => 'Add the permission requestsmanage (Administrator and roles that edit managed group calendars)',
  'needed' => fn() => $missingPermission('requestsmanage') > 0,
  'sql'    => fn() => $addPermission(
    'requestsmanage',
    "IF(r.`id` = 1 OR EXISTS (SELECT 1 FROM `$perms` m WHERE m.`scheme` = s.`scheme` AND m.`role_id` = r.`id` AND m.`permission` = 'calendareditgroupmanaged' AND m.`allowed` = 1), 1, 0)"
  ),
];

$steps[] = [
  'title'  => 'Add the permission requestsall (Administrator)',
  'needed' => fn() => $missingPermission('requestsall') > 0,
  'sql'    => fn() => $addPermission('requestsall', 'IF(r.`id` = 1, 1, 0)'),
];

$adminPermissions = [
  'adminconfig'      => 'Configuration',
  'adminusers'       => 'Users',
  'admindatabase'    => 'Database',
  'adminlog'         => 'Log',
  'adminpermissions' => 'Permissions',
  'admininfo'        => 'PHP Info',
  'adminallowances'  => 'Allowances',
];
foreach ($adminPermissions as $permission => $label) {
  $steps[] = [
    'title'  => "Add the permission $permission ($label), copying the admin grant",
    'needed' => fn() => $missingPermission($permission) > 0,
    'sql'    => fn() => $copyAdminGrant($permission),
  ];
}

$steps[] = [
  'title'  => 'Add the settings of the log type Absence (logged and shown)',
  'needed' => fn() => (int) $db->query("SELECT COUNT(*) FROM `{$P}config` WHERE `name` IN ('logAbsence', 'logfilterAbsence', 'logcolorAbsence')")->fetchColumn() < 3,
  'sql'    => fn() => "INSERT IGNORE INTO `{$P}config` (`name`, `value`) VALUES ('logAbsence', '1'), ('logfilterAbsence', '1'), ('logcolorAbsence', 'default')",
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
  echo $pending === 0 ? "Nothing to do. The database is already up to date.\n" : "Migration to 6.3.0 complete ($pending step(s) applied).\n";
}

//-----------------------------------------------------------------------------
// 3. Notice: behaviour change for absence types that need approval
//-----------------------------------------------------------------------------
$approval = $db->query("SELECT `name` FROM `{$P}absences` WHERE `approval_required` = 1 ORDER BY `name`")->fetchAll(PDO::FETCH_COLUMN);
if ($approval !== []) {
  echo "\nNOTICE: These absence types require approval: " . implode(', ', array_map('strval', $approval)) . ".\n";
  echo "From 6.3.0 on, entries of these types made by users without the right to edit the calendar\n";
  echo "create an approval request instead of being written to the calendar. Existing entries and\n";
  echo "their \"not approved\" daynotes are not converted.\n";
}
exit(0);
