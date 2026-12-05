--
-- TeamCal Neo update script: 6.1.x -> 6.2.0
--
-- 6.2.0 has one page layout, so the menu position setting is gone. The DELETE
-- statements remove its stored values. This is cleanup only: 6.2.0 ignores
-- rows that are left behind. The INSERT statement adds the new setting
-- "colorScheme"; a value that is already stored is kept.
--
-- Make a full database backup first. Then use ONE of these ways:
--
--   A) Command line (recommended, checks the database first and can be run
--      again safely):
--
--        php sql/migrate_6.1.x_to_6.2.0.php --dry-run
--        php sql/migrate_6.1.x_to_6.2.0.php --confirm-backup
--
--   B) phpMyAdmin or another SQL client: run the statements below.
--      If your tables do not use the prefix "tcneo_" (DB_PREFIX in .env),
--      replace it first.
--

DELETE FROM `tcneo_config` WHERE `name` = 'defaultMenu';
DELETE FROM `tcneo_user_option` WHERE `option` = 'defaultMenu';
DELETE FROM `tcneo_archive_user_option` WHERE `option` = 'defaultMenu';
INSERT IGNORE INTO `tcneo_config` (`name`, `value`) VALUES ('colorScheme', 'classic');
