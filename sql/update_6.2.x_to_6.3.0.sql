--
-- TeamCal Neo update script: 6.2.x -> 6.3.0
--
-- 6.3.0 adds the approval workflow and splits the administration permission:
--   * the table tcneo_absence_requests (requests, decisions, reasons)
--   * the column tcneo_absences.pending_coverage: "pending requests count
--     toward coverage" per absence type, default yes
--   * the permissions requestsview, requestsmanage and requestsall, for
--     every permission scheme and role: requestsview for all roles except
--     Public, requestsmanage for the Administrator and for every role that
--     may edit the calendars of the groups it manages
--     (calendareditgroupmanaged), requestsall for the Administrator only.
--     Permissions that are already stored are kept.
--   * the permissions adminconfig, adminusers, admindatabase, adminlog,
--     adminpermissions, admininfo and adminallowances, for every permission
--     scheme and role, copying the role's existing "admin" grant so no one
--     loses access. The "admin" permission stays as the umbrella. Existing
--     specific grants are kept.
--   * the settings of the log type "Absence" (logged and shown), which
--     absence types and requests are logged under
--
-- Existing data is not changed. Absences that were entered before the
-- upgrade, including the ones marked with the "not approved" daynote, stay
-- as they are. Absence types with "approval required" use the request flow
-- from 6.3.0 on instead of writing the days directly.
--
-- Make a full database backup first. Then use ONE of these ways:
--
--   A) Command line (recommended, checks the database first and can be run
--      again safely):
--
--        php sql/migrate_6.2.x_to_6.3.0.php --dry-run
--        php sql/migrate_6.2.x_to_6.3.0.php --confirm-backup
--
--   B) phpMyAdmin or another SQL client: run the statements below. They can
--      be run again: the column is only added when it is missing and the
--      permissions use INSERT IGNORE. If your tables do not use the prefix
--      "tcneo_" (DB_PREFIX in .env), replace it first (including the table
--      name in the information_schema check for pending_coverage).
--

CREATE TABLE IF NOT EXISTS `tcneo_absence_requests` (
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
  CONSTRAINT `fk_ar_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ar_absence` FOREIGN KEY (`absence_id`) REFERENCES `tcneo_absences` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_ar_cancels` FOREIGN KEY (`cancels_request_id`) REFERENCES `tcneo_absence_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ar_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `tcneo_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ar_decided_by` FOREIGN KEY (`decided_by`) REFERENCES `tcneo_users` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Add the column only when it is missing, so the file can be run again.
SET @tcneo_has_pending_coverage := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tcneo_absences'
    AND COLUMN_NAME = 'pending_coverage'
);
SET @tcneo_add_pending_coverage := IF(
  @tcneo_has_pending_coverage = 0,
  'ALTER TABLE `tcneo_absences` ADD COLUMN `pending_coverage` tinyint(1) NOT NULL DEFAULT 1 AFTER `takeover`',
  'DO 0'
);
PREPARE tcneo_stmt FROM @tcneo_add_pending_coverage;
EXECUTE tcneo_stmt;
DEALLOCATE PREPARE tcneo_stmt;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'requestsview', r.`id`, IF(r.`id` = 3, 0, 1)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'requestsmanage', r.`id`,
  IF(r.`id` = 1 OR EXISTS (
    SELECT 1 FROM `tcneo_permissions` p
    WHERE p.`scheme` = s.`scheme` AND p.`role_id` = r.`id` AND p.`permission` = 'calendareditgroupmanaged' AND p.`allowed` = 1
  ), 1, 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'requestsall', r.`id`, IF(r.`id` = 1, 1, 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'adminconfig', r.`id`,
  COALESCE((SELECT p.`allowed` FROM `tcneo_permissions` p
    WHERE p.`scheme` = s.`scheme` AND p.`permission` = 'admin' AND p.`role_id` = r.`id` LIMIT 1), 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'adminusers', r.`id`,
  COALESCE((SELECT p.`allowed` FROM `tcneo_permissions` p
    WHERE p.`scheme` = s.`scheme` AND p.`permission` = 'admin' AND p.`role_id` = r.`id` LIMIT 1), 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'admindatabase', r.`id`,
  COALESCE((SELECT p.`allowed` FROM `tcneo_permissions` p
    WHERE p.`scheme` = s.`scheme` AND p.`permission` = 'admin' AND p.`role_id` = r.`id` LIMIT 1), 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'adminlog', r.`id`,
  COALESCE((SELECT p.`allowed` FROM `tcneo_permissions` p
    WHERE p.`scheme` = s.`scheme` AND p.`permission` = 'admin' AND p.`role_id` = r.`id` LIMIT 1), 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'adminpermissions', r.`id`,
  COALESCE((SELECT p.`allowed` FROM `tcneo_permissions` p
    WHERE p.`scheme` = s.`scheme` AND p.`permission` = 'admin' AND p.`role_id` = r.`id` LIMIT 1), 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'admininfo', r.`id`,
  COALESCE((SELECT p.`allowed` FROM `tcneo_permissions` p
    WHERE p.`scheme` = s.`scheme` AND p.`permission` = 'admin' AND p.`role_id` = r.`id` LIMIT 1), 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
SELECT s.`scheme`, 'adminallowances', r.`id`,
  COALESCE((SELECT p.`allowed` FROM `tcneo_permissions` p
    WHERE p.`scheme` = s.`scheme` AND p.`permission` = 'admin' AND p.`role_id` = r.`id` LIMIT 1), 0)
FROM (SELECT DISTINCT `scheme` FROM `tcneo_permissions`) s
CROSS JOIN `tcneo_roles` r;

INSERT IGNORE INTO `tcneo_config` (`name`, `value`) VALUES ('logAbsence', '1'), ('logfilterAbsence', '1'), ('logcolorAbsence', 'default');
