--
-- TeamCal Neo update script: 6.0.x -> 6.1.0
--
-- 6.1.0 keeps the 6.0 tables and data. It replaces one index of the
-- absence_days table with a covering index for the calendar, statistics and
-- remainder queries that read many users at once.
--
-- Make a full database backup first. Then use ONE of these ways:
--
--   A) Command line (recommended, checks the database first and can be run
--      again safely):
--
--        php sql/migrate_6.0.x_to_6.1.0.php --dry-run
--        php sql/migrate_6.0.x_to_6.1.0.php --confirm-backup
--
--   B) No command line: log in as administrator, open Administration ->
--      Database -> Database structure, run the check and repair the missing
--      index. The old index idx_day stays; that does no harm.
--
--   C) phpMyAdmin or another SQL client: run the two statements below.
--      If your tables do not use the prefix "tcneo_" (DB_PREFIX in .env),
--      replace it first. The first statement fails if the index already
--      exists, the second one if idx_day was already removed - both mean
--      that this part is already done.
--

ALTER TABLE `tcneo_absence_days` ADD INDEX `idx_day_user_absence` (`day`, `user_id`, `absence_id`);
ALTER TABLE `tcneo_absence_days` DROP INDEX `idx_day`;
