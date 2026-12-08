-- TeamCal Neo sample/demo database (6.1.0)
--
-- Same schema as sql/basic.sql (see that file's header for the full list of
-- conventions this redesign applies) with demo data: 3 regions, 9 absence
-- types, 4 groups, 3 patterns, 13 users (admin + 12 demo accounts), sample
-- attachments/log history/permissions/options/requests/daynotes. Sample absence days
-- (tcneo_absence_days) cover 2026-10-01 through 2027-03-31 for all demo
-- users and absence types; log activity covers Oct - Dec 2026.
-- Holiday/calendar overrides (tcneo_calendar_days) remain empty.
--
-- One fix made while rebuilding this file: the previous dump repeated the
-- same 400 demo tcneo_log rows three times in a row (1200 total, byte-
-- identical across all three copies) - almost certainly an export-tool
-- duplication bug, not intentional volume. Deduplicated to the single
-- 400-row set here.

SET
  SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

START TRANSACTION;

SET
  time_zone = "+00:00";

SET FOREIGN_KEY_CHECKS = 0;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT = @@CHARACTER_SET_CLIENT */
;

/*!40101 SET @OLD_CHARACTER_SET_RESULTS = @@CHARACTER_SET_RESULTS */
;

/*!40101 SET @OLD_COLLATION_CONNECTION = @@COLLATION_CONNECTION */
;

/*!40101 SET NAMES utf8mb4 */
;

--
-- Database: `tcneo`
--
-- --------------------------------------------------------
--
-- Table structure for table `tcneo_roles`
--
DROP TABLE IF EXISTS `tcneo_roles`;

CREATE TABLE `tcneo_roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(40) NOT NULL DEFAULT '',
  `description` varchar(100) NOT NULL DEFAULT '',
  `color` varchar(40) NOT NULL DEFAULT 'default',
  `created` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_name` (`name`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 6;

--
-- Dumping data for table `tcneo_roles`
--
INSERT INTO
  `tcneo_roles` (`id`, `name`, `description`, `color`, `created`, `updated`)
VALUES
  (1, 'Administrator', 'Application administrator', 'danger', '2026-09-28 18:11:39', '2026-09-28 18:11:39'),
  (2, 'User', 'Standard role for logged in users', 'primary', '2026-09-28 18:11:39', '2026-09-28 18:11:39'),
  (3, 'Public', 'All users not logged in', 'secondary', '2026-09-28 18:11:39', '2026-09-28 18:11:39'),
  (4, 'Manager', 'Group manager role', 'warning', '2026-09-29 06:32:01', '2026-09-29 06:32:10'),
  (5, 'Instructor', 'Instructor role', 'success', '2026-09-29 06:34:15', '2026-09-29 06:34:15');

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_regions`
--
DROP TABLE IF EXISTS `tcneo_regions`;

CREATE TABLE `tcneo_regions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(40) NOT NULL DEFAULT '',
  `description` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_name` (`name`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 4;

--
-- Dumping data for table `tcneo_regions`
--
INSERT INTO
  `tcneo_regions` (`id`, `name`, `description`)
VALUES
  (1, 'Default', 'Default Region'),
  (2, 'Canada', 'Canada Region'),
  (3, 'Germany', 'Germany Region');

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_region_role`
--
DROP TABLE IF EXISTS `tcneo_region_role`;

CREATE TABLE `tcneo_region_role` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `region_id` int(10) unsigned NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  `access` varchar(4) NOT NULL DEFAULT 'edit',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_region_role` (`region_id`, `role_id`),
  CONSTRAINT `fk_rr_region` FOREIGN KEY (`region_id`) REFERENCES `tcneo_regions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rr_role` FOREIGN KEY (`role_id`) REFERENCES `tcneo_roles` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_holidays`
--
DROP TABLE IF EXISTS `tcneo_holidays`;

CREATE TABLE `tcneo_holidays` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(40) NOT NULL DEFAULT '',
  `description` varchar(100) NOT NULL DEFAULT '',
  `color` varchar(6) NOT NULL DEFAULT '000000',
  `bgcolor` varchar(6) NOT NULL DEFAULT 'ffffff',
  `businessday` tinyint(1) NOT NULL DEFAULT 0,
  `noabsence` tinyint(1) NOT NULL DEFAULT 0,
  `keepweekendcolor` tinyint(1) NOT NULL DEFAULT 0,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_name` (`name`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 6;

--
-- Dumping data for table `tcneo_holidays`
--
INSERT INTO
  `tcneo_holidays` (
    `id`,
    `name`,
    `description`,
    `color`,
    `bgcolor`,
    `businessday`,
    `noabsence`,
    `keepweekendcolor`,
    `is_system`
  )
VALUES
  (1, 'Business Day', 'Regular business day', '000000', 'ffffff', 1, 0, 0, 1),
  (2, 'Saturday', 'Regular weekend day (Saturday)', '000000', 'fcfc9a', 1, 0, 0, 1),
  (3, 'Sunday', 'Regular weekend day (Sunday)', '000000', 'fcfc9a', 0, 0, 0, 1),
  (4, 'Public Holiday', 'Public bank holidays', '000000', 'EBAAAA', 0, 0, 0, 0),
  (5, 'School Holiday', 'School holidays', '000000', 'BFFFDF', 1, 0, 1, 0);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_absences`
--
DROP TABLE IF EXISTS `tcneo_absences`;

CREATE TABLE `tcneo_absences` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `symbol` char(1) NOT NULL DEFAULT 'A',
  `icon` varchar(40) NOT NULL,
  `color` varchar(6) NOT NULL,
  `bgcolor` varchar(6) NOT NULL,
  `bgtrans` tinyint(1) NOT NULL DEFAULT 0,
  `factor` float NOT NULL,
  `allowance` float NOT NULL,
  `allowmonth` float NOT NULL,
  `allowweek` float NOT NULL,
  `counts_as` int(10) unsigned DEFAULT NULL,
  `show_in_remainder` tinyint(1) NOT NULL,
  `show_totals` tinyint(1) NOT NULL,
  `approval_required` tinyint(1) NOT NULL,
  `counts_as_present` tinyint(1) NOT NULL,
  `manager_only` tinyint(1) NOT NULL,
  `hide_in_profile` tinyint(1) NOT NULL,
  `confidential` tinyint(1) NOT NULL,
  `takeover` tinyint(1) NOT NULL,
  `pending_coverage` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_counts_as` (`counts_as`),
  CONSTRAINT `fk_absences_counts_as` FOREIGN KEY (`counts_as`) REFERENCES `tcneo_absences` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 10;

--
-- Dumping data for table `tcneo_absences`
--
INSERT INTO
  `tcneo_absences` (`id`, `name`, `symbol`, `icon`, `color`, `bgcolor`, `bgtrans`, `factor`, `allowance`, `allowmonth`, `allowweek`, `counts_as`, `show_in_remainder`, `show_totals`, `approval_required`, `counts_as_present`, `manager_only`, `hide_in_profile`, `confidential`, `takeover`)
VALUES
  (1, 'Vacation', 'V', 'fa-solid fa-umbrella-beach', 'FFEE00', 'FC3737', 0, 1, 20, 0, 0, NULL, 1, 1, 1, 0, 0, 0, 0, 0),
  (2, 'Sick', 'S', 'fa-solid fa-ambulance', '8C208C', 'FFCCFF', 0, 1, 24, 0, 0, NULL, 1, 0, 0, 0, 0, 0, 1, 0),
  (3, 'Day Off', 'F', 'fa-solid fa-mug-saucer', '1A5C00', '00FF00', 0, 1, 12, 0, 0, 1, 1, 1, 0, 0, 0, 1, 0, 0),
  (4, 'Duty Trip', 'D', 'fa-solid fa-plane-departure', 'A35D12', 'FFDB9E', 0, 1, 20, 0, 0, NULL, 0, 0, 0, 0, 0, 0, 0, 0),
  (5, 'Home Office', 'H', 'fa-solid fa-house', '2717B5', 'D6F5FF', 0, 1, 0, 4, 1, NULL, 0, 0, 0, 1, 0, 0, 0, 0),
  (6, 'Not Present', 'N', 'fa-solid fa-rectangle-xmark', 'FF0000', 'C0C0C0', 0, 1, 0, 0, 0, NULL, 0, 0, 0, 0, 1, 1, 1, 0),
  (7, 'Training', 'T', 'fa-solid fa-book-open-reader', 'FFFFFF', '6495ED', 0, 1, 10, 0, 0, NULL, 0, 0, 0, 0, 0, 0, 0, 0),
  (8, 'Tentative Absence', 'A', 'fa-solid fa-circle-question', '5E5E5E', 'EFEFEF', 0, 1, 0, 0, 0, NULL, 0, 1, 0, 0, 0, 0, 0, 0),
  (9, 'Half day', 'H', 'fa-solid fa-star-half-stroke', 'A10000', 'FFAAAA', 0, 1, 0, 0, 0, 1, 1, 1, 0, 0, 0, 0, 0, 0);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_groups`
--
DROP TABLE IF EXISTS `tcneo_groups`;

CREATE TABLE `tcneo_groups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(40) NOT NULL DEFAULT '',
  `description` varchar(100) NOT NULL DEFAULT '',
  `avatar` varchar(255) NOT NULL DEFAULT 'default_group.png',
  `minpresent` smallint(6) NOT NULL DEFAULT 0,
  `maxabsent` smallint(6) NOT NULL DEFAULT 9999,
  `minpresentwe` smallint(6) NOT NULL DEFAULT 0,
  `maxabsentwe` smallint(6) NOT NULL DEFAULT 9999,
  PRIMARY KEY (`id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 5;

--
-- Dumping data for table `tcneo_groups`
--
INSERT INTO
  `tcneo_groups` (`id`, `name`, `description`, `avatar`, `minpresent`, `maxabsent`, `minpresentwe`, `maxabsentwe`)
VALUES
  (1, 'Detectives', 'Famous detectives', 'group_1.png', 0, 9999, 0, 9999),
  (2, 'Scientists', 'Famous scientists', 'group_2.png', 0, 9999, 0, 9999),
  (3, 'Mythology', 'Mythology Characters', 'group_3.png', 0, 9999, 0, 9999),
  (4, 'Pilots', 'Famous pilots', 'group_4.png', 0, 9999, 0, 9999);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_absence_group`
--
DROP TABLE IF EXISTS `tcneo_absence_group`;

CREATE TABLE `tcneo_absence_group` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `absence_id` int(10) unsigned NOT NULL,
  `group_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_absence_group` (`absence_id`, `group_id`),
  CONSTRAINT `fk_ag_absence` FOREIGN KEY (`absence_id`) REFERENCES `tcneo_absences` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ag_group` FOREIGN KEY (`group_id`) REFERENCES `tcneo_groups` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 37;

--
-- Dumping data for table `tcneo_absence_group`
--
INSERT INTO
  `tcneo_absence_group` (`absence_id`, `group_id`)
VALUES
  (1, 1), (1, 2), (1, 3), (1, 4),
  (2, 1), (2, 2), (2, 3), (2, 4),
  (3, 1), (3, 2), (3, 3), (3, 4),
  (4, 1), (4, 2), (4, 3), (4, 4),
  (5, 1), (5, 2), (5, 3), (5, 4),
  (6, 1), (6, 2), (6, 3), (6, 4),
  (7, 1), (7, 2), (7, 3), (7, 4),
  (8, 1), (8, 2), (8, 3), (8, 4),
  (9, 1), (9, 2), (9, 3), (9, 4);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_patterns`
--
DROP TABLE IF EXISTS `tcneo_patterns`;

CREATE TABLE `tcneo_patterns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(40) DEFAULT NULL,
  `description` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 4;

--
-- Dumping data for table `tcneo_patterns`
--
INSERT INTO
  `tcneo_patterns` (`id`, `name`, `description`)
VALUES
  (1, 'Home Office Mo We Fr', 'The official home office schedule for group A'),
  (2, 'Home Office Tu Th', 'The official home office schedule for group B'),
  (3, 'Training Week', '4 days of training - 1 day off');

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_pattern_days`
--
DROP TABLE IF EXISTS `tcneo_pattern_days`;

CREATE TABLE `tcneo_pattern_days` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pattern_id` int(10) unsigned NOT NULL,
  `weekday` tinyint(3) unsigned NOT NULL COMMENT '1=Monday..7=Sunday (ISO-8601)',
  `absence_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pattern_weekday` (`pattern_id`, `weekday`),
  CONSTRAINT `fk_pd_pattern` FOREIGN KEY (`pattern_id`) REFERENCES `tcneo_patterns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pd_absence` FOREIGN KEY (`absence_id`) REFERENCES `tcneo_absences` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_pd_weekday` CHECK (`weekday` BETWEEN 1 AND 7)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data for table `tcneo_pattern_days`
--
INSERT INTO
  `tcneo_pattern_days` (`pattern_id`, `weekday`, `absence_id`)
VALUES
  (1, 1, 5), (1, 3, 5), (1, 5, 5),
  (2, 2, 5), (2, 4, 5),
  (3, 1, 7), (3, 2, 7), (3, 3, 7), (3, 4, 7), (3, 5, 3);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_users`
--
DROP TABLE IF EXISTS `tcneo_users`;

CREATE TABLE `tcneo_users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(40) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `firstname` varchar(80) DEFAULT NULL,
  `lastname` varchar(80) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `order_key` varchar(80) NOT NULL DEFAULT '0',
  `role_id` int(10) unsigned NOT NULL DEFAULT 2,
  `locked` tinyint(1) NOT NULL DEFAULT 0,
  `hidden` tinyint(1) NOT NULL DEFAULT 0,
  `onhold` tinyint(1) NOT NULL DEFAULT 0,
  `verify` tinyint(1) NOT NULL DEFAULT 0,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `bad_logins` tinyint(4) NOT NULL DEFAULT 0,
  `bad_logins_start` int(10) unsigned NOT NULL DEFAULT 0,
  `grace_start` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `last_pw_change` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `last_login` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `created` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `oidc_sub` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_oidc_sub` (`oidc_sub`),
  KEY `idx_lastname_firstname` (`lastname`, `firstname`),
  KEY `idx_role_lastname_firstname` (`role_id`, `lastname`, `firstname`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `tcneo_roles` (`id`) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 14;

--
-- Dumping data for table `tcneo_users`
--
INSERT INTO
  `tcneo_users` (
    `id`,
    `username`,
    `password`,
    `firstname`,
    `lastname`,
    `email`,
    `order_key`,
    `role_id`,
    `locked`,
    `hidden`,
    `onhold`,
    `verify`,
    `is_system`,
    `bad_logins`,
    `grace_start`,
    `last_pw_change`,
    `last_login`,
    `created`,
    `oidc_sub`
  )
VALUES
  (1, 'admin', '$2y$10$4E4xGXbIs1ldd.aN/knENOF/YTenqHylHhrErESXfBDIBIF/1FT2.', '', 'Admin', 'webmaster@yourserver.com', '0', 1, 0, 0, 0, 0, 1, 0, '2024-01-01 00:00:00', '2024-09-07 19:12:50', '2024-09-19 20:33:29', '2022-01-01 00:00:00', NULL),
  (2, 'inewton', '$2y$10$1jG7rgdi/5DMd.EliIn7geeyUAGFEaFg.vwS2JunJqzPlugqYttVq', 'Isaac', 'Newton', 'inewton@yourserver.com', '0', 4, 0, 0, 0, 0, 0, 0, '2024-01-01 00:00:00', '2024-09-07 19:10:55', '2024-09-13 19:46:59', '2022-01-01 00:00:00', NULL),
  (3, 'athene', '$2y$10$TUyhn0BH7IqlKhqfwflsjOtCvaeEC3BaMR7rn3N6YnprXJ37gK9Iq', 'Athene', 'Wisdom', 'athene@yourserver.com', '0', 2, 0, 0, 0, 0, 0, 0, '2024-01-01 00:00:00', '2024-09-07 19:11:07', '2024-09-15 13:23:16', '2022-01-01 00:00:00', NULL),
  (4, 'alupin', '$2y$10$uk6Z5XPZW24vMTjnqY/wJOS2GEO4dDBvioQynKVB0ydpXBt0m8Jzy', 'Arsene', 'Lupin', 'alupin@yourserver.com', '0', 2, 0, 0, 0, 0, 0, 0, '2024-01-01 00:00:00', '2024-09-07 19:09:35', '2024-09-07 19:11:40', '2022-01-01 00:00:00', NULL),
  (5, 'einstein', '$2y$12$KLGhFSEU0s2tLaAn/nPXV.LIjXTyGOOWJCsD93Wby3bnxomAgnmdq', 'Albert', 'Einstein', 'einstein@mydomain.com', '0', 2, 0, 0, 0, 0, 0, 0, '2024-01-01 00:00:00', '2024-09-07 19:01:14', '2024-09-07 18:19:45', '2024-09-07 18:05:30', NULL),
  (6, 'jmarple', '$2y$12$G.7rNZsNjLLj3u.qks3WmetqDnJ8DGnQhHjI8AGo1n1vyAC5pS0K6', 'Jane', 'Marple', 'jmarple@yourserver.com', '0', 2, 1, 1, 1, 1, 0, 0, '2024-01-01 00:00:00', '2024-01-01 00:00:00', '2024-01-01 00:00:00', '2022-01-01 00:00:00', NULL),
  (7, 'sherlock', '$2y$10$F5zJ9zNVwzdzuHS9kpser.9.m6BX2mfN8731lLQS/itng0mQ8RmXS', 'Sherlock', 'Holmes', 'sherlock@yourserver.com', '0', 4, 0, 0, 0, 0, 0, 0, '2024-01-01 00:00:00', '2024-09-07 19:10:24', '2024-07-25 11:04:43', '2022-01-01 00:00:00', NULL),
  (8, 'mcurie', '$2y$10$lb0jBg3ZALcRp/kn/BDKZu1XAcjaWZHSs/FNuMDgNF01CLS.ZZJ1e', 'Marie', 'Curie', 'mcurie@yourserver.com', '0', 2, 0, 0, 0, 0, 0, 0, '2024-01-01 00:00:00', '2024-09-07 19:10:09', '2024-01-01 00:00:00', '2022-01-01 00:00:00', NULL),
  (9, 'zeuss', '$2y$10$YrHxbqRxuvHiusc/iu41ReU1.cB2edXQswMq/329yJ5LHrkV9ju0C', 'Zeuss', 'Lightning', 'zeuss@yourserver.com', '0', 4, 0, 0, 0, 0, 0, 0, '2024-01-01 00:00:00', '2024-09-07 19:09:52', '2024-01-01 00:00:00', '2022-01-01 00:00:00', NULL),
  (10, 'hermes', '$2y$10$oLamGsMZIsSKnOexjSq..O9kDgBh8.cCp9zQIFeND9eg76HeM/zVi', 'Hermes', 'Speed', 'hermes@yourserver.com', '0', 2, 0, 0, 0, 0, 0, 0, '2024-01-01 00:00:00', '2024-09-07 19:10:41', '2024-09-13 19:51:06', '2022-01-01 00:00:00', NULL),
  (11, 'richthofen', '$2y$12$x1.Jz0dMtsCGAPIzRJIYlupQlWEyYObT2kXD8EXki5t551GTGczjy', 'Manfred', 'von Richthofen', 'richthofen@yourserver.com', '0', 4, 0, 0, 0, 0, 0, 0, '1900-01-01 00:00:00', '2026-09-30 17:22:42', '1900-01-01 00:00:00', '2026-09-30 17:22:42', NULL),
  (12, 'aearhart', '$2y$12$UxwUMVdpd7tBSpEac.kBMOzKvOEE1r.jcNYQntnympMhG7VsYvQRu', 'Amelia', 'Earhart', 'aearhart@yourserver.com', '0', 2, 0, 0, 0, 0, 0, 0, '1900-01-01 00:00:00', '2026-09-30 17:28:48', '1900-01-01 00:00:00', '2026-09-30 17:28:48', NULL),
  (13, 'cyeager', '$2y$12$MIjX5Bor/grkVDP3Ryiyy.Rp/vTxIME29i/n5gDrloAvVvo2CcqNK', 'Chuck', 'Yeager', 'cyeager@yourserver.com', '0', 2, 0, 0, 0, 0, 0, 0, '1900-01-01 00:00:00', '2026-09-30 17:35:31', '1900-01-01 00:00:00', '2026-09-30 17:35:31', NULL);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_calendar_days`
--
DROP TABLE IF EXISTS `tcneo_calendar_days`;

CREATE TABLE `tcneo_calendar_days` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `region_id` int(10) unsigned NOT NULL,
  `day` date NOT NULL,
  `holiday_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_region_day` (`region_id`, `day`),
  KEY `idx_day` (`day`),
  CONSTRAINT `fk_cd_region` FOREIGN KEY (`region_id`) REFERENCES `tcneo_regions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cd_holiday` FOREIGN KEY (`holiday_id`) REFERENCES `tcneo_holidays` (`id`) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_absence_days`
--
DROP TABLE IF EXISTS `tcneo_absence_days`;

CREATE TABLE `tcneo_absence_days` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `day` date NOT NULL,
  `absence_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_day` (`user_id`, `day`),
  KEY `idx_day_user_absence` (`day`, `user_id`, `absence_id`),
  KEY `idx_absence` (`absence_id`),
  CONSTRAINT `fk_ad_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ad_absence` FOREIGN KEY (`absence_id`) REFERENCES `tcneo_absences` (`id`) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_absence_requests`
--
-- Approval workflow (6.3.0). One row per request: a date range, one absence
-- type, one decision. tcneo_absence_days stays the source of truth for the
-- calendar and only ever holds approved days; a request is materialised
-- there when it is approved. `kind` 'cancel' asks to remove days of an
-- approved request (`cancels_request_id`). `start_half`/`end_half` = only
-- half a day on the first/last day. `days` is the allowance count of the
-- request. Deleting the user deletes the requests (ownership FK); the
-- requesting or deciding user may be deleted without losing the request.
--
DROP TABLE IF EXISTS `tcneo_absence_requests`;

CREATE TABLE `tcneo_absence_requests` (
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

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_allowances`
--
DROP TABLE IF EXISTS `tcneo_allowances`;

CREATE TABLE `tcneo_allowances` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `absence_id` int(10) unsigned NOT NULL,
  `carryover` smallint(6) NOT NULL DEFAULT 0,
  `allowance` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_absence` (`user_id`, `absence_id`),
  CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_al_absence` FOREIGN KEY (`absence_id`) REFERENCES `tcneo_absences` (`id`) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 92;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_attachments`
--
DROP TABLE IF EXISTS `tcneo_attachments`;

CREATE TABLE `tcneo_attachments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `uploader_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_filename` (`filename`),
  CONSTRAINT `fk_att_uploader` FOREIGN KEY (`uploader_id`) REFERENCES `tcneo_users` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 13;

--
-- Dumping data for table `tcneo_attachments`
--
INSERT INTO
  `tcneo_attachments` (`id`, `filename`, `uploader_id`)
VALUES
  (1, 'logo-16.png', 1),
  (2, 'logo-22.png', 1),
  (3, 'logo-32.png', 1),
  (4, 'logo-48.png', 1),
  (5, 'logo-64.png', 1),
  (6, 'logo-72.png', 1),
  (7, 'logo-96.png', 1),
  (8, 'logo-128.png', 1),
  (9, 'logo-200.png', 1),
  (10, 'logo-80.png', 1),
  (11, 'logo-256.png', 1),
  (12, 'logo-512.png', 1);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_user_attachment`
--
DROP TABLE IF EXISTS `tcneo_user_attachment`;

CREATE TABLE `tcneo_user_attachment` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `attachment_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_attachment` (`user_id`, `attachment_id`),
  CONSTRAINT `fk_ua_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ua_attachment` FOREIGN KEY (`attachment_id`) REFERENCES `tcneo_attachments` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data for table `tcneo_user_attachment`
--
INSERT INTO
  `tcneo_user_attachment` (`user_id`, `attachment_id`)
VALUES
  (1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6),
  (1, 7), (1, 8), (1, 9), (1, 10), (1, 11), (1, 12);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_config`
--
DROP TABLE IF EXISTS `tcneo_config`;

CREATE TABLE `tcneo_config` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(40) NOT NULL DEFAULT '',
  `value` text NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_name` (`name`)
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data for table `tcneo_config`
--
INSERT INTO
  `tcneo_config` (`name`, `value`)
VALUES
  ('activateMessages', '1'),
  ('adminApproval', '1'),
  ('alertAutocloseDanger', '0'),
  ('alertAutocloseDelay', '3000'),
  ('alertAutocloseSuccess', '1'),
  ('alertAutocloseWarning', '0'),
  ('allowRegistration', '1'),
  ('appDescription', 'A day based online calendar to manage team events'),
  ('appKeywords', 'lewe teamcal neo calendar absence event team'),
  ('appTitle', 'TeamCal Neo'),
  ('appURL', '#'),
  ('avatarHeight', '0'),
  ('avatarMaxSize', '0'),
  ('avatarWidth', '0'),
  ('badLogins', '5'),
  ('calendarFontSize', '100'),
  ('colorScheme', 'classic'),
  ('cookieConsent', '1'),
  ('cookieLifetime', '80000'),
  ('currYearRoles', '3,2'),
  ('currentYearOnly', '0'),
  ('dbURL', '#'),
  ('debugHide', '0'),
  ('declAbsence', '0'),
  ('declAbsenceEnddate', ''),
  ('declAbsencePeriod', 'nowForever'),
  ('declAbsenceStartdate', ''),
  ('declApplyToAll', '0'),
  ('declBase', 'group'),
  ('declBefore', '0'),
  ('declBeforeDate', '2026-10-01'),
  ('declBeforeEnddate', ''),
  ('declBeforeOption', 'date'),
  ('declBeforePeriod', 'nowForever'),
  ('declBeforeStartdate', ''),
  ('declNotifyAdmin', '0'),
  ('declNotifyDirector', '0'),
  ('declNotifyManager', '1'),
  ('declNotifyUser', '1'),
  ('declPeriod1', '0'),
  ('declPeriod1End', ''),
  ('declPeriod1Enddate', ''),
  ('declPeriod1Message', ''),
  ('declPeriod1Period', ''),
  ('declPeriod1Start', ''),
  ('declPeriod1Startdate', ''),
  ('declPeriod2', '0'),
  ('declPeriod2End', ''),
  ('declPeriod2Enddate', ''),
  ('declPeriod2Message', ''),
  ('declPeriod2Period', ''),
  ('declPeriod2Start', ''),
  ('declPeriod2Startdate', ''),
  ('declPeriod3', '0'),
  ('declPeriod3End', ''),
  ('declPeriod3Enddate', ''),
  ('declPeriod3Message', ''),
  ('declPeriod3Period', ''),
  ('declPeriod3Start', ''),
  ('declPeriod3Startdate', ''),
  ('declScope', '2'),
  ('declThreshold', '40'),
  ('defaultHomepage', 'home'),
  ('defaultLanguage', 'english'),
  ('defgroupfilter', 'all'),
  ('defregion', 'Default'),
  ('disableTfa', '0'),
  ('emailConfirmation', '1'),
  ('emailNoPastNotifications', '0'),
  ('emailNotifications', '0'),
  ('firstDayOfWeek', '1'),
  ('font', 'default'),
  ('footerCopyright', 'Lewe Labs'),
  ('footerCopyrightUrl', 'https://www.lewe.com'),
  ('footerSocialLinks', 'https://www.linkedin.com/in/george-lewe-a9ab6411b'),
  ('forceTfa', '0'),
  ('gdprController', 'ACME Inc.\r\n123 Street\r\nHometown, XY 4567\r\nGermany\r\nEmail: info@acme.com'),
  ('gdprFacebook', '0'),
  ('gdprGoogleAnalytics', '0'),
  ('gdprGooglePlus', '0'),
  ('gdprInstagram', '0'),
  ('gdprLinkedin', '1'),
  ('gdprOfficer', 'John Doe\r\nPhone: +49 555 12345\r\nEmail: john.doe@acme.com'),
  ('gdprOrganization', 'ACME Inc.'),
  ('gdprPaypal', '0'),
  ('gdprPinterest', '0'),
  ('gdprPolicyPage', '1'),
  ('gdprSlideshare', '0'),
  ('gdprTumblr', '0'),
  ('gdprTwitter', '0'),
  ('gdprXing', '1'),
  ('gdprYoutube', '0'),
  ('googleAnalytics', '0'),
  ('googleAnalyticsID', ''),
  ('gracePeriod', '300'),
  ('hideDaynotes', '0'),
  ('hideManagerOnlyAbsences', '0'),
  ('hideManagers', '0'),
  ('homepage', 'home'),
  ('includeRemainder', '0'),
  ('includeRemainderTotal', '0'),
  ('includeSummary', '0'),
  ('includeTotals', '0'),
  ('jqtheme', 'base'),
  ('licExpiryWarning', '30'),
  ('licKey', ''),
  ('logAbsence', '1'),
  ('logCalendar', '1'),
  ('logCalendarOptions', '1'),
  ('logConfig', '1'),
  ('logDatabase', '1'),
  ('logDaynote', '0'),
  ('logGroup', '1'),
  ('logImport', '1'),
  ('logLanguage', 'english'),
  ('logLog', '1'),
  ('logLogin', '1'),
  ('logMessage', '0'),
  ('logMonth', '0'),
  ('logNews', '1'),
  ('logPattern', '1'),
  ('logPermission', '1'),
  ('logRegion', '1'),
  ('logRegistration', '1'),
  ('logRole', '1'),
  ('logUpload', '1'),
  ('logUser', '1'),
  ('logcolorAbsence', 'default'),
  ('logcolorCalendar', 'default'),
  ('logcolorCalendarOptions', 'danger'),
  ('logcolorConfig', 'danger'),
  ('logcolorDatabase', 'warning'),
  ('logcolorDaynote', 'default'),
  ('logcolorGroup', 'primary'),
  ('logcolorImport', 'warning'),
  ('logcolorLog', 'default'),
  ('logcolorLogin', 'success'),
  ('logcolorMessage', 'primary'),
  ('logcolorMonth', 'default'),
  ('logcolorPattern', 'success'),
  ('logcolorPermission', 'warning'),
  ('logcolorRegion', 'success'),
  ('logcolorRegistration', 'success'),
  ('logcolorRole', 'primary'),
  ('logcolorUpload', 'primary'),
  ('logcolorUser', 'primary'),
  ('logfilterCalendar Options', '0'),
  ('logfilterAbsence', '1'),
  ('logfilterCalendar', '1'),
  ('logfilterCalendarOptions', '1'),
  ('logfilterConfig', '1'),
  ('logfilterDatabase', '1'),
  ('logfilterDaynote', '0'),
  ('logfilterGroup', '1'),
  ('logfilterImport', '1'),
  ('logfilterLog', '1'),
  ('logfilterLogin', '1'),
  ('logfilterMessage', '0'),
  ('logfilterMonth', '0'),
  ('logfilterNews', '1'),
  ('logfilterPattern', '1'),
  ('logfilterPermission', '1'),
  ('logfilterRegion', '1'),
  ('logfilterRegistration', '1'),
  ('logfilterRole', '1'),
  ('logfilterUpload', '1'),
  ('logfilterUser', '1'),
  ('logfrom', '2026-10-01 00:00:00.000000'),
  ('logperiod', 'curr_all'),
  ('logto', '2026-12-08 23:59:59.999999'),
  ('mailFrom', 'TeamCal Neo'),
  ('mailReply', 'webmaster@mysite.com'),
  ('mailSMTP', '0'),
  ('mailSMTPAnonymous', '0'),
  ('mailSMTPSSL', '0'),
  ('mailSMTPhost', ''),
  ('mailSMTPpassword', ''),
  ('mailSMTPport', '0'),
  ('mailSMTPusername', ''),
  ('managerOnlyIncludesAdministrator', '0'),
  ('markConfidential', '0'),
  ('matomoAnalytics', '0'),
  ('matomoSiteId', ''),
  ('matomoUrl', ''),
  ('monitorAbsence', '0'),
  ('noCaching', '1'),
  ('noIndex', '0'),
  ('notificationsAllGroups', '0'),
  ('pageHelp', '1'),
  ('pastDayColor', ''),
  ('permissionScheme', 'Default'),
  ('productionMode', '1'),
  ('pwdStrength', 'medium'),
  ('regionalHolidays', '0'),
  ('regionalHolidaysColor', 'CC0000'),
  ('repeatHeaderCount', '0'),
  ('satBusi', '0'),
  ('showAlerts', 'all'),
  ('showAvatars', '1'),
  ('showMonths', '1'),
  ('showRegionButton', '1'),
  ('showRemainder', '0'),
  ('showRoleIcons', '1'),
  ('showSummary', '1'),
  ('showTooltipCount', '0'),
  ('showTwoMonths', '0'),
  ('showUserIcons', '0'),
  ('showUserRegion', '1'),
  ('showWeekNumbers', '1'),
  ('sortByOrderKey', '1'),
  ('statsDefaultColorAbsences', 'red'),
  ('statsDefaultColorAbsencetype', 'cyan'),
  ('statsDefaultColorPresences', 'green'),
  ('statsDefaultColorPresencetype', 'magenta'),
  ('statsDefaultColorRemainder', 'orange'),
  ('statsDefaultColorTrends', 'red'),
  ('statsDefaultColorDayofweek', 'purple'),
  ('statsDefaultColorDuration', 'orange'),
  ('summaryAbsenceTextColor', 'D9534F'),
  ('summaryPresenceTextColor', '5CB85C'),
  ('sunColor', ''),
  ('sunBusi', '0'),
  ('supportMobile', '0'),
  ('symbolAsIcon', '0'),
  ('takeover', '0'),
  ('timeZone', 'Europe/Berlin'),
  ('todayBorderColor', 'FFB300'),
  ('todayBorderSize', '2'),
  ('trustedRoles', '1'),
  ('underMaintenance', '0'),
  ('userCustom1', 'Custom Field 1'),
  ('userCustom2', 'Custom Field 2'),
  ('userCustom3', 'Custom Field 3'),
  ('userCustom4', 'Custom Field 4'),
  ('userCustom5', 'Custom Field 5'),
  ('userManual', 'https%3A%2F%2Fbook.lewe.com%2Fteamcalneo%2F'),
  ('userSearch', '0'),
  ('usersPerPage', '0'),
  ('versionCompare', '1'),
  ('welcomeIcon', 'None'),
  (
    'welcomeText',
    '<h3><img alt=\"\" src=\"public/upload/files/logo-128.png\" style=\"float:left; height:128px; margin-bottom:24px; margin-right:24px; width:128px\" />Welcome to TeamCal Neo</h3>\r\n\r\n<p>TeamCal Neo is a day-based online calendar that allows to easily manage your team\'s events and absences and displays them in an intuitive interface. You can manage absence types, requests and approvals, holidays, regional calendars and much more.</p>\r\n\r\n<p>TeamCal Neo requires a yearly license subscription for a fee.</p>\r\n\r\n<h3>Links:</h3>\r\n\r\n<ul>\r\n  <li><a href=\"https://teamcalneo.lewe.com/\" target=\"_blank\">Product Page</a></li>\r\n  <li><a href=\"https://book.lewe.com/teamcalneo/\" target=\"_blank\">Documentation</a></li>\r\n</ul>\r\n\r\n<h3>Login</h3>\r\n\r\n<p>Select Login from the User menu to login and use the following accounts to give this demo a test drive:</p>\r\n\r\n<p><strong>Admin account:</strong></p>\r\n\r\n<p>admin/Qwer!1234</p>\r\n\r\n<p><strong>User accounts:</strong></p>\r\n\r\n<p>ccarl/Qwer!1234<br />\r\nblightyear/Qwer!1234<br />\r\ndduck/Qwer!1234<br />\r\neinstein/Qwer!1234<br />\r\nsgonzalez/Qwer!1234<br />\r\nphead/Qwer!1234<br />\r\nmmouse/Qwer!1234<br />\r\nmimouse/Qwer!1234<br />\r\nsman/Qwer!1234</p>\r\n\r\n<p><strong>LDAP test account (when activating the <a href=\"https://book.lewe.com/teamcalneo/administration/ldap-authentication\">LDAP test configuration</a>):</strong></p>\r\n\r\n<p>einstein/password</p>\r\n'
  ),
  ('welcomeTitle', 'Welcome To TeamCal Neo');

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_daynotes`
--
DROP TABLE IF EXISTS `tcneo_daynotes`;

CREATE TABLE `tcneo_daynotes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `day` date NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL COMMENT 'NULL = global note; was username = all sentinel',
  `region_id` int(10) unsigned DEFAULT NULL COMMENT 'NULL = regionless',
  `daynote` text DEFAULT NULL,
  `color` varchar(16) NOT NULL DEFAULT 'default',
  `confidential` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_day_user_region` (`day`, `user_id`, `region_id`),
  CONSTRAINT `fk_dn_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dn_region` FOREIGN KEY (`region_id`) REFERENCES `tcneo_regions` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Dumping data for table `tcneo_daynotes`
--
-- Demo notes for the Oct 2026 - Mar 2027 timeline: global notes per
-- region (user NULL), plus personal notes, two of them confidential.
--
INSERT INTO
  `tcneo_daynotes` (`day`, `user_id`, `region_id`, `daynote`, `color`, `confidential`)
VALUES
  ('2026-10-12', NULL, 1, 'Quarterly planning week - book your project reviews by Friday.', 'info', 0),
  ('2026-11-11', NULL, 1, 'Company town hall at 15:00 CET, hybrid from the Berlin office.', 'warning', 0),
  ('2026-12-18', NULL, 1, 'Year-end party in the Berlin office, 18:00. Guests welcome.', 'success', 0),
  ('2027-01-15', NULL, 1, 'Q1 kickoff and OKR review. Team leads present their plans.', 'info', 0),
  ('2027-02-16', NULL, 1, 'Budget freeze until the end of March - manager briefing at 09:00.', 'danger', 1),
  ('2027-03-19', NULL, 1, 'Performance review submissions are due today.', 'warning', 0),
  ('2026-10-20', 2, 1, 'Customer workshop in room 3.2, all afternoon.', 'info', 0),
  ('2026-11-05', 3, 1, 'Visiting the Hamburg office - reachable on mobile only.', 'info', 0),
  ('2026-12-02', 5, 1, 'Dentist appointment at 14:00.', 'warning', 0),
  ('2027-01-21', 8, 1, 'Preparing the lab audit - no meetings before noon.', 'info', 0),
  ('2027-02-09', 12, 1, 'Simulator session at the flight school.', 'success', 0),
  ('2027-03-10', 13, 1, 'Safety briefing for the new aircraft type.', 'info', 0),
  ('2027-02-24', 9, 1, 'Board review preparation - do not book meetings.', 'warning', 1),
  ('2026-11-11', NULL, 2, 'Remembrance Day - reduced support coverage.', 'info', 0),
  ('2026-10-05', NULL, 3, 'Munich office renovation - please use the east entrance.', 'warning', 0),
  ('2027-03-26', NULL, 3, 'Karfreitag - office closed.', 'danger', 0);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_log`
--
DROP TABLE IF EXISTS `tcneo_log`;

CREATE TABLE `tcneo_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(40) DEFAULT NULL,
  `timestamp` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `ip` varchar(40) DEFAULT NULL,
  `user` varchar(40) DEFAULT NULL COMMENT 'Denormalized username snapshot, no FK - log rows survive user rename/delete',
  `event` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_log_timestamp` (`timestamp`),
  KEY `idx_log_user` (`user`),
  KEY `idx_log_type` (`type`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

--
-- Dumping data for table `tcneo_log`
--
-- Deduplicated from the original dump's 3x-repeated 1200 rows (see header).
--
INSERT INTO `tcneo_log` (`type`, `timestamp`, `ip`, `user`, `event`) VALUES
  ('logMessage', '2026-10-01 00:00:00', '127.0.0.1', 'cyeager', 'Profile updated'),
  ('logLogin', '2026-10-01 03:34:51', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logPermission', '2026-10-01 04:02:40', '127.0.0.1', 'richthofen', 'Login successful'),
  ('logMonth', '2026-10-01 15:16:54', '127.0.0.1', 'hermes', 'Profile updated'),
  ('logPattern', '2026-10-01 15:35:43', '127.0.0.1', 'athene', 'Database optimized'),
  ('logRole', '2026-10-01 20:59:41', '127.0.0.1', 'athene', 'User added'),
  ('logPattern', '2026-10-01 23:42:46', '127.0.0.1', 'inewton', 'Config updated'),
  ('logGroup', '2026-10-02 00:13:59', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logRole', '2026-10-02 04:24:36', '127.0.0.1', 'admin', 'Config updated'),
  ('logDatabase', '2026-10-02 06:27:16', '127.0.0.1', 'alupin', 'Login successful'),
  ('logImport', '2026-10-02 08:52:37', '127.0.0.1', 'inewton', 'User added'),
  ('logImport', '2026-10-02 12:23:26', '127.0.0.1', 'cyeager', 'Logout'),
  ('logDatabase', '2026-10-02 23:10:10', '127.0.0.1', 'jmarple', 'Logout'),
  ('logPermission', '2026-10-03 05:37:39', '127.0.0.1', 'einstein', 'Config updated'),
  ('logPermission', '2026-10-03 07:33:46', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logRegion', '2026-10-03 10:33:51', '127.0.0.1', 'admin', 'Calendar changed'),
  ('logCalendarOptions', '2026-10-03 14:30:06', '127.0.0.1', 'einstein', 'Database optimized'),
  ('logDaynote', '2026-10-04 02:00:18', '127.0.0.1', 'sherlock', 'Profile updated'),
  ('logDatabase', '2026-10-04 09:30:22', '127.0.0.1', 'hermes', 'Database optimized'),
  ('logUpload', '2026-10-04 18:55:50', '127.0.0.1', 'zeuss', 'Login successful'),
  ('logPattern', '2026-10-04 21:06:54', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logRegistration', '2026-10-04 21:57:41', '127.0.0.1', 'cyeager', 'Calendar changed'),
  ('logConfig', '2026-10-04 23:26:21', '127.0.0.1', 'jmarple', 'Profile updated'),
  ('logUpload', '2026-10-05 11:21:56', '127.0.0.1', 'zeuss', 'Logout'),
  ('logLog', '2026-10-05 12:18:07', '127.0.0.1', 'zeuss', 'Logout'),
  ('logUpload', '2026-10-05 18:23:18', '127.0.0.1', 'sherlock', 'Calendar changed'),
  ('logLogin', '2026-10-06 07:23:24', '127.0.0.1', 'athene', 'Logout'),
  ('logLog', '2026-10-06 07:58:00', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logRegion', '2026-10-06 08:22:50', '127.0.0.1', 'alupin', 'Login successful'),
  ('logLog', '2026-10-06 17:40:32', '127.0.0.1', 'einstein', 'User added'),
  ('logCalendarOptions', '2026-10-06 19:00:43', '127.0.0.1', 'athene', 'Database optimized'),
  ('logLogin', '2026-10-06 20:02:18', '127.0.0.1', 'cyeager', 'Database optimized'),
  ('logPermission', '2026-10-06 22:42:08', '127.0.0.1', 'sherlock', 'Profile updated'),
  ('logLog', '2026-10-07 03:07:50', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logDaynote', '2026-10-07 05:05:55', '127.0.0.1', 'sherlock', 'Logout'),
  ('logRegion', '2026-10-07 08:15:26', '127.0.0.1', 'mcourie', 'User added'),
  ('logRegistration', '2026-10-08 02:52:09', '127.0.0.1', 'aearhart', 'Login successful'),
  ('logUser', '2026-10-08 06:57:19', '127.0.0.1', 'aearhart', 'Login successful'),
  ('logLogin', '2026-10-08 10:24:09', '127.0.0.1', 'zeuss', 'Login successful'),
  ('logUser', '2026-10-08 17:58:53', '127.0.0.1', 'zeuss', 'User added'),
  ('logLogin', '2026-10-08 18:33:12', '127.0.0.1', 'mcourie', 'Calendar changed'),
  ('logCalendar', '2026-10-08 22:21:58', '127.0.0.1', 'zeuss', 'Database optimized'),
  ('logConfig', '2026-10-08 23:12:46', '127.0.0.1', 'sherlock', 'Logout'),
  ('logMonth', '2026-10-09 04:03:22', '127.0.0.1', 'hermes', 'User added'),
  ('logCalendarOptions', '2026-10-09 10:25:12', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logImport', '2026-10-09 12:21:00', '127.0.0.1', 'inewton', 'Login successful'),
  ('logMonth', '2026-10-09 13:06:41', '127.0.0.1', 'inewton', 'User added'),
  ('logRegistration', '2026-10-09 19:47:21', '127.0.0.1', 'richthofen', 'Profile updated'),
  ('logImport', '2026-10-09 23:09:29', '127.0.0.1', 'richthofen', 'Database optimized'),
  ('logDaynote', '2026-10-10 08:32:52', '127.0.0.1', 'aearhart', 'Database optimized'),
  ('logLog', '2026-10-10 09:38:39', '127.0.0.1', 'cyeager', 'Calendar changed'),
  ('logLogin', '2026-10-10 13:26:34', '127.0.0.1', 'einstein', 'Login successful'),
  ('logMonth', '2026-10-10 13:31:22', '127.0.0.1', 'admin', 'Logout'),
  ('logMessage', '2026-10-10 18:14:20', '127.0.0.1', 'jmarple', 'User added'),
  ('logUpload', '2026-10-10 23:22:50', '127.0.0.1', 'cyeager', 'Database optimized'),
  ('logGroup', '2026-10-11 06:15:15', '127.0.0.1', 'athene', 'Profile updated'),
  ('logUpload', '2026-10-11 08:23:52', '127.0.0.1', 'mcourie', 'Login successful'),
  ('logRole', '2026-10-11 08:30:59', '127.0.0.1', 'jmarple', 'User added'),
  ('logPattern', '2026-10-11 12:39:19', '127.0.0.1', 'sherlock', 'Database optimized'),
  ('logRegistration', '2026-10-12 07:14:19', '127.0.0.1', 'sherlock', 'Database optimized'),
  ('logUser', '2026-10-12 08:29:15', '127.0.0.1', 'sherlock', 'Calendar changed'),
  ('logConfig', '2026-10-12 09:00:16', '127.0.0.1', 'jmarple', 'Logout'),
  ('logConfig', '2026-10-12 20:00:09', '127.0.0.1', 'hermes', 'Calendar changed'),
  ('logUpload', '2026-10-13 07:06:31', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logLog', '2026-10-13 11:42:33', '127.0.0.1', 'sherlock', 'Logout'),
  ('logCalendarOptions', '2026-10-13 12:44:29', '127.0.0.1', 'admin', 'Database optimized'),
  ('logPermission', '2026-10-13 13:17:16', '127.0.0.1', 'aearhart', 'Calendar changed'),
  ('logImport', '2026-10-14 05:23:06', '127.0.0.1', 'admin', 'Config updated'),
  ('logUser', '2026-10-14 06:39:53', '127.0.0.1', 'hermes', 'Profile updated'),
  ('logDaynote', '2026-10-14 06:59:56', '127.0.0.1', 'mcourie', 'Login successful'),
  ('logConfig', '2026-10-14 07:37:39', '127.0.0.1', 'hermes', 'User added'),
  ('logMonth', '2026-10-14 13:33:17', '127.0.0.1', 'mcourie', 'Login successful'),
  ('logGroup', '2026-10-14 14:00:31', '127.0.0.1', 'inewton', 'Login successful'),
  ('logUser', '2026-10-14 16:42:11', '127.0.0.1', 'jmarple', 'Calendar changed'),
  ('logDatabase', '2026-10-14 19:12:15', '127.0.0.1', 'cyeager', 'Profile updated'),
  ('logCalendar', '2026-10-14 19:48:55', '127.0.0.1', 'alupin', 'Database optimized'),
  ('logCalendarOptions', '2026-10-15 01:17:41', '127.0.0.1', 'einstein', 'User added'),
  ('logRole', '2026-10-15 01:37:55', '127.0.0.1', 'admin', 'Calendar changed'),
  ('logPattern', '2026-10-15 02:45:57', '127.0.0.1', 'athene', 'Database optimized'),
  ('logGroup', '2026-10-15 11:29:09', '127.0.0.1', 'zeuss', 'Calendar changed'),
  ('logMessage', '2026-10-15 13:30:02', '127.0.0.1', 'einstein', 'Config updated'),
  ('logImport', '2026-10-15 13:41:01', '127.0.0.1', 'hermes', 'Logout'),
  ('logUpload', '2026-10-15 14:08:14', '127.0.0.1', 'jmarple', 'Calendar changed'),
  ('logRegion', '2026-10-15 14:10:36', '127.0.0.1', 'einstein', 'Profile updated'),
  ('logCalendar', '2026-10-15 17:45:55', '127.0.0.1', 'aearhart', 'Login successful'),
  ('logCalendarOptions', '2026-10-15 21:10:54', '127.0.0.1', 'jmarple', 'Profile updated'),
  ('logImport', '2026-10-16 00:17:09', '127.0.0.1', 'alupin', 'User added'),
  ('logDatabase', '2026-10-16 03:32:51', '127.0.0.1', 'zeuss', 'Database optimized'),
  ('logUser', '2026-10-16 03:56:31', '127.0.0.1', 'einstein', 'User added'),
  ('logMonth', '2026-10-16 04:35:42', '127.0.0.1', 'richthofen', 'Logout'),
  ('logGroup', '2026-10-16 06:34:13', '127.0.0.1', 'alupin', 'Database optimized'),
  ('logPermission', '2026-10-16 13:08:33', '127.0.0.1', 'inewton', 'Login successful'),
  ('logCalendar', '2026-10-17 00:39:08', '127.0.0.1', 'athene', 'Database optimized'),
  ('logLog', '2026-10-17 07:50:31', '127.0.0.1', 'sherlock', 'Calendar changed'),
  ('logGroup', '2026-10-17 15:21:03', '127.0.0.1', 'sherlock', 'User added'),
  ('logRegistration', '2026-10-17 15:26:57', '127.0.0.1', 'admin', 'Calendar changed'),
  ('logUser', '2026-10-18 00:35:09', '127.0.0.1', 'richthofen', 'Login successful'),
  ('logLog', '2026-10-18 04:21:41', '127.0.0.1', 'zeuss', 'Profile updated'),
  ('logCalendarOptions', '2026-10-18 08:57:43', '127.0.0.1', 'cyeager', 'Logout'),
  ('logCalendarOptions', '2026-10-18 11:54:32', '127.0.0.1', 'athene', 'Logout'),
  ('logPattern', '2026-10-18 18:45:41', '127.0.0.1', 'athene', 'Calendar changed'),
  ('logMessage', '2026-10-18 19:27:15', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logImport', '2026-10-18 19:32:43', '127.0.0.1', 'zeuss', 'Calendar changed'),
  ('logRegistration', '2026-10-19 05:13:33', '127.0.0.1', 'hermes', 'Calendar changed'),
  ('logUpload', '2026-10-19 05:58:06', '127.0.0.1', 'hermes', 'Database optimized'),
  ('logGroup', '2026-10-19 06:38:52', '127.0.0.1', 'cyeager', 'Logout'),
  ('logCalendar', '2026-10-19 12:37:57', '127.0.0.1', 'mcourie', 'Login successful'),
  ('logMonth', '2026-10-19 20:43:31', '127.0.0.1', 'richthofen', 'Config updated'),
  ('logMonth', '2026-10-20 07:48:49', '127.0.0.1', 'alupin', 'Profile updated'),
  ('logMonth', '2026-10-20 07:54:04', '127.0.0.1', 'admin', 'Logout'),
  ('logRegistration', '2026-10-20 16:46:21', '127.0.0.1', 'einstein', 'Database optimized'),
  ('logLogin', '2026-10-21 19:02:22', '127.0.0.1', 'athene', 'User added'),
  ('logConfig', '2026-10-21 19:32:06', '127.0.0.1', 'einstein', 'Profile updated'),
  ('logMessage', '2026-10-22 08:45:20', '127.0.0.1', 'einstein', 'Login successful'),
  ('logRegion', '2026-10-22 10:26:37', '127.0.0.1', 'zeuss', 'Database optimized'),
  ('logUpload', '2026-10-22 12:39:11', '127.0.0.1', 'admin', 'Logout'),
  ('logUser', '2026-10-22 15:28:03', '127.0.0.1', 'admin', 'User added'),
  ('logPermission', '2026-10-22 17:38:12', '127.0.0.1', 'sherlock', 'Calendar changed'),
  ('logRole', '2026-10-22 20:48:18', '127.0.0.1', 'aearhart', 'Database optimized'),
  ('logDaynote', '2026-10-23 06:41:46', '127.0.0.1', 'alupin', 'Calendar changed'),
  ('logRole', '2026-10-23 10:01:36', '127.0.0.1', 'zeuss', 'Calendar changed'),
  ('logDaynote', '2026-10-23 15:54:08', '127.0.0.1', 'alupin', 'Login successful'),
  ('logLog', '2026-10-23 21:21:06', '127.0.0.1', 'athene', 'Calendar changed'),
  ('logCalendarOptions', '2026-10-24 07:26:49', '127.0.0.1', 'admin', 'Calendar changed'),
  ('logRole', '2026-10-24 10:42:49', '127.0.0.1', 'admin', 'Profile updated'),
  ('logUser', '2026-10-24 13:56:26', '127.0.0.1', 'mcourie', 'Profile updated'),
  ('logCalendarOptions', '2026-10-24 16:14:51', '127.0.0.1', 'alupin', 'Database optimized'),
  ('logDaynote', '2026-10-24 17:03:54', '127.0.0.1', 'inewton', 'Profile updated'),
  ('logImport', '2026-10-25 00:53:41', '127.0.0.1', 'alupin', 'Profile updated'),
  ('logDaynote', '2026-10-25 02:24:47', '127.0.0.1', 'einstein', 'Logout'),
  ('logLogin', '2026-10-25 05:29:03', '127.0.0.1', 'aearhart', 'Database optimized'),
  ('logGroup', '2026-10-25 06:32:30', '127.0.0.1', 'hermes', 'Database optimized'),
  ('logMessage', '2026-10-25 15:37:50', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logUser', '2026-10-25 22:54:51', '127.0.0.1', 'richthofen', 'Logout'),
  ('logLogin', '2026-10-26 03:54:13', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logLog', '2026-10-26 05:04:41', '127.0.0.1', 'richthofen', 'Logout'),
  ('logCalendarOptions', '2026-10-26 07:16:41', '127.0.0.1', 'aearhart', 'Database optimized'),
  ('logRole', '2026-10-26 08:57:23', '127.0.0.1', 'admin', 'User added'),
  ('logMonth', '2026-10-26 19:42:10', '127.0.0.1', 'einstein', 'Login successful'),
  ('logImport', '2026-10-26 22:46:07', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logLogin', '2026-10-27 13:42:00', '127.0.0.1', 'athene', 'Config updated'),
  ('logGroup', '2026-10-28 05:43:18', '127.0.0.1', 'athene', 'Logout'),
  ('logUpload', '2026-10-28 05:46:58', '127.0.0.1', 'hermes', 'Logout'),
  ('logConfig', '2026-10-28 10:19:41', '127.0.0.1', 'mcourie', 'User added'),
  ('logRole', '2026-10-28 12:03:12', '127.0.0.1', 'jmarple', 'Calendar changed'),
  ('logRole', '2026-10-28 14:44:41', '127.0.0.1', 'sherlock', 'Calendar changed'),
  ('logCalendarOptions', '2026-10-28 16:10:42', '127.0.0.1', 'hermes', 'Calendar changed'),
  ('logRegistration', '2026-10-28 17:12:09', '127.0.0.1', 'sherlock', 'Profile updated'),
  ('logCalendar', '2026-10-29 02:02:35', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logRegistration', '2026-10-29 04:55:16', '127.0.0.1', 'jmarple', 'Profile updated'),
  ('logRegistration', '2026-10-29 10:55:55', '127.0.0.1', 'hermes', 'Profile updated'),
  ('logRegion', '2026-10-29 12:28:47', '127.0.0.1', 'alupin', 'Login successful'),
  ('logConfig', '2026-10-29 15:44:44', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logMonth', '2026-10-30 03:34:53', '127.0.0.1', 'hermes', 'Config updated'),
  ('logRole', '2026-10-30 04:58:13', '127.0.0.1', 'mcourie', 'Login successful'),
  ('logLogin', '2026-10-30 05:56:00', '127.0.0.1', 'hermes', 'Logout'),
  ('logCalendarOptions', '2026-10-30 17:40:23', '127.0.0.1', 'sherlock', 'User added'),
  ('logUpload', '2026-10-31 05:57:31', '127.0.0.1', 'athene', 'Logout'),
  ('logPermission', '2026-10-31 06:33:11', '127.0.0.1', 'mcourie', 'Calendar changed'),
  ('logMessage', '2026-10-31 08:18:26', '127.0.0.1', 'zeuss', 'Profile updated'),
  ('logDatabase', '2026-10-31 09:06:20', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logGroup', '2026-10-31 09:30:10', '127.0.0.1', 'sherlock', 'Calendar changed'),
  ('logDatabase', '2026-10-31 10:18:32', '127.0.0.1', 'cyeager', 'Profile updated'),
  ('logMessage', '2026-10-31 15:25:21', '127.0.0.1', 'hermes', 'Login successful'),
  ('logPattern', '2026-10-31 15:28:16', '127.0.0.1', 'cyeager', 'Profile updated'),
  ('logRegion', '2026-10-31 19:37:37', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logDaynote', '2026-10-31 23:46:47', '127.0.0.1', 'hermes', 'Database optimized'),
  ('logDatabase', '2026-11-01 06:47:47', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logLog', '2026-11-01 20:13:17', '127.0.0.1', 'jmarple', 'Profile updated'),
  ('logRole', '2026-11-02 02:08:04', '127.0.0.1', 'zeuss', 'Config updated'),
  ('logRegistration', '2026-11-02 12:02:57', '127.0.0.1', 'athene', 'Login successful'),
  ('logUser', '2026-11-02 14:55:40', '127.0.0.1', 'hermes', 'Config updated'),
  ('logConfig', '2026-11-02 15:25:35', '127.0.0.1', 'sherlock', 'Profile updated'),
  ('logCalendar', '2026-11-03 01:38:01', '127.0.0.1', 'admin', 'Login successful'),
  ('logRegistration', '2026-11-03 02:08:27', '127.0.0.1', 'richthofen', 'Config updated'),
  ('logGroup', '2026-11-03 04:19:07', '127.0.0.1', 'zeuss', 'Database optimized'),
  ('logDatabase', '2026-11-03 04:47:21', '127.0.0.1', 'einstein', 'Calendar changed'),
  ('logRegistration', '2026-11-03 06:15:38', '127.0.0.1', 'cyeager', 'Profile updated'),
  ('logRegistration', '2026-11-03 15:12:24', '127.0.0.1', 'zeuss', 'User added'),
  ('logDatabase', '2026-11-03 16:38:00', '127.0.0.1', 'alupin', 'Config updated'),
  ('logRegistration', '2026-11-03 17:00:23', '127.0.0.1', 'cyeager', 'User added'),
  ('logConfig', '2026-11-03 22:24:12', '127.0.0.1', 'athene', 'Logout'),
  ('logMessage', '2026-11-04 00:32:49', '127.0.0.1', 'sherlock', 'Logout'),
  ('logCalendar', '2026-11-04 07:44:18', '127.0.0.1', 'cyeager', 'User added'),
  ('logMonth', '2026-11-04 08:08:23', '127.0.0.1', 'cyeager', 'Login successful'),
  ('logConfig', '2026-11-04 08:29:50', '127.0.0.1', 'mcourie', 'User added'),
  ('logPermission', '2026-11-04 10:27:10', '127.0.0.1', 'einstein', 'Database optimized'),
  ('logLogin', '2026-11-04 17:18:34', '127.0.0.1', 'richthofen', 'Profile updated'),
  ('logRegistration', '2026-11-04 18:09:36', '127.0.0.1', 'einstein', 'Profile updated'),
  ('logUpload', '2026-11-05 02:10:12', '127.0.0.1', 'hermes', 'Database optimized'),
  ('logCalendarOptions', '2026-11-05 09:57:58', '127.0.0.1', 'inewton', 'Login successful'),
  ('logDaynote', '2026-11-05 11:54:08', '127.0.0.1', 'jmarple', 'Calendar changed'),
  ('logCalendarOptions', '2026-11-05 16:53:48', '127.0.0.1', 'hermes', 'Login successful'),
  ('logMonth', '2026-11-05 16:59:46', '127.0.0.1', 'richthofen', 'Logout'),
  ('logMonth', '2026-11-05 22:02:24', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logUpload', '2026-11-06 00:35:19', '127.0.0.1', 'zeuss', 'Database optimized'),
  ('logDaynote', '2026-11-06 03:53:17', '127.0.0.1', 'einstein', 'User added'),
  ('logMonth', '2026-11-06 09:01:53', '127.0.0.1', 'richthofen', 'Config updated'),
  ('logDatabase', '2026-11-06 18:10:39', '127.0.0.1', 'hermes', 'Calendar changed'),
  ('logDatabase', '2026-11-06 20:45:51', '127.0.0.1', 'hermes', 'Logout'),
  ('logCalendar', '2026-11-06 21:51:50', '127.0.0.1', 'einstein', 'User added'),
  ('logCalendar', '2026-11-07 03:08:09', '127.0.0.1', 'jmarple', 'Calendar changed'),
  ('logCalendar', '2026-11-07 06:42:23', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logLog', '2026-11-07 11:12:53', '127.0.0.1', 'zeuss', 'User added'),
  ('logCalendar', '2026-11-07 19:44:21', '127.0.0.1', 'sherlock', 'Database optimized'),
  ('logRegistration', '2026-11-08 13:56:01', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logConfig', '2026-11-08 14:30:57', '127.0.0.1', 'cyeager', 'User added'),
  ('logRegistration', '2026-11-08 16:20:21', '127.0.0.1', 'mcourie', 'Login successful'),
  ('logMessage', '2026-11-08 21:50:34', '127.0.0.1', 'inewton', 'Calendar changed'),
  ('logMessage', '2026-11-09 04:15:13', '127.0.0.1', 'alupin', 'Logout'),
  ('logPattern', '2026-11-09 07:09:23', '127.0.0.1', 'athene', 'Logout'),
  ('logLog', '2026-11-09 09:54:18', '127.0.0.1', 'jmarple', 'Logout'),
  ('logMonth', '2026-11-09 12:51:19', '127.0.0.1', 'athene', 'User added'),
  ('logGroup', '2026-11-09 19:36:39', '127.0.0.1', 'zeuss', 'Config updated'),
  ('logRegion', '2026-11-10 05:32:52', '127.0.0.1', 'admin', 'Calendar changed'),
  ('logUpload', '2026-11-10 12:32:09', '127.0.0.1', 'jmarple', 'User added'),
  ('logLog', '2026-11-10 15:22:25', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logRegion', '2026-11-11 03:21:39', '127.0.0.1', 'richthofen', 'Profile updated'),
  ('logConfig', '2026-11-11 06:25:16', '127.0.0.1', 'zeuss', 'Config updated'),
  ('logCalendar', '2026-11-11 08:51:28', '127.0.0.1', 'sherlock', 'Config updated'),
  ('logRegion', '2026-11-11 13:32:04', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logLogin', '2026-11-12 00:25:23', '127.0.0.1', 'aearhart', 'Logout'),
  ('logDatabase', '2026-11-12 00:31:11', '127.0.0.1', 'aearhart', 'Calendar changed'),
  ('logUser', '2026-11-12 03:38:35', '127.0.0.1', 'mcourie', 'Calendar changed'),
  ('logGroup', '2026-11-12 04:38:14', '127.0.0.1', 'inewton', 'User added'),
  ('logImport', '2026-11-12 05:08:25', '127.0.0.1', 'zeuss', 'User added'),
  ('logLog', '2026-11-12 08:10:19', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logDaynote', '2026-11-12 08:10:23', '127.0.0.1', 'einstein', 'Database optimized'),
  ('logLogin', '2026-11-12 14:12:00', '127.0.0.1', 'richthofen', 'Login successful'),
  ('logUpload', '2026-11-12 14:54:46', '127.0.0.1', 'aearhart', 'Profile updated'),
  ('logRegion', '2026-11-12 23:07:18', '127.0.0.1', 'alupin', 'Login successful'),
  ('logMessage', '2026-11-13 00:16:55', '127.0.0.1', 'richthofen', 'Login successful'),
  ('logUser', '2026-11-13 01:01:52', '127.0.0.1', 'sherlock', 'Calendar changed'),
  ('logLogin', '2026-11-13 04:07:13', '127.0.0.1', 'jmarple', 'Calendar changed'),
  ('logPermission', '2026-11-13 15:23:00', '127.0.0.1', 'admin', 'Logout'),
  ('logDatabase', '2026-11-13 17:19:13', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logRegistration', '2026-11-13 21:13:19', '127.0.0.1', 'alupin', 'Logout'),
  ('logMonth', '2026-11-13 21:15:38', '127.0.0.1', 'athene', 'Profile updated'),
  ('logPermission', '2026-11-13 22:30:18', '127.0.0.1', 'inewton', 'Login successful'),
  ('logPattern', '2026-11-14 00:59:04', '127.0.0.1', 'einstein', 'Login successful'),
  ('logUpload', '2026-11-14 02:42:02', '127.0.0.1', 'hermes', 'User added'),
  ('logRegion', '2026-11-14 03:38:49', '127.0.0.1', 'mcourie', 'Calendar changed'),
  ('logLogin', '2026-11-14 04:32:57', '127.0.0.1', 'aearhart', 'User added'),
  ('logCalendarOptions', '2026-11-14 07:34:00', '127.0.0.1', 'cyeager', 'Config updated'),
  ('logMessage', '2026-11-15 02:20:29', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logRegistration', '2026-11-15 02:34:56', '127.0.0.1', 'einstein', 'Config updated'),
  ('logCalendarOptions', '2026-11-15 08:24:07', '127.0.0.1', 'admin', 'Database optimized'),
  ('logImport', '2026-11-15 08:29:18', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logGroup', '2026-11-15 16:35:13', '127.0.0.1', 'einstein', 'Login successful'),
  ('logDaynote', '2026-11-15 19:01:39', '127.0.0.1', 'inewton', 'Calendar changed'),
  ('logRegistration', '2026-11-15 19:02:47', '127.0.0.1', 'admin', 'Database optimized'),
  ('logCalendar', '2026-11-15 20:43:17', '127.0.0.1', 'einstein', 'Config updated'),
  ('logConfig', '2026-11-16 00:21:20', '127.0.0.1', 'einstein', 'User added'),
  ('logGroup', '2026-11-16 16:28:17', '127.0.0.1', 'inewton', 'User added'),
  ('logUpload', '2026-11-16 21:06:05', '127.0.0.1', 'alupin', 'Config updated'),
  ('logPermission', '2026-11-16 22:25:49', '127.0.0.1', 'inewton', 'Calendar changed'),
  ('logPermission', '2026-11-16 23:27:14', '127.0.0.1', 'hermes', 'User added'),
  ('logLogin', '2026-11-17 03:09:08', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logPattern', '2026-11-17 09:19:30', '127.0.0.1', 'alupin', 'Profile updated'),
  ('logImport', '2026-11-17 09:38:32', '127.0.0.1', 'richthofen', 'Logout'),
  ('logPermission', '2026-11-17 10:40:24', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logMonth', '2026-11-17 12:00:30', '127.0.0.1', 'hermes', 'Database optimized'),
  ('logMonth', '2026-11-17 19:48:05', '127.0.0.1', 'inewton', 'User added'),
  ('logMessage', '2026-11-17 20:33:25', '127.0.0.1', 'jmarple', 'User added'),
  ('logConfig', '2026-11-17 20:34:26', '127.0.0.1', 'hermes', 'Config updated'),
  ('logMessage', '2026-11-18 00:17:37', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logRegistration', '2026-11-18 05:58:40', '127.0.0.1', 'mcourie', 'Database optimized'),
  ('logCalendarOptions', '2026-11-18 08:29:11', '127.0.0.1', 'admin', 'Database optimized'),
  ('logPermission', '2026-11-18 11:24:24', '127.0.0.1', 'athene', 'Profile updated'),
  ('logPermission', '2026-11-18 12:02:07', '127.0.0.1', 'cyeager', 'User added'),
  ('logLogin', '2026-11-18 16:53:20', '127.0.0.1', 'aearhart', 'Config updated'),
  ('logMessage', '2026-11-18 17:16:50', '127.0.0.1', 'richthofen', 'Calendar changed'),
  ('logGroup', '2026-11-18 19:01:46', '127.0.0.1', 'hermes', 'Database optimized'),
  ('logMonth', '2026-11-18 19:32:28', '127.0.0.1', 'einstein', 'Login successful'),
  ('logPermission', '2026-11-19 02:09:46', '127.0.0.1', 'richthofen', 'Calendar changed'),
  ('logMonth', '2026-11-19 11:16:38', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logRegistration', '2026-11-19 19:04:06', '127.0.0.1', 'einstein', 'Database optimized'),
  ('logUser', '2026-11-19 20:52:31', '127.0.0.1', 'aearhart', 'Login successful'),
  ('logUpload', '2026-11-20 04:33:06', '127.0.0.1', 'zeuss', 'Login successful'),
  ('logRegistration', '2026-11-20 08:45:03', '127.0.0.1', 'jmarple', 'Profile updated'),
  ('logGroup', '2026-11-20 20:36:16', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logLog', '2026-11-20 22:06:44', '127.0.0.1', 'einstein', 'Database optimized'),
  ('logDatabase', '2026-11-21 09:28:38', '127.0.0.1', 'admin', 'User added'),
  ('logRegistration', '2026-11-21 10:08:26', '127.0.0.1', 'jmarple', 'User added'),
  ('logMessage', '2026-11-21 12:45:28', '127.0.0.1', 'athene', 'Profile updated'),
  ('logRegistration', '2026-11-21 13:02:21', '127.0.0.1', 'richthofen', 'Config updated'),
  ('logDaynote', '2026-11-21 13:33:17', '127.0.0.1', 'sherlock', 'Logout'),
  ('logLog', '2026-11-21 14:35:55', '127.0.0.1', 'einstein', 'Calendar changed'),
  ('logUser', '2026-11-21 17:28:49', '127.0.0.1', 'hermes', 'Logout'),
  ('logDatabase', '2026-11-21 22:33:44', '127.0.0.1', 'aearhart', 'User added'),
  ('logRegistration', '2026-11-21 22:48:11', '127.0.0.1', 'einstein', 'Logout'),
  ('logDaynote', '2026-11-21 22:50:33', '127.0.0.1', 'alupin', 'Logout'),
  ('logDatabase', '2026-11-22 07:13:35', '127.0.0.1', 'cyeager', 'Calendar changed'),
  ('logMonth', '2026-11-22 07:39:54', '127.0.0.1', 'aearhart', 'Login successful'),
  ('logCalendarOptions', '2026-11-22 07:45:39', '127.0.0.1', 'einstein', 'Login successful'),
  ('logDaynote', '2026-11-22 10:07:49', '127.0.0.1', 'cyeager', 'Database optimized'),
  ('logUpload', '2026-11-22 12:18:09', '127.0.0.1', 'athene', 'Login successful'),
  ('logUser', '2026-11-22 14:43:28', '127.0.0.1', 'aearhart', 'Calendar changed'),
  ('logImport', '2026-11-22 17:14:11', '127.0.0.1', 'cyeager', 'Logout'),
  ('logLog', '2026-11-22 18:58:19', '127.0.0.1', 'richthofen', 'Login successful'),
  ('logCalendarOptions', '2026-11-23 00:15:24', '127.0.0.1', 'cyeager', 'Login successful'),
  ('logConfig', '2026-11-23 02:56:02', '127.0.0.1', 'aearhart', 'Database optimized'),
  ('logCalendarOptions', '2026-11-23 09:20:11', '127.0.0.1', 'jmarple', 'Logout'),
  ('logDaynote', '2026-11-23 10:44:01', '127.0.0.1', 'cyeager', 'Login successful'),
  ('logImport', '2026-11-23 13:38:32', '127.0.0.1', 'hermes', 'Calendar changed'),
  ('logLog', '2026-11-23 14:12:15', '127.0.0.1', 'richthofen', 'Profile updated'),
  ('logMessage', '2026-11-23 17:59:04', '127.0.0.1', 'inewton', 'Login successful'),
  ('logPermission', '2026-11-23 21:45:13', '127.0.0.1', 'richthofen', 'Profile updated'),
  ('logRegion', '2026-11-24 00:01:50', '127.0.0.1', 'einstein', 'Login successful'),
  ('logCalendar', '2026-11-24 01:32:18', '127.0.0.1', 'cyeager', 'Config updated'),
  ('logUpload', '2026-11-24 05:48:00', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logLog', '2026-11-24 20:52:29', '127.0.0.1', 'aearhart', 'Database optimized'),
  ('logMonth', '2026-11-25 03:58:11', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logUser', '2026-11-25 10:30:09', '127.0.0.1', 'einstein', 'Logout'),
  ('logUpload', '2026-11-25 11:33:54', '127.0.0.1', 'cyeager', 'User added'),
  ('logMonth', '2026-11-25 12:01:28', '127.0.0.1', 'aearhart', 'Database optimized'),
  ('logMessage', '2026-11-25 14:21:55', '127.0.0.1', 'einstein', 'Database optimized'),
  ('logPattern', '2026-11-25 14:33:53', '127.0.0.1', 'cyeager', 'Login successful'),
  ('logRole', '2026-11-25 16:47:39', '127.0.0.1', 'athene', 'Calendar changed'),
  ('logUpload', '2026-11-25 22:53:10', '127.0.0.1', 'alupin', 'Config updated'),
  ('logUser', '2026-11-26 01:24:02', '127.0.0.1', 'zeuss', 'Login successful'),
  ('logCalendar', '2026-11-26 03:30:25', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logUser', '2026-11-26 11:53:12', '127.0.0.1', 'hermes', 'Login successful'),
  ('logCalendar', '2026-11-26 13:56:22', '127.0.0.1', 'richthofen', 'Profile updated'),
  ('logGroup', '2026-11-26 14:37:58', '127.0.0.1', 'inewton', 'Profile updated'),
  ('logDatabase', '2026-11-26 15:04:38', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logUpload', '2026-11-27 04:27:26', '127.0.0.1', 'inewton', 'Profile updated'),
  ('logLogin', '2026-11-27 05:36:10', '127.0.0.1', 'athene', 'Profile updated'),
  ('logRegion', '2026-11-27 15:03:39', '127.0.0.1', 'sherlock', 'Database optimized'),
  ('logPermission', '2026-11-27 15:13:27', '127.0.0.1', 'zeuss', 'Logout'),
  ('logRegistration', '2026-11-27 15:44:13', '127.0.0.1', 'inewton', 'Database optimized'),
  ('logPermission', '2026-11-27 19:57:01', '127.0.0.1', 'inewton', 'Profile updated'),
  ('logLog', '2026-11-27 21:30:13', '127.0.0.1', 'zeuss', 'Calendar changed'),
  ('logPermission', '2026-11-28 03:19:40', '127.0.0.1', 'zeuss', 'Profile updated'),
  ('logCalendar', '2026-11-28 03:59:18', '127.0.0.1', 'richthofen', 'Config updated'),
  ('logCalendar', '2026-11-28 10:49:25', '127.0.0.1', 'richthofen', 'Profile updated'),
  ('logMessage', '2026-11-28 10:58:53', '127.0.0.1', 'alupin', 'Profile updated'),
  ('logDaynote', '2026-11-28 12:31:30', '127.0.0.1', 'richthofen', 'Calendar changed'),
  ('logRole', '2026-11-28 13:02:50', '127.0.0.1', 'jmarple', 'User added'),
  ('logPermission', '2026-11-28 16:51:06', '127.0.0.1', 'einstein', 'Calendar changed'),
  ('logGroup', '2026-11-28 19:05:04', '127.0.0.1', 'alupin', 'Database optimized'),
  ('logConfig', '2026-11-28 19:49:38', '127.0.0.1', 'admin', 'Database optimized'),
  ('logUpload', '2026-11-28 22:01:21', '127.0.0.1', 'zeuss', 'Logout'),
  ('logRegion', '2026-11-29 02:59:47', '127.0.0.1', 'mcourie', 'Calendar changed'),
  ('logPermission', '2026-11-29 06:09:12', '127.0.0.1', 'jmarple', 'Calendar changed'),
  ('logMonth', '2026-11-29 06:18:21', '127.0.0.1', 'admin', 'Profile updated'),
  ('logRegion', '2026-11-29 08:04:19', '127.0.0.1', 'jmarple', 'Database optimized'),
  ('logCalendarOptions', '2026-11-29 14:05:41', '127.0.0.1', 'inewton', 'Profile updated'),
  ('logPermission', '2026-11-29 14:39:16', '127.0.0.1', 'admin', 'Config updated'),
  ('logImport', '2026-11-30 02:03:14', '127.0.0.1', 'einstein', 'User added'),
  ('logMonth', '2026-11-30 02:16:25', '127.0.0.1', 'jmarple', 'Calendar changed'),
  ('logImport', '2026-11-30 04:39:56', '127.0.0.1', 'jmarple', 'Login successful'),
  ('logUser', '2026-11-30 11:47:11', '127.0.0.1', 'zeuss', 'Calendar changed'),
  ('logLogin', '2026-11-30 12:44:38', '127.0.0.1', 'cyeager', 'Config updated'),
  ('logGroup', '2026-11-30 17:03:29', '127.0.0.1', 'aearhart', 'Logout'),
  ('logUser', '2026-11-30 19:08:12', '127.0.0.1', 'zeuss', 'User added'),
  ('logDaynote', '2026-12-01 01:17:58', '127.0.0.1', 'inewton', 'User added'),
  ('logGroup', '2026-12-01 02:36:41', '127.0.0.1', 'cyeager', 'Login successful'),
  ('logUser', '2026-12-01 03:58:53', '127.0.0.1', 'admin', 'Logout'),
  ('logDaynote', '2026-12-01 07:29:19', '127.0.0.1', 'cyeager', 'Logout'),
  ('logPattern', '2026-12-01 08:17:37', '127.0.0.1', 'richthofen', 'Profile updated'),
  ('logCalendar', '2026-12-01 08:48:53', '127.0.0.1', 'richthofen', 'Calendar changed'),
  ('logDaynote', '2026-12-01 11:05:49', '127.0.0.1', 'hermes', 'Calendar changed'),
  ('logMonth', '2026-12-01 11:09:04', '127.0.0.1', 'alupin', 'Calendar changed'),
  ('logUser', '2026-12-01 13:12:27', '127.0.0.1', 'richthofen', 'Logout'),
  ('logLog', '2026-12-01 21:43:51', '127.0.0.1', 'athene', 'Login successful'),
  ('logUpload', '2026-12-02 02:09:33', '127.0.0.1', 'richthofen', 'Config updated'),
  ('logGroup', '2026-12-02 07:17:14', '127.0.0.1', 'cyeager', 'Profile updated'),
  ('logDaynote', '2026-12-02 09:06:59', '127.0.0.1', 'jmarple', 'Config updated'),
  ('logConfig', '2026-12-02 10:33:54', '127.0.0.1', 'admin', 'Profile updated'),
  ('logConfig', '2026-12-02 15:11:19', '127.0.0.1', 'zeuss', 'Database optimized'),
  ('logMonth', '2026-12-02 20:39:39', '127.0.0.1', 'jmarple', 'Logout'),
  ('logGroup', '2026-12-03 09:38:33', '127.0.0.1', 'inewton', 'Calendar changed'),
  ('logRegion', '2026-12-03 10:58:47', '127.0.0.1', 'mcourie', 'Calendar changed'),
  ('logDaynote', '2026-12-03 12:03:05', '127.0.0.1', 'alupin', 'User added'),
  ('logPermission', '2026-12-03 13:26:09', '127.0.0.1', 'aearhart', 'Login successful'),
  ('logUpload', '2026-12-03 17:34:59', '127.0.0.1', 'hermes', 'Config updated'),
  ('logRegistration', '2026-12-04 00:24:20', '127.0.0.1', 'admin', 'User added'),
  ('logLogin', '2026-12-04 13:44:49', '127.0.0.1', 'cyeager', 'Database optimized'),
  ('logConfig', '2026-12-04 19:20:34', '127.0.0.1', 'einstein', 'Database optimized'),
  ('logDatabase', '2026-12-04 19:53:38', '127.0.0.1', 'sherlock', 'Database optimized'),
  ('logGroup', '2026-12-04 20:55:04', '127.0.0.1', 'mcourie', 'Config updated'),
  ('logCalendar', '2026-12-05 04:36:24', '127.0.0.1', 'alupin', 'Config updated'),
  ('logMonth', '2026-12-05 05:03:29', '127.0.0.1', 'aearhart', 'Profile updated'),
  ('logCalendar', '2026-12-05 06:59:06', '127.0.0.1', 'athene', 'Calendar changed'),
  ('logRole', '2026-12-05 09:21:35', '127.0.0.1', 'hermes', 'Calendar changed'),
  ('logMessage', '2026-12-05 10:55:10', '127.0.0.1', 'admin', 'Profile updated'),
  ('logRole', '2026-12-05 12:11:20', '127.0.0.1', 'zeuss', 'Logout'),
  ('logRegion', '2026-12-05 16:10:41', '127.0.0.1', 'einstein', 'Calendar changed'),
  ('logDaynote', '2026-12-06 00:22:17', '127.0.0.1', 'inewton', 'Login successful'),
  ('logLog', '2026-12-06 04:20:05', '127.0.0.1', 'einstein', 'Calendar changed'),
  ('logPattern', '2026-12-07 07:42:27', '127.0.0.1', 'jmarple', 'Database optimized'),
  ('logCalendarOptions', '2026-12-07 09:25:06', '127.0.0.1', 'zeuss', 'Config updated'),
  ('logUser', '2026-12-07 13:46:51', '127.0.0.1', 'inewton', 'Config updated'),
  ('logMessage', '2026-12-07 16:37:12', '127.0.0.1', 'alupin', 'Database optimized'),
  ('logMessage', '2026-12-07 19:01:27', '127.0.0.1', 'inewton', 'User added'),
  ('logImport', '2026-12-07 23:00:44', '127.0.0.1', 'sherlock', 'Login successful'),
  ('logPattern', '2026-12-08 03:16:13', '127.0.0.1', 'richthofen', 'Calendar changed'),
  ('logLog', '2026-12-08 13:01:41', '127.0.0.1', 'inewton', 'Profile updated'),
  ('logLog', '2026-12-08 18:00:00', '127.0.0.1', 'alupin', 'Database optimized');

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_messages`
--
DROP TABLE IF EXISTS `tcneo_messages`;

CREATE TABLE `tcneo_messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `timestamp` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `text` text NOT NULL,
  `type` varchar(8) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_user_message`
--
DROP TABLE IF EXISTS `tcneo_user_message`;

CREATE TABLE `tcneo_user_message` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `message_id` int(10) unsigned NOT NULL,
  `popup` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_message` (`user_id`, `message_id`),
  CONSTRAINT `fk_um_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_um_message` FOREIGN KEY (`message_id`) REFERENCES `tcneo_messages` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_permissions`
--
DROP TABLE IF EXISTS `tcneo_permissions`;

CREATE TABLE `tcneo_permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `scheme` varchar(80) NOT NULL,
  `permission` varchar(40) NOT NULL,
  `role_id` int(10) unsigned NOT NULL DEFAULT 1,
  `allowed` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_scheme_permission_role` (`scheme`, `permission`, `role_id`),
  KEY `idx_scheme` (`scheme`),
  KEY `idx_permission` (`permission`),
  CONSTRAINT `fk_perm_role` FOREIGN KEY (`role_id`) REFERENCES `tcneo_roles` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 194;

--
-- Dumping data for table `tcneo_permissions`
--
INSERT INTO
  `tcneo_permissions` (`scheme`, `permission`, `role_id`, `allowed`)
VALUES
  ('Default', 'absenceedit', 2, 0),
  ('Default', 'absenceedit', 3, 0),
  ('Default', 'absenceedit', 1, 1),
  ('Default', 'absum', 1, 1),
  ('Default', 'absum', 3, 0),
  ('Default', 'absum', 2, 0),
  ('Default', 'admin', 2, 0),
  ('Default', 'admin', 3, 0),
  ('Default', 'admin', 1, 1),
  ('Default', 'attachments', 2, 1),
  ('Default', 'attachments', 3, 0),
  ('Default', 'attachments', 1, 1),
  ('Default', 'calendaredit', 2, 1),
  ('Default', 'calendaredit', 3, 0),
  ('Default', 'calendaredit', 1, 1),
  ('Default', 'calendareditall', 1, 1),
  ('Default', 'calendareditall', 3, 0),
  ('Default', 'calendareditall', 2, 0),
  ('Default', 'calendareditgroup', 2, 0),
  ('Default', 'calendareditgroup', 3, 0),
  ('Default', 'calendareditgroup', 1, 1),
  ('Default', 'calendareditgroupmanaged', 1, 1),
  ('Default', 'calendareditgroupmanaged', 3, 0),
  ('Default', 'calendareditgroupmanaged', 2, 0),
  ('Default', 'calendareditown', 2, 1),
  ('Default', 'calendareditown', 3, 0),
  ('Default', 'calendareditown', 1, 1),
  ('Default', 'calendaroptions', 2, 0),
  ('Default', 'calendaroptions', 3, 0),
  ('Default', 'calendaroptions', 1, 1),
  ('Default', 'calendarview', 2, 1),
  ('Default', 'calendarview', 3, 1),
  ('Default', 'calendarview', 1, 1),
  ('Default', 'calendarviewall', 1, 1),
  ('Default', 'calendarviewall', 3, 0),
  ('Default', 'calendarviewall', 2, 0),
  ('Default', 'calendarviewgroup', 1, 1),
  ('Default', 'calendarviewgroup', 3, 0),
  ('Default', 'calendarviewgroup', 2, 1),
  ('Default', 'daynote', 1, 1),
  ('Default', 'daynote', 3, 0),
  ('Default', 'daynote', 2, 1),
  ('Default', 'daynoteglobal', 1, 1),
  ('Default', 'daynoteglobal', 3, 0),
  ('Default', 'daynoteglobal', 2, 0),
  ('Default', 'declination', 2, 0),
  ('Default', 'declination', 3, 0),
  ('Default', 'declination', 1, 1),
  ('Default', 'groupcalendaredit', 1, 1),
  ('Default', 'groupcalendaredit', 3, 0),
  ('Default', 'groupcalendaredit', 2, 0),
  ('Default', 'groupmemberships', 1, 1),
  ('Default', 'groupmemberships', 3, 0),
  ('Default', 'groupmemberships', 2, 0),
  ('Default', 'groups', 2, 0),
  ('Default', 'groups', 3, 0),
  ('Default', 'groups', 1, 1),
  ('Default', 'holidays', 2, 0),
  ('Default', 'holidays', 3, 0),
  ('Default', 'holidays', 1, 1),
  ('Default', 'manageronlyabsences', 2, 0),
  ('Default', 'manageronlyabsences', 3, 0),
  ('Default', 'manageronlyabsences', 1, 1),
  ('Default', 'messageedit', 2, 1),
  ('Default', 'messageedit', 3, 0),
  ('Default', 'messageedit', 1, 1),
  ('Default', 'messageview', 2, 1),
  ('Default', 'messageview', 3, 0),
  ('Default', 'messageview', 1, 1),
  ('Default', 'patternedit', 1, 1),
  ('Default', 'patternedit', 2, 0),
  ('Default', 'patternedit', 3, 0),
  ('Default', 'patternedit', 4, 1),
  ('Default', 'patternedit', 5, 0),
  ('Default', 'regions', 2, 0),
  ('Default', 'regions', 3, 0),
  ('Default', 'regions', 1, 1),
  ('Default', 'remainder', 2, 0),
  ('Default', 'remainder', 3, 0),
  ('Default', 'remainder', 1, 1),
  ('Default', 'roles', 2, 0),
  ('Default', 'roles', 3, 0),
  ('Default', 'roles', 1, 1),
  ('Default', 'statistics', 2, 0),
  ('Default', 'statistics', 3, 0),
  ('Default', 'statistics', 1, 1),
  ('Default', 'upload', 1, 1),
  ('Default', 'upload', 3, 0),
  ('Default', 'upload', 2, 0),
  ('Default', 'userabsences', 2, 0),
  ('Default', 'userabsences', 3, 0),
  ('Default', 'userabsences', 1, 1),
  ('Default', 'useraccount', 1, 1),
  ('Default', 'useraccount', 3, 0),
  ('Default', 'useraccount', 2, 0),
  ('Default', 'userallowance', 1, 1),
  ('Default', 'userallowance', 3, 0),
  ('Default', 'userallowance', 2, 0),
  ('Default', 'useravatar', 2, 1),
  ('Default', 'useravatar', 3, 0),
  ('Default', 'useravatar', 1, 1),
  ('Default', 'usercustom', 2, 0),
  ('Default', 'usercustom', 3, 0),
  ('Default', 'usercustom', 1, 1),
  ('Default', 'useredit', 1, 1),
  ('Default', 'useredit', 3, 0),
  ('Default', 'useredit', 2, 0),
  ('Default', 'usergroups', 2, 1),
  ('Default', 'usergroups', 3, 0),
  ('Default', 'usergroups', 1, 1),
  ('Default', 'usernotifications', 2, 1),
  ('Default', 'usernotifications', 3, 0),
  ('Default', 'usernotifications', 1, 1),
  ('Default', 'useroptions', 2, 1),
  ('Default', 'useroptions', 1, 1),
  ('Default', 'useroptions', 3, 0),
  ('Default', 'viewprofile', 2, 1),
  ('Default', 'viewprofile', 3, 0),
  ('Default', 'viewprofile', 1, 1),
  ('Default', 'absenceedit', 5, 0),
  ('Default', 'absenceedit', 4, 0),
  ('Default', 'absum', 5, 0),
  ('Default', 'absum', 4, 1),
  ('Default', 'upload', 5, 0),
  ('Default', 'upload', 4, 1),
  ('Default', 'admin', 5, 0),
  ('Default', 'admin', 4, 0),
  ('Default', 'calendaredit', 5, 0),
  ('Default', 'calendaredit', 4, 1),
  ('Default', 'calendaroptions', 5, 0),
  ('Default', 'calendaroptions', 4, 1),
  ('Default', 'calendarview', 5, 0),
  ('Default', 'calendarview', 4, 1),
  ('Default', 'daynote', 5, 0),
  ('Default', 'daynote', 4, 1),
  ('Default', 'declination', 5, 0),
  ('Default', 'declination', 4, 1),
  ('Default', 'groupcalendaredit', 5, 0),
  ('Default', 'groupcalendaredit', 4, 0),
  ('Default', 'groups', 5, 0),
  ('Default', 'groups', 4, 0),
  ('Default', 'holidays', 5, 0),
  ('Default', 'holidays', 4, 1),
  ('Default', 'messageedit', 5, 0),
  ('Default', 'messageedit', 4, 1),
  ('Default', 'messageview', 5, 0),
  ('Default', 'messageview', 4, 1),
  ('Default', 'regions', 5, 0),
  ('Default', 'regions', 4, 1),
  ('Default', 'remainder', 5, 0),
  ('Default', 'remainder', 4, 1),
  ('Default', 'roles', 5, 0),
  ('Default', 'roles', 4, 0),
  ('Default', 'statistics', 5, 0),
  ('Default', 'statistics', 4, 1),
  ('Default', 'useredit', 5, 0),
  ('Default', 'useredit', 4, 0),
  ('Default', 'viewprofile', 5, 0),
  ('Default', 'viewprofile', 4, 1),
  ('Default', 'calendareditown', 5, 0),
  ('Default', 'calendareditown', 4, 1),
  ('Default', 'calendareditgroup', 5, 0),
  ('Default', 'calendareditgroup', 4, 0),
  ('Default', 'calendareditgroupmanaged', 5, 0),
  ('Default', 'calendareditgroupmanaged', 4, 1),
  ('Default', 'calendareditall', 5, 0),
  ('Default', 'calendareditall', 4, 0),
  ('Default', 'calendarviewgroup', 5, 0),
  ('Default', 'calendarviewgroup', 4, 1),
  ('Default', 'calendarviewall', 5, 0),
  ('Default', 'calendarviewall', 4, 1),
  ('Default', 'daynoteglobal', 5, 0),
  ('Default', 'daynoteglobal', 4, 1),
  ('Default', 'manageronlyabsences', 5, 0),
  ('Default', 'manageronlyabsences', 4, 1),
  ('Default', 'useraccount', 5, 0),
  ('Default', 'useraccount', 4, 0),
  ('Default', 'userabsences', 5, 0),
  ('Default', 'userabsences', 4, 1),
  ('Default', 'userallowance', 5, 0),
  ('Default', 'userallowance', 4, 1),
  ('Default', 'useravatar', 5, 0),
  ('Default', 'useravatar', 4, 0),
  ('Default', 'usercustom', 5, 0),
  ('Default', 'usercustom', 4, 0),
  ('Default', 'usergroups', 5, 0),
  ('Default', 'usergroups', 4, 1),
  ('Default', 'groupmemberships', 5, 0),
  ('Default', 'groupmemberships', 4, 1),
  ('Default', 'usernotifications', 5, 0),
  ('Default', 'usernotifications', 4, 0),
  ('Default', 'useroptions', 5, 0),
  ('Default', 'useroptions', 4, 0),
  ('Default', 'requestsview', 1, 1),
  ('Default', 'requestsview', 2, 1),
  ('Default', 'requestsview', 3, 0),
  ('Default', 'requestsview', 4, 1),
  ('Default', 'requestsview', 5, 1),
  ('Default', 'requestsmanage', 1, 1),
  ('Default', 'requestsmanage', 2, 0),
  ('Default', 'requestsmanage', 3, 0),
  ('Default', 'requestsmanage', 4, 1),
  ('Default', 'requestsmanage', 5, 0),
  ('Default', 'requestsall', 1, 1),
  ('Default', 'requestsall', 2, 0),
  ('Default', 'requestsall', 3, 0),
  ('Default', 'requestsall', 4, 0),
  ('Default', 'requestsall', 5, 0),
  ('Default', 'adminconfig', 1, 1),
  ('Default', 'adminconfig', 2, 0),
  ('Default', 'adminconfig', 3, 0),
  ('Default', 'adminconfig', 4, 0),
  ('Default', 'adminconfig', 5, 0),
  ('Default', 'adminusers', 1, 1),
  ('Default', 'adminusers', 2, 0),
  ('Default', 'adminusers', 3, 0),
  ('Default', 'adminusers', 4, 0),
  ('Default', 'adminusers', 5, 0),
  ('Default', 'admindatabase', 1, 1),
  ('Default', 'admindatabase', 2, 0),
  ('Default', 'admindatabase', 3, 0),
  ('Default', 'admindatabase', 4, 0),
  ('Default', 'admindatabase', 5, 0),
  ('Default', 'adminlog', 1, 1),
  ('Default', 'adminlog', 2, 0),
  ('Default', 'adminlog', 3, 0),
  ('Default', 'adminlog', 4, 0),
  ('Default', 'adminlog', 5, 0),
  ('Default', 'adminpermissions', 1, 1),
  ('Default', 'adminpermissions', 2, 0),
  ('Default', 'adminpermissions', 3, 0),
  ('Default', 'adminpermissions', 4, 0),
  ('Default', 'adminpermissions', 5, 0),
  ('Default', 'admininfo', 1, 1),
  ('Default', 'admininfo', 2, 0),
  ('Default', 'admininfo', 3, 0),
  ('Default', 'admininfo', 4, 0),
  ('Default', 'admininfo', 5, 0),
  ('Default', 'adminallowances', 1, 1),
  ('Default', 'adminallowances', 2, 0),
  ('Default', 'adminallowances', 3, 0),
  ('Default', 'adminallowances', 4, 0),
  ('Default', 'adminallowances', 5, 0);

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_user_group`
--
DROP TABLE IF EXISTS `tcneo_user_group`;

CREATE TABLE `tcneo_user_group` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `group_id` int(10) unsigned NOT NULL,
  `type` enum('member', 'manager', 'guest') NOT NULL DEFAULT 'member',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_group` (`user_id`, `group_id`),
  KEY `idx_group_user` (`group_id`, `user_id`),
  CONSTRAINT `fk_ug_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ug_group` FOREIGN KEY (`group_id`) REFERENCES `tcneo_groups` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 9;

--
-- Dumping data for table `tcneo_user_group`
--
INSERT INTO
  `tcneo_user_group` (`user_id`, `group_id`, `type`)
VALUES
  (7, 1, 'manager'),
  (5, 2, 'member'),
  (2, 2, 'manager'),
  (8, 2, 'member'),
  (9, 3, 'manager'),
  (6, 1, 'member'),
  (4, 1, 'member'),
  (3, 3, 'member'),
  (10, 3, 'member'),
  (11, 4, 'manager'),
  (12, 4, 'member'),
  (13, 4, 'member');

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_user_option`
--
DROP TABLE IF EXISTS `tcneo_user_option`;

CREATE TABLE `tcneo_user_option` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `option` varchar(40) NOT NULL,
  `value` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_option` (`user_id`, `option`),
  KEY `idx_option` (`option`),
  CONSTRAINT `fk_uo_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_users` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci AUTO_INCREMENT = 1;

--
-- Dumping data for table `tcneo_user_option`
--
INSERT INTO
  `tcneo_user_option` (`user_id`, `option`, `value`)
VALUES
  (1, 'avatar', 'is_administrator.png'),
  (1, 'calendarMonths', 'default'),
  (1, 'calfilterAbs', 'all'),
  (1, 'calfilterGroup', 'all'),
  (1, 'calfilterRegion', '1'),
  (1, 'calViewMode', 'fullmonth'),
  (1, 'custom1', ''),
  (1, 'custom2', ''),
  (1, 'custom3', ''),
  (1, 'custom4', ''),
  (1, 'custom5', ''),
  (1, 'facebook', ''),
  (1, 'gender', 'male'),
  (1, 'google', ''),
  (1, 'id', ''),
  (1, 'language', 'english'),
  (1, 'linkedin', ''),
  (1, 'menuBar', 'default'),
  (1, 'mobile', ''),
  (1, 'notifyAbsenceEvents', '1'),
  (1, 'notifyCalendarEvents', '1'),
  (1, 'notifyGroupEvents', '1'),
  (1, 'notifyHolidayEvents', '1'),
  (1, 'notifyMonthEvents', '1'),
  (1, 'notifyNone', '0'),
  (1, 'notifyRoleEvents', '1'),
  (1, 'notifyUserCalEvents', '1'),
  (1, 'notifyUserCalEventsOwn', '0'),
  (1, 'notifyUserCalGroups', '0'),
  (1, 'notifyUserEvents', '1'),
  (1, 'phone', ''),
  (1, 'position', 'Administrator'),
  (1, 'region', '1'),
  (1, 'showMonths', '1'),
  (1, 'skype', ''),
  (1, 'title', ''),
  (1, 'twitter', ''),
  (1, 'verifycode', ''),
  (1, 'width', 'full'),
  (12, 'avatar', 'aearhart.png'),
  (12, 'calendarMonths', 'default'),
  (12, 'calfilterGroup', 'all'),
  (12, 'calViewMode', 'fullmonth'),
  (12, 'custom1', ''),
  (12, 'custom2', ''),
  (12, 'custom3', ''),
  (12, 'custom4', ''),
  (12, 'custom5', ''),
  (12, 'facebook', 'fb-aearhart'),
  (12, 'gender', 'male'),
  (12, 'google', 'g-aearhart'),
  (12, 'id', 'ID021'),
  (12, 'language', 'english'),
  (12, 'linkedin', 'li-aearhart'),
  (12, 'menuBar', 'default'),
  (12, 'mobile', '+1 555 123 4568'),
  (12, 'notifyAbsenceEvents', '0'),
  (12, 'notifyCalendarEvents', '0'),
  (12, 'notifyGroupEvents', '0'),
  (12, 'notifyHolidayEvents', '0'),
  (12, 'notifyMonthEvents', '0'),
  (12, 'notifyNone', '1'),
  (12, 'notifyRoleEvents', '0'),
  (12, 'notifyUserCalEvents', '0'),
  (12, 'notifyUserCalEventsOwn', '0'),
  (12, 'notifyUserCalGroups', '0'),
  (12, 'notifyUserEvents', '0'),
  (12, 'phone', '+1 555 123 4567'),
  (12, 'position', 'Roadrunner Hunter'),
  (12, 'region', '1'),
  (12, 'showMonths', '1'),
  (12, 'skype', 's-aearhart'),
  (12, 'title', 'Dr.'),
  (12, 'twitter', 't-aearhart'),
  (12, 'verifycode', ''),
  (4, 'avatar', 'alupin.png'),
  (4, 'calendarMonths', 'default'),
  (4, 'calfilterGroup', 'all'),
  (4, 'calViewMode', 'fullmonth'),
  (4, 'custom1', ''),
  (4, 'custom2', ''),
  (4, 'custom3', ''),
  (4, 'custom4', ''),
  (4, 'custom5', ''),
  (4, 'facebook', ''),
  (4, 'gender', 'male'),
  (4, 'google', ''),
  (4, 'id', ''),
  (4, 'language', 'default'),
  (4, 'linkedin', ''),
  (4, 'menuBar', 'default'),
  (4, 'mobile', ''),
  (4, 'notifyAbsenceEvents', '0'),
  (4, 'notifyCalendarEvents', '0'),
  (4, 'notifyGroupEvents', '0'),
  (4, 'notifyHolidayEvents', '0'),
  (4, 'notifyMonthEvents', '0'),
  (4, 'notifyNone', '1'),
  (4, 'notifyRoleEvents', '0'),
  (4, 'notifyUserCalEvents', '0'),
  (4, 'notifyUserCalEventsOwn', '0'),
  (4, 'notifyUserCalGroups', '0'),
  (4, 'notifyUserEvents', '0'),
  (4, 'phone', ''),
  (4, 'position', ''),
  (4, 'region', '1'),
  (4, 'showMonths', '1'),
  (4, 'skype', ''),
  (4, 'title', ''),
  (4, 'twitter', ''),
  (4, 'verifycode', ''),
  (4, 'width', 'full'),
  (3, 'avatar', 'athene.png'),
  (3, 'calendarMonths', 'default'),
  (3, 'calfilterGroup', 'all'),
  (3, 'calViewMode', 'fullmonth'),
  (3, 'custom1', ''),
  (3, 'custom2', ''),
  (3, 'custom3', ''),
  (3, 'custom4', ''),
  (3, 'custom5', ''),
  (3, 'facebook', ''),
  (3, 'gender', 'male'),
  (3, 'google', ''),
  (3, 'id', ''),
  (3, 'language', 'default'),
  (3, 'linkedin', ''),
  (3, 'menuBar', 'default'),
  (3, 'mobile', ''),
  (3, 'notifyAbsenceEvents', '0'),
  (3, 'notifyCalendarEvents', '0'),
  (3, 'notifyGroupEvents', '0'),
  (3, 'notifyHolidayEvents', '0'),
  (3, 'notifyMonthEvents', '0'),
  (3, 'notifyNone', '1'),
  (3, 'notifyRoleEvents', '0'),
  (3, 'notifyUserCalEvents', '0'),
  (3, 'notifyUserCalEventsOwn', '0'),
  (3, 'notifyUserCalGroups', '0'),
  (3, 'notifyUserEvents', '0'),
  (3, 'phone', ''),
  (3, 'position', ''),
  (3, 'region', '1'),
  (3, 'showMonths', '1'),
  (3, 'skype', ''),
  (3, 'title', ''),
  (3, 'twitter', ''),
  (3, 'verifycode', ''),
  (13, 'avatar', 'cyeager.png'),
  (13, 'calendarMonths', 'default'),
  (13, 'calfilterGroup', 'all'),
  (13, 'calViewMode', 'fullmonth'),
  (13, 'custom1', ''),
  (13, 'custom2', ''),
  (13, 'custom3', ''),
  (13, 'custom4', ''),
  (13, 'custom5', ''),
  (13, 'facebook', ''),
  (13, 'gender', 'male'),
  (13, 'google', ''),
  (13, 'id', ''),
  (13, 'language', 'default'),
  (13, 'linkedin', ''),
  (13, 'menuBar', 'default'),
  (13, 'mobile', ''),
  (13, 'notifyAbsenceEvents', '0'),
  (13, 'notifyCalendarEvents', '0'),
  (13, 'notifyGroupEvents', '0'),
  (13, 'notifyHolidayEvents', '0'),
  (13, 'notifyMonthEvents', '0'),
  (13, 'notifyNone', '1'),
  (13, 'notifyRoleEvents', '0'),
  (13, 'notifyUserCalEvents', '0'),
  (13, 'notifyUserCalEventsOwn', '0'),
  (13, 'notifyUserCalGroups', '0'),
  (13, 'notifyUserEvents', '0'),
  (13, 'phone', ''),
  (13, 'position', ''),
  (13, 'region', '1'),
  (13, 'showMonths', '1'),
  (13, 'skype', ''),
  (13, 'title', ''),
  (13, 'twitter', ''),
  (13, 'verifycode', ''),
  (5, 'avatar', 'einstein.png'),
  (5, 'calendarMonths', 'default'),
  (5, 'calfilterGroup', 'all'),
  (5, 'calViewMode', 'fullmonth'),
  (5, 'custom1', ''),
  (5, 'custom2', ''),
  (5, 'custom3', ''),
  (5, 'custom4', ''),
  (5, 'custom5', ''),
  (5, 'facebook', ''),
  (5, 'gender', 'male'),
  (5, 'google', ''),
  (5, 'id', ''),
  (5, 'language', 'default'),
  (5, 'linkedin', ''),
  (5, 'menuBar', 'default'),
  (5, 'mobile', ''),
  (5, 'notifyAbsenceEvents', '0'),
  (5, 'notifyCalendarEvents', '0'),
  (5, 'notifyGroupEvents', '0'),
  (5, 'notifyHolidayEvents', '0'),
  (5, 'notifyMonthEvents', '0'),
  (5, 'notifyNone', '1'),
  (5, 'notifyRoleEvents', '0'),
  (5, 'notifyUserCalEvents', '0'),
  (5, 'notifyUserCalEventsOwn', '0'),
  (5, 'notifyUserCalGroups', '0'),
  (5, 'notifyUserEvents', '0'),
  (5, 'phone', ''),
  (5, 'position', ''),
  (5, 'region', '1'),
  (5, 'showMonths', '1'),
  (5, 'skype', ''),
  (5, 'title', ''),
  (5, 'twitter', ''),
  (5, 'verifycode', ''),
  (10, 'avatar', 'hermes.png'),
  (10, 'calendarMonths', 'default'),
  (10, 'calfilterGroup', 'all'),
  (10, 'calViewMode', 'fullmonth'),
  (10, 'custom1', ''),
  (10, 'custom2', ''),
  (10, 'custom3', ''),
  (10, 'custom4', ''),
  (10, 'custom5', ''),
  (10, 'facebook', ''),
  (10, 'gender', 'male'),
  (10, 'google', ''),
  (10, 'id', ''),
  (10, 'language', 'default'),
  (10, 'linkedin', ''),
  (10, 'menuBar', 'default'),
  (10, 'mobile', ''),
  (10, 'notifyAbsenceEvents', '0'),
  (10, 'notifyCalendarEvents', '0'),
  (10, 'notifyGroupEvents', '0'),
  (10, 'notifyHolidayEvents', '0'),
  (10, 'notifyMonthEvents', '0'),
  (10, 'notifyNone', '1'),
  (10, 'notifyRoleEvents', '0'),
  (10, 'notifyUserCalEvents', '0'),
  (10, 'notifyUserCalEventsOwn', '0'),
  (10, 'notifyUserCalGroups', '0'),
  (10, 'notifyUserEvents', '0'),
  (10, 'phone', ''),
  (10, 'position', ''),
  (10, 'region', '1'),
  (10, 'showMonths', '1'),
  (10, 'skype', ''),
  (10, 'title', ''),
  (10, 'twitter', ''),
  (10, 'verifycode', ''),
  (2, 'avatar', 'inewton.png'),
  (2, 'calendarMonths', 'default'),
  (2, 'calfilterGroup', 'all'),
  (2, 'calViewMode', 'fullmonth'),
  (2, 'custom1', ''),
  (2, 'custom2', ''),
  (2, 'custom3', ''),
  (2, 'custom4', ''),
  (2, 'custom5', ''),
  (2, 'facebook', ''),
  (2, 'gender', 'male'),
  (2, 'google', ''),
  (2, 'id', ''),
  (2, 'language', 'default'),
  (2, 'linkedin', ''),
  (2, 'menuBar', 'default'),
  (2, 'mobile', ''),
  (2, 'notifyAbsenceEvents', '0'),
  (2, 'notifyCalendarEvents', '0'),
  (2, 'notifyGroupEvents', '0'),
  (2, 'notifyHolidayEvents', '0'),
  (2, 'notifyMonthEvents', '0'),
  (2, 'notifyNone', '1'),
  (2, 'notifyRoleEvents', '0'),
  (2, 'notifyUserCalEvents', '0'),
  (2, 'notifyUserCalEventsOwn', '0'),
  (2, 'notifyUserCalGroups', '0'),
  (2, 'notifyUserEvents', '0'),
  (2, 'phone', ''),
  (2, 'position', ''),
  (2, 'region', '1'),
  (2, 'showMonths', '1'),
  (2, 'skype', ''),
  (2, 'title', ''),
  (2, 'twitter', ''),
  (2, 'verifycode', ''),
  (6, 'avatar', 'jmarple.png'),
  (6, 'calendarMonths', 'default'),
  (6, 'calfilterGroup', 'all'),
  (6, 'calViewMode', 'fullmonth'),
  (6, 'custom1', ''),
  (6, 'custom2', ''),
  (6, 'custom3', ''),
  (6, 'custom4', ''),
  (6, 'custom5', ''),
  (6, 'facebook', ''),
  (6, 'gender', 'male'),
  (6, 'google', ''),
  (6, 'id', ''),
  (6, 'language', 'default'),
  (6, 'linkedin', ''),
  (6, 'menuBar', 'default'),
  (6, 'mobile', ''),
  (6, 'notifyAbsenceEvents', '0'),
  (6, 'notifyCalendarEvents', '0'),
  (6, 'notifyGroupEvents', '0'),
  (6, 'notifyHolidayEvents', '0'),
  (6, 'notifyMonthEvents', '0'),
  (6, 'notifyNone', '1'),
  (6, 'notifyRoleEvents', '0'),
  (6, 'notifyUserCalEvents', '0'),
  (6, 'notifyUserCalEventsOwn', '0'),
  (6, 'notifyUserCalGroups', '0'),
  (6, 'notifyUserEvents', '0'),
  (6, 'phone', ''),
  (6, 'position', ''),
  (6, 'region', '1'),
  (6, 'showMonths', '1'),
  (6, 'skype', ''),
  (6, 'title', ''),
  (6, 'twitter', ''),
  (8, 'avatar', 'mcurie.png'),
  (8, 'calendarMonths', 'default'),
  (8, 'calfilterGroup', 'all'),
  (8, 'calViewMode', 'fullmonth'),
  (8, 'custom1', ''),
  (8, 'custom2', ''),
  (8, 'custom3', ''),
  (8, 'custom4', ''),
  (8, 'custom5', ''),
  (8, 'facebook', ''),
  (8, 'gender', 'male'),
  (8, 'google', ''),
  (8, 'id', ''),
  (8, 'language', 'default'),
  (8, 'linkedin', ''),
  (8, 'menuBar', 'default'),
  (8, 'mobile', ''),
  (8, 'notifyAbsenceEvents', '0'),
  (8, 'notifyCalendarEvents', '0'),
  (8, 'notifyGroupEvents', '0'),
  (8, 'notifyHolidayEvents', '0'),
  (8, 'notifyMonthEvents', '0'),
  (8, 'notifyNone', '1'),
  (8, 'notifyRoleEvents', '0'),
  (8, 'notifyUserCalEvents', '0'),
  (8, 'notifyUserCalEventsOwn', '0'),
  (8, 'notifyUserCalGroups', '0'),
  (8, 'notifyUserEvents', '0'),
  (8, 'phone', ''),
  (8, 'position', ''),
  (8, 'region', '1'),
  (8, 'showMonths', '1'),
  (8, 'skype', ''),
  (8, 'title', ''),
  (8, 'twitter', ''),
  (8, 'verifycode', ''),
  (11, 'avatar', 'richthofen.png'),
  (11, 'calendarMonths', 'default'),
  (11, 'calfilterGroup', 'all'),
  (11, 'calViewMode', 'fullmonth'),
  (11, 'custom1', ''),
  (11, 'custom2', ''),
  (11, 'custom3', ''),
  (11, 'custom4', ''),
  (11, 'custom5', ''),
  (11, 'facebook', ''),
  (11, 'gender', 'male'),
  (11, 'google', ''),
  (11, 'id', ''),
  (11, 'language', 'default'),
  (11, 'linkedin', ''),
  (11, 'menuBar', 'default'),
  (11, 'mobile', ''),
  (11, 'notifyAbsenceEvents', '0'),
  (11, 'notifyCalendarEvents', '0'),
  (11, 'notifyGroupEvents', '0'),
  (11, 'notifyHolidayEvents', '0'),
  (11, 'notifyMonthEvents', '0'),
  (11, 'notifyNone', '1'),
  (11, 'notifyRoleEvents', '0'),
  (11, 'notifyUserCalEvents', '0'),
  (11, 'notifyUserCalEventsOwn', '0'),
  (11, 'notifyUserCalGroups', '0'),
  (11, 'notifyUserEvents', '0'),
  (11, 'phone', ''),
  (11, 'position', ''),
  (11, 'region', '1'),
  (11, 'showMonths', '1'),
  (11, 'skype', ''),
  (11, 'title', ''),
  (11, 'twitter', ''),
  (11, 'verifycode', ''),
  (7, 'avatar', 'sherlock.png'),
  (7, 'calendarMonths', 'default'),
  (7, 'calfilterGroup', 'all'),
  (7, 'calfilterMonth', '202211'),
  (7, 'calfilterRegion', '1'),
  (7, 'calViewMode', 'fullmonth'),
  (7, 'custom1', ''),
  (7, 'custom2', ''),
  (7, 'custom3', ''),
  (7, 'custom4', ''),
  (7, 'custom5', ''),
  (7, 'facebook', ''),
  (7, 'gender', 'male'),
  (7, 'google', ''),
  (7, 'id', ''),
  (7, 'language', 'english'),
  (7, 'linkedin', ''),
  (7, 'menuBar', 'default'),
  (7, 'mobile', ''),
  (7, 'notifyAbsenceEvents', '0'),
  (7, 'notifyCalendarEvents', '0'),
  (7, 'notifyGroupEvents', '0'),
  (7, 'notifyHolidayEvents', '0'),
  (7, 'notifyMonthEvents', '0'),
  (7, 'notifyNone', '1'),
  (7, 'notifyRoleEvents', '0'),
  (7, 'notifyUserCalEvents', '0'),
  (7, 'notifyUserCalEventsOwn', '0'),
  (7, 'notifyUserCalGroups', '0'),
  (7, 'notifyUserEvents', '0'),
  (7, 'phone', ''),
  (7, 'position', ''),
  (7, 'region', '1'),
  (7, 'showMonths', '1'),
  (7, 'skype', ''),
  (7, 'title', ''),
  (7, 'twitter', ''),
  (7, 'verifycode', ''),
  (7, 'width', 'full'),
  (9, 'avatar', 'zeuss.png'),
  (9, 'calendarMonths', 'default'),
  (9, 'calfilterGroup', 'all'),
  (9, 'calViewMode', 'fullmonth'),
  (9, 'custom1', ''),
  (9, 'custom2', ''),
  (9, 'custom3', ''),
  (9, 'custom4', ''),
  (9, 'custom5', ''),
  (9, 'facebook', ''),
  (9, 'gender', 'male'),
  (9, 'google', ''),
  (9, 'id', ''),
  (9, 'language', 'default'),
  (9, 'linkedin', ''),
  (9, 'menuBar', 'default'),
  (9, 'mobile', ''),
  (9, 'notifyAbsenceEvents', '0'),
  (9, 'notifyCalendarEvents', '0'),
  (9, 'notifyGroupEvents', '0'),
  (9, 'notifyHolidayEvents', '0'),
  (9, 'notifyMonthEvents', '0'),
  (9, 'notifyNone', '1'),
  (9, 'notifyRoleEvents', '0'),
  (9, 'notifyUserCalEvents', '0'),
  (9, 'notifyUserCalEventsOwn', '0'),
  (9, 'notifyUserCalGroups', '0'),
  (9, 'notifyUserEvents', '0'),
  (9, 'phone', ''),
  (9, 'position', ''),
  (9, 'region', '1'),
  (9, 'showMonths', '1'),
  (9, 'skype', ''),
  (9, 'title', ''),
  (9, 'twitter', ''),
  (9, 'verifycode', '');

-- --------------------------------------------------------
--
-- Archive tables. Same shape/policy as sql/basic.sql - see that file's
-- header. No archive data in the sample dataset.
--
-- --------------------------------------------------------
--
-- Table structure for table `tcneo_archive_users`
--
DROP TABLE IF EXISTS `tcneo_archive_users`;

CREATE TABLE `tcneo_archive_users` (
  `id` int(10) unsigned NOT NULL,
  `username` varchar(40) NOT NULL DEFAULT '',
  `password` varchar(255) DEFAULT NULL,
  `firstname` varchar(80) DEFAULT NULL,
  `lastname` varchar(80) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `order_key` varchar(80) NOT NULL DEFAULT '0',
  `role_id` int(10) unsigned DEFAULT NULL,
  `locked` tinyint(1) NOT NULL DEFAULT 0,
  `hidden` tinyint(1) NOT NULL DEFAULT 0,
  `onhold` tinyint(1) NOT NULL DEFAULT 0,
  `verify` tinyint(1) NOT NULL DEFAULT 0,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `bad_logins` tinyint(4) NOT NULL DEFAULT 0,
  `bad_logins_start` int(10) unsigned NOT NULL DEFAULT 0,
  `grace_start` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `last_pw_change` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `last_login` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `created` datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `oidc_sub` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_username` (`username`),
  KEY `idx_firstname` (`firstname`),
  KEY `idx_lastname` (`lastname`),
  CONSTRAINT `fk_ausers_role` FOREIGN KEY (`role_id`) REFERENCES `tcneo_roles` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_archive_absence_days`
--
DROP TABLE IF EXISTS `tcneo_archive_absence_days`;

CREATE TABLE `tcneo_archive_absence_days` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `day` date NOT NULL,
  `absence_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_day` (`user_id`, `day`),
  CONSTRAINT `fk_aad_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_archive_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aad_absence` FOREIGN KEY (`absence_id`) REFERENCES `tcneo_absences` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_archive_allowances`
--
DROP TABLE IF EXISTS `tcneo_archive_allowances`;

CREATE TABLE `tcneo_archive_allowances` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `absence_id` int(10) unsigned DEFAULT NULL,
  `carryover` smallint(6) DEFAULT 0,
  `allowance` smallint(6) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_aal_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_archive_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aal_absence` FOREIGN KEY (`absence_id`) REFERENCES `tcneo_absences` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_archive_daynotes`
--
DROP TABLE IF EXISTS `tcneo_archive_daynotes`;

CREATE TABLE `tcneo_archive_daynotes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `day` date NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `region_id` int(10) unsigned DEFAULT NULL,
  `daynote` text DEFAULT NULL,
  `color` varchar(16) NOT NULL DEFAULT 'default',
  `confidential` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_adn_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_archive_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_adn_region` FOREIGN KEY (`region_id`) REFERENCES `tcneo_regions` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_archive_user_attachment`
--
DROP TABLE IF EXISTS `tcneo_archive_user_attachment`;

CREATE TABLE `tcneo_archive_user_attachment` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `attachment_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_aua_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_archive_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aua_attachment` FOREIGN KEY (`attachment_id`) REFERENCES `tcneo_attachments` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_archive_user_group`
--
DROP TABLE IF EXISTS `tcneo_archive_user_group`;

CREATE TABLE `tcneo_archive_user_group` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `group_id` int(10) unsigned DEFAULT NULL,
  `type` enum('member', 'manager', 'guest') NOT NULL DEFAULT 'member',
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_aug_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_archive_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aug_group` FOREIGN KEY (`group_id`) REFERENCES `tcneo_groups` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_archive_user_message`
--
DROP TABLE IF EXISTS `tcneo_archive_user_message`;

CREATE TABLE `tcneo_archive_user_message` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `message_id` int(10) unsigned DEFAULT NULL,
  `popup` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_aum_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_archive_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aum_message` FOREIGN KEY (`message_id`) REFERENCES `tcneo_messages` (`id`) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- --------------------------------------------------------
--
-- Table structure for table `tcneo_archive_user_option`
--
DROP TABLE IF EXISTS `tcneo_archive_user_option`;

CREATE TABLE `tcneo_archive_user_option` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `option` varchar(40) DEFAULT NULL,
  `value` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_option` (`option`),
  CONSTRAINT `fk_auo_user` FOREIGN KEY (`user_id`) REFERENCES `tcneo_archive_users` (`id`) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- BEGIN TCN SAMPLE ABSENCES
-- Demo absence days for the Oct 2026 - Mar 2027 timeline.
-- Generated: 2026-12-08
-- Range: 2026-10-01 to 2027-03-31 (workdays, no public holidays)
-- Rows: 417
-- Covers users 2-13 and absence types 1-9 (Vacation, Sick, Day Off,
-- Duty Trip, Home Office, Not Present, Training, Tentative, Half day).
-- Idempotent: INSERT IGNORE preserves existing user/day rows.

INSERT IGNORE INTO `tcneo_absence_days` (user_id, day, absence_id) VALUES
  (2, '2026-10-05', 9),
  (2, '2026-10-07', 1),
  (2, '2026-10-08', 1),
  (2, '2026-10-09', 1),
  (2, '2026-10-12', 1),
  (2, '2026-10-13', 1),
  (2, '2026-10-14', 1),
  (2, '2026-10-15', 3),
  (2, '2026-10-19', 6),
  (2, '2026-10-27', 5),
  (2, '2026-10-29', 2),
  (2, '2026-10-30', 9),
  (2, '2026-11-10', 5),
  (2, '2026-11-11', 4),
  (2, '2026-11-12', 4),
  (2, '2026-11-13', 4),
  (2, '2026-11-17', 5),
  (2, '2026-11-18', 2),
  (2, '2026-11-24', 5),
  (2, '2026-12-01', 5),
  (2, '2026-12-08', 5),
  (2, '2026-12-22', 5),
  (2, '2027-01-07', 5),
  (2, '2027-01-19', 5),
  (2, '2027-01-21', 5),
  (2, '2027-01-26', 7),
  (2, '2027-01-27', 7),
  (2, '2027-02-01', 1),
  (2, '2027-02-02', 1),
  (2, '2027-02-03', 1),
  (2, '2027-02-04', 1),
  (2, '2027-02-05', 1),
  (2, '2027-02-08', 1),
  (2, '2027-02-09', 1),
  (2, '2027-02-10', 1),
  (2, '2027-02-18', 5),
  (2, '2027-03-12', 8),
  (2, '2027-03-18', 5),
  (2, '2027-03-22', 8),
  (3, '2026-10-05', 2),
  (3, '2026-10-06', 2),
  (3, '2026-10-07', 5),
  (3, '2026-10-08', 9),
  (3, '2026-10-21', 5),
  (3, '2026-10-27', 1),
  (3, '2026-10-28', 1),
  (3, '2026-10-29', 1),
  (3, '2026-10-30', 1),
  (3, '2026-11-02', 1),
  (3, '2026-11-03', 1),
  (3, '2026-11-06', 5),
  (3, '2026-11-09', 4),
  (3, '2026-11-10', 4),
  (3, '2026-11-11', 4),
  (3, '2026-11-18', 3),
  (3, '2026-11-24', 2),
  (3, '2026-12-04', 5),
  (3, '2026-12-29', 7),
  (3, '2026-12-30', 7),
  (3, '2027-01-27', 5),
  (3, '2027-02-01', 5),
  (3, '2027-02-12', 1),
  (3, '2027-02-15', 1),
  (3, '2027-02-16', 1),
  (3, '2027-02-25', 8),
  (3, '2027-02-26', 5),
  (3, '2027-03-18', 4),
  (3, '2027-03-19', 4),
  (3, '2027-03-31', 5),
  (4, '2026-10-05', 2),
  (4, '2026-10-08', 5),
  (4, '2026-10-14', 4),
  (4, '2026-10-15', 4),
  (4, '2026-10-16', 4),
  (4, '2026-10-19', 2),
  (4, '2026-10-20', 2),
  (4, '2026-11-03', 5),
  (4, '2026-11-06', 1),
  (4, '2026-11-09', 1),
  (4, '2026-11-10', 1),
  (4, '2026-11-11', 1),
  (4, '2026-11-12', 1),
  (4, '2026-11-13', 1),
  (4, '2026-11-17', 5),
  (4, '2026-11-18', 9),
  (4, '2026-11-19', 5),
  (4, '2026-11-25', 3),
  (4, '2026-11-26', 3),
  (4, '2026-12-01', 5),
  (4, '2026-12-04', 9),
  (4, '2026-12-08', 5),
  (4, '2026-12-11', 7),
  (4, '2026-12-14', 7),
  (4, '2026-12-15', 7),
  (4, '2026-12-16', 7),
  (4, '2026-12-17', 5),
  (4, '2026-12-22', 5),
  (4, '2027-01-12', 5),
  (4, '2027-02-12', 8),
  (4, '2027-02-16', 5),
  (4, '2027-03-02', 8),
  (4, '2027-03-04', 5),
  (4, '2027-03-16', 5),
  (4, '2027-03-17', 1),
  (4, '2027-03-18', 1),
  (4, '2027-03-19', 1),
  (5, '2026-10-02', 5),
  (5, '2026-10-15', 1),
  (5, '2026-10-16', 1),
  (5, '2026-10-19', 1),
  (5, '2026-10-20', 1),
  (5, '2026-10-21', 1),
  (5, '2026-11-05', 4),
  (5, '2026-11-06', 4),
  (5, '2026-11-10', 2),
  (5, '2026-11-11', 2),
  (5, '2026-11-17', 9),
  (5, '2026-11-20', 5),
  (5, '2026-11-27', 5),
  (5, '2026-12-02', 3),
  (5, '2026-12-03', 3),
  (5, '2026-12-08', 9),
  (5, '2026-12-18', 5),
  (5, '2027-01-11', 8),
  (5, '2027-01-18', 5),
  (5, '2027-01-25', 5),
  (5, '2027-01-27', 7),
  (5, '2027-01-28', 7),
  (5, '2027-01-29', 7),
  (5, '2027-02-05', 5),
  (5, '2027-02-11', 1),
  (5, '2027-02-12', 1),
  (5, '2027-02-15', 1),
  (5, '2027-02-16', 1),
  (5, '2027-02-17', 1),
  (5, '2027-02-18', 1),
  (5, '2027-03-01', 5),
  (5, '2027-03-08', 5),
  (5, '2027-03-12', 5),
  (5, '2027-03-15', 5),
  (6, '2026-10-01', 2),
  (6, '2026-10-09', 9),
  (6, '2026-10-13', 5),
  (6, '2026-10-14', 2),
  (6, '2026-10-15', 2),
  (6, '2026-10-29', 5),
  (6, '2026-11-05', 5),
  (6, '2026-11-12', 7),
  (6, '2026-11-13', 7),
  (6, '2026-11-16', 7),
  (6, '2026-11-18', 4),
  (6, '2026-11-19', 4),
  (6, '2026-11-20', 4),
  (6, '2026-11-23', 1),
  (6, '2026-11-24', 1),
  (6, '2026-11-25', 1),
  (6, '2026-11-26', 1),
  (6, '2026-11-27', 1),
  (6, '2026-11-30', 1),
  (6, '2026-12-01', 3),
  (6, '2026-12-03', 5),
  (6, '2026-12-15', 5),
  (6, '2026-12-29', 5),
  (6, '2027-01-04', 8),
  (6, '2027-02-01', 8),
  (6, '2027-02-10', 1),
  (6, '2027-02-11', 1),
  (6, '2027-02-12', 1),
  (6, '2027-02-15', 1),
  (6, '2027-02-16', 1),
  (6, '2027-02-17', 1),
  (6, '2027-02-23', 5),
  (6, '2027-03-02', 5),
  (6, '2027-03-04', 5),
  (6, '2027-03-11', 5),
  (6, '2027-03-16', 4),
  (6, '2027-03-17', 4),
  (6, '2027-03-18', 4),
  (6, '2027-03-23', 5),
  (6, '2027-03-30', 5),
  (7, '2026-10-14', 5),
  (7, '2026-10-23', 5),
  (7, '2026-10-26', 5),
  (7, '2026-10-28', 3),
  (7, '2026-11-06', 6),
  (7, '2026-11-11', 9),
  (7, '2026-11-16', 9),
  (7, '2026-11-17', 4),
  (7, '2026-11-18', 4),
  (7, '2026-11-19', 4),
  (7, '2026-11-20', 4),
  (7, '2026-11-23', 2),
  (7, '2026-11-24', 2),
  (7, '2026-11-25', 2),
  (7, '2026-11-27', 1),
  (7, '2026-11-30', 1),
  (7, '2026-12-01', 1),
  (7, '2026-12-02', 5),
  (7, '2026-12-28', 5),
  (7, '2027-01-04', 5),
  (7, '2027-01-13', 5),
  (7, '2027-01-22', 1),
  (7, '2027-01-25', 1),
  (7, '2027-01-26', 1),
  (7, '2027-01-27', 1),
  (7, '2027-01-28', 1),
  (7, '2027-01-29', 1),
  (7, '2027-02-02', 7),
  (7, '2027-02-03', 7),
  (7, '2027-02-04', 7),
  (7, '2027-02-08', 5),
  (7, '2027-03-09', 8),
  (7, '2027-03-24', 5),
  (8, '2026-10-21', 9),
  (8, '2026-10-29', 4),
  (8, '2026-10-30', 4),
  (8, '2026-11-02', 4),
  (8, '2026-11-05', 9),
  (8, '2026-11-06', 3),
  (8, '2026-11-09', 3),
  (8, '2026-11-17', 5),
  (8, '2026-11-19', 5),
  (8, '2026-11-23', 1),
  (8, '2026-11-24', 1),
  (8, '2026-11-25', 1),
  (8, '2026-11-26', 1),
  (8, '2026-11-27', 1),
  (8, '2026-11-30', 1),
  (8, '2026-12-03', 2),
  (8, '2026-12-04', 2),
  (8, '2026-12-07', 2),
  (8, '2026-12-22', 5),
  (8, '2027-01-11', 1),
  (8, '2027-01-12', 1),
  (8, '2027-01-13', 1),
  (8, '2027-01-14', 1),
  (8, '2027-01-15', 1),
  (8, '2027-01-20', 7),
  (8, '2027-01-21', 7),
  (8, '2027-01-22', 7),
  (8, '2027-01-25', 7),
  (8, '2027-01-26', 5),
  (8, '2027-02-02', 8),
  (8, '2027-02-16', 5),
  (8, '2027-03-11', 5),
  (8, '2027-03-16', 8),
  (8, '2027-03-25', 5),
  (8, '2027-03-30', 5),
  (9, '2026-10-05', 4),
  (9, '2026-10-06', 4),
  (9, '2026-10-07', 4),
  (9, '2026-10-08', 4),
  (9, '2026-10-30', 9),
  (9, '2026-11-03', 2),
  (9, '2026-11-04', 2),
  (9, '2026-11-09', 3),
  (9, '2026-11-11', 6),
  (9, '2026-11-25', 5),
  (9, '2026-11-27', 5),
  (9, '2026-11-30', 1),
  (9, '2026-12-01', 1),
  (9, '2026-12-02', 1),
  (9, '2026-12-03', 1),
  (9, '2026-12-04', 1),
  (9, '2026-12-28', 5),
  (9, '2027-01-13', 5),
  (9, '2027-01-22', 7),
  (9, '2027-01-25', 7),
  (9, '2027-01-27', 8),
  (9, '2027-02-12', 5),
  (9, '2027-02-19', 5),
  (9, '2027-03-02', 4),
  (9, '2027-03-03', 4),
  (9, '2027-03-05', 1),
  (9, '2027-03-08', 1),
  (9, '2027-03-09', 1),
  (9, '2027-03-10', 1),
  (9, '2027-03-11', 1),
  (9, '2027-03-12', 1),
  (9, '2027-03-15', 1),
  (9, '2027-03-16', 1),
  (9, '2027-03-17', 5),
  (9, '2027-03-22', 5),
  (10, '2026-10-02', 9),
  (10, '2026-10-08', 5),
  (10, '2026-10-15', 5),
  (10, '2026-10-20', 2),
  (10, '2026-10-21', 2),
  (10, '2026-10-29', 4),
  (10, '2026-10-30', 4),
  (10, '2026-11-05', 3),
  (10, '2026-11-19', 9),
  (10, '2026-11-24', 1),
  (10, '2026-11-25', 1),
  (10, '2026-11-26', 1),
  (10, '2026-11-27', 1),
  (10, '2026-12-01', 5),
  (10, '2026-12-10', 5),
  (10, '2027-01-05', 5),
  (10, '2027-01-07', 5),
  (10, '2027-01-19', 7),
  (10, '2027-01-20', 7),
  (10, '2027-01-21', 7),
  (10, '2027-01-22', 7),
  (10, '2027-01-28', 5),
  (10, '2027-02-02', 5),
  (10, '2027-02-04', 5),
  (10, '2027-02-08', 1),
  (10, '2027-02-09', 1),
  (10, '2027-02-10', 1),
  (10, '2027-02-11', 1),
  (10, '2027-02-12', 1),
  (10, '2027-02-15', 1),
  (10, '2027-02-23', 8),
  (10, '2027-03-11', 5),
  (10, '2027-03-16', 8),
  (11, '2026-10-09', 5),
  (11, '2026-10-16', 5),
  (11, '2026-10-19', 6),
  (11, '2026-10-28', 3),
  (11, '2026-11-05', 2),
  (11, '2026-11-11', 9),
  (11, '2026-11-16', 9),
  (11, '2026-11-17', 1),
  (11, '2026-11-18', 1),
  (11, '2026-11-19', 1),
  (11, '2026-11-20', 1),
  (11, '2026-11-23', 1),
  (11, '2026-11-24', 1),
  (11, '2026-11-30', 4),
  (11, '2026-12-01', 4),
  (11, '2026-12-07', 2),
  (11, '2026-12-08', 2),
  (11, '2026-12-09', 7),
  (11, '2026-12-10', 7),
  (11, '2026-12-11', 7),
  (11, '2026-12-14', 7),
  (11, '2026-12-18', 5),
  (11, '2027-01-08', 8),
  (11, '2027-01-22', 5),
  (11, '2027-01-25', 5),
  (11, '2027-01-28', 1),
  (11, '2027-01-29', 1),
  (11, '2027-02-01', 1),
  (11, '2027-02-02', 1),
  (11, '2027-02-03', 1),
  (11, '2027-02-04', 1),
  (11, '2027-02-15', 5),
  (11, '2027-03-08', 5),
  (11, '2027-03-10', 5),
  (11, '2027-03-12', 5),
  (11, '2027-03-22', 5),
  (11, '2027-03-24', 5),
  (12, '2026-10-08', 1),
  (12, '2026-10-09', 1),
  (12, '2026-10-12', 1),
  (12, '2026-10-13', 1),
  (12, '2026-10-14', 1),
  (12, '2026-10-19', 9),
  (12, '2026-10-30', 2),
  (12, '2026-11-02', 2),
  (12, '2026-11-03', 2),
  (12, '2026-11-06', 7),
  (12, '2026-11-09', 7),
  (12, '2026-11-10', 2),
  (12, '2026-11-11', 2),
  (12, '2026-11-12', 4),
  (12, '2026-11-13', 4),
  (12, '2026-11-16', 4),
  (12, '2026-11-24', 5),
  (12, '2026-11-30', 3),
  (12, '2026-12-01', 3),
  (12, '2026-12-10', 5),
  (12, '2027-01-07', 5),
  (12, '2027-01-15', 8),
  (12, '2027-01-21', 5),
  (12, '2027-01-28', 5),
  (12, '2027-02-02', 1),
  (12, '2027-02-03', 1),
  (12, '2027-02-04', 1),
  (12, '2027-02-15', 4),
  (12, '2027-02-16', 4),
  (12, '2027-03-02', 5),
  (12, '2027-03-16', 5),
  (12, '2027-03-25', 5),
  (12, '2027-03-30', 8),
  (13, '2026-10-02', 5),
  (13, '2026-10-05', 4),
  (13, '2026-10-06', 4),
  (13, '2026-10-21', 5),
  (13, '2026-10-27', 2),
  (13, '2026-10-28', 2),
  (13, '2026-10-29', 2),
  (13, '2026-11-02', 3),
  (13, '2026-11-03', 3),
  (13, '2026-11-05', 9),
  (13, '2026-11-09', 5),
  (13, '2026-11-10', 7),
  (13, '2026-11-11', 7),
  (13, '2026-11-25', 9),
  (13, '2026-11-26', 1),
  (13, '2026-11-27', 1),
  (13, '2026-11-30', 1),
  (13, '2026-12-01', 1),
  (13, '2026-12-02', 1),
  (13, '2026-12-14', 5),
  (13, '2026-12-21', 5),
  (13, '2026-12-30', 5),
  (13, '2027-01-29', 5),
  (13, '2027-02-10', 5),
  (13, '2027-02-26', 1),
  (13, '2027-03-01', 1),
  (13, '2027-03-02', 1),
  (13, '2027-03-03', 1),
  (13, '2027-03-04', 1),
  (13, '2027-03-05', 1),
  (13, '2027-03-11', 8);
-- END TCN SAMPLE ABSENCES

-- --------------------------------------------------------
--
-- Dumping data for table `tcneo_absence_requests`
--
-- Demo approval history. Approved requests match the seeded
-- tcneo_absence_days rows exactly; pending, declined and withdrawn
-- requests have no calendar entries. One request was entered directly
-- by a manager (decision reason and note 'entered directly').
--
INSERT INTO
  `tcneo_absence_requests` (`id`, `user_id`, `absence_id`, `kind`, `cancels_request_id`, `start_day`, `end_day`, `start_half`, `end_half`, `days`, `status`, `requested_by`, `requested_at`, `decided_by`, `decided_at`, `decision_reason`, `note`)
VALUES
  (1, 3, 2, 'add', NULL, '2026-10-05', '2026-10-06', 0, 0, 2.00, 'approved', 3, '2026-09-29 08:12:00', 9, '2026-09-30 07:41:00', '', 'Flu, staying home.'),
  (2, 4, 4, 'add', NULL, '2026-10-14', '2026-10-16', 0, 0, 3.00, 'approved', 4, '2026-10-02 09:30:00', 7, '2026-10-05 08:05:00', '', 'Client visit in Lyon.'),
  (3, 2, 1, 'add', NULL, '2026-10-12', '2026-10-14', 0, 0, 3.00, 'approved', 2, '2026-09-21 10:15:00', 1, '2026-09-22 09:00:00', '', 'Autumn break.'),
  (4, 6, 1, 'add', NULL, '2026-11-23', '2026-11-27', 0, 0, 5.00, 'approved', 6, '2026-11-02 11:05:00', 7, '2026-11-03 08:22:00', '', ''),
  (5, 8, 1, 'add', NULL, '2027-01-11', '2027-01-15', 0, 0, 5.00, 'approved', 8, '2026-12-01 13:40:00', 2, '2026-12-02 08:10:00', '', 'Winter holiday.'),
  (6, 10, 7, 'add', NULL, '2027-01-19', '2027-01-22', 0, 0, 4.00, 'approved', 10, '2026-12-14 09:05:00', 9, '2026-12-15 07:55:00', '', 'Safety training course.'),
  (7, 12, 4, 'add', NULL, '2027-02-15', '2027-02-16', 0, 0, 2.00, 'approved', 12, '2027-01-28 15:20:00', 11, '2027-01-29 08:30:00', '', 'Ferry flight to Shannon.'),
  (8, 13, 1, 'add', NULL, '2027-03-01', '2027-03-05', 0, 0, 5.00, 'approved', 13, '2027-02-09 10:00:00', 11, '2027-02-10 09:12:00', '', 'Spring break with the family.'),
  (9, 5, 7, 'add', NULL, '2027-01-27', '2027-01-29', 0, 0, 3.00, 'approved', 2, '2027-01-20 16:40:00', 2, '2027-01-20 16:40:00', 'entered directly', 'entered directly'),
  (10, 3, 1, 'add', NULL, '2027-02-22', '2027-02-24', 0, 0, 3.00, 'requested', 3, '2026-12-03 09:24:00', NULL, NULL, '', 'Short break after the release.'),
  (11, 5, 5, 'add', NULL, '2027-01-19', '2027-01-21', 0, 0, 3.00, 'requested', 5, '2026-12-04 14:02:00', NULL, NULL, '', 'Home office while the flat is rewired.'),
  (12, 8, 3, 'add', NULL, '2027-03-08', '2027-03-10', 0, 0, 3.00, 'requested', 8, '2027-02-23 09:10:00', NULL, NULL, '', 'Long weekend with the family.'),
  (13, 12, 1, 'add', NULL, '2027-01-18', '2027-01-20', 0, 0, 3.00, 'requested', 12, '2026-12-06 19:15:00', NULL, NULL, '', 'Family visit.'),
  (14, 4, 1, 'add', NULL, '2027-02-22', '2027-02-24', 0, 0, 3.00, 'declined', 4, '2027-01-12 10:30:00', 7, '2027-01-13 07:48:00', 'Team coverage too low during the audit week - please pick another week.', ''),
  (15, 10, 1, 'add', NULL, '2027-03-08', '2027-03-10', 0, 0, 3.00, 'declined', 10, '2027-02-16 11:10:00', 9, '2027-02-17 08:15:00', 'Please move this after the month-end closing.', ''),
  (16, 13, 1, 'add', NULL, '2027-01-18', '2027-01-20', 0, 0, 3.00, 'cancelled', 13, '2026-11-30 12:20:00', 13, '2026-12-04 16:05:00', '', 'Plans changed.');

SET FOREIGN_KEY_CHECKS = 1;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT = @OLD_CHARACTER_SET_CLIENT */
;

/*!40101 SET CHARACTER_SET_RESULTS = @OLD_CHARACTER_SET_RESULTS */
;

/*!40101 SET COLLATION_CONNECTION = @OLD_COLLATION_CONNECTION */
;
