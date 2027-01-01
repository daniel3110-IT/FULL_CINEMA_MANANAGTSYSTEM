-- ---------------------------------------------------------------------------
-- CINEHAUS – CONSOLIDATED FULL SCHEMA (Rev. 39)
--
-- THIS single file replaces ALL former migration files:
--   kino.sql/cinehausdb.sql (Rev. 8) + news_tabelle.sql (Rev. 17)
--   + rev24_zahlungen_rechnungen.sql + rev25_kunde_neu.sql
--   + rev26_bar_lounge_standort.sql + rev27_mitglieder.sql
--   + rev29_sicherheit.sql + ki_aktivieren.sql
-- Rev. 39 adds: roles/role_permissions/member_roles (IAM RBAC),
--   mail_outbox (mail queue), payments offline provider + status.
-- Target stack: PHP 8.5, MariaDB 11.4 (see docker-compose.yml §dev).
-- Version-neutral: runs on MySQL 5.7+ and MariaDB 10/11/12 (InnoDB, utf8mb4, FKs).
--
-- IDEMPOTENT: safe to run multiple times.
--   * CREATE TABLE IF NOT EXISTS (fresh instance: complete end state)
--   * guarded ALTERs via information_schema (upgrades legacy databases)
--   * seed data with INSERT IGNORE / explicit IDs + WHERE guards
--
-- Import (as root – the script contains DDL, the app user does not have it):
--   sudo mariadb -u root < app/sql/cinehausdb.sql
-- This is the ONLY database command (Rev. 30, client order). Account-based
-- test data (users with argon2id hashes, dynamic bookings, vouchers) is
-- created by:  php dev_and_test/tes_seed/seed_all.php  (one command, all seeders).
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `cinemagsys`
  DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;
USE `cinemagsys`;

-- ---------------------------------------------------------------------------
-- films (end state incl. Rev. 4 is_active, Rev. 8 description/format/language/premiere_date,
--       Rev. 11.1 A4 Poster/trailer_url, Rev. 24 EN title/description)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `films` (
  `film_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       varchar(110) NOT NULL,
  `genre`       varchar(25)  NOT NULL,
  `age_rating`         int(11)      NOT NULL,
  `duration`      varchar(25)  NOT NULL,
  `loge_price`  DECIMAL(10,2) NOT NULL,
  `price`       DECIMAL(10,2) NOT NULL,
  `is_active`       tinyint(1)   NOT NULL DEFAULT 1,          -- Rev. 4: Soft-Delete
  `description` text        NULL,                        -- Rev. 8: Kurzbeschreibung
  `format`      enum('2D','3D') NOT NULL DEFAULT '2D',    -- Rev. 8: format-Tag
  `language`     enum('DE','OV') NOT NULL DEFAULT 'DE',    -- Rev. 8: DE=synchron, OV=Original
  `premiere_date`    date         NULL,                        -- Rev. 8: offizieller Start
  `trailer_url`     varchar(255) NULL,                        -- Rev. 8 (Phase 3.3): trailer_url-url (YouTube, DE) · DEPRECATED (Rev. 24/45): Web-UI entfernt, nur noch API-Lesefeld (film-endpoint)
  `trailer_en_url` varchar(255) NULL,                       -- Rev. 11.1 (A4): englischer trailer_url (YouTube) · DEPRECATED (Rev. 24/45), siehe trailer_url
  `poster_url`   varchar(255) NULL,                        -- Rev. 11.1 (A4): real poster (TMDB/upload); empty = generator SVG
  `title_en`     varchar(110) NULL,                        -- Rev. 24 (i18n): English title (DE fallback)
  `description_en` text       NULL,                       -- Rev. 24 (i18n): English description
  PRIMARY KEY (`film_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTERs für Rev. 11.1 (A4): trailer_en_url + poster_url (Bestands-DBs)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'trailer_en_url') = 0,
  'ALTER TABLE `films` ADD COLUMN `trailer_en_url` varchar(255) NULL AFTER `trailer_url`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'poster_url') = 0,
  'ALTER TABLE `films` ADD COLUMN `poster_url` varchar(255) NULL AFTER `trailer_en_url`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 24 (i18n): guarded ALTERs for title_en/description_en (legacy databases)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'title_en') = 0,
  'ALTER TABLE `films` ADD COLUMN `title_en` varchar(110) NULL AFTER `poster_url`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'description_en') = 0,
  'ALTER TABLE `films` ADD COLUMN `description_en` text NULL AFTER `description`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Guarded ALTERs for legacy databases (fresh installs: columns already exist)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'is_active') = 0,
  'ALTER TABLE `films` ADD COLUMN `is_active` tinyint(1) NOT NULL DEFAULT 1 AFTER `loge_price`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'description') = 0,
  'ALTER TABLE `films` ADD COLUMN `description` text NULL AFTER `is_active`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'format') = 0,
  'ALTER TABLE `films` ADD COLUMN `format` enum(''2D'',''3D'') NOT NULL DEFAULT ''2D'' AFTER `description`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'language') = 0,
  'ALTER TABLE `films` ADD COLUMN `language` enum(''DE'',''OV'') NOT NULL DEFAULT ''DE'' AFTER `format`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'premiere_date') = 0,
  'ALTER TABLE `films` ADD COLUMN `premiere_date` date NULL AFTER `language`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'trailer_url') = 0,
  'ALTER TABLE `films` ADD COLUMN `trailer_url` varchar(255) NULL AFTER `premiere_date`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Seed: legacy films (Rev. 1/2) – fixed IDs, re-import harmless
INSERT IGNORE INTO `films` (`film_id`, `title`, `genre`, `age_rating`, `duration`, `loge_price`, `price`) VALUES
(1, 'Die Schöne und das Biest', 'Fantasy, Abenteuer', 6,  '130 Minuten', 12, 9),
(2, 'Fast & Furious 8',         'Action, Krimi',      12, '136 Minuten', 12, 9),
(3, 'Ghost in the Shell',       'Thriller, Sci-Fi',   16, '107 Minuten', 12, 9),
(4, 'Life',                     'Sci-Fi, Thriller',   16, '105 Minuten', 12, 9),
(5, 'Kong: Skull Island',       'Abenteuer, Action',  12, '119 Minuten', 12, 9),
(6, 'The Boss Baby',            'Animation',           6,  '97 Minuten',  12, 9);

-- Backfill format/language tags for legacy films (only if premiere_date never set)
UPDATE `films` SET `format` = '2D', `language` = 'DE', `premiere_date` = '2017-03-02' WHERE `film_id` = 1 AND `premiere_date` IS NULL;
UPDATE `films` SET `format` = '2D', `language` = 'OV', `premiere_date` = '2017-04-13' WHERE `film_id` = 2 AND `premiere_date` IS NULL;
UPDATE `films` SET `format` = '3D', `language` = 'OV', `premiere_date` = '2017-03-16' WHERE `film_id` = 3 AND `premiere_date` IS NULL;
UPDATE `films` SET `format` = '2D', `language` = 'OV', `premiere_date` = '2017-04-13' WHERE `film_id` = 4 AND `premiere_date` IS NULL;
UPDATE `films` SET `format` = '3D', `language` = 'DE', `premiere_date` = '2017-03-09' WHERE `film_id` = 5 AND `premiere_date` IS NULL;
UPDATE `films` SET `format` = '3D', `language` = 'DE', `premiere_date` = '2017-03-30' WHERE `film_id` = 6 AND `premiere_date` IS NULL;

-- Trailers of legacy films (moved from old start page to film detail page,
-- Phase 3.3). Only set if none entered yet.
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=XP6FEDUc7RQ' WHERE `film_id` = 1 AND (`trailer_url` IS NULL OR `trailer_url` = '');
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=6A8aSTPeQKM' WHERE `film_id` = 2 AND (`trailer_url` IS NULL OR `trailer_url` = '');
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=6gpr1fe9rtU' WHERE `film_id` = 3 AND (`trailer_url` IS NULL OR `trailer_url` = '');
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=nafe857DJJw' WHERE `film_id` = 4 AND (`trailer_url` IS NULL OR `trailer_url` = '');
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=OZI456zhMz4' WHERE `film_id` = 5 AND (`trailer_url` IS NULL OR `trailer_url` = '');
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=YcSc0Zq9RmE' WHERE `film_id` = 6 AND (`trailer_url` IS NULL OR `trailer_url` = '');

-- Seed: current films (Rev. 8, Phase 2.1) – film 10 is the upcoming premiere
INSERT IGNORE INTO `films`
  (`film_id`, `title`, `genre`, `age_rating`, `duration`, `loge_price`, `price`, `is_active`, `description`, `format`, `language`, `premiere_date`) VALUES
(7, 'Alien: Romulus', 'Horror, Sci-Fi', 16, '119 Minuten', 12, 9, 1,
 'Back on the ship: Eine Gruppe junger Kolonisten muss sich an Bord einer verlassenen Raumstation gegen eine neue Bedrohung zur Wehr setzen.', '2D', 'OV', '2024-08-14'),
(8, 'Deadpool & Wolverine', 'Action, Komödie', 16, '128 Minuten', 12, 9, 1,
 'Zusammen mit dem widerwilligen Wolverine macht sich Deadpool auf die Suche nach einem neuen Weg – voller Überraschungen und Querverweise.', '2D', 'OV', '2024-07-24'),
(9, 'Inside Out 2', 'Animation, Familie', 6, '96 Minuten', 12, 9, 1,
 'Riley wird größer – und in ihrer Zentrale ziehen neue Emotionen ein. Fortsetzung für die ganze Familie.', '2D', 'DE', '2024-06-13'),
(10, 'Avatar: Fire and Ash', 'Sci-Fi, Abenteuer', 12, '195 Minuten', 12, 9, 1,
 'Der dritte Teil der Pandora-Saga: neue Clans, neue Welten und ein Kampf um die Zukunft von Pandora. Premiere am 17.12.2026 – Vorab-Vorstellungen ab 12.12.', '3D', 'OV', '2026-12-17');

-- ---------------------------------------------------------------------------
-- Hall (end state Rev. F069 – DYNAMIC venue management):
--   Zero hardcoded halls: production clean install creates the table only.
--   Demo halls (colour names Rev. 20) live in the Dev/Test seed bundle:
--   database/seeds/dev_test/sql/30_seed_halls.sql (two-mode-init Mode B).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `halls` (
  `hall_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`    varchar(64) DEFAULT NULL,
  `code`    varchar(32) DEFAULT NULL,                    -- Rev. F069: unique slug
  `type`     enum('gross','klein','imax','lounge','club') NOT NULL DEFAULT 'klein',
  `venue_type` enum('auditorium','lounge','open_air','studio','custom') NOT NULL DEFAULT 'auditorium',
  `seating_mode` enum('assigned_seats','general_admission') NOT NULL DEFAULT 'assigned_seats',
  `total_capacity` int(11) UNSIGNED NOT NULL DEFAULT 0,   -- Rev. F069: explicit capacity (KPI/F-041)
  `formats` enum('2D','2D+3D') NOT NULL DEFAULT '2D',   -- Rev. 20: 3D-Fähigkeit je halls (Rot + IMAX)
  `capabilities` json DEFAULT NULL,                      -- Rev. F069: 2D/3D/IMAX/Atmos/35mm/OV/A11y
  `default_cleaning_buffer_minutes` int(11) UNSIGNED NOT NULL DEFAULT 15,
  `status` enum('active','maintenance','archived') NOT NULL DEFAULT 'active',
  `sort_order` int(11) NOT NULL DEFAULT 0,               -- Rev. F069: F-039 lane order
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`hall_id`),
  UNIQUE KEY `uq_halls_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add hall-type column / extend enum for legacy databases (idempotent):
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'type') = 0,
  'ALTER TABLE `halls` ADD COLUMN `type` enum(''gross'',''klein'',''imax'',''lounge'',''club'') NOT NULL DEFAULT ''klein'' AFTER `name`',
  'ALTER TABLE `halls` MODIFY `type` enum(''gross'',''klein'',''imax'',''lounge'',''club'') NOT NULL DEFAULT ''klein'''));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 20: add formats column (2D vs. 2D+3D) for legacy databases.
-- (Must run AFTER the type ALTER: AFTER `type` requires the type column.)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'formats') = 0,
  'ALTER TABLE `halls` ADD COLUMN `formats` enum(''2D'',''2D+3D'') NOT NULL DEFAULT ''2D'' AFTER `type`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. F069: dynamic hall & venue columns for legacy databases (guarded,
-- idempotent). Fresh installs already have every column via CREATE TABLE.
-- F069-ALT-1
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'code') = 0,
  'ALTER TABLE `halls` ADD COLUMN `code` varchar(32) NULL AFTER `name`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'venue_type') = 0,
  'ALTER TABLE `halls` ADD COLUMN `venue_type` enum(''auditorium'',''lounge'',''open_air'',''studio'',''custom'') NOT NULL DEFAULT ''auditorium'' AFTER `type`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'seating_mode') = 0,
  'ALTER TABLE `halls` ADD COLUMN `seating_mode` enum(''assigned_seats'',''general_admission'') NOT NULL DEFAULT ''assigned_seats'' AFTER `venue_type`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'total_capacity') = 0,
  'ALTER TABLE `halls` ADD COLUMN `total_capacity` int(11) UNSIGNED NOT NULL DEFAULT 0 AFTER `seating_mode`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'capabilities') = 0,
  'ALTER TABLE `halls` ADD COLUMN `capabilities` json DEFAULT NULL AFTER `formats`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'default_cleaning_buffer_minutes') = 0,
  'ALTER TABLE `halls` ADD COLUMN `default_cleaning_buffer_minutes` int(11) UNSIGNED NOT NULL DEFAULT 15 AFTER `capabilities`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'status') = 0,
  'ALTER TABLE `halls` ADD COLUMN `status` enum(''active'',''maintenance'',''archived'') NOT NULL DEFAULT ''active'' AFTER `default_cleaning_buffer_minutes`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'sort_order') = 0,
  'ALTER TABLE `halls` ADD COLUMN `sort_order` int(11) NOT NULL DEFAULT 0 AFTER `status`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'created_at') = 0,
  'ALTER TABLE `halls` ADD COLUMN `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `sort_order`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'updated_at') = 0,
  'ALTER TABLE `halls` ADD COLUMN `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'notes') = 0,
  'ALTER TABLE `halls` ADD COLUMN `notes` text DEFAULT NULL AFTER `updated_at`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Widen name for dynamic venue names (e.g. "Hall 1 - Main").
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'name'
     AND CHARACTER_MAXIMUM_LENGTH < 64) > 0,
  'ALTER TABLE `halls` MODIFY `name` varchar(64) DEFAULT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Unique slug index for legacy databases.
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND INDEX_NAME = 'uq_halls_code') = 0,
  'ALTER TABLE `halls` ADD UNIQUE KEY `uq_halls_code` (`code`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. F069: backfill new columns for LEGACY rows only (idempotent — touches
-- zero/default values only). Fresh installs have zero rows: all UPDATEs no-op.
UPDATE `halls` SET `total_capacity` = 80 WHERE `type` IN ('gross','imax') AND `total_capacity` = 0;
UPDATE `halls` SET `total_capacity` = 30 WHERE `type` = 'klein'  AND `total_capacity` = 0;
UPDATE `halls` SET `total_capacity` = 25 WHERE `type` = 'lounge' AND `total_capacity` = 0;
UPDATE `halls` SET `total_capacity` = 40 WHERE `type` = 'club'   AND `total_capacity` = 0;
UPDATE `halls` SET `venue_type` = 'lounge', `seating_mode` = 'general_admission'
 WHERE `type` = 'lounge' AND `venue_type` = 'auditorium' AND `seating_mode` = 'assigned_seats';
UPDATE `halls` SET `venue_type` = 'studio' WHERE `type` = 'club' AND `venue_type` = 'auditorium';
UPDATE `halls` SET `capabilities` = JSON_ARRAY('2D','3D') WHERE `formats` = '2D+3D' AND `capabilities` IS NULL;
UPDATE `halls` SET `capabilities` = JSON_ARRAY('2D') WHERE `formats` = '2D' AND `capabilities` IS NULL;
UPDATE `halls` SET `capabilities` = JSON_ARRAY('2D','3D','IMAX') WHERE `type` = 'imax'
 AND (`capabilities` IS NULL OR JSON_LENGTH(`capabilities`) < 3);
UPDATE `halls` SET `sort_order` = `hall_id` * 10 WHERE `sort_order` = 0;
UPDATE `halls` SET `code` = CONCAT('hall-', `hall_id`) WHERE `code` IS NULL;

-- Rev. F069: the 9 demo halls (colour names, Rev. 20) are NOT seeded here
-- anymore — production clean install stays EMPTY (zero hardcoded halls).
-- Dev/Test demo rows: database/seeds/dev_test/sql/30_seed_halls.sql
-- (two-mode-init Mode B — never imported in production).

-- ---------------------------------------------------------------------------
-- Seat class: seat categories cheap → expensive (Rev. 2)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `seat_classes` (
  `seat_class_id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`      varchar(30)   NOT NULL,
  `price`     decimal(6,2)  NOT NULL,
  `color_hex`     char(7)       NOT NULL DEFAULT '#0d6efd',
  PRIMARY KEY (`seat_class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `seat_classes` (`seat_class_id`, `name`, `price`, `color_hex`) VALUES
(1, 'Standard', 8.50,  '#0d6efd'),
(2, 'Komfort',  11.00, '#198754'),
(3, 'Loge',     15.00, '#fd7e14'),
(4, 'Lounge',   25.00, '#b8860b');   -- Rev. 11/A3: luxury lounge halls (recliner)

-- ---------------------------------------------------------------------------
-- specials (Rev. 8, Phase 2.2): specials & deals from ONE data basis
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `specials` (
  `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         varchar(100) NOT NULL,
  `description` text         NULL,
  `category`    enum('special','deal','event') NOT NULL DEFAULT 'special',  -- Rev. 21: + event
  `film_id`      bigint(20) UNSIGNED NULL,                        -- Rev. 21: films-Verknüpfung (Events)
  `is_active`        tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 21 (R1): extend category enum by 'event' + add film_id column/FK for
-- legacy databases (idempotent; FK only after the column ALTER).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'specials'
     AND COLUMN_NAME = 'category' AND COLUMN_TYPE NOT LIKE '%event%') > 0,
  'ALTER TABLE `specials` MODIFY `category` enum(''special'',''deal'',''event'') NOT NULL DEFAULT ''special''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'specials' AND COLUMN_NAME = 'film_id') = 0,
  'ALTER TABLE `specials` ADD COLUMN `film_id` bigint(20) UNSIGNED NULL AFTER `category`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'specials'
     AND CONSTRAINT_NAME = 'fk_special_film') = 0,
  'ALTER TABLE `specials` ADD CONSTRAINT `fk_special_film`
     FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `specials` (`id`, `name`, `description`, `category`, `is_active`) VALUES
(1, 'Preview-Vorpremieren', 'Sehen Sie die neuen Highlights several Tage vor dem offiziellen Start – exklusiv bei uns im CINEHAUS.', 'special', 1),
(2, 'Kinderkino', 'Filmnachmittage für die ganze Familie: kindgerechte Filme, Popcorn und Saft im Ticketpreis enthalten.', 'special', 1),
(3, 'Seniorenkino', 'Mittwochs 14 Uhr: ruhiger Nachmittag, ermäßigter Eintritt, heiße Getränke im Preis enthalten.', 'special', 1),
(4, 'Mittwochs-Überraschung', 'Jeden Mittwoch ein Überraschungsfilm – 1× Popcorn und 1× Getränk für nur 5,60 €!', 'deal', 1),
(5, 'Studenten & Azubis', 'Mit gültigem Ausweis 20 % Rabatt auf alle Standard-Tickets – an der Kinokasse einlösbar.', 'deal', 1),
(6, 'Familien-Deal', 'An allen Spieltagen: 4 Kinotickets für den Preis von 3 – einfach an der Kasse zeigen.', 'deal', 1);

-- Seed: Rev. 21 (R1) – ONE-OFF special screenings („event") linked to a film.
-- Possible in large hall, small hall AND luxury lounge (lounge only via special).
INSERT IGNORE INTO `specials` (`id`, `name`, `description`, `category`, `film_id`, `is_active`) VALUES
  (7, 'Community-Vorführung: Inside Out 2',
   'Gemeinsames Vorführ-Event mit anschließendem Gespräch – einmalig im kleinen Saal „Grün".',
   'event', 9, 1),
  (8, 'Premiere-Event: Avatar – Fire and Ash',
   'Offizielle Premiere- Vorführung im IMAX „Violett" (2D + 3D) – einmalig am Premierenabend.',
   'event', 10, 1),
  (9, 'Lounge-Gala: Avatar – Fire and Ash',
   'Exklusive Gala-Vorführung in der Luxus-Lounge „Gold" (Recliner + Service) – einmaliges Event.',
   'event', 10, 1);

-- Rev. 21 (R1): event screenings (IDs 25–27, various hall sizes incl. lounge)
-- are seeded further below, AFTER the `screenings` table has been created.
-- (Rev. 30 order fix: the old position inserted into a table that did not
-- exist yet on fresh installs.)

-- Rev. 21 (R5): trailer URLs for current films (all IDs verified via YouTube
-- oEmbed / Piped search API; only set while the field is still empty).
-- Films 8/9: official trailer (EN audio) in the DE field → one button; EN field stays empty.
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=58UIDGaVZzs',
                  `trailer_en_url` = 'https://www.youtube.com/watch?v=2W4E6N_Ci0M'
 WHERE `film_id` = 7 AND (`trailer_url` IS NULL OR `trailer_url` = '');
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=73_1biulkYk'
 WHERE `film_id` = 8 AND (`trailer_url` IS NULL OR `trailer_url` = '');
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=LEjhY15eCx0'
 WHERE `film_id` = 9 AND (`trailer_url` IS NULL OR `trailer_url` = '');
UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=2JZXCoR3bPc',
                  `trailer_en_url` = 'https://www.youtube.com/watch?v=7p_CJxjzH88'
 WHERE `film_id` = 10 AND (`trailer_url` IS NULL OR `trailer_url` = '');

-- (The Rev. 21/30 RSS `configurations` seeds live in the configurations section
--  below: they must run AFTER the table exists AND after the `value` column was
--  widened to TEXT – the rss_quellen JSON exceeds varchar(255). Importing them
--  here broke fresh installs with ERROR 1146 / data-too-long.)

-- ---------------------------------------------------------------------------
-- User (Rev. 4, FR-1/FR-2): argon2id hash, role. Rev. 30 (client order):
--   * email becomes OPTIONAL – administrators/employees log in with their
--     USERNAME only (no email required); customers still register with email
--   * role enum extended by 'mitarbeiter' (employee, below 'mgmt')
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `members` (
  `member_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`       varchar(254) NULL,
  `name`        varchar(150) DEFAULT NULL,
  `password_hash`    varchar(255) NOT NULL,
  `role`       enum('kunde','mgmt','mitarbeiter') NOT NULL DEFAULT 'kunde',
  `is_active`       tinyint(1)   NOT NULL DEFAULT 1,
  `created_at`   datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `uq_member_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 30: guarded ALTERs for legacy databases (nullable email + new role)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'email' AND IS_NULLABLE = 'NO') > 0,
  'ALTER TABLE `members` MODIFY `email` varchar(254) NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'role' AND COLUMN_TYPE NOT LIKE '%mitarbeiter%') > 0,
  'ALTER TABLE `members` MODIFY `role` enum(''kunde'',''mgmt'',''mitarbeiter'') NOT NULL DEFAULT ''kunde''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- login_attempts (Rev. 4, FR-2): rate limiting for login attempts
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(254) NOT NULL,
  `ip_address`    varchar(45)  NOT NULL,
  `success` tinyint(1)  NOT NULL DEFAULT 0,
  `created_at`  datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempt_email_created_at` (`email`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- audit_log (Rev. 4, FR-4): audit log
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`        datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action`      varchar(100) NOT NULL,
  `object`      varchar(150) DEFAULT NULL,
  `detail`      text,
  PRIMARY KEY (`id`),
  KEY `idx_audit_log_created_at` (`created_at`),
  CONSTRAINT `fk_audit_log_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- configurations (Rev. 6): central, admin-editable settings
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `configurations` (
  `key_name`    varchar(64)  NOT NULL,
  `value`         varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('paar_zuschlag', '4.00', 'Zuschlag in EUR pro Pärchensitz (wird auf den Sitzklassen-Preis aufgeschlagen)');

-- ---------------------------------------------------------------------------
-- Rev. 9 (P9/P10): AI integration – defaults + ai_logs (docs: docs/02_architecture_and_design/02_data_model.md)
-- ---------------------------------------------------------------------------
-- Widen the value column to TEXT idempotently (for long ki_system_prompts):
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'configurations'
     AND COLUMN_NAME = 'value' AND DATA_TYPE = 'varchar') = 1,
  'ALTER TABLE `configurations` MODIFY `value` TEXT NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 21 (R4) / Rev. 30: RSS configuration for the news page (admin-editable
-- under System → General settings). Rev. 30 (client order): the legacy single
-- feed (tagesschau) is REMOVED and the verified DE/EN cinema+series feed list
-- below is integrated. ON DUPLICATE KEY UPDATE forces the new list on existing
-- installations (old feeds deleted); admin edits afterwards stay until the
-- next re-import of this file. Placed here (after CREATE + TEXT widening) so
-- fresh installs work – do not move it back above the configurations section.
INSERT INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('news_rss_url',   '', 'LEGACY (Rev. 21) single feed URL – emptied in Rev. 30 (old feed removed)'),
  ('news_rss_aktiv', '1', 'Rev. 21: RSS section on the news page on/off')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

-- Rev. 30: verified feed sources (checked Dec 2026, all confirmed live):
--   DE: Serienjunkies.de, KINO.de, KINOFANS.com, Filmdienst.de
--   EN: Variety, The Hollywood Reporter, Deadline
-- (FILMSTARTS.de currently offers NO public RSS feed – all common paths return
--  404; German coverage is carried by the four DE feeds above. See
--  docs/01_project_requirements/requirement_rev30_employees_management_pos.md)
INSERT INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('rss_quellen',
   '[{"id":1,"name":"Serienjunkies.de – News (DE)","url":"https://www.serienjunkies.de/rss/news.xml","aktiv":true},{"id":2,"name":"KINO.de – Film- und Kino-News (DE)","url":"https://www.kino.de/rss/movienews","aktiv":true},{"id":3,"name":"KINOFANS.com – News (DE)","url":"https://kinofans.com/category/news/feed/","aktiv":true},{"id":4,"name":"Filmdienst – Magazin (DE)","url":"https://www.filmdienst.de/rss/magazin","aktiv":true},{"id":5,"name":"Variety (EN)","url":"https://variety.com/feed/","aktiv":true},{"id":6,"name":"The Hollywood Reporter (EN)","url":"https://www.hollywoodreporter.com/feed/","aktiv":true},{"id":7,"name":"Deadline (EN)","url":"https://deadline.com/feed/","aktiv":true}]',
   'Rev. 30: RSS feed sources (JSON; admin-editable under System → General)'),
  ('rss_quellen_zusatz', '[]', 'Rev. 30: extra source list retired – all feeds live in rss_quellen')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

-- AI defaults (admin-editable under Administration → AI; keys stay env references).
-- Rev. 11 (client order): ki_aktiv is ACTIVE by default ('1'); the kill switch
-- stays available under Administration → AI at any time. (The former helper file
-- ki_aktivieren.sql was merged into this file in Rev. 30.)
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ki_aktiv',       '1',                           'KI global an/aus (Not-Aus-Schalter; Default an)'),
  -- Rev. 48: keine Voreinstellungen mehr – Betreiber trägt Endpoint und model
  -- selbst unter Admin-Interface → KI ein (leer = noch nicht konfiguriert).
  ('ki_endpoint',    '',                            'OpenAI-kompatible Base-URL (Ollama/LM Studio/llama.cpp/vLLM/Cloud)'),
  ('ki_modell',      '',                            'Modellname der gewählten Runtime (vom Betreiber eintragen)'),
  ('ki_api_key_env', '',                            'Name einer Env-Variable mit API-Key (Key-Wert NIEMALS hier)'),
  ('ki_temperature', '0.7',                         'Generierungs-Temperatur (0 bis 1)'),
  ('ki_max_tokens',  '1024',                        'Maximale Antwortlänge in Tokens'),
  ('ki_rag_topk',    '4',                           'Anzahl Wissens-Treffer im Kontext (ab Phase P11)'),
  -- Rev. 35: dynamische AI-Anbindung über das Admin-Panel (kein lokaler
  -- AI-Container mehr). ki_api_key wird VERSCHLÜSSELTE gespeichert (siehe
  -- includes/secrets.php); klartext steht nie in der DB.
  ('ki_provider_typ',  'lokal',                     'AI-Provider-Typ: lokal (host.docker.internal) | extern | cloud'),
  ('ki_api_key',       '',                          'API-Key für den AI-Endpoint (verschlüsselt; leer = keiner)'),
  -- Rev. 35: Bildgenerierung/ComfyUI ebenfalls dynamisch per Admin-Panel.
  ('comfyui_provider', 'auto',                      'Bild-Generator: auto | a1111 | comfyui | pollinations | svg | none'),
  ('comfyui_url',      '',                          'ComfyUI/A1111 Base-URL (leer = Env-Fallback KINO_IMG_BASE_URL)'),
  ('comfyui_api_key',  '',                          'API-Key für den Bild-Generator (verschlüsselt; leer = keiner)');

-- ---------------------------------------------------------------------------
-- Rev. 45 (G6-01 / G9-05 / G9-06): provider registry as JSON, price defaults
-- for the ai_logs cost estimate (USD per 1M tokens) and retention defaults for
-- dev_and_test/tes_seed/prune.php. Registry is optional: empty/invalid JSON falls back to
-- the ki_* / comfyui_* keys (see app/includes/ai.php ki_provider_registry()).
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ai_provider',
   '{"chat":[{"name":"ki_endpoint","typ":"extern"}],"embeddings":[],"image":[{"name":"auto","typ":"lokal"}]}',
   'Rev. 45: Provider-Registry (JSON) chat/embeddings/image; leer = Fallback auf ki_* / comfyui_*'),
  ('ki_preis_1m_ein', '0', 'Rev. 45: Preis je 1M Input-Tokens in USD (KiLog-Kostenschätzung, 0 = ohne)'),
  ('ki_preis_1m_aus', '0', 'Rev. 45: Preis je 1M Output-Tokens in USD (KiLog-Kostenschätzung, 0 = ohne)'),
  ('retention_kilog_tage', '90', 'Rev. 45: Aufbewahrung KiLog in Tagen (cli/prune.php)'),
  ('retention_api_tage',   '30', 'Rev. 45: Aufbewahrung ApiZugriff in Tagen (cli/prune.php)'),
  ('retention_login_tage', '30', 'Rev. 45: Aufbewahrung LoginVersuch in Tagen (cli/prune.php)'),
  ('retention_chat_tage',  '30', 'Rev. 45: Aufbewahrung ChatNachricht in Tagen (cli/prune.php)');

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ai_rate_limit_pro_min', '60', 'Rev. 45: Rate-Limit KI-Endpunkte (Aufrufe pro Minute je IP; api/ai.php)'),
  ('retention_idem_tage',   '1',  'Rev. 45: Aufbewahrung ApiIdempotenz (Idempotency-Keys) in Tagen (cli/prune.php)'),
  ('rag_cache_ttl_sek',     '300', 'Rev. 45: RAG-TTL-Cache in Sekunden (0 = aus; includes/rag.php)');

CREATE TABLE IF NOT EXISTS `ai_logs` (
  `ai_log_id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `purpose`      enum('chat','embed','playground') NOT NULL,
  `model`     varchar(120) NOT NULL,
  `tokens_in`  int NOT NULL DEFAULT 0,
  `tokens_out` int NOT NULL DEFAULT 0,
  `duration_ms`   int NOT NULL DEFAULT 0,
  `error_message`     varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ai_log_id`),
  KEY `idx_ai_log_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chat history of the cinema-bot widget (Rev. 9, phase P12):
CREATE TABLE IF NOT EXISTS `chat_messages` (
  `chat_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id`  char(64) NOT NULL,                        -- PHP-Session (Gäste + Eingeloggte)
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,         -- reserviert für Konto-Bindung
  `role`       enum('system','user','assistant') NOT NULL,
  `content`      text NOT NULL,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`chat_id`),
  KEY `idx_chat_session` (`session_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- reviews (guest book / reviews)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(150) DEFAULT NULL,
  `mail` varchar(100) DEFAULT NULL,
  `text` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Rev. 46 (M4): film ratings & reviews moderation (reviews extension)
--   * film_id / member_id / rating / created_at — re-declared guarded so the
--     single schema file stays self-sufficient (03_archive_migration.sql adds
--     the same columns with ADD COLUMN IF NOT EXISTS — both are idempotent)
--   * status enum('pending','approved','rejected') — default 'pending';
--     pre-existing rows are set to 'approved' ONCE when the column is added
--   * uq_reviews_user_film (film_id, member_id) — one rating per user/film
--   * idx_reviews_film_status — aggregate queries (approved rows only)
-- ---------------------------------------------------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'film_id') = 0,
  'ALTER TABLE `reviews` ADD COLUMN `film_id` bigint(20) UNSIGNED NULL AFTER `text`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'member_id') = 0,
  'ALTER TABLE `reviews` ADD COLUMN `member_id` bigint(20) UNSIGNED NULL AFTER `film_id`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'rating') = 0,
  'ALTER TABLE `reviews` ADD COLUMN `rating` tinyint(3) UNSIGNED NULL AFTER `member_id`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'created_at') = 0,
  'ALTER TABLE `reviews` ADD COLUMN `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `rating`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- status column + one-time approval of pre-existing (legacy/seeded) rows.
SET @had_status = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
    AND COLUMN_NAME = 'status');
SET @sql = IF(@had_status = 0,
  'ALTER TABLE `reviews` ADD COLUMN `status` enum(''pending'',''approved'',''rejected'') NOT NULL DEFAULT ''pending'' AFTER `created_at`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(@had_status = 0, 'UPDATE `reviews` SET `status` = ''approved''', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- One rating per user per film (NULL pairs stay unconstrained → legacy rows OK).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND INDEX_NAME = 'uq_reviews_user_film') = 0,
  'ALTER TABLE `reviews` ADD UNIQUE KEY `uq_reviews_user_film` (`film_id`,`member_id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND INDEX_NAME = 'idx_reviews_film_status') = 0,
  'ALTER TABLE `reviews` ADD KEY `idx_reviews_film_status` (`film_id`,`status`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- screenings (screenings; end state incl. Rev. 8 special_id → specials, nullable FK)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `screenings` (
  `screening_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `date`  date NOT NULL,
  `screening_time` time NOT NULL,
  `hall_id` bigint(20) UNSIGNED DEFAULT NULL,
  `film_id` bigint(20) UNSIGNED DEFAULT NULL,
  `special_id` bigint(20) UNSIGNED DEFAULT NULL,   -- Rev. 8: specials/Deal-Zuordnung
  PRIMARY KEY (`screening_id`),
  KEY `idx_screening_film` (`film_id`),
  KEY `idx_screening_special` (`special_id`),
  CONSTRAINT `fk_screening_film` FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`),
  CONSTRAINT `fk_screening_hall` FOREIGN KEY (`hall_id`) REFERENCES `halls` (`hall_id`),
  CONSTRAINT `fk_screening_special` FOREIGN KEY (`special_id`) REFERENCES `specials` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTER for legacy databases (add column + FK)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings' AND COLUMN_NAME = 'special_id') = 0,
  'ALTER TABLE `screenings` ADD COLUMN `special_id` bigint(20) UNSIGNED NULL AFTER `film_id`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings'
     AND CONSTRAINT_NAME = 'fk_screening_special') = 0,
  'ALTER TABLE `screenings` ADD CONSTRAINT `fk_screening_special`
     FOREIGN KEY (`special_id`) REFERENCES `specials` (`id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings'
     AND INDEX_NAME = 'idx_screening_special') = 0,
  'ALTER TABLE `screenings` ADD KEY `idx_screening_special` (`special_id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. F069: demo screenings (Rev. 1/8/21 seeds) referenced hardcoded demo
-- hall IDs 1–9 (fk_screening_hall) and are therefore NOT seeded here anymore
-- — a production clean install has zero halls and zero screenings.
-- Dev/Test demo rows: database/seeds/dev_test/sql/30_seed_halls.sql

-- ---------------------------------------------------------------------------
-- seats (seats; end state incl. Rev. 6 seat_type/pair_group)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `seats` (
  `seat_row`    int(5) NOT NULL,
  `seat_column`   int(11) NOT NULL,
  `hall_id`  bigint(20) UNSIGNED NOT NULL,
  `seat_class_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `seat_type`  enum('normal','paar') NOT NULL DEFAULT 'normal',   -- Rev. 6
  `pair_group` tinyint(3) UNSIGNED NULL,                        -- Rev. 6
  PRIMARY KEY (`seat_row`, `seat_column`, `hall_id`),
  KEY `idx_seat_hall` (`hall_id`),
  CONSTRAINT `fk_seat_hall` FOREIGN KEY (`hall_id`) REFERENCES `halls` (`hall_id`),
  CONSTRAINT `fk_seat_class` FOREIGN KEY (`seat_class_id`) REFERENCES `seat_classes` (`seat_class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'seats' AND COLUMN_NAME = 'seat_type') = 0,
  'ALTER TABLE `seats` ADD COLUMN `seat_type` enum(''normal'',''paar'') NOT NULL DEFAULT ''normal'' AFTER `seat_class_id`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'seats' AND COLUMN_NAME = 'pair_group') = 0,
  'ALTER TABLE `seats` ADD COLUMN `pair_group` tinyint(3) UNSIGNED NULL AFTER `seat_type`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. F069: the deterministic seat-map demo rebuild (Rev. 11/A3, hardcoded
-- demo hall IDs 1–9) is NOT part of the production schema anymore. A clean
-- install has zero halls and zero seats. Dev/Test demo rows (hall selects +
-- seats rebuild): database/seeds/dev_test/sql/30_seed_halls.sql


-- ---------------------------------------------------------------------------
-- reservations (booking; end state incl. Rev. 4 member_id/status and
-- Rev. 8 total_price/voucher_id for the checkout integration)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reservations` (
  `reservation_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `screening_id` bigint(20) UNSIGNED DEFAULT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,             -- Rev. 4
  `name`   varchar(150) DEFAULT NULL,
  `mail`   varchar(100) DEFAULT NULL,
  `quantity` int(11)      DEFAULT NULL,
  `status` enum('reserviert','abgeholt','storniert') NOT NULL DEFAULT 'reserviert',
  `total_price` decimal(8,2) DEFAULT NULL,                    -- Rev. 8: nach vouchers
  `voucher_id` bigint(20) UNSIGNED DEFAULT NULL,            -- Rev. 8: eingelöster vouchers
  PRIMARY KEY (`reservation_id`),
  KEY `idx_reservation_screening` (`screening_id`),
  CONSTRAINT `fk_reservation_screening` FOREIGN KEY (`screening_id`) REFERENCES `screenings` (`screening_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTERs for legacy databases
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'member_id') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `member_id` bigint(20) UNSIGNED NULL AFTER `screening_id`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'status') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `status` enum(''reserviert'',''abgeholt'',''storniert'') NOT NULL DEFAULT ''reserviert'' AFTER `quantity`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'total_price') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `total_price` decimal(8,2) NULL AFTER `status`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'voucher_id') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `voucher_id` bigint(20) UNSIGNED NULL AFTER `total_price`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND CONSTRAINT_NAME = 'fk_reservation_member') = 0,
  'ALTER TABLE `reservations` ADD CONSTRAINT `fk_reservation_member`
     FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- vouchers (voucher; Rev. 8, phase 2.3)
-- Circular FK: reservations.voucher_id ↔ vouchers.reservation_id.
-- Both columns are nullable; the FK onto reservations is added only AFTER
-- this table via guarded ALTER (see end of script).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vouchers` (
  `id`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`     bigint(20) UNSIGNED DEFAULT NULL,          -- Eigentümer (Konto)
  `code`            varchar(32) NOT NULL,                      -- kryptografisch erzeugt
  `type`             enum('betrag','prozent') NOT NULL,
  `value`            decimal(6,2) NOT NULL,
  `status`          enum('offen','eingeloest','gesperrt') NOT NULL DEFAULT 'offen',
  `redeemed_at`    datetime DEFAULT NULL,
  `reservation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_voucher_code` (`code`),
  KEY `idx_voucher_member` (`member_id`),
  CONSTRAINT `fk_voucher_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded MODIFY for legacy databases: add 'gesperrt' as extra status
-- (admin can disable vouchers without deleting them).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'vouchers'
     AND COLUMN_NAME = 'status' AND COLUMN_TYPE NOT LIKE '%gesperrt%') > 0,
  'ALTER TABLE `vouchers` MODIFY COLUMN `status` enum(''offen'',''eingeloest'',''gesperrt'') NOT NULL DEFAULT ''offen''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- snacks (Rev. 8, phase 2.4): catalogue from market research (Dec 2026).
-- Sizes are own price levels (size_label + volume_ml/weight_grams), never text suffixes.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `snacks` (
  `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category`   enum('getraenk','snack','essen','special','suesse','eis','menue') NOT NULL,
  `name`        varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `size_label`     varchar(30)  DEFAULT NULL,        -- Portionslabel („klein“, „0,5 l“, „groß“)
  `volume_ml`   int(11)      DEFAULT NULL,        -- Getränke: Füllmenge in ml
  `weight_grams`    int(11)      DEFAULT NULL,        -- Snacks/Süßes/Eis: Gewicht in g
  `price`       decimal(6,2) NOT NULL,
  `allergens`   varchar(255) DEFAULT NULL,        -- optionale Allergen-/Zusatzstoff-Hinweise
  `is_active`       tinyint(1)   NOT NULL DEFAULT 1,  -- Soft-Delete (Phase 4)
  `combinable` tinyint(1)   NOT NULL DEFAULT 1,  -- Rev. 11.1 (A2): im Kombi-Builder kombinierbar?
  PRIMARY KEY (`id`),
  KEY `idx_snack_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTER for Rev. 11.1 (A2): combinable (legacy databases)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'snacks' AND COLUMN_NAME = 'combinable') = 0,
  'ALTER TABLE `snacks` ADD COLUMN `combinable` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_active`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Seed: drinks (soft drinks, water, energy, beer, hot drinks)
INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(1,  'getraenk', 'Cola',            NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(2,  'getraenk', 'Cola',            NULL, '0,5 l',  500, NULL, 3.50, NULL, 1),
(3,  'getraenk', 'Cola Zero',       NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(4,  'getraenk', 'Cola Zero',       NULL, '0,5 l',  500, NULL, 3.50, NULL, 1),
(5,  'getraenk', 'Fanta',           NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(6,  'getraenk', 'Sprite',          NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(7,  'getraenk', 'Mezzo Mix',       NULL, '0,4 l',  400, NULL, 2.90, NULL, 1),
(8,  'getraenk', 'Spezi',           NULL, '0,4 l',  400, NULL, 2.90, NULL, 1),
(9,  'getraenk', 'Eistee Pfirsich', NULL, '0,5 l',  500, NULL, 2.90, NULL, 1),
(10, 'getraenk', 'Apfelschorle',    NULL, '0,5 l',  500, NULL, 2.50, NULL, 1),
(11, 'getraenk', 'Mineralwasser classic', NULL, '0,25 l', 250, NULL, 1.80, NULL, 1),
(12, 'getraenk', 'Mineralwasser classic', NULL, '0,5 l',  500, NULL, 2.50, NULL, 1),
(13, 'getraenk', 'Mineralwasser naturell (spritzig)', NULL, '0,5 l', 500, NULL, 2.50, NULL, 1),
(14, 'getraenk', 'Tonic Water',     NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(15, 'getraenk', 'Bitter Lemon',    NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(16, 'getraenk', 'Red Bull',        NULL, '0,25 l', 250, NULL, 3.50, 'Koffein, Taurin', 1),
(17, 'getraenk', 'Red Bull',        NULL, '0,355 l (Dose)', 355, NULL, 3.90, 'Koffein, Taurin', 1),
(18, 'getraenk', 'Pils',            NULL, '0,33 l', 330, NULL, 2.90, 'Gerste', 1),
(19, 'getraenk', 'Weizenbier',      NULL, '0,5 l',  500, NULL, 3.90, 'Gerste, Weizen', 1),
(20, 'getraenk', 'Radler',          NULL, '0,33 l', 330, NULL, 2.30, 'Gerste', 1),
(21, 'getraenk', 'Alkoholfreies Pils', NULL, '0,33 l', 330, NULL, 2.30, 'Gerste', 1),
(22, 'getraenk', 'Kaffee',          NULL, '0,2 l',  200, NULL, 1.80, NULL, 1),
(23, 'getraenk', 'Cappuccino',      NULL, '0,3 l',  300, NULL, 2.80, 'Milch', 1),
(24, 'getraenk', 'Tee (verschiedene Sorten)', NULL, '0,3 l', 300, NULL, 1.80, NULL, 1),
(25, 'getraenk', 'Kakao',           NULL, '0,3 l',  300, NULL, 2.50, 'Milch', 1);

-- Seed: snacks (popcorn, nachos, chips, snackables)
INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(26, 'snack', 'Popcorn salzig',  NULL, 'klein',  NULL, 40,  2.50, NULL, 1),
(27, 'snack', 'Popcorn salzig',  NULL, 'mittel', NULL, 100, 4.50, NULL, 1),
(28, 'snack', 'Popcorn salzig',  NULL, 'groß',   NULL, 180, 5.90, NULL, 1),
(29, 'snack', 'Popcorn Karamell', NULL, 'mittel', NULL, 100, 4.90, NULL, 1),
(30, 'snack', 'Popcorn Karamell', NULL, 'groß',   NULL, 180, 6.50, NULL, 1),
(31, 'snack', 'Popcorn süß (Schoko)', NULL, 'mittel', NULL, 100, 4.90, 'Soja, Milch', 1),
(32, 'snack', 'Nachos mit Käse-Dip', NULL, 'klein', NULL, 80, 3.50, 'Milch', 1),
(33, 'snack', 'Nachos mit Käse-Dip und Salsa', NULL, 'mittel', NULL, 150, 5.50, 'Milch', 1),
(34, 'snack', 'Nachos mit 2 Dips', NULL, 'groß', NULL, 200, 7.50, 'Milch', 1),
(35, 'snack', 'Kesselchips',     NULL, 'Beutel', NULL, 100, 2.50, NULL, 1),
(36, 'snack', 'Chips (Paprika/Salz)', NULL, 'Tube', NULL, 150, 2.90, NULL, 1),
(37, 'snack', 'Pretzels',        NULL, 'Beutel', NULL, 100, 2.20, 'Weizen', 1),
(38, 'snack', 'Erdnüsse',        NULL, 'Beutel', NULL, 50,  1.80, 'Erdnüsse', 1),
(39, 'snack', 'Studentenfutter', NULL, 'Beutel', NULL, 100, 2.50, 'Nüsse, Soja', 1),
(40, 'snack', 'Mix-Nüsse',       NULL, 'Beutel', NULL, 150, 3.50, 'Nüsse, Erdnüsse', 1);

-- Seed: candy/sweets
INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(41, 'suesse', 'M&M\'s',                 NULL, 'Beutel', NULL, 95,  2.90, 'Milch, Soja, Farbstoffe', 1),
(42, 'suesse', 'Kino-Süßwaren-Mix',      NULL, 'Beutel', NULL, 150, 2.50, 'Farbstoffe', 1),
(43, 'suesse', 'Schokoriegel',           NULL, 'Riegel', NULL, 50,  1.80, 'Milch, Soja, kann Nüsse enthalten', 1),
(44, 'suesse', 'Lakritz',                NULL, 'Beutel', NULL, 100, 2.20, 'Weizen', 1),
(45, 'suesse', 'Süßwaren-Beutel (Wechsel-Sortiment)', NULL, 'Beutel', NULL, 200, 3.50, NULL, 1);

-- Seed: ice cream
INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(46, 'eis', 'Eisbecher Vanille',  NULL, 'Becher', 200, NULL, 3.50, 'Milch', 1),
(47, 'eis', 'Eisbecher Schoko',   NULL, 'Becher', 200, NULL, 3.50, 'Milch, Soja', 1),
(48, 'eis', 'Eiskugel-Magnum Classic', NULL, 'Kegel', 100, NULL, 3.90, 'Milch, kann Nüsse enthalten', 1),
(49, 'eis', 'Flutschi Zitrone',   NULL, 'Kegel', NULL, NULL, 1.50, NULL, 1),
(50, 'eis', 'Calippo Schoko',     NULL, 'Kegel', NULL, NULL, 1.50, 'Milch, Soja', 1);

-- Seed: value/combo menus (fixed combinations, discount vs. single items)
INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(51, 'menue', 'Kino-Menü Kinder', 'Kleines Popcorn + Fruchtsaft', 'feste Kombination', 250, NULL, 3.90, 'Farbstoffe', 1),
(52, 'menue', 'Kino-Menü Solo',   'Popcorn klein + Mineralwasser 0,25 l', 'feste Kombination', 250, NULL, 5.90, NULL, 1),
(53, 'menue', 'Kino-Menü Duo',    '2× Popcorn mittel + 2× Softdrink 0,5 l', 'feste Kombination', 1000, NULL, 12.90, NULL, 1),
(54, 'menue', 'Kino-Menü Family', '4× Popcorn groß + 4× Softdrink 0,5 l', 'feste Kombination', 2000, NULL, 20.90, NULL, 1);

-- ---------------------------------------------------------------------------
-- reservation_items (Rev. 8, phase 2.4): snacks/menus per booking.
-- The unit price is a snapshot at booking time (later price changes do not
-- alter old bookings). UNIQUE prevents duplicate positions.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reservation_items` (
  `id`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `snack_id`        bigint(20) UNSIGNED NOT NULL,
  `quantity`          int(11) UNSIGNED NOT NULL DEFAULT 1,
  `unit_price`     decimal(6,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reservation_item_reservation_snack` (`reservation_id`, `snack_id`),
  CONSTRAINT `fk_reservation_item_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations` (`reservation_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reservation_item_snack` FOREIGN KEY (`snack_id`)
    REFERENCES `snacks` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- reservation_seats: occupied seats per screening (Rev. 2).
-- UNIQUE(screening_id,seat_row,seat_column) prevents double bookings even under
-- simultaneous requests (DB level, not just PHP validation).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reservation_seats` (
  `reservation_id` bigint(20) UNSIGNED NOT NULL,
  `screening_id` bigint(20) UNSIGNED NOT NULL,
  `seat_row`  int(11) NOT NULL,
  `seat_column` int(11) NOT NULL,
  PRIMARY KEY (`reservation_id`, `seat_row`, `seat_column`),
  UNIQUE KEY `uq_seat_taken` (`screening_id`, `seat_row`, `seat_column`),
  CONSTRAINT `fk_reservation_seat_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  CONSTRAINT `fk_reservation_seat_screening` FOREIGN KEY (`screening_id`) REFERENCES `screenings` (`screening_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Add the circular voucher FKs now (both tables exist):
--   reservations.voucher_id → vouchers.id  (after voucher redemption)
--   vouchers.reservation_id → reservations.id (ON DELETE SET NULL)
-- ---------------------------------------------------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND CONSTRAINT_NAME = 'fk_reservation_voucher') = 0,
  'ALTER TABLE `reservations` ADD CONSTRAINT `fk_reservation_voucher`
     FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'vouchers'
     AND CONSTRAINT_NAME = 'fk_voucher_reservation') = 0,
  'ALTER TABLE `vouchers` ADD CONSTRAINT `fk_voucher_reservation`
     FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- Rev. 9 (P11): knowledge base for the cinema bot – wiki_articles + ai_chunks (RAG).
-- Embeddings as float32 little-endian BLOB; similarity search in PHP
-- (brute-force cosine, see includes/rag.php) – no vector database needed.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `wiki_articles` (
  `wiki_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        varchar(200) NOT NULL,
  `title_en`      varchar(200) NULL DEFAULT NULL,
  `content`       mediumtext   NOT NULL,
  `content_en`     mediumtext   NULL DEFAULT NULL,
  `language`      enum('de','en','both') NOT NULL DEFAULT 'de',
  `category`    varchar(60)  NOT NULL DEFAULT 'Allgemein',
  `is_active`        tinyint(1)   NOT NULL DEFAULT 1,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`wiki_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 45: guarded ALTERs für Bestands-DBs (CREATE TABLE IF NOT EXISTS greift dort nicht).
-- rag_suche()/Admin-Wissen nutzen title_en, content_en, language (Rev. 43) – fehlten in
-- älteren Volumes und brachen die Wissensbasis-Suche (PDOException 1054).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
     AND COLUMN_NAME = 'title_en') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `title_en` varchar(200) NULL DEFAULT NULL AFTER `title`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
     AND COLUMN_NAME = 'content_en') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `content_en` mediumtext NULL DEFAULT NULL AFTER `content`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
     AND COLUMN_NAME = 'language') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `language` enum(''de'',''en'',''both'') NOT NULL DEFAULT ''de'' AFTER `content_en`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `ai_chunks` (
  `ai_chunk_id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `wiki_id`   bigint(20) UNSIGNED NOT NULL,
  `sequence`       int NOT NULL DEFAULT 0,
  `text`      mediumtext NOT NULL,
  `embedding` longblob   NOT NULL,
  `model`    varchar(120) NOT NULL,
  PRIMARY KEY (`ai_chunk_id`),
  KEY `idx_kichunk_wiki` (`wiki_id`),
  CONSTRAINT `fk_kichunk_wiki` FOREIGN KEY (`wiki_id`)
    REFERENCES `wiki_articles` (`wiki_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: verified knowledge articles (fixed IDs, idempotent). Maintenance/extension:
-- Administration → Knowledge (admin_knowledge); indexing produces the embeddings.
INSERT IGNORE INTO `wiki_articles` (`wiki_id`, `title`, `category`, `content`) VALUES
(1, 'Öffnungszeiten & Kontakt', 'Allgemein',
'Öffnungszeiten: Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr.
Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.
Die Kinokasse schließt jeweils 30 Minuten nach dem letzten Start.
Telefonische Anfragen sind montags bis samstags von 12:00 bis 18:00 Uhr möglich;
schriftlich erreicht uns das Team über das Gästebuch auf dieser Webseite.'),
(2, 'Tickets & Reservierung', 'Tickets',
'Kinotickets gibt es online über die Seite Reservierung oder an der Kinokasse.
Bei der Online-Reservierung werden zuerst die Vorstellung und dann die Sitze im
interaktiven Sitzplan gewählt; optional kommen Snacks und ein Gutschein über den
Kombi-Builder dazu. Preise nach Sitzklasse: Standard 8,50 Euro, Komfort 11,00 Euro,
Loge 15,00 Euro; pro Pärchensitz wird ein Zuschlag von 4,00 Euro fällig.
Eine Storno ist bis mindestens 30 Minuten vor Vorstellungsbeginn möglich.
Die Bezahlung erfolgt an der Kinokasse.'),
(3, 'Hausordnung', 'Allgemein',
'Bitte kommen Sie spätestens 10 Minuten vor Beginn zu Ihrer Vorstellung, damit der
Saal nicht gestört wird. Das Filmen und Tonaufnehmen ist im Saal nicht erlaubt.
Getränke und Snacks dürfen aus dem Foyer in den Saal mitgenommen werden.
Bitte Handys auf lautlos stellen. Kinder bitte nur in Begleitung eines
Erwachsenen. Nach der letzten Vorstellung wird der Saal geleert.'),
(4, 'Snacks, Getränke & Gutscheine', 'Snacks',
'An der Kinokasse gibt es Popcorn in mehreren Sorten und Größen, Nachos, Chips,
Süßwaren, Eis sowie Softdrinks, Biere und Heißgetränke. Über den Kombi-Builder
können zu jeder Reservierung Snacks und Menüs hinzugefügt werden. Gutscheine sind
als Betragsgutschein oder Prozentgutschein gültig und werden online im Kombi-Builder
oder an der Kinokasse eingelöst. Eingelöste Gutscheine sind nicht übertragbar.');

-- Rev. 88: opening-hours refresh (Mo–Do 11:00–23:30 · Fr–Sa 11:00–03:00 · So 11:00–23:30).
-- Guarded on the ORIGINAL seed text — custom admin/Knowledge edits stay untouched.
UPDATE `wiki_articles`
   SET `content` = 'Öffnungszeiten: Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr.
Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.
Die Kinokasse schließt jeweils 30 Minuten nach dem letzten Start.
Telefonische Anfragen sind montags bis samstags von 12:00 bis 18:00 Uhr möglich;
schriftlich erreicht uns das Team über das Gästebuch auf dieser Webseite.'
 WHERE `wiki_id` = 1
   AND `content` LIKE 'Das CINEHAUS ist täglich geöffnet: montags bis donnerstags von 14:00%';

-- ---------------------------------------------------------------------------
-- Rev. 9 (P13/P14): REST API + webhooks (ERP/CRM/POS sync)
-- ---------------------------------------------------------------------------
-- Bookings gain a change timestamp (webhook sync + revenue CSV).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'updated_at') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Outgoing webhooks (targets for ERP/CRM/POS), HMAC-signed POSTs.
CREATE TABLE IF NOT EXISTS `webhooks` (
  `id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `url`      varchar(255) NOT NULL,
  `event`    enum('reservierung_geaendert') NOT NULL DEFAULT 'reservierung_geaendert',
  `is_active`    tinyint(1)   NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Log of webhook deliveries (success/failure per target).
-- Rev. 46 (M-2): retry queue for failed webhook deliveries (exponential backoff,
-- processed by dev_and_test/tes_seed/webhook_cron.php; max 5 attempts then dropped).
CREATE TABLE IF NOT EXISTS `webhook_queue` (
  `id`               bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `webhook_id`       bigint(20) UNSIGNED NOT NULL,
  `event`            varchar(60) NOT NULL,
  `payload`          text NOT NULL,
  `attempts`         smallint(6) NOT NULL DEFAULT 0,
  `next_attempt_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_webhook_queue_due_at` (`next_attempt_at`),
  CONSTRAINT `fk_webhook_queue_webhook` FOREIGN KEY (`webhook_id`)
    REFERENCES `webhooks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `webhook_logs` (
  `id`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`            datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `webhook_id`      bigint(20) UNSIGNED DEFAULT NULL,
  `reservation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `success`          tinyint(1) NOT NULL DEFAULT 0,
  `info`            varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_webhooklog_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Access log of the REST API (rate limit + analytics).
CREATE TABLE IF NOT EXISTS `api_access_logs` (
  `id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address`       varchar(45) NOT NULL,
  `endpoint` varchar(60) NOT NULL,
  `success`   tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_api_access_log_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 45 (G9-04): Idempotency-Key-Speicher für POST-Endpunkte (z. B. api/ai.php).
-- Ein Key gilt max. 24 h (Prune über dev_and_test/tes_seed/prune.php, retention_idem_tage).
CREATE TABLE IF NOT EXISTS `api_idempotency` (
  `key_name` varchar(128) NOT NULL,
  `endpoint`   varchar(60) NOT NULL,
  `status`     smallint UNSIGNED NOT NULL,
  `response_body`    mediumtext NOT NULL,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`key_name`),
  KEY `idx_api_idempotency_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contact requests from the chat widget (Rev. 10: „Mit einem Menschen sprechen“ –
-- handover from the same conversation, see includes/chat + pages/chat_endpunkt.php).
CREATE TABLE IF NOT EXISTS `contact_requests` (
  `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `session_id` char(64)   NOT NULL,                         -- Spam-Limit je Session
  `name`       varchar(150) NOT NULL,
  `email`      varchar(254) NOT NULL,
  `message`  text         NOT NULL,
  `status`     enum('neu','bearbeitet') NOT NULL DEFAULT 'neu',
  PRIMARY KEY (`id`),
  KEY `idx_contact_request_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- news (Rev. 17): public news with mini-CMS. (Merged from the former
-- app/sql/news_tabelle.sql in Rev. 30 – no separate migration file anymore.)
-- CMS rules: active flag + valid_until (expiry date) – expired entries
-- disappear automatically from the public list (Administration → news).
-- Bilingual: DE and EN fields (EN optional, DE fallback).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `news` (
  `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category`    varchar(40)  NOT NULL DEFAULT 'Allgemein',
  `title_de`      varchar(160) NOT NULL,
  `text_de`       text         NOT NULL,
  `title_en`      varchar(160) DEFAULT NULL,
  `text_en`       text         DEFAULT NULL,
  `published_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `valid_until`   date         DEFAULT NULL,                        -- NULL = unbegrenzt
  `is_active`        tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_news_published_at` (`published_at`),
  KEY `idx_news_active_valid` (`is_active`, `valid_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 107: guarded ALTERs for the bilingual news summary + tags (legacy DBs).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'news' AND COLUMN_NAME = 'summary_de') = 0,
  'ALTER TABLE `news` ADD COLUMN `summary_de` varchar(300) DEFAULT NULL AFTER `text_de`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'news' AND COLUMN_NAME = 'summary_en') = 0,
  'ALTER TABLE `news` ADD COLUMN `summary_en` varchar(300) DEFAULT NULL AFTER `text_en`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'news' AND COLUMN_NAME = 'tags') = 0,
  'ALTER TABLE `news` ADD COLUMN `tags` varchar(255) DEFAULT NULL AFTER `category`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- Rev. 107: Digital Signage (public kiosk displays, playlist, craft assets).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `signage_screens` (
  `id`                bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`              varchar(120) NOT NULL,
  `slug`              varchar(120) NOT NULL,
  `pairing_code`      char(6)      DEFAULT NULL,
  `is_paired`         tinyint(1)   NOT NULL DEFAULT 0,
  `layout_mode`       enum('FOYER_SPLIT','BOX_OFFICE_COLS','AUDITORIUM_DOOR','CONCESSION_BOARD') NOT NULL DEFAULT 'FOYER_SPLIT',
  `orientation`       enum('LANDSCAPE','PORTRAIT') NOT NULL DEFAULT 'LANDSCAPE',
  `auditorium_id`     bigint(20) UNSIGNED DEFAULT NULL,
  `lead_time_min`     int(11)      NOT NULL DEFAULT 15,
  `grace_period_min`  int(11)      NOT NULL DEFAULT 10,
  `ticker_text`       text         DEFAULT NULL,
  `doors_open_override` tinyint(1) NOT NULL DEFAULT 0,
  `sync_version`      bigint(20) UNSIGNED NOT NULL DEFAULT 1,
  `last_ping_at`      datetime     DEFAULT NULL,
  `created_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_signage_screen_slug` (`slug`),
  UNIQUE KEY `uq_signage_screen_pairing` (`pairing_code`),
  KEY `idx_signage_screen_auditorium` (`auditorium_id`),
  CONSTRAINT `fk_signage_screen_auditorium` FOREIGN KEY (`auditorium_id`)
    REFERENCES `halls` (`hall_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brand_craft_assets` (
  `id`                bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`              varchar(160) NOT NULL,
  `engine`            enum('VECTORCRAFT','PHOTOCRAFT') NOT NULL DEFAULT 'VECTORCRAFT',
  `target_channel`    enum('DISPLAY_AD','TICKET_TEMPLATE','INVOICE_TEMPLATE','VOUCHER_FLYER','WEB_PROMO') NOT NULL DEFAULT 'DISPLAY_AD',
  `style_preset`      enum('CARTOON_COMIC','RETRO_POSTER','3D_STYLIZED','ULTRA_REALISTIC','MINIMAL_THERMAL','CORPORATE_CLEAN') NOT NULL DEFAULT 'CORPORATE_CLEAN',
  `asset_url`         varchar(255) NOT NULL,
  `template_markup`   text         DEFAULT NULL,
  `config_json`       text         DEFAULT NULL,
  `is_active_default` tinyint(1)   NOT NULL DEFAULT 0,
  `created_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_craft_target` (`target_channel`),
  KEY `idx_craft_engine` (`engine`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signage_playlist_items` (
  `id`                bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`             varchar(160) NOT NULL,
  `media_type`        enum('COMING_SOON','CONCESSION_AD','TRAILER_VIDEO','SPONSOR_SLIDE','CRAFT_CAMPAIGN') NOT NULL DEFAULT 'SPONSOR_SLIDE',
  `media_url`         varchar(255) DEFAULT NULL,
  `craft_asset_id`    bigint(20) UNSIGNED DEFAULT NULL,
  `duration_sec`      int(11)      NOT NULL DEFAULT 10,
  `release_date`      date         DEFAULT NULL,
  `active_from`       datetime     DEFAULT NULL,
  `active_until`      datetime     DEFAULT NULL,
  `daily_start_time`  time         DEFAULT NULL,
  `daily_end_time`    time         DEFAULT NULL,
  `sort_order`        int(11)      NOT NULL DEFAULT 0,
  `is_active`         tinyint(1)   NOT NULL DEFAULT 1,
  `created_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_playlist_media_type` (`media_type`),
  KEY `idx_playlist_active` (`is_active`),
  CONSTRAINT `fk_playlist_craft_asset` FOREIGN KEY (`craft_asset_id`)
    REFERENCES `brand_craft_assets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signage_screen_playlists` (
  `screen_id`         bigint(20) UNSIGNED NOT NULL,
  `playlist_item_id`  bigint(20) UNSIGNED NOT NULL,
  `sort_order`        int(11)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`screen_id`, `playlist_item_id`),
  KEY `idx_ssp_item` (`playlist_item_id`),
  CONSTRAINT `fk_ssp_screen` FOREIGN KEY (`screen_id`)
    REFERENCES `signage_screens` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ssp_item` FOREIGN KEY (`playlist_item_id`)
    REFERENCES `signage_playlist_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signage_admission_state` (
  `auditorium_id` bigint(20) UNSIGNED NOT NULL,
  `doors_open`    tinyint(1)   NOT NULL DEFAULT 0,
  `updated_at`    datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`auditorium_id`),
  CONSTRAINT `fk_admission_hall` FOREIGN KEY (`auditorium_id`)
    REFERENCES `halls` (`hall_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 107: real-time "Sold Out" toggle for concession items (display board).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'snacks' AND COLUMN_NAME = 'is_sold_out') = 0,
  'ALTER TABLE `snacks` ADD COLUMN `is_sold_out` tinyint(1) NOT NULL DEFAULT 0 AFTER `combinable`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Configuration values for P11/P13/P14 (keys/secrets never in the DB itself).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ki_embedding_modell', '',                'Eigenes Embedding-Modell für RAG (zwingend für RAG; Rev. 48: kein Fallback aufs Chat-Modell)'),
  ('api_token_env',       'KINO_API_TOKEN',  'Name der Env-Variable mit dem REST-API-Token (Token-Wert NIEMALS hier)'),
  ('webhook_secret_env',  'KINO_WEBHOOK_SECRET', 'Name der Env-Variable für die Webhook-HMAC-Signatur'),
  ('webhook_last_run',    '',                'Zeitstempel des letzten Webhook-Laufs (verwaltet von dev_and_test/tes_seed/webhook_cron.php)');

-- Combo discount rules (Rev. 11.1, A2): percentage discount on snack positions,
-- active from N positions (sum of quantities). Default: discount off (0 %).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('kombi_rabatt_prozent', '0', 'Kombi-Rabatt in % auf Snack-Positionen (0 = aus)'),
  ('kombi_rabatt_ab',      '3', 'Mindestanzahl Snack-Positionen (Stück gesamt) für Kombi-Rabatt');

-- ---------------------------------------------------------------------------
-- Rev. 24: payment system + email/PDF invoices (merged in Rev. 30 from the
--          former app/sql/rev24_zahlungen_rechnungen.sql – no separate file)
-- ---------------------------------------------------------------------------
ALTER TABLE `members`    ADD COLUMN IF NOT EXISTS `customer_number` varchar(20) NULL AFTER `role`;
ALTER TABLE `reservations` ADD COLUMN IF NOT EXISTS `booking_number` varchar(30) NULL AFTER `status`;

-- Rev. 24: unique keys for customer/booking numbers (legacy databases)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND INDEX_NAME = 'uq_member_customer_number') = 0,
  'ALTER TABLE `members` ADD UNIQUE KEY `uq_member_customer_number` (`customer_number`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND INDEX_NAME = 'uq_reservation_booking_number') = 0,
  'ALTER TABLE `reservations` ADD UNIQUE KEY `uq_reservation_booking_number` (`booking_number`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 24: backfill missing numbers on existing data (ID-paced, unique)
UPDATE `members` SET `customer_number` = CONCAT('K-', LPAD(`member_id`, 6, '0'))
 WHERE `customer_number` IS NULL;

UPDATE `reservations`
   SET `booking_number` = CONCAT('B-', DATE_FORMAT(COALESCE(`updated_at`, NOW()), '%Y'), '-', LPAD(`reservation_id`, 5, '0'))
 WHERE `booking_number` IS NULL;

-- Rev. 25: user profile fields + season/target-group specials + config
-- (client order "Neu_Kunde_Anfforderung", merged from rev25_kunde_neu.sql)
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `phone`       varchar(40)  NULL AFTER `customer_number`;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `date_of_birth`  date         NULL AFTER `phone`;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `street`       varchar(120) NULL AFTER `date_of_birth`;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `postal_code`           varchar(10)  NULL AFTER `street`;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `city`           varchar(80)  NULL AFTER `postal_code`;
ALTER TABLE `specials`  ADD COLUMN IF NOT EXISTS `season`        enum('weihnachten','ostern','herbst','halloween','other') NULL AFTER `category`;
ALTER TABLE `specials`  ADD COLUMN IF NOT EXISTS `target_group`    enum('alle','kinder','familie','erwachsene') NOT NULL DEFAULT 'alle' AFTER `season`;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('oeffnung_zeit_text',
   'Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr · Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.',
   'Öffnungszeiten-Text für den Webseiten-Footer (Admin → System → Öffnungszeiten)'),
  ('ki_chat_vorschlaege',
   '["Was läuft heute?","Welche Filme sind ab 18?","Gibt es Familienangebote?","Wie werde ich Mitglied?"]',
   'Chatbot-Schnellfragen (JSON-Liste; Admin → System → Chat-Schnellfragen)');

-- Rev. 88: new opening-hours default for the footer — guarded UPDATE only hits
-- the ORIGINAL Rev. 25 seed value (custom admin edits stay untouched).
UPDATE `configurations`
   SET `value` = 'Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr · Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.'
 WHERE `key_name` = 'oeffnung_zeit_text'
   AND `value` = 'Mo–Fr 14:00–23:00 Uhr · Sa/So 12:00–23:30 Uhr · Kinokasse öffnet 30 Min. vor der ersten Vorführung und schließt 30 Min. nach der letzten';
-- (The Rev. 25 extra RSS list "rss_quellen_zusatz" was retired in Rev. 30 –
--  all feeds live in rss_quellen now; see the RSS section near the top.)

-- Seed: seasonal example specials (research categories; target groups
-- kids/family/adults). Inactive (is_active=0) until maintained by management.
INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `season`, `target_group`)
SELECT 'Weihnachts-Kinoklassiker', 'Monatlich wechselnde Weihnachtsklassiker zur Winterzeit – gemütliche Vorstellung mit Punsch-Stube an der Kinoleiste.', 'special', NULL, 0, 'weihnachten', 'familie'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Weihnachts-Kinoklassiker');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `season`, `target_group`)
SELECT 'Oster-Kinofrühling', 'Familienprogramm rund um Ostern: Früh üben wir Kino – Kindermatinee mit Schminken und Bastel-Ecke.', 'special', NULL, 0, 'ostern', 'kinder'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Oster-Kinofrühling');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `season`, `target_group`)
SELECT 'Herbst-Horror Nights', 'Oktober/Halloween: Horrorspezial mit Gruselimbus, Kürbis-Popcorn und Laterne-Leuchtbuch-Aktion.', 'special', NULL, 0, 'halloween', 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Herbst-Horror Nights');

CREATE TABLE IF NOT EXISTS `payments` (
  `id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `provider`         enum('paypal','stripe','kreditkarte') NOT NULL DEFAULT 'stripe',
  `mode`            enum('simulation','live')              NOT NULL DEFAULT 'simulation',
  `transaction_id`    varchar(120) DEFAULT NULL,
  `amount`           decimal(8,2) NOT NULL,
  `currency`         char(3)      NOT NULL DEFAULT 'EUR',
  `status`           enum('ausstehend','bestätigt','fehlgeschlagen','erstattet')
                     NOT NULL DEFAULT 'ausstehend',
  `reason`            varchar(255) DEFAULT NULL,
  `created_at`             datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payment_reservation` (`reservation_id`),
  KEY `idx_payment_status_created_at` (`status`, `created_at`),
  CONSTRAINT `fk_payment_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Rev. 39 (§5.1, T-206): Offline-payments ("an der Kinokasse zahlen") für den
-- Core-only-Betrieb. Guarded ALTERs erweitern die Enums idempotent, ohne
-- bestehende Zeilen zu verlieren.
--   provider += 'offline'  ·  status += 'offen'
-- ---------------------------------------------------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'payments'
     AND COLUMN_NAME = 'provider' AND COLUMN_TYPE NOT LIKE '%offline%') > 0,
  'ALTER TABLE `payments` MODIFY `provider` enum(''paypal'',''stripe'',''kreditkarte'',''offline'') NOT NULL DEFAULT ''stripe''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'payments'
     AND COLUMN_NAME = 'status' AND COLUMN_TYPE NOT LIKE '%offen%') > 0,
  'ALTER TABLE `payments` MODIFY `status` enum(''ausstehend'',''offen'',''bestätigt'',''fehlgeschlagen'',''erstattet'') NOT NULL DEFAULT ''ausstehend''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- Rev. 39 (§5.1, T-205): mail-Outbox. Wenn der mail-Simulator bzw. SMTP nicht
-- erreichbar ist, blockiert KEINE Buchung – die mail wird hier gepuffert und
-- von dev_and_test/tes_seed/mail_queue.php (Cron/GUI) später zugestellt.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `mail_outbox` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient`   varchar(254) NOT NULL,
  `subject`      varchar(200) NOT NULL,
  `text`         mediumtext   NOT NULL,
  `attachments_json`  mediumtext   NULL,           -- [{"name":…,"daten_b64":…}]
  `status`       enum('offen','gesendet','fehler') NOT NULL DEFAULT 'offen',
  `attempts`     int UNSIGNED NOT NULL DEFAULT 0,
  `last_error` varchar(255) NULL,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_at`   datetime NULL,
  PRIMARY KEY (`id`),
  KEY `idx_mail_outbox_status` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('mail_outbox_max_versuche', '5', 'Rev. 39: Zustellversuche, danach Status fehler (Admin → System)'),
  ('mail_outbox_batch',        '25', 'Rev. 39: Mails pro Lauf von cli/mail_queue.php');

CREATE TABLE IF NOT EXISTS `invoices` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number`  varchar(30)  NOT NULL,
  `reservation_id`  bigint(20) UNSIGNED DEFAULT NULL,
  `customer_number`     varchar(20) DEFAULT NULL,
  `type`              enum('rechnung','buchungsbestaetigung') NOT NULL DEFAULT 'rechnung',
  `net_amount`      decimal(8,2) NOT NULL,
  `tax_amount`        decimal(8,2) NOT NULL,
  `gross_amount`     decimal(8,2) NOT NULL,
  `date`            date         NOT NULL,
  `status`           enum('offen','bezahlt','storniert') NOT NULL DEFAULT 'offen',
  `pdf_path`          varchar(255) DEFAULT NULL,
  `created_at`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice_number` (`invoice_number`),
  KEY `idx_invoice_reservation` (`reservation_id`),
  CONSTRAINT `fk_invoice_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('firma_name',       'CINEHAUS Kino- und Veranstaltungs-GmbH', 'Absender/Rechungssteller: Firmenname (Admin → System)'),
  ('firma_strasse',    'Altenhöferallee',                        'Firmenstraße für Belege'),
  ('firma_ort',        '60438 Frankfurt-Nord-West',              'Firmen PLZ/Ort für Belege'),
  ('firma_land',       'DE',                                     'Ländercode Absender'),
  ('firma_steuernr',   '',                                       'Steuernummer (optional, wenn keine USt-IdNr.)'),
  ('firma_ust_id',     '',                                       'USt-IdNr. (leer = kein Ausweis der IdNr.)'),
  ('firma_konto_iban', '',                                       'IBAN für Zahlungshinweise auf Belegen (optional)'),
  ('rechnung_prefix',  'RE',                                     'Präfix Rechnungsnummer (Serie je Jahr: RE-JJJR-#####)'),
  ('buchung_prefix',   'B',                                      'Präfix Buchungsnummer (B-JJJR-#####)'),
  ('kunden_prefix',    'K',                                      'Präfix Kundennummer (K-######)'),
  ('ust_satz_prozent', '19',                                     'USt-Satz in % für Belege (Standard 19)'),
  ('zahlung_anbieter', 'keine',                                  'Aktiver Zahlungsanbieter: keine|paypal|stripe|kreditkarte'),
  ('zahlung_modus',    'simulation',                             'Zahlungsart: simulation (Docker-Simulatoren) oder live'),
  ('sim_paypal_url',   'http://localhost:8181',                  'Basis-URL PayPal-Simulator (Rev. 39: Host-Port 818x)'),
  ('sim_stripe_url',   'http://localhost:8182',                  'Basis-URL Stripe-Simulator (Rev. 39: Host-Port 818x)'),
  ('sim_kreditkarte_url', 'http://localhost:8183',               'Basis-URL Kreditkarten-Simulator (Rev. 39: Host-Port 818x)'),
  ('mail_modus',       'simulation',                             'E-Mail-Versand: php | smtp | simulation | queue'),
  ('mail_sim_url',     'http://localhost:8184',                  'Basis-URL Mail-Simulator (HTTP-API /api/send; Rev. 39: 8184)'),
  ('mail_smtp_host',   '',                                       'SMTP-Host (Modus smtp; z. B. eigener SMTP-Server)'),
  ('mail_smtp_port',   '587',                                    'SMTP-Port (587=STARTTLS, 465=SSL, 25=unverschlüsselt)'),
  ('mail_smtp_user',   '',                                       'SMTP-Benutzername'),
  ('mail_smtp_pass_env', '',                                     'Name der Env-Variable mit SMTP-Passwort (WERT NIEMALS hier)'),
  ('mail_absender',    'noreply@cinehaus.example',               'Absender-Adresse ausgehender Mails'),
  ('mail_absender_name', 'CINEHAUS Kinokasse',                   'Absender-Anzeigename'),
  ('beleg_mail_aktiv', '1',                                      'Nach Buchung: Bestätigungsmail (ggf. mit PDF) senden'),
  ('beleg_pdf_aktiv',  '1',                                      'PDF-Belege (Bestätigung + Rechnung) erzeugen');

-- ---------------------------------------------------------------------------
-- Check output: capacity per hall + couple seats (expectation Rev. 11/A3:
-- Rot/Blau/Violett 80 seats with 4 couple groups; Grün/Gelb/Orange/Türkis 30
-- seats with 1 couple group; Gold/Platin 25 seats, 0 pairs) + seed counts
-- ---------------------------------------------------------------------------
SELECT s.hall_id, s.name, s.type,
       COUNT(p.seat_row) AS plaetze,
       COALESCE(SUM(p.seat_type = 'paar'), 0) AS paar_sitze,
       COUNT(DISTINCT p.pair_group) AS paar_gruppen
FROM halls s LEFT JOIN seats p ON p.hall_id = s.hall_id
GROUP BY s.hall_id, s.name, s.type
ORDER BY s.hall_id;

SELECT
  (SELECT COUNT(*) FROM films)          AS filme,
  (SELECT COUNT(*) FROM specials)       AS specials_deals,
  (SELECT COUNT(*) FROM snacks)         as snacks,
  (SELECT COUNT(*) FROM screenings WHERE date >= CURDATE()) AS vorstellungen_kommend,
  (SELECT COUNT(*) FROM configurations) AS konfiguration;

-- ---------------------------------------------------------------------------
-- Rev. 26: bar & lounge concept + location new-build (merged in Rev. 30 from
-- the former app/sql/rev26_bar_lounge_standort.sql – no separate file anymore)
-- ---------------------------------------------------------------------------
ALTER TABLE `snacks` MODIFY `category` enum(
    'getraenk','snack','essen','special','suesse','eis','menue',
    'bar_cocktail','bar_alkoholfrei','fingerfood'
) NOT NULL;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('standort_info_text',
   'CINEHAUS Frankfurt – Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).',
   'Standorthinweis für Footer + Belege');

-- Rev. 109: align legacy Nidderau/Kinoweg footer defaults with the Frankfurt
-- Kinogasse 1 master-plan data (guarded: custom admin edits stay untouched).
UPDATE `configurations` SET `value` = 'Kinogasse 1'
 WHERE `key_name` = 'firma_strasse' AND `value` = 'Kinoweg 1';
UPDATE `configurations` SET `value` = '60311 Frankfurt am Main'
 WHERE `key_name` = 'firma_ort' AND `value` = '61194 Nidderau';
UPDATE `configurations`
   SET `value` = 'CINEHAUS Frankfurt – Kinogasse 1, 60311 Frankfurt am Main (Innenstadt). RMV S-/U-Bahn ≤ 3 Gehminuten, 8 ZOB-Busbuchten, Taxi & Kiss & Ride, Besucher-Parkhaus L1–L5 (680 Plätze) + Tiefgarage V-UG1/V-UG2 (240 Plätze).'
 WHERE `key_name` = 'standort_info_text'
   AND `value` = 'CINEHAUS Neubau im Gewerbegebiet zwischen Frankfurt am Main und Bad Homburg – nicht in der Innenstadt, dafür kostenloser Kundenparkplatz direkt vor dem Haus.';

-- Rev. 113 (2026-12-29): site relocated to Altenhöferallee, 60438 Frankfurt-Nord-West
-- (Riedberg). Guarded migration from the former Kinogasse/Innenstadt values;
-- custom admin edits stay untouched.
UPDATE `configurations` SET `value` = 'Altenhöferallee'
 WHERE `key_name` = 'firma_strasse' AND `value` = 'Kinogasse 1';
UPDATE `configurations` SET `value` = '60438 Frankfurt-Nord-West'
 WHERE `key_name` = 'firma_ort' AND `value` = '60311 Frankfurt am Main';
UPDATE `configurations`
   SET `value` = 'CINEHAUS Frankfurt – Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).'
 WHERE `key_name` = 'standort_info_text'
   AND `value` = 'CINEHAUS Frankfurt – Kinogasse 1, 60311 Frankfurt am Main (Innenstadt). RMV S-/U-Bahn ≤ 3 Gehminuten, 8 ZOB-Busbuchten, Taxi & Kiss & Ride, Besucher-Parkhaus L1–L5 (680 Plätze) + Tiefgarage V-UG1/V-UG2 (240 Plätze).';

-- Seed: Bar – cocktails (research: German bar classics, €6.50–8.90)
INSERT IGNORE INTO `snacks`
  (id, category, name, description, size_label, volume_ml, weight_grams, price, allergens, is_active, combinable) VALUES
  (9401,'bar_cocktail','Mojito','Weißrum, Minze, Limette, Rohrzucker, Sodawasser (auch als Virgin-Version)','0,3 l',300,NULL,7.90,'Sulfite; Alkohol ab 18 J.',1,1),
  (9402,'bar_cocktail','Cosmopolitan','Wodka, Triple Sec, Cranberry, Limette','0,2 l',200,NULL,8.50,'Alkohol ab 18 J.',1,1),
  (9403,'bar_cocktail','Margarita','Tequila, Triple Sec, Limettensaft, Salzmix','0,2 l',200,NULL,8.50,'Alkohol ab 18 J.',1,1),
  (9404,'bar_cocktail','Gin Tonic Classic','London Dry Gin, Tonic Water, Zitrus garnitur','0,4 l',400,NULL,8.20,'Alkohol ab 18 J.',1,1),
  (9405,'bar_cocktail','Aperol Spritz','Aperol, Prosecco, Soda, Orangen Scheibe','0,3 l',300,NULL,7.50,'Alkohol ab 18 J.; Farbstoffe',1,1),
  (9406,'bar_cocktail','Espresso Martini','Wodka, Kaffeelikör, Espresso, Shaker','0,15 l',150,NULL,8.90,'Koffein; Alkohol ab 18 J.',1,1),
  (9407,'bar_cocktail','Piña Colada','Rum, Kokoscreme, Ananassaft, crushed ice','0,3 l',300,NULL,8.50,'Kokos; Alkohol ab 18 J.',1,1),
  (9408,'bar_cocktail','Sex on the Beach','Wodka, Pfirsiklikör, Orangensaft, Cranberry','0,3 l',300,NULL,8.20,'Alkohol ab 18 J.',1,1),
  (9409,'bar_cocktail','Blue Lagoon','Blauer Curacao, Wodka, Zitronenlimo','0,3 l',300,NULL,7.90,'Farbstoffe; Alkohol ab 18 J.',1,1),
  (9410,'bar_cocktail','Moscow Mule','Wodka, Ingwerbier, Limette (Kupferbecher)','0,25 l',250,NULL,8.50,'Alkohol ab 18 J.',1,1),
  (9411,'bar_cocktail','Caipirinha','Cachaca, Limette, Rohrzucker','0,25 l',250,NULL,8.50,'Alkohol ab 18 J.',1,1),
  (9412,'bar_cocktail','Whiskey Sour','Bourbon, Zitrone, Zucker, Eiweiß-Schaum (optional)','0,2 l',200,NULL,8.90,'Eiweiß optional; Alkohol ab 18 J.',1,1);

-- Seed: Bar – non-alcoholic (all ages, €3.50–5.90)
INSERT IGNORE INTO `snacks`
  (id, category, name, description, size_label, volume_ml, weight_grams, price, allergens, is_active, combinable) VALUES
  (9421,'bar_alkoholfrei','Virgin Mojito','Minze, Limette, Rohrzucker, Sodawasser – ohne Alkohol','0,3 l',300,NULL,5.50,NULL,1,1),
  (9422,'bar_alkoholfrei','Virgin Cosmopolitan','Cranberry, Limette, Traubensaft-Kick – ohne Alkohol','0,2 l',200,NULL,5.50,NULL,1,1),
  (9423,'bar_alkoholfrei','Alkoholfreier Spritzer','Alkoholfreier Schaumwein mit Sodawasser & Zitrus','0,25 l',250,NULL,5.90,'Sulfite',1,1),
  (9424,'bar_alkoholfrei','Alkoholfreies Bier (0.0%)','Vom Fass, 0.0 % Vol.','0,33 l',330,NULL,4.50,'Gerste; Glutein',1,1),
  (9425,'bar_alkoholfrei','Haus-Limonade','Hausmarke: frische Minze-Zitrus-Mischung','0,4 l',400,NULL,3.90,NULL,1,1),
  (9426,'bar_alkoholfrei','Apfelschorle','Trüber Apfelsaft mit Sprudel','0,4 l',400,NULL,3.50,NULL,1,1),
  (9427,'bar_alkoholfrei','Cola / Mixgetranke','Cola, Sprite oder Fanta aus dem Kühlung','0,33 l',330,NULL,3.50,NULL,1,1);

-- Seed: Bar – finger food (research: cinema/bistro standards, €4.90–7.90)
INSERT IGNORE INTO `snacks`
  (id, category, name, description, size_label, volume_ml, weight_grams, price, allergens, is_active, combinable) VALUES
  (9441,'fingerfood','Bruschetta-Mix','Geröstetes Brot mit Tomaten-Basilikum, Pilz-Paste & Käse (3 Stück)','Portion',NULL,180,5.90,'Glutein; Käse (Laktose)',1,1),
  (9442,'fingerfood','Tramezzini-Mix','Dreieck-Sandwich vom feinen Toast: Thunfisch, Schinken, Vegetarisch (3 Stück)','Portion',NULL,190,5.90,'Glutein; Ei; Fisch; Milch',1,1),
  (9443,'fingerfood','Mini-Sliders','Miniburger Rind & Vegan-Variante (2 Stück)','Portion',NULL,160,6.90,'Glutein; Sesam',1,1),
  (9444,'fingerfood','Flammkuchen-Sticks','Ofen-frisch mit Zwiebel-Sahne (Dip beiliegend)','Portion',NULL,150,5.50,'Glutein; Milch',1,1),
  (9445,'fingerfood','Nachos mit Cheese-Dip','Maischips, Käse-Dip, Salsa','Portion',NULL,200,5.90,'Käse (Laktose); Senf',1,1),
  (9446,'fingerfood','Chicken Nuggets','Knusprig paniert, Dip der Wahl (6 Stück)','Portion',NULL,180,5.90,'Glutein; Ei',1,1),
  (9447,'fingerfood','Käse-Kroketten','Goldbraun frittiert, Kräuterdip (4 Stück)','Portion',NULL,160,5.50,'Glutein; Käse; Ei',1,1),
  (9448,'fingerfood','Mini-Wraps','Hähnchen-Curry oder Kichererbsen-Hummus (2 Rollen)','Portion',NULL,210,6.50,'Glutein; Senf',1,1),
  (9449,'fingerfood','Ofen-Pommes mit Dip','Kräuter-Ofenkartoffeln, Knoblauch- oder Kräuter dip','Portion',NULL,220,4.90,'Senf',1,1),
  (9450,'fingerfood','Brezel-Sticks mit Obazda','Laugen-Brezelstangen, bayerischer Aufstrich','Portion',NULL,170,5.50,'Glutein; Käse (Laktose)',1,1),
  (9451,'fingerfood','Cheese-Croquettes','Käse-Kroketten à la française (3 Stück)','Portion',NULL,150,5.90,'Glutein; Käse; Ei',1,1),
  (9452,'fingerfood','Saison-Small-Plates','Staffelung nach Spielplan/Saison (Wahl vor Ort)','Portion',NULL,250,7.90,'variabel – siehe Aushang',1,1);

-- Seed: lounge/event packages (NOT-EXISTS guard → no duplicates on re-run).
-- Booking runs through the existing mechanics: lounge halls (Rev. 20) + specials/events (Rev. 21).
INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `target_group`)
SELECT 'Lounge Signature', 'Luxury-Lounge-Paket: Platz in einer Luxury Lounge + Auswahl unserer Bar-Spritzer/Cocktails plus Fingerfood-Platte. Buchbar zu Pärchensitz-Loge in Saal Gold/Platin.', 'special', NULL, 1, 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Lounge Signature');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `target_group`)
SELECT 'Premiere Complete', 'Komplettpaket für Premiere-Events in der Luxury Lounge: reservierter Lounge-Sitz, Small Plates & Fingerfood à Wahl, Softdrinks oder Alkoholfrei-Alternative aus der Bar — rundum-sorglos beim Filmpremieren-Abend.', 'event', NULL, 1, 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Premiere Complete');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `target_group`)
SELECT 'Fingerfood-&-Spritzer-Abend', 'Entspannter Bar-Abend: 2 Fingerfood-Sets aus der Bar + 2 Spritzer/Cocktails nach Wahl. Auch als Add-on zu Lounge-Buchungen kombinierbar.', 'special', NULL, 1, 'alle'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Fingerfood-&-Spritzer-Abend');

-- ---------------------------------------------------------------------------
-- Rev. 27: membership program (OPT-IN; merged in Rev. 30 from the former
-- app/sql/rev27_mitglieder.sql – no separate file anymore)
-- ---------------------------------------------------------------------------
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `membership_type` enum('keine','monat','jahr') NOT NULL DEFAULT 'keine';
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `member_since` date NULL;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `member_until` date NULL;

CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id`        bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`   bigint(20) UNSIGNED NOT NULL,
  `type`           enum('monat','jahr') NOT NULL,
  `status`        enum('aktiv','gekuendigt','abgelaufen') NOT NULL DEFAULT 'aktiv',
  `start_date`    date NOT NULL,
  `valid_until`    date NOT NULL,
  `price`         decimal(8,2) NOT NULL,
  `transaction_id` varchar(120) DEFAULT NULL,
  `created_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_subscription_member` (`member_id`),
  KEY `idx_subscription_status` (`status`, `valid_until`),
  CONSTRAINT `fk_subscription_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('mitglied_aktiv', '1',       'Mitgliederprogramm global an/aus'),
  ('mitglied_preis_monat', '4.90',  'Monatsbeitrag in EUR (Opt-in, jederzeit kündbar)'),
  ('mitglied_preis_jahr',  '49.00', 'Jahresbeitrag in EUR'),
  ('mitglied_rabatt_prozent', '15', 'Mitgliederrabatt in % auf die Ticketsumme im Checkout'),
  ('mitglied_vorteile',
   '["15 % Rabatt auf alle regulären Kinotickets","Exklusive Mitglieder-Spezialangebote (Deals-Seite)","Vorverkaufs-Zugang zu Premiere-Events in den Luxury Lounges","Geburtagsüberraschung: ein Popcorn-Small beim Kinoabend","Jederzeit kündbar – keine Mindestlaufzeit, kein Vertragszwang"]',
   'Vorteile-Liste für die Mitglieder-Karte (JSON, eine pro Eintrag)'),
  ('mitglied_angebote',
   '[{"name":"Mitglieder-Nachtmatrix","beschreibung":"Zwei Tickets + Popcorn für Mitglieder zum Festpreis 14,00 € (Wochentage ab 22 Uhr).","preis_eur":14.0,"rabatt_prozent":0,"aktiv":true},{"name":"Lounge-Spritzer-Duo","beschreibung":"Zwei Bar-Spritzer/Cocktails + Fingerfood-Set zum Vorzugspreis.","preis_eur":12.5,"rabatt_prozent":0,"aktiv":true},{"name":"Premiere-Vorverkauf für Members","beschreibung":"48h frühzeitiger Ticket-Vorverkauf der Premiere-Complete-Events vor allen anderen.","preis_eur":0.0,"rabatt_prozent":20,"aktiv":true}]',
   'Mitglieder-Spezialangebote (JSON: name/beschreibung/preis_eur/rabatt_prozent/aktiv)');

-- Rev. 29: security settings (Admin → System → Security; merged from
-- rev29_sicherheit.sql)
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('security_headers_aktiv', '1', 'Security-Header-Suite (XFO/nosniff/Referrer/Permissions) aktiv'),
  ('security_hsts_aktiv',    '0', 'HSTS nur über HTTPS sinnvoll; Default AUS'),
  ('security_csp_aktiv',     '0', 'CSP Default AUS (Inline-JS/CSS-weit; Doku Rev. 29)');

-- ---------------------------------------------------------------------------
-- Rev. 30: staff/employee management + on-site management & POS (client order
-- "Neu_Kunde_Anfforderung"). Details + research:
-- docs/01_project_requirements/requirement_rev30_employees_management_pos.md
-- ---------------------------------------------------------------------------
-- Rev. 99: the `employees` table was REMOVED — employee master data lives in
-- OpenLDAP (inetOrgPerson + auxiliary objectClass cineHausEmployee under
-- ou=people; personal number = employeeNumber, Standort = chStandort …).
-- The database keeps only the login/role rows in `members`
-- (role 'mgmt'/'mitarbeiter'); administrators/employees log in with USERNAME
-- only (email is optional). Existing installations: the DROP removes the
-- legacy table (no foreign keys point to it).
DROP TABLE IF EXISTS `employees`;

-- Admin Interface: ordered list of management areas reachable from the
-- website after staff login (client order: a list that can grow by future
-- sections). JSON list – new areas are simply appended, order = list order.
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('verwaltung_bereiche',
   '[{"id":"kasse","name":"Kasse & Verkauf vor Ort","icon":"ticket","rollen":["mgmt","mitarbeiter"]},{"id":"programm","name":"Filmprogramm & Kinoplan","icon":"film","rollen":["mgmt"]},{"id":"reservierungen","name":"Reservierungen & Besuchenden-Service","icon":"seat","rollen":["mgmt","mitarbeiter"]},{"id":"news","name":"News / Kommunikation","icon":"mail","rollen":["mgmt","mitarbeiter"]},{"id":"personal","name":"Personalverwaltung","icon":"users","rollen":["mgmt"]},{"id":"system","name":"System & Einstellungen","icon":"menu","rollen":["mgmt"]}]',
   'Rev. 30: Admin-Interface – geordnete Bereichsliste (JSON), erweiterbar'),
  ('kasse_aktiv', '1', 'Rev. 30: Vor-Ort-Kasse (Admin-Interface) an/aus'),
  ('kasse_zahlarten', '["bar","ec"]', 'Rev. 30: erlaubte Zahlungsarten vor Ort (bar=Bargeld, ec=Girocard/EC-Karte); erweiterbar'),
  ('kasse_provider', 'eigen', 'Rev. 30: Kassensystem/POS-Integration: eigen|sumup|zettle|stripe (Recherche: requirement_rev30)'),
  ('kasse_terminal_env', '', 'Rev. 30: Name der Env-Variable mit Terminal-API-Key (WERT NIEMALS hier)');

-- ---------------------------------------------------------------------------
-- Rev. 39 (§6.2/§6.3, T-401/402): IAM RBAC – global admin + 8 roles.
--
--   roles    role catalogue (key = LDAP cn = Nextcloud group)
--   role_permissions       permission keys per role (English, shared with LDAP/NC)
--   member_roles 1..n roles per employee (source lokal|ldap)
--
-- `members.role` stays for compatibility: mgmt ⇔ global admin,
-- mitarbeiter ⇔ ≥ 1 role. Customers (kunde) never get roles.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id`     tinyint UNSIGNED NOT NULL,
  `key_name`   varchar(40) NOT NULL,          -- role key = LDAP cn = NC group
  `label`  varchar(80) NOT NULL,
  `sort_order`   tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`role_id`), UNIQUE KEY `uk_key_name` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id`  tinyint UNSIGNED NOT NULL,
  `permission`     varchar(60) NOT NULL,             -- e.g. 'bookings.checkin'
  PRIMARY KEY (`role_id`, `permission`),
  CONSTRAINT `fk_rr_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`role_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member_roles` (
  `member_id` bigint(20) UNSIGNED NOT NULL,
  `role_id`    tinyint UNSIGNED NOT NULL,
  `source`      enum('lokal','ldap') NOT NULL DEFAULT 'lokal',
  `assigned_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`member_id`, `role_id`),
  CONSTRAINT `fk_mr_member`   FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mr_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`role_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTERs: link DB user ⇔ LDAP uid, auth source, pending push flag.
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'ldap_uid') = 0,
  'ALTER TABLE `members` ADD COLUMN `ldap_uid` varchar(64) NULL AFTER `role`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'auth_source') = 0,
  'ALTER TABLE `members` ADD COLUMN `auth_source` enum(''lokal'',''ldap'') NOT NULL DEFAULT ''lokal'' AFTER `ldap_uid`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'ldap_sync_pending') = 0,
  'ALTER TABLE `members` ADD COLUMN `ldap_sync_pending` tinyint(1) NOT NULL DEFAULT 0 AFTER `auth_source`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Unique index on ldap_uid (guarded – NULLs are allowed multiple times).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND INDEX_NAME = 'uq_member_ldap_uid') = 0,
  'ALTER TABLE `members` ADD UNIQUE KEY `uq_member_ldap_uid` (`ldap_uid`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 92: the former Rev. 39 8-role seed block (legacy role names + legacy
-- role_permissions seeds) was REMOVED. The authoritative catalogue is the
-- 16 consolidated roles + permission unions seeded at the end of this file
-- (search: "Rev. 92: 60 granular roles consolidated into 16 operational roles").

-- ---------------------------------------------------------------------------
-- Test & demo data (static parts – client order Rev. 30: ALL test data in
-- ONE file). Account-based data (users with runtime argon2id password hashes,
-- dynamic bookings, vouchers) is created by:  php dev_and_test/tes_seed/seed_all.php
-- ---------------------------------------------------------------------------
-- Demo news (IDs 6001–6007; relative ages days/weeks/months/years; 6007 is
-- deliberately expired to demo the CMS "auto-vanish" archive behaviour):
INSERT IGNORE INTO `news` (`id`, `category`, `title_de`, `text_de`, `title_en`, `text_en`, `published_at`, `valid_until`, `is_active`) VALUES
(6001, 'Premiere', 'Premiere: „Avatar – Fire and Ash“',
 'Am 17.12.2026 startet die neue Avatar-Generation bei uns in allen Sälen – inkl. IMAX-Loge und Vorab-Vorpremieren-Showtimes. Ticket-Vorverkauf läuft!',
 'Premiere: "Avatar – Fire and Ash"',
 'The new Avatar generation starts 17 Dec 2026 in all our halls – including IMAX and preview screenings. Pre-sale is running now!',
 NOW() - INTERVAL 3 DAY, NULL, 1),
(6002, 'Programm', 'Neue Filme im Programm: RRR & Perfect Days',
 'Zwei Highlights unserer internationalen Reihe sind jetzt im Programm: das indische Epopee-Duo „RRR“ (OV) und Wim Wenders’ “Perfect Days” (OV, Japan). Beide Filme laufen mit deutschen und englischen Trailern.',
 'New in our program: RRR & Perfect Days',
 'Two highlights of our international series are now showing: the Indian epic duo "RRR" (OV) and Wim Wenders'' "Perfect Days" (OV, Japanese). Both with German and English trailers.',
 NOW() - INTERVAL 14 DAY, NULL, 1),
(6003, 'Special', 'Winter-Specials: Preview-Vorpremieren',
 'Sehen Sie die neuen Highlights einige Tage vor dem offiziellen Start – exklusive Preview-Vorpremieren in der Violett-Lounge und im IMAX. Kombi-Tickets mit Popcorn & Getränk verfügbar.',
 'Winter specials: preview screenings',
 'See the new highlights several days before the official release – exclusive preview screenings in the Violet lounge and IMAX. Combo tickets with popcorn & drink available.',
 NOW() - INTERVAL 30 DAY, NULL, 1),
(6004, 'Programm', 'Mittwochs-Überraschung erweitert',
 'Ab sofort gibt es jeden Mittwoch einen Überraschungsfilm – 1× Popcorn und 1× Getränk für nur 5,60 €. Die Filmbekanntgabe erfolgt kurz vor Showtime am Einlass (keep it surprising!).',
 'Wednesday surprise expanded',
 'From now on, every Wednesday features a surprise film – 1× popcorn and 1× drink for only €5.60. The title is revealed shortly before showtime at the door (keep it surprising!).',
 NOW() - INTERVAL 120 DAY, NULL, 1),
(6005, 'Haus', 'Logen-Sanierung abgeschlossen',
 'Die Logen (Gold & Platin) wurden komplett saniert: neue Polster, besseres Klimakonzept und eigene Eingangszone. Buchungen sind wie gewohnt möglich – Logen-Preise inklusive Pärchensitzen.',
 'Lounge renovation completed',
 'The lounges (Gold & Platinum) have been fully renovated: new upholstery, a better climate concept and a private entrance zone. Bookings as usual – lounge prices include couple seats.',
 NOW() - INTERVAL 240 DAY, NULL, 1),
(6006, 'Haus', 'CINEHAUS nach Umbau wieder geöffnet',
 'Vor zwei Jahren haben wir nach dem großen Umbau wieder geöffnet: 9 Säle (inkl. IMAX & 2 Lounge), neues Designsystem und barrierefreier Ausbau. Danke an alle Gäste für die Unterstützung!',
 'CINEHAUS reopened after renovation',
 'Two years ago we reopened after the major renovation: 9 halls (incl. IMAX & 2 lounges), a new design system and accessibility upgrades. Thank you to all our guests for the support!',
 NOW() - INTERVAL 730 DAY, NULL, 1),
(6007, 'Special', 'Halloween-Special Night (abgelaufen)',
 'Diese Special Night war auf den 31.10. begrenzt und ist öffentlich nicht mehr sichtbar – im Admin-Interface→News-Bereich bleibt der Eintrag mit Status „abgelaufen“ erhalten (Archiv-Funktion).',
 'Halloween special night (expired)',
 'This special night was limited to 31 Oct and is no longer visible publicly – in the admin area the entry remains with status "expired" (archive function).',
 NOW() - INTERVAL 330 DAY, CURRENT_DATE - INTERVAL 30 DAY, 1);

-- Demo guest book entries (IDs 7001–7003; no FK – works before user seeds):
-- Rev. 46 (M4): explicitly approved so the demo reviews stay public.
INSERT IGNORE INTO `reviews` (`id`, `name`, `mail`, `text`, `status`) VALUES
(7001, 'Anna Beispiel', 'anna.beispiel@example.org',
 'Tolles Saalbild und bequeme Pärchensitze – kommen gerne wieder!', 'approved'),
(7002, 'Bernd Müller', 'bernd.mueller@example.org',
 'Die Preview-Vorpremiere war der Hit; Popcorn ist im Kino nun einmal etwas teuer.', 'approved'),
(7003, 'Carla Schmidt', 'carla.schmidt@example.org',
 'Kombi-Paket super einfach gebaut, der Gutschein flutscht im Checkout weg.', 'approved');

-- ---------------------------------------------------------------------------
-- Rev. 31: Nextcloud integration (admin portal config page, mgmt only).
-- Target: local Nextcloud AIO Docker stack (05PoduktiveSysteme/Docker/
-- compose.yaml, profile "aio", http://localhost:8080 first-start wizard).
-- SECRET RULE (Rev. 24/29): only env-var NAMES here – never values.
-- Research + Kalkulation: docs/01_project_requirements/
--   requirement_rev31_nextcloud_api_view.md
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('nextcloud_aktiv',            '0',                  'Rev. 31: Nextcloud-Integration globally an/aus'),
  ('nextcloud_url',              'http://localhost:8080', 'Rev. 31: Nextcloud-Basis-URL (AIO-Stack)'),
  ('nextcloud_user_env',         '',                   'Rev. 31: Name der Env-Variable mit dem Nextcloud-Benutzer (WERT NIEMALS hier)'),
  ('nextcloud_app_password_env', '',                   'Rev. 31: Name der Env-Variable mit dem Nextcloud App-Passwort (WERT NIEMALS hier)'),
  ('nextcloud_sync_pfad',        '/remote.php/dav/files', 'Rev. 31: WebDAV-Pfad für die Dateisynchronisation');

-- ===========================================================================
-- Rev. 52 (B-02): MERGED FROM 03_archive_migration.sql + 09_castcrew_migration.sql
--
-- Idempotent: CREATE TABLE IF NOT EXISTS, ADD COLUMN IF NOT EXISTS und
-- information_schema-guarded Index-/FK-Checks – ein erneuter Import ist ein
-- No-op. Ohne diesen Block fehlten einem Fresh-Install aus dieser Datei
-- allein: film_series, cast_crew, film_cast_crew, special_cast_crew und die
-- Archiv-Spalten der Tabelle films. Archivseite, Persoenlichkeiten-API und
-- Admin-Filmarchiv lieferten dann still eine leere Liste (archive_filters.php
-- und personalities.php fangen Throwable ab und geben [] zurueck).
-- ===========================================================================

-- 1) films series / franchises -------------------------------------------------
CREATE TABLE IF NOT EXISTS `film_series` (
  `id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         varchar(110) NOT NULL,
  `description` text NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_filmreihe_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) films: Archiv-Metadaten ---------------------------------------------------
ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `is_classic`       tinyint(1) NOT NULL DEFAULT 0 AFTER `is_active`;
ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `series_id`        bigint(20) UNSIGNED NULL AFTER `is_classic`;
ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `series_order`     int(11) NULL AFTER `series_id`;
ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `release_year` smallint(6) NULL AFTER `series_order`;
ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `director`        varchar(120) NULL AFTER `release_year`;

-- 2b) genre verbreitern (varchar(25) -> varchar(60), echte Multi-genre-Labels) --
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND COLUMN_NAME = 'genre' AND CHARACTER_MAXIMUM_LENGTH < 60) > 0,
  'ALTER TABLE `films` MODIFY `genre` varchar(60) NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3) Indizes fuer die Archivfilter (guarded) ----------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND INDEX_NAME = 'idx_film_classic') = 0,
  'ALTER TABLE `films` ADD KEY `idx_film_classic` (`is_classic`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND INDEX_NAME = 'idx_film_series') = 0,
  'ALTER TABLE `films` ADD KEY `idx_film_series` (`series_id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND INDEX_NAME = 'idx_film_year') = 0,
  'ALTER TABLE `films` ADD KEY `idx_film_year` (`release_year`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4) Fremdschluessel films.series_id -> film_series.id (guarded) -----------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND CONSTRAINT_NAME = 'fk_film_row') = 0,
  'ALTER TABLE `films` ADD CONSTRAINT `fk_film_row`
     FOREIGN KEY (`series_id`) REFERENCES `film_series` (`id`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
-- 5) reviews (Rezensionen): films-/Benutzerbezug, rating, Zeitstempel ----
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `film_id`     bigint(20) UNSIGNED NULL AFTER `text`;
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `member_id` bigint(20) UNSIGNED NULL AFTER `film_id`;
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `rating`   tinyint(3) UNSIGNED NULL AFTER `member_id`;
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `rating`;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND INDEX_NAME = 'idx_reviews_film') = 0,
  'ALTER TABLE `reviews` ADD KEY `idx_reviews_film` (`film_id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND CONSTRAINT_NAME = 'fk_reviews_film') = 0,
  'ALTER TABLE `reviews` ADD CONSTRAINT `fk_reviews_film`
     FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND CONSTRAINT_NAME = 'fk_reviews_member') = 0,
  'ALTER TABLE `reviews` ADD CONSTRAINT `fk_reviews_member`
     FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 6) Cast/Crew-Persoenlichkeiten (zweisprachig: Original + optional Englisch) --
CREATE TABLE IF NOT EXISTS `cast_crew` (
  `person_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           varchar(150) NOT NULL,
  `name_en`         varchar(150) DEFAULT NULL,
  `role`          varchar(60)  NOT NULL DEFAULT 'Schauspieler:in',
  `role_en`        varchar(60)  DEFAULT NULL,
  `description`   text NULL,
  `description_en` text NULL,
  `birth_year`    smallint(6) DEFAULT NULL,
  `country`           varchar(80) DEFAULT NULL,
  `is_active`          tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`person_id`),
  KEY `idx_castcrew_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `film_cast_crew` (
  `film_id`     bigint(20) UNSIGNED NOT NULL,
  `person_id`   bigint(20) UNSIGNED NOT NULL,
  `role`       varchar(60) DEFAULT NULL,
  `sort_order`  smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`film_id`, `person_id`),
  KEY `idx_film_cast_crew_person` (`person_id`),
  CONSTRAINT `fk_film_cast_crew_film` FOREIGN KEY (`film_id`)
    REFERENCES `films` (`film_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_film_cast_crew_person` FOREIGN KEY (`person_id`)
    REFERENCES `cast_crew` (`person_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `special_cast_crew` (
  `special_id`   bigint(20) UNSIGNED NOT NULL,
  `person_id`    bigint(20) UNSIGNED NOT NULL,
  `sort_order`   smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`special_id`, `person_id`),
  KEY `idx_special_cast_crew_person` (`person_id`),
  CONSTRAINT `fk_special_cast_crew_special` FOREIGN KEY (`special_id`)
    REFERENCES `specials` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_special_cast_crew_person` FOREIGN KEY (`person_id`)
    REFERENCES `cast_crew` (`person_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 7) Seeds (INSERT IGNORE = idempotent; Zeilen mit fehlendem films werden von
--    IGNORE uebersprungen, damit ein Fresh-Install konsistent bleibt) ---------
INSERT IGNORE INTO `film_series` (`id`, `name`, `description`) VALUES
  (1, 'The Godfather', 'Francis Ford Coppolas Mafia-Epos um die Familie Corleone (1972–1990).'),
  (2, 'The Dark Knight Trilogy', 'Christopher Nolans Batman-Trilogie (2005–2012).'),
  (3, 'Back to the Future', 'Robert Zemeckis'' Zeitreise-Trilogie mit Marty McFly & Doc Brown (1985–1990).'),
  (4, 'The Matrix', 'Die Wachowski-Science-Fiction-Saga um Neo und die Simulation (1999–2021).'),
  (5, 'Jurassic Park', 'Die Dinosaurier-Saga von Jurassic Park bis Jurassic World (1993–2022).'),
  (6, 'Star Wars', 'Die Weltraum-Saga von George Lucas – von der Originaltrilogie bis zu den neuen Serien (1977–).'),
  (7, 'Pirates of the Caribbean', 'Disneys Piraten-Franchise um Captain Jack Sparrow (2003–2017).'),
  (8, 'Toy Story', 'Pixars Animationsreihe um Woody, Buzz Lightyear und die Spielzeuge (1995–).'),
  (9, 'The Hunger Games', 'Die dystopische Saga um Panem und die Hungerspiele nach Suzanne Collins (2012–).'),
  (10, 'Spider-Man', 'Die Spider-Man-Filme des Marvel Cinematic Universe mit Tom Holland (2017–).');

INSERT IGNORE INTO `cast_crew`
 (`person_id`,`name`,`name_en`,`role`,`role_en`,`description`,`description_en`,`birth_year`,`country`,`is_active`) VALUES
 (1,'George Lucas',NULL,'Regie & Produktion','Director & Producer','Erfinder von Star Wars und Mitgründer von Industrial Light & Magic – Ehrengast der Star-Wars-Launch-Events.','Creator of Star Wars and co-founder of Industrial Light & Magic – guest of honour at the Star Wars launch events.',1944,'USA',1),
 (2,'Harrison Ford',NULL,'Schauspieler','Actor','Darsteller von Han Solo (Star Wars) und Indiana Jones – sein Gesicht prägt die Blockbuster der 1980er.','Played Han Solo (Star Wars) and Indiana Jones – the face of the 1980s blockbusters.',1942,'USA',1),
 (3,'Tom Holland',NULL,'Schauspieler','Actor','Hauptdarsteller der Spider-Man-Reihe im Marvel Cinematic Universe – von Homecoming (2017) bis Brand New Day (2026).','Lead actor of the MCU Spider-Man series – from Homecoming (2017) to Brand New Day (2026).',1996,'Großbritannien',1),
 (4,'Johnny Depp',NULL,'Schauspieler','Actor','Verkörperte Captain Jack Sparrow in Pirates of the Caribbean – Stargast der Piraten-Reihe.','Played Captain Jack Sparrow in Pirates of the Caribbean – guest star of the franchise.',1963,'USA',1),
 (5,'Tom Hanks',NULL,'Schauspieler / Synchronstimme','Actor / Voice','Die Stimme von Woody in Toy Story und mehrfacher Oscar-Preisträger.','The voice of Woody in Toy Story and multiple Academy Award winner.',1956,'USA',1);

INSERT IGNORE INTO `film_cast_crew` (`film_id`,`person_id`,`sort_order`) VALUES
 (43,1,0),(125,1,0),(126,1,0),
 (43,2,0),(125,2,0),(126,2,0),
 (109,3,0),(61,3,0),(133,3,0),(134,3,0),
 (127,4,0),(128,4,0),
 (113,5,0),(129,5,0),(130,5,0);

INSERT IGNORE INTO `special_cast_crew` (`special_id`, `person_id`, `sort_order`)
SELECT sp.id, 1, 0 FROM `specials` sp WHERE sp.name LIKE 'Star Wars%' ORDER BY sp.id LIMIT 1;
INSERT IGNORE INTO `special_cast_crew` (`special_id`, `person_id`, `sort_order`)
SELECT sp.id, 2, 0 FROM `specials` sp WHERE sp.name LIKE 'Star Wars%' ORDER BY sp.id LIMIT 1;

-- ===========================================================================
-- Rev. 53: audit hardening + SaaS extensions (all statements idempotent):
--   * seat_locks        – pessimistic seat locking (5-minute hold, P1-2)
--   * films DECIMAL(10,2) for loge_price/price (P1-3)
--   * hot-path indexes   – reservation_seats/screenings (P1-5, guarded)
--   * pricing_rules         – dynamic pricing rules (P3-1)
--   * loyalty_points + members.loyalty_points_balance – loyalty engine (P3-3)
--   * reservations.qr_hash – signed QR e-ticket payload (P3-2)
-- ===========================================================================

-- 1) Pessimistic seat locking -------------------------------------------------
CREATE TABLE IF NOT EXISTS `seat_locks` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `screening_id` bigint(20) UNSIGNED NOT NULL,
  `seat_row`          smallint(6) NOT NULL,
  `seat_column`         smallint(6) NOT NULL,
  `member_id`    bigint(20) UNSIGNED NULL,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_screening_seat` (`screening_id`,`seat_row`,`seat_column`),
  KEY `idx_screening` (`screening_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_seat_lock_screening` FOREIGN KEY (`screening_id`)
    REFERENCES `screenings` (`screening_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) DECIMAL(10,2) for the two remaining double money columns (guarded) --------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'loge_price'
      AND DATA_TYPE <> 'decimal') > 0,
  'ALTER TABLE `films` MODIFY `loge_price` DECIMAL(10,2) NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'price'
      AND DATA_TYPE <> 'decimal') > 0,
  'ALTER TABLE `films` MODIFY `price` DECIMAL(10,2) NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3) Hot-path indexes (guarded by leading-column check; reservations/payments/
--    invoices indexes already exist in their table definitions) ----------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservation_seats'
      AND COLUMN_NAME = 'screening_id' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `reservation_seats` ADD INDEX `idx_reservation_beinh_seat_screening` (`screening_id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings'
      AND COLUMN_NAME = 'date' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `screenings` ADD INDEX `idx_screening_date` (`date`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings'
      AND COLUMN_NAME = 'hall_id' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `screenings` ADD INDEX `idx_screening_hall` (`hall_id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4) Dynamic pricing rules (demand-based ticket pricing, Rev. 53 P3-1) ---------
CREATE TABLE IF NOT EXISTS `pricing_rules` (
  `id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           varchar(80) NOT NULL,
  `film_id`        bigint(20) UNSIGNED NULL,
  `hall_id`        bigint(20) UNSIGNED NULL,
  `weekday`      enum('mo','di','mi','do','fr','sa','so') NULL,
  `time_from`     time NULL,
  `time_to`     time NULL,
  `multiplier`  decimal(5,2) NOT NULL DEFAULT 1.00,
  `discount_amount`   decimal(10,2) NULL,
  `is_active`          tinyint(1) NOT NULL DEFAULT 1,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_film` (`film_id`),
  KEY `idx_hall` (`hall_id`),
  KEY `idx_weekday` (`weekday`),
  KEY `idx_active` (`is_active`),
  CONSTRAINT `fk_pricing_rule_film` FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pricing_rule_hall` FOREIGN KEY (`hall_id`) REFERENCES `halls` (`hall_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: three default pricing rules (idempotent via NOT EXISTS guards)
INSERT INTO `pricing_rules` (`name`, `weekday`, `time_from`, `time_to`, `multiplier`, `discount_amount`, `is_active`)
SELECT 'Weekend surcharge Saturday (+20%)', 'sa', NULL, NULL, 1.20, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pricing_rules` WHERE `name` = 'Weekend surcharge Saturday (+20%)');

INSERT INTO `pricing_rules` (`name`, `weekday`, `time_from`, `time_to`, `multiplier`, `discount_amount`, `is_active`)
SELECT 'Weekend surcharge Sunday (+20%)', 'so', NULL, NULL, 1.20, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pricing_rules` WHERE `name` = 'Weekend surcharge Sunday (+20%)');

INSERT INTO `pricing_rules` (`name`, `weekday`, `time_from`, `time_to`, `multiplier`, `discount_amount`, `is_active`)
SELECT 'Late-night surcharge (22:00-23:59, +10%)', NULL, '22:00:00', '23:59:00', 1.10, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pricing_rules` WHERE `name` = 'Late-night surcharge (22:00-23:59, +10%)');

-- 5) Loyalty points engine (Rev. 53 P3-3) --------------------------------------
CREATE TABLE IF NOT EXISTS `loyalty_points` (
  `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`      bigint(20) UNSIGNED NOT NULL,
  `points`           int(11) NOT NULL,
  `source`           enum('booking','refund','bonus','redeem','signup') NOT NULL,
  `reservation_id`  bigint(20) UNSIGNED NULL,
  `note`            varchar(200) NULL,
  `created_at`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_member` (`member_id`),
  CONSTRAINT `fk_treuepunkte_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_treuepunkte_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND COLUMN_NAME = 'loyalty_points_balance') = 0,
  'ALTER TABLE `members` ADD COLUMN `loyalty_points_balance` int(11) NOT NULL DEFAULT 0 AFTER `member_until`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('loyalty_points_per_euro',     '10',   'Rev. 53: loyalty points granted per EUR 1 spent'),
  ('loyalty_euro_per_100_points', '5.00', 'Rev. 53: EUR value per 100 loyalty points on redemption');

-- 6) QR e-ticket payload column (guarded; signed JSON, see includes/qr_ticket.php)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
      AND COLUMN_NAME = 'qr_hash') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `qr_hash` text NULL AFTER `booking_number`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ===========================================================================
-- Rev. 54: performance follow-up (guarded, idempotent)
--   * composite index reservations(status, updated_at)
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='reservations'
      AND INDEX_NAME='idx_reservation_status_updated_at') = 0,
  'ALTER TABLE `reservations` ADD INDEX `idx_reservation_status_updated_at` (`status`, `updated_at`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 57: single-tenant deployment — the former organisation-level extension,
-- the staff shift (shifts), analytics (TagesKPI) and AI forecasting (Prognose)
-- extensions were removed. Existing databases keep their old tables harmlessly;
-- no new data is written to them.

-- ===========================================================================
-- Rev. 60A (T2.5): standalone Kassensystem — register tables + Kasse permission
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `pos_sessions` (
  `pos_session_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`      bigint(20) UNSIGNED NOT NULL,
  `opened_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at`    datetime NULL,
  `opening_balance`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `actual_balance`       DECIMAL(10,2) NULL,
  `difference`        DECIMAL(10,2) NULL,
  `status`           enum('offen','geschlossen') NOT NULL DEFAULT 'offen',
  `note`            varchar(255) NULL,
  PRIMARY KEY (`pos_session_id`),
  KEY `idx_pos_session_status` (`status`),
  KEY `idx_pos_session_member` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 68 (Slice 2): Z-Report columns on legacy pos_sessions tables (guarded).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_sessions'
      AND COLUMN_NAME = 'actual_balance') = 0,
  'ALTER TABLE `pos_sessions` ADD COLUMN `actual_balance` DECIMAL(10,2) NULL AFTER `opening_balance`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_sessions'
      AND COLUMN_NAME = 'difference') = 0,
  'ALTER TABLE `pos_sessions` ADD COLUMN `difference` DECIMAL(10,2) NULL AFTER `actual_balance`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `pos_transactions` (
  `transaction_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pos_session_id`     bigint(20) UNSIGNED NOT NULL,
  `reservation_id`      bigint(20) UNSIGNED NULL,
  `member_id`          bigint(20) UNSIGNED NOT NULL,
  `type`                  enum('ticket','snack','combo','storno') NOT NULL DEFAULT 'ticket',
  `gross_amount`         DECIMAL(10,2) NOT NULL,
  `currency`             char(3) NOT NULL DEFAULT 'EUR',
  `created_at`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  KEY `idx_pos_transaction_session` (`pos_session_id`),
  KEY `idx_pos_transaction_reservation` (`reservation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pos_payments` (
  `id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint(20) UNSIGNED NOT NULL,
  `payment_method`          enum('bar','karte') NOT NULL,
  `amount`               DECIMAL(10,2) NOT NULL,
  `amount_given`              DECIMAL(10,2) NULL,
  `change_returned`            DECIMAL(10,2) NULL,
  `terminal_ref`          varchar(64) NULL,
  `status`               enum('simuliert','bestaetigt','fehlgeschlagen') NOT NULL DEFAULT 'simuliert',
  `created_at`                 datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pos_payment_transaction` (`transaction_id`),
  KEY `idx_pos_payment_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 92: legacy pos.use seed (role ID 3 = old box_office) removed —
-- pos.use is now part of the consolidated union seeds (boxoffice_sales etc.).

-- ===========================================================================
-- Rev. 60B (T3.1): external SaaS link registry + links permissions
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `external_links` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            varchar(100) NOT NULL,
  `description`    varchar(255) NULL,
  `url_template`      varchar(255) NOT NULL,
  `icon`            varchar(32)  NOT NULL DEFAULT 'info',
  `ldap_group`      varchar(80)  NULL,
  `sort_order`      int(11)      NOT NULL DEFAULT 100,
  `is_active`           tinyint(1)   NOT NULL DEFAULT 1,
  `created_at`      datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_external_link_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `external_links`
  (`id`, `name`, `description`, `url_template`, `icon`, `ldap_group`, `sort_order`, `is_active`)
VALUES
  (1, 'Nextcloud', 'Groupware & Dateien', '${NEXTCLOUD_URL}', 'key', NULL, 10, 1),
  (2, 'Externes Buchungssystem', 'Platzhalter – URL in .env setzen', '${EXT_BOOKING_URL}', 'ticket', NULL, 20, 0);

-- Rev. 81: fix the typo in the seeded Nextcloud link description (idempotent, no-op once fixed).
UPDATE `external_links` SET `description` = 'Groupware & Dateien'
 WHERE `id` = 1 AND `description` = 'Gruppenware & Dateien';

-- Rev. 92: blanket links.use seed removed — links.use is now part of every
-- consolidated role's union seed (16 roles, at the end of this file).


-- ===========================================================================
-- Rev. 63: Member area Expansion + Catalog/Archive/Collections (idempotent)
--   * members extended master data (guarded ADD COLUMN IF NOT EXISTS)
--   * member_preferences         – normalised member preferences
--   * loyalty_tiers / loyalty_rewards / member_rewards – loyalty tiers + rewards wallet
--   * watchlist / seat_preferences – watchlist + saved seat preferences
--   * film_journal                – personal movie journal + ratings
--   * group_bookings / group_participants / group_seats – group booking + split-pay
--   * film_collections / collection_films – curated collections / theme weeks
--   Static seeds: 4 loyalty tiers, 5 reward templates, config flags.
--   Dynamic data (150 members, 22 movies, 30 archive/classics, 8 collections)
--   is created by: php dev_and_test/tes_seed/seed_all.php (Rev. 63 seeders).
-- ===========================================================================

-- 1) Extended member master data on members (additive, guarded) -------------
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `country`             varchar(60)  NOT NULL DEFAULT 'DE';
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `preferred_hall_id`  bigint(20) UNSIGNED NULL;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `favorite_genres`  varchar(200) NULL;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `language_preference` enum('DE','OV','OmU','Dubbed') NOT NULL DEFAULT 'DE';
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `accessibility` varchar(200) NULL;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `newsletter_opt_in`  tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `push_opt_in`        tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `membership_id`     varchar(20) NULL;
ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `qr_membership_code` varchar(64) NULL;
-- Rev. 65 (OT-001): loyalty_tier uses the portable information_schema PREPARE guard
-- (works on MySQL + MariaDB, unlike the MariaDB-only ADD COLUMN IF NOT EXISTS).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND COLUMN_NAME = 'loyalty_tier') = 0,
  'ALTER TABLE `members` ADD COLUMN `loyalty_tier` enum(''bronze'',''silver'',''gold'',''platinum'') NOT NULL DEFAULT ''bronze''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Unique member ID (guarded; NULLs may repeat) + FK preferred_hall_id → halls
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND INDEX_NAME = 'uq_member_membership_id') = 0,
  'ALTER TABLE `members` ADD UNIQUE KEY `uq_member_membership_id` (`membership_id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND CONSTRAINT_NAME = 'fk_member_preferred_hall') = 0,
  'ALTER TABLE `members` ADD CONSTRAINT `fk_member_preferred_hall`
     FOREIGN KEY (`preferred_hall_id`) REFERENCES `halls` (`hall_id`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Normalised member preferences (server-side truth for personalisation) ---
CREATE TABLE IF NOT EXISTS `member_preferences` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`   bigint(20) UNSIGNED NOT NULL,
  `preference_type` enum('genre','auditorium','language','accessibility') NOT NULL,
  `value`          varchar(120) NOT NULL,
  `priority`    tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `created_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_member_preference_member` (`member_id`),
  CONSTRAINT `fk_member_preference_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Loyalty tiers + rewards wallet (Feature 1: CineClub) ---------------------
CREATE TABLE IF NOT EXISTS `loyalty_tiers` (
  `id`      tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_name`    varchar(20) NOT NULL,          -- bronze|silver|gold|platinum
  `label`   varchar(60) NOT NULL,
  `min_points`     int(11) NOT NULL DEFAULT 0,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `perks`      text NULL,                     -- JSON array of perk strings
  `sort_order`    tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `is_active`         tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loyalty_tier_key_name` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `loyalty_tiers`
  (`id`,`key_name`,`label`,`min_points`,`discount_percent`,`perks`,`sort_order`,`is_active`) VALUES
 (1,'bronze','Bronze',0,0.00,'["Punkte sammeln bei jedem Ticket- und Snack-Kauf","Geburtstags-Gruß"]',1,1),
 (2,'silver','Silber',500,2.00,'["2 % Mitglieder-Bonus auf Tickets","Früher Zugang zu Previews"]',2,1),
 (3,'gold','Gold',1500,5.00,'["5 % Bonus auf Tickets","Kostenloses Popcorn-Upgrade (1x/Monat)","Watchlist-Benachrichtigungen"]',3,1),
 (4,'platinum','Platin',4000,10.00,'["10 % Bonus auf Tickets","Freie Platzwahl in der Komfortklasse","Lounge-Einladungen","Persönlicher Kinobetreuer"]',4,1);

-- Rev. 65 (OT-001): backfill loyalty_tier from the points-based tier threshold
-- (idempotent: only rows whose stored tier differs from the derived tier change).
UPDATE `members` b
   SET b.`loyalty_tier` = COALESCE((
         SELECT s.`key_name` FROM `loyalty_tiers` s
          WHERE s.`is_active` = 1 AND s.`min_points` <= b.`loyalty_points_balance`
          ORDER BY s.`min_points` DESC LIMIT 1), 'bronze')
 WHERE b.`loyalty_tier` <> COALESCE((
         SELECT s.`key_name` FROM `loyalty_tiers` s
          WHERE s.`is_active` = 1 AND s.`min_points` <= b.`loyalty_points_balance`
          ORDER BY s.`min_points` DESC LIMIT 1), 'bronze');

CREATE TABLE IF NOT EXISTS `loyalty_rewards` (
  `reward_id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         varchar(80) NOT NULL,
  `description` varchar(255) NULL,
  `points_cost` int(11) NOT NULL,
  `type`          enum('freiticket','snack','rabatt','vip') NOT NULL DEFAULT 'rabatt',
  `value`         decimal(8,2) NULL,
  `is_active`        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`reward_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `loyalty_rewards`
  (`reward_id`,`name`,`description`,`points_cost`,`type`,`value`,`is_active`) VALUES
 (1,'Popcorn-Upgrade (klein zu mittel)','Einmalig beim nächsten Kinobesuch einlösbar.',300,'snack',1.50,1),
 (2,'5-Euro-Gutschein','Rabattgutschein für Tickets oder Snacks.',250,'rabatt',5.00,1),
 (3,'Freiticket Standardklasse','Ein reguläres Kinoticket (Standardklasse) nach Wahl.',500,'freiticket',8.50,1),
 (4,'Kombi-Upgrade','1x Getränk + 1x Popcorn klein gratis zum Ticket.',800,'snack',4.50,1),
 (5,'VIP-Premieren-Zugang','Bevorzugter Einlass zu einer Premiere nach Wahl.',1200,'vip',0.00,1);

CREATE TABLE IF NOT EXISTS `member_rewards` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`        bigint(20) UNSIGNED NOT NULL,
  `reward_id`         bigint(20) UNSIGNED NOT NULL,
  `code`               varchar(32) NOT NULL,
  `status`             enum('offen','eingeloest','abgelaufen') NOT NULL DEFAULT 'offen',
  `valid_until`         date NULL,
  `redeemed_at`       datetime NULL,
  `created_at`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member_reward_code` (`code`),
  KEY `idx_member_reward_member` (`member_id`),
  CONSTRAINT `fk_member_reward_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_member_reward_reward` FOREIGN KEY (`reward_id`)
    REFERENCES `loyalty_rewards` (`reward_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Watchlist + saved seat preferences (Feature 2: CinePass) ----------------
CREATE TABLE IF NOT EXISTS `watchlist` (
  `id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`     bigint(20) UNSIGNED NOT NULL,
  `film_id`         bigint(20) UNSIGNED NOT NULL,
  `notify` tinyint(1) NOT NULL DEFAULT 1,
  `added_at`  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_watchlist_member_film` (`member_id`,`film_id`),
  KEY `idx_watchlist_film` (`film_id`),
  CONSTRAINT `fk_watchlist_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_watchlist_film` FOREIGN KEY (`film_id`)
    REFERENCES `films` (`film_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seat_preferences` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`       bigint(20) UNSIGNED NOT NULL,
  `hall_id`           bigint(20) UNSIGNED NOT NULL,
  `seat_row`             smallint(6) NOT NULL,
  `seat_column`            smallint(6) NOT NULL,
  `note`             varchar(120) NULL,
  `created_at`          datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seat_preference_member_hall` (`member_id`,`hall_id`),
  CONSTRAINT `fk_seat_preference_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_seat_preference_hall` FOREIGN KEY (`hall_id`)
    REFERENCES `halls` (`hall_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Movie journal + private ratings (Feature 4) ------------------------------
CREATE TABLE IF NOT EXISTS `film_journal` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`     bigint(20) UNSIGNED NOT NULL,
  `film_id`         bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NULL,
  `visited_at`       date NOT NULL,
  `rating`       tinyint(3) UNSIGNED NULL,      -- private rating 1..5
  `note`           text NULL,
  `created_at`        datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_film_journal_member` (`member_id`,`visited_at`),
  KEY `idx_film_journal_film` (`film_id`),
  CONSTRAINT `fk_film_journal_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_film_journal_film` FOREIGN KEY (`film_id`)
    REFERENCES `films` (`film_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_film_journal_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Private screening / group booking + split-pay (Feature 3) ---------------
CREATE TABLE IF NOT EXISTS `group_bookings` (
  `group_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `creator_member_id`   bigint(20) UNSIGNED NOT NULL,
  `screening_id` bigint(20) UNSIGNED NOT NULL,
  `code`           varchar(12) NOT NULL,
  `title`          varchar(120) NULL,
  `status`         enum('offen','reserviert','bezahlt','storniert') NOT NULL DEFAULT 'offen',
  `total_amount`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`group_id`),
  UNIQUE KEY `uq_group_booking_code` (`code`),
  KEY `idx_group_booking_screening` (`screening_id`),
  CONSTRAINT `fk_group_booking_creator` FOREIGN KEY (`creator_member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_group_booking_screening` FOREIGN KEY (`screening_id`)
    REFERENCES `screenings` (`screening_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_participants` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`     bigint(20) UNSIGNED NOT NULL,
  `member_id`   bigint(20) UNSIGNED NULL,
  `name`          varchar(150) NOT NULL,
  `email`         varchar(254) NULL,
  `share_amount`        DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `status`        enum('eingeladen','beigetreten','bezahlt') NOT NULL DEFAULT 'eingeladen',
  `joined_at` datetime NULL,
  `paid_at`     datetime NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group_participant_group` (`group_id`),
  CONSTRAINT `fk_group_participant_group` FOREIGN KEY (`group_id`)
    REFERENCES `group_bookings` (`group_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_group_participant_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_seats` (
  `group_id`      bigint(20) UNSIGNED NOT NULL,
  `screening_id` bigint(20) UNSIGNED NOT NULL,
  `seat_row`          smallint(6) NOT NULL,
  `seat_column`         smallint(6) NOT NULL,
  PRIMARY KEY (`group_id`,`seat_row`,`seat_column`),
  CONSTRAINT `fk_group_seat_group` FOREIGN KEY (`group_id`)
    REFERENCES `group_bookings` (`group_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7) Curated film collections / theme weeks (Pillar D) -----------------------
CREATE TABLE IF NOT EXISTS `film_collections` (
  `collection_id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           varchar(120) NOT NULL,
  `name_en`         varchar(120) NULL,
  `description`   text NULL,
  `description_en` text NULL,
  `type`            enum('theme_week','director_spotlight','genre_series','oscar_winners','restored_4k','special_event') NOT NULL DEFAULT 'theme_week',
  `cover_url`       varchar(255) NULL,
  `start_date`     date NULL,
  `end_date`       date NULL,
  `is_active`          tinyint(1) NOT NULL DEFAULT 1,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`collection_id`),
  UNIQUE KEY `uq_film_collection_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `collection_films` (
  `collection_id` bigint(20) UNSIGNED NOT NULL,
  `film_id`       bigint(20) UNSIGNED NOT NULL,
  `sort_order`    int(11) NOT NULL DEFAULT 0,
  `note`         varchar(200) NULL,
  PRIMARY KEY (`collection_id`,`film_id`),
  KEY `idx_collection_film_film` (`film_id`),
  CONSTRAINT `fk_collection_film_kollektion` FOREIGN KEY (`collection_id`)
    REFERENCES `film_collections` (`collection_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_collection_film_film` FOREIGN KEY (`film_id`)
    REFERENCES `films` (`film_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8) Feature flags for the member area (admin-toggleable) ---------------------
INSERT IGNORE INTO `configurations` (`key_name`,`value`,`description`) VALUES
 ('gruppe_max_teilnehmer','8','Rev. 63: maximale Teilnehmer je Gruppenbuchung'),
 ('journal_aktiv','1','Rev. 63: Film-Journal & Bewertungen im Mitgliederbereich aktiv'),
 ('merkliste_aktiv','1','Rev. 63: Merkliste (Watchlist) im Mitgliederbereich aktiv'),
 ('loyalty_tier_aktiv','1','Rev. 63: Treue-Stufen (Bronze/Silber/Gold/Platin) aktiv'),
 ('loyalty_tier_rabatt_aktiv','0','Rev. 63: Stufen-Rabatt (TreueStufe.RabattProzent) im Checkout aktiv (0=aus, Default)');

-- ===========================================================================
-- Rev. 67 (WP3): accounting subpage (Buchungen / Rechnungswesen).
-- Rev. 92: legacy accounting.view seed (role ID 8) removed — covered by the
-- finance_controlling union seed. Admin (mgmt) keeps the short-circuit.
-- ===========================================================================

-- ===========================================================================
-- Rev. 71 (Slice 1): Country-specific VAT (Umsatzsteuer) — configurable country
-- + rate catalogue, and tax breakdown columns on POS transactions.
--   * configurations.ust_land        — country code (DE default; DE=19 % mandatory)
--   * tax_rates                       — country → VAT rate catalogue (DE 19.00)
--   * pos_transactions.net_amount / tax_amount / tax_percent (guarded ALTERs)
-- ===========================================================================
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ust_land',         'DE', 'Rev. 71: Ländercode der Umsatzsteuer (DE Standard, AT, CH)'),
  ('ust_satz_prozent', '19', 'Rev. 71: USt-Satz in % für das gewählte Land (Standard DE=19)');

CREATE TABLE IF NOT EXISTS `tax_rates` (
  `country`        char(2)      NOT NULL,
  `rate_percent` DECIMAL(5,2) NOT NULL,
  `label` varchar(60)  NOT NULL DEFAULT '',
  PRIMARY KEY (`country`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tax_rates` (`country`, `rate_percent`, `label`) VALUES
  ('DE', 19.00, 'Deutschland – Regelsteuersatz'),
  ('AT', 20.00, 'Österreich – Normalsteuersatz'),
  ('CH',  8.10, 'Schweiz – Normalsatz');

-- Guarded ALTERs: tax breakdown on POS transactions (pos_transactions)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_transactions'
      AND COLUMN_NAME = 'net_amount') = 0,
  'ALTER TABLE `pos_transactions` ADD COLUMN `net_amount` DECIMAL(10,2) NULL AFTER `gross_amount`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_transactions'
      AND COLUMN_NAME = 'tax_amount') = 0,
  'ALTER TABLE `pos_transactions` ADD COLUMN `tax_amount` DECIMAL(10,2) NULL AFTER `net_amount`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_transactions'
      AND COLUMN_NAME = 'tax_percent') = 0,
  'ALTER TABLE `pos_transactions` ADD COLUMN `tax_percent` DECIMAL(5,2) NULL AFTER `tax_amount`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ===========================================================================
-- Rev. 73: Employee time tracking (lightweight overlay on members/employees).
--   * time_entries — clock-in/out sessions (open session per user)
--   * time_breaks       — individual breaks within a session
--   * source                  — 'lokal' | 'ldap' (works with LDAP OFF)
--   * configurations keys      — external accounting config (feature toggle OFF)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `time_entries` (
  `time_entry_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`      bigint(20) UNSIGNED NOT NULL,
  `started_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ended_at`        datetime NULL DEFAULT NULL,
  `break_seconds`    int NOT NULL DEFAULT 0,
  `project`          varchar(100) NULL DEFAULT NULL,
  `note`            varchar(500) NULL DEFAULT NULL,
  `source`           enum('lokal','ldap') NOT NULL DEFAULT 'lokal',
  PRIMARY KEY (`time_entry_id`),
  KEY `idx_time_entry_member` (`member_id`),
  KEY `idx_time_entry_started_at` (`started_at`),
  CONSTRAINT `fk_time_entry_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `time_breaks` (
  `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `time_entry_id`  bigint(20) UNSIGNED NOT NULL,
  `started_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ended_at`         datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_time_break_time_entry` (`time_entry_id`),
  CONSTRAINT `fk_time_break_time_entry` FOREIGN KEY (`time_entry_id`)
    REFERENCES `time_entries` (`time_entry_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 73: External accounting/invoicing configuration defaults (toggle OFF).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('accounting_external_enabled', '0', 'Rev. 73: Externe Buchhaltungs-/Rechnungsanbindung an/aus (Default AUS)'),
  ('accounting_external_api_url', '',  'Rev. 73: API-Basis-URL des externen Buchhaltungssystems (verschlüsselt)'),
  ('accounting_external_api_key', '',  'Rev. 73: API-Key des externen Buchhaltungssystems (verschlüsselt)'),
  ('accounting_invoice_api_endpoint', '', 'Rev. 73: Rechnungs-API-Endpunkt (verschlüsselt, optional)'),
  ('accounting_export_csv',       '1', 'Rev. 73: CSV-Export für Buchhaltung aktiv'),
  ('accounting_export_json',      '0', 'Rev. 73: JSON-Export für Buchhaltung aktiv'),
  ('accounting_export_datev_xml', '1', 'Rev. 73: DATEV-kompatibler XML-Export aktiv'),
  ('accounting_datev_mapping',    '{}', 'Rev. 73: DATEV-Spaltenmapping (JSON)');

-- Rev. 73: Time tracking + accounting export permissions.
-- Rev. 92: legacy role-ID seeds removed — timetracking.view/manage and
-- accounting.export are covered by the consolidated union seeds (roles 1-4).

-- Rev. 73 marker replaced by the Rev. 80 status marker below.

-- ===========================================================================
-- Rev. 80: payment methods per user (members.payment_info, JSON) + staff discount config.
--   * Token/last-4 references only — never raw PAN or CVC.
--   * Guarded ALTER via information_schema (legacy databases).
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'payment_info') = 0,
  'ALTER TABLE `members` ADD COLUMN `payment_info` text NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 80: staff discount display configuration (Mein Konto → Mitarbeiterrabatte).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('mitarbeiter_rabatt_prozent', '20', 'Rev. 80: Mitarbeiterrabatt in Prozent (Anzeige Mein Konto)'),
  ('mitarbeiter_rabatt_bedingungen', 'Nur fuer aktive Mitarbeiter:innen; nicht mit anderen Rabatten kombinierbar; Ausweis an der Kasse erforderlich.', 'Rev. 80: Mitarbeiterrabatt Nutzungsbedingungen');

-- ===========================================================================
-- Rev. 71: Cinema Control Center + extended RBAC permissions.
-- Rev. 92: the legacy role-ID seeds were REMOVED — hardware.manage,
-- chaos.inject, emergency.trigger, shift.handover, concessions.use,
-- b2b.manage, auditor.readonly, tickets.scan and cinema_control are part of
-- the consolidated 16-role union seeds at the end of this file.
-- ===========================================================================

SELECT 'cinehausdb.sql OK (Rev. 71)' AS status;

-- ===========================================================================
-- Rev. 82: Authentik SSO (OIDC) — SSO admin permission (mgmt-ONLY) + config seeds.
--   * sso.manage      – mgmt-ONLY by design: NO employee role is bound to it; the
--                       global-admin short-circuit in hat_recht() is the only grant
--                       (same pattern as system.manage / api.manage / cinema_control).
--                       The route gate 'admin_sso' => 'sso.manage' denies every
--                       non-mgmt user (fail-closed).
--   * configurations   – default SSO keys (empty = auto/env; no secrets here).
-- ===========================================================================
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('authentik_aktiv', '', 'Rev. 82: Authentik SSO tri-state activation (empty=auto flag, 1=on, 0=off)'),
  ('sso_manuell_aktiv', '0', 'Rev. 82: manual SSO endpoint override active (0=env defaults)'),
  ('sso_auto_redirect', '0', 'Rev. 82: auto-redirect the login form to Authentik (0/1)');

SELECT 'cinehausdb.sql OK (Rev. 82)' AS status;

-- ===========================================================================
-- Rev. 71: Cinema Control Center support tables (idempotent, additive only)
--   * kdm_keys               – key delivery messages per film/hall (traffic lights)
--   * hall_sensors        – latest climate readings per hall (HVAC/CO₂ autopilot)
--   * shift_handovers – shift handover logbook (chronological)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `kdm_keys` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `film_id`     bigint(20) UNSIGNED NOT NULL,
  `hall_id`     bigint(20) UNSIGNED NOT NULL,
  `valid_from`  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `valid_until`  datetime NOT NULL,
  `status`      varchar(20) NOT NULL DEFAULT 'aktiv',
  PRIMARY KEY (`id`),
  KEY `idx_kdm_key_film` (`film_id`),
  KEY `idx_kdm_key_hall` (`hall_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hall_sensors` (
  `id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `hall_id`     bigint(20) UNSIGNED NOT NULL,
  `temperature`  decimal(5,2) NULL DEFAULT NULL,
  `co2`         int NULL DEFAULT NULL,
  `humidity` decimal(5,2) NULL DEFAULT NULL,
  `created_at`        datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hall_sensor_hall` (`hall_id`),
  KEY `idx_hall_sensor_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shift_handovers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`  bigint(20) UNSIGNED NOT NULL,
  `created_at`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `content`       varchar(1000) NOT NULL,
  `shifts`      varchar(40) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_shift_handover_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'cinehausdb.sql OK (Rev. 71 Cinema Control)' AS status;

-- ===========================================================================
-- Rev. 83 (S20, ADR-Rev83-04b): Shift Scheduling re-added (Rev. 57 removed the
-- former shifts schema). Minimal, guarded, additive:
--   * shifts — planned staff shifts (user, start, end, note, status)
--   * RBAC: reuses existing `employees.manage` (no new role seeds; mgmt
--     short-circuits) — route gate admin_shifts => employees.manage.
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `shifts` (
  `id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` bigint(20) UNSIGNED NOT NULL,
  `start_time`      datetime NOT NULL,
  `end_time`        datetime NOT NULL,
  `note`       varchar(255) NULL DEFAULT NULL,
  `status`      enum('geplant','bestaetigt','abgesagt') NOT NULL DEFAULT 'geplant',
  `created_at`  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_shift_member` (`member_id`),
  KEY `idx_shift_start_time` (`start_time`),
  CONSTRAINT `fk_shift_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'cinehausdb.sql OK (Rev. 83 S20 shifts)' AS status;

-- ===========================================================================
-- Rev. 83 (S23): bilingual snack names (EN secondary). Guarded ALTER —
-- additive only, safe on legacy databases. Page wiring for EN display follows
-- the bilingual sweep (DE fallback stays the default).
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'snacks'
      AND COLUMN_NAME = 'name_en') = 0,
  'ALTER TABLE `snacks` ADD COLUMN `name_en` varchar(120) NULL AFTER `name`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SELECT 'cinehausdb.sql OK (Rev. 83 S23 snack i18n)' AS status;

-- ===========================================================================
-- Rev. 84 (S2a): CineHouse gastronomy & restaurant domain (guarded, idempotent).
--   * halls 10–15 (D2): 10 standard (large), 11–14 luxury lounges, 15 member
--     club lounge (enum value `club`, guarded halls.type ALTER above).
--   * New tables (English identifiers, AGENT §9.1): menu_items, menu_plans,
--     dining_tables, table_reservations (record_mode D6 from day one).
-- ===========================================================================
INSERT IGNORE INTO `halls` (`hall_id`, `name`, `type`, `formats`) VALUES
  (10, 'Smaragd',           'gross',  '2D'),
  (11, 'Lounge Rubin',      'lounge', '2D'),
  (12, 'Lounge Saphir',     'lounge', '2D'),
  (13, 'Lounge Onyx',       'lounge', '2D'),
  (14, 'Lounge Champagner', 'lounge', '2D'),
  (15, 'Member Club',       'club',   '2D');

-- Rev. 84: seats for halls 10–15 (same import-rebuild pattern as halls 1–9).
-- Hall 10 (large): 8 × 10 = 80, classes 1–3 by row.
INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, 10,
       CASE WHEN r.seat_row <= 3 THEN 1 WHEN r.seat_row <= 6 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
       UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
       UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
       UNION ALL SELECT 9 UNION ALL SELECT 10) sp;

-- Lounges 11–14 + Member Club 15: 5 × 5 = 25 recliner seats, seat class 4.
INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id, 4, 'normal', NULL
FROM (SELECT 11 AS hall_id UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14
        UNION ALL SELECT 15) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5) sp;

-- Rev. 84: gastronomy configuration (kitchen toggle + lounge upgrade + slot grid).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('gastro_kitchen_open', '1', 'Rev. 84: Küchenstatus Restaurant (1 = geöffnet, 0 = geschlossen)'),
  ('gastro_lounge_upgrade_price', '15.00', 'Rev. 84: Aufpreis Lounge-/Club-Upgrade pro Ticket (EUR)'),
  ('gastro_slot_buffer_minutes', '30', 'Rev. 84: Rasterweite der Tisch-Zeitfenster in Minuten');

CREATE TABLE IF NOT EXISTS `menu_items` (
  `id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category`      enum('starters','mains','desserts','vegan','kids') NOT NULL,
  `name`          varchar(120) NOT NULL,
  `name_en`        varchar(160) NULL DEFAULT NULL,
  `description`   varchar(255) NULL DEFAULT NULL,
  `description_en` varchar(255) NULL DEFAULT NULL,
  `dietary`       varchar(120) NULL DEFAULT NULL,   -- JSON list (vegetarian, vegan, gluten_free, ...)
  `allergens`     varchar(255) NULL DEFAULT NULL,
  `price`         decimal(6,2) NOT NULL,
  `in_seat`        tinyint(1) NOT NULL DEFAULT 0,    -- eligible for in-seat dining (hall type lounge/club)
  `is_active`        tinyint(1) NOT NULL DEFAULT 1,
  `sort_order`     int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_menu_item_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `menu_plans` (
  `id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kind`          enum('premiere','seasonal','dinner') NOT NULL DEFAULT 'dinner',
  `title`         varchar(160) NOT NULL,
  `title_en`       varchar(160) NULL DEFAULT NULL,
  `description`   varchar(500) NULL DEFAULT NULL,
  `description_en` varchar(500) NULL DEFAULT NULL,
  `film_id`        bigint(20) UNSIGNED NULL DEFAULT NULL,
  `valid_from`     date NULL DEFAULT NULL,
  `valid_to`       date NULL DEFAULT NULL,
  `courses`       tinyint NOT NULL DEFAULT 2,
  `price`         decimal(6,2) NOT NULL,
  `is_active`        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_menu_plan_kind` (`kind`),
  KEY `idx_menu_plan_film` (`film_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dining_tables` (
  `dining_table_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `label`          varchar(60) NOT NULL,
  `area`           enum('restaurant','bar','lounge') NOT NULL DEFAULT 'restaurant',
  `seats`          tinyint NOT NULL DEFAULT 2,
  `is_active`         tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`dining_table_id`),
  KEY `idx_dining_table_area` (`area`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `table_reservations` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `dining_table_id`      bigint(20) UNSIGNED NULL DEFAULT NULL,
  `member_id`         bigint(20) UNSIGNED NULL DEFAULT NULL,
  `guest_name`           varchar(120) NOT NULL,
  `guest_email`          varchar(190) NOT NULL,
  `guest_phone`          varchar(40) NULL DEFAULT NULL,
  `party_size`           tinyint NOT NULL DEFAULT 2,
  `area`                enum('restaurant','bar','lounge') NOT NULL DEFAULT 'restaurant',
  `slot_start`           datetime NOT NULL,
  `slot_end`             datetime NOT NULL,
  `screening_id`      bigint(20) UNSIGNED NULL DEFAULT NULL,
  `kind`                enum('pre','post','walkin') NOT NULL DEFAULT 'walkin',
  `status`              enum('requested','confirmed','cancelled') NOT NULL DEFAULT 'requested',
  `note`                varchar(255) NULL DEFAULT NULL,
  `record_mode`          enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `created_at`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_table_res_area` (`area`),
  KEY `idx_table_res_slot` (`slot_start`),
  KEY `idx_table_res_screening` (`screening_id`),
  CONSTRAINT `fk_table_res_table` FOREIGN KEY (`dining_table_id`)
    REFERENCES `dining_tables` (`dining_table_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_table_res_screening` FOREIGN KEY (`screening_id`)
    REFERENCES `screenings` (`screening_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 84: gastronomy seeds (fixed ID bands 1–15 / 1–4 / 1–10, idempotent).
INSERT IGNORE INTO `menu_items`
  (`id`, `category`, `name`, `name_en`, `description`, `description_en`,
   `dietary`, `allergens`, `price`, `in_seat`, `is_active`, `sort_order`) VALUES
(1, 'starters', 'Rinder-Carpaccio', 'Beef carpaccio',
 'Hauchdünn, mit Parmesan, Kapern und Zitronenöl', 'Paper-thin, with parmesan, capers and lemon oil',
 '["gluten_free"]', 'Milch', 14.50, 1, 1, 10),
(2, 'starters', 'Burrata mit Tomate', 'Burrata with tomato',
 'Cremige Burrata, San-Marzano-Tomate, Basilikumöl', 'Creamy burrata, San Marzano tomato, basil oil',
 '["vegetarian","gluten_free"]', 'Milch', 12.90, 1, 1, 20),
(3, 'starters', 'Kürbissuppe', 'Pumpkin soup',
 'Samtig, mit gerösteten Kernen und Ingwer', 'Velvety, with roasted seeds and ginger',
 '["vegetarian"]', 'Milch', 8.50, 0, 1, 30),
(4, 'mains', 'Rinderfilet mit Trüffeljus', 'Beef fillet with truffle jus',
 'Medaillon, Kartoffelpüree, Brokkoli, Trüffeljus', 'Medallion, mashed potatoes, broccoli, truffle jus',
 '["gluten_free"]', 'Milch', 36.50, 1, 1, 40),
(5, 'mains', 'Zander auf Blattspinat', 'Pike-perch on spinach',
 'Knusprige Haut, Beurre blanc, neue Kartoffeln', 'Crispy skin, beurre blanc, new potatoes',
 NULL, 'Fisch, Milch', 28.90, 1, 1, 50),
(6, 'mains', 'Pasta Truffle & Parmesan', 'Truffle parmesan pasta',
 'Tagliatelle, schwarzer Trüffel, Parmesan', 'Tagliatelle, black truffle, parmesan',
 '["vegetarian"]', 'Gluten, Milch, Ei', 21.50, 0, 1, 60),
(7, 'mains', 'Club Burger', 'Club burger',
 'Rindfleisch, Cheddar, Röstzwiebeln, Pommes', 'Beef, cheddar, fried onions, fries',
 NULL, 'Gluten, Milch, Ei', 19.90, 1, 1, 70),
(8, 'desserts', 'Crème Brûlée', 'Crème brûlée',
 'Vanille aus Madagaskar, karamellisierte Kruste', 'Madagascar vanilla, caramelised crust',
 '["vegetarian","gluten_free"]', 'Milch, Ei', 9.50, 1, 1, 80),
(9, 'desserts', 'Schokoladen-Tarte', 'Chocolate tart',
 '72 % Kakao, Meersalz, Himbeersorbet', '72 % cocoa, sea salt, raspberry sorbet',
 '["vegetarian"]', 'Gluten, Milch, Ei, Soja', 10.50, 0, 1, 90),
(10, 'vegan', 'Buddha Bowl', 'Buddha bowl',
 'Getreide, Ofengemüse, Tahini, Avocado', 'Grains, roasted vegetables, tahini, avocado',
 '["vegan","vegetarian","gluten_free"]', 'Sesam', 16.90, 0, 1, 100),
(11, 'vegan', 'Linsen-Curry', 'Lentil curry',
 'Belugalinsen, Kokosmilch, Koriander, Reis', 'Beluga lentils, coconut milk, coriander, rice',
 '["vegan","vegetarian","gluten_free"]', NULL, 17.50, 0, 1, 110),
(12, 'vegan', 'Vegane Schoko-Mousse', 'Vegan chocolate mousse',
 'Aquafaba, dunkle Schokolade, Beeren', 'Aquafaba, dark chocolate, berries',
 '["vegan","vegetarian","gluten_free"]', 'Soja', 8.90, 0, 1, 120),
(13, 'kids', 'Mini-Burger', 'Mini burger',
 'Rind oder pflanzlich, Pommes, Apfelschnitze', 'Beef or plant-based, fries, apple slices',
 NULL, 'Gluten, Milch, Ei, Sesam', 10.50, 0, 1, 130),
(14, 'kids', 'Pasta Napoli', 'Napoli pasta',
 'Tomate, Basilikum, Parmesan', 'Tomato, basil, parmesan',
 '["vegetarian"]', 'Gluten, Milch', 8.90, 0, 1, 140),
(15, 'kids', 'Popcorn-Dessert', 'Popcorn dessert',
 'Karamellisiertes Popcorn, Vanilleeis', 'Caramelised popcorn, vanilla ice cream',
 '["vegetarian","gluten_free"]', 'Milch', 6.50, 1, 1, 150);

-- Rev. 84: menu plan seeds (ID band 1–4): cinema-dinner combos + premiere/seasonal.
INSERT IGNORE INTO `menu_plans`
  (`id`, `kind`, `title`, `title_en`, `description`, `description_en`,
   `film_id`, `valid_from`, `valid_to`, `courses`, `price`, `is_active`) VALUES
(1, 'dinner', 'Cinema-Dinner Classic (2 Gänge)', 'Cinema-Dinner Classic (2 courses)',
 'Vorspeise + Hauptgang, serviert vor der Vorstellung — kombinierbar mit jedem Kinoticket.',
 'Starter + main served before the show — bundle with any cinema ticket.',
 NULL, NULL, NULL, 2, 34.50, 1),
(2, 'dinner', 'Cinema-Dinner Excellence (3 Gänge)', 'Cinema-Dinner Excellence (3 courses)',
 'Vorspeise, Hauptgang, Dessert — mit Upgrade auf die Luxury Lounges 11–14 oder den Member Club (Hall 15).',
 'Starter, main, dessert — with upgrade to Luxury Lounges 11–14 or the Member Club (Hall 15).',
 NULL, NULL, NULL, 3, 44.50, 1),
(3, 'premiere', 'Premiere Menü „Goldene Nacht“', 'Premiere menu "Golden Night"',
 'Limitiertes Gang-Menü zu großen Premieren — nur an Premieren-Abenden verfügbar.',
 'Limited multi-course menu for major premieres — premiere nights only.',
 NULL, NULL, NULL, 4, 69.00, 1),
(4, 'seasonal', 'Saisonküche Winter', 'Seasonal kitchen winter',
 'Wechselndes Saisonmenü zu Festtagen und Jahreszeiten.',
 'Rotating seasonal menu for holidays and seasons.',
 NULL, NULL, NULL, 3, 39.50, 1);

-- Rev. 84: dining table seeds (ID band 1–10).
INSERT IGNORE INTO `dining_tables` (`dining_table_id`, `label`, `area`, `seats`, `is_active`) VALUES
(1, 'R1', 'restaurant', 2, 1), (2, 'R2', 'restaurant', 2, 1), (3, 'R3', 'restaurant', 4, 1),
(4, 'R4', 'restaurant', 4, 1), (5, 'R5', 'restaurant', 6, 1),
(6, 'L1 (Velvet Booth)', 'lounge', 4, 1), (7, 'L2 (Velvet Booth)', 'lounge', 4, 1),
(8, 'B1 (Bar Side)', 'bar', 2, 1), (9, 'B2 (Bar Side)', 'bar', 2, 1),
(10, 'L3 (Window)', 'lounge', 6, 1);

SELECT 'cinehausdb.sql OK (Rev. 84 S2a gastronomy)' AS status;

-- Rev. 84 (S2c): gastronomy permission bindings.
-- Rev. 92: legacy role-ID seed removed — restaurant.manage is part of the
-- consolidated union seeds (e.g. roles 1, 4, 9, 11, 12, 16).

SELECT 'cinehausdb.sql OK (Rev. 84 S2c gastronomy rbac)' AS status;

-- ===========================================================================
-- Rev. 84 (S3a): CineHouse luxury bar & lounge domain (guarded, idempotent).
--   * bar_drinks     – signature cocktails, champagne, wine, spirits, mocktails,
--                    bar snacks (tasting notes, glass icon, film pairing, DE/EN)
--   * bar_preorders  – queue-free pre-orders (screening link + pickup slot)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `bar_drinks` (
  `id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category`       enum('signature','champagne','wine','spirit','mocktail','snack') NOT NULL,
  `name`           varchar(120) NOT NULL,
  `name_en`         varchar(160) NULL DEFAULT NULL,
  `tasting_notes`   varchar(255) NULL DEFAULT NULL,
  `tasting_notes_en` varchar(255) NULL DEFAULT NULL,
  `glass_icon`      varchar(40) NULL DEFAULT NULL,   -- icon key (drink, cocktail, gem, ...)
  `film_pairing`    varchar(160) NULL DEFAULT NULL,
  `abv`            decimal(4,1) NULL DEFAULT NULL,  -- alcohol by volume (NULL = alcohol-free)
  `price`          decimal(6,2) NOT NULL,
  `is_active`         tinyint(1) NOT NULL DEFAULT 1,
  `sort_order`      int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_bar_drink_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bar_preorders` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`    bigint(20) UNSIGNED NULL DEFAULT NULL,
  `guest_name`      varchar(120) NOT NULL,
  `guest_email`     varchar(190) NOT NULL,
  `screening_id` bigint(20) UNSIGNED NULL DEFAULT NULL,
  `pickup_slot`     enum('preshow','intermission') NOT NULL DEFAULT 'preshow',
  `items_json`      text NOT NULL,                   -- [{"id":1,"qty":2}]
  `total`          decimal(8,2) NOT NULL DEFAULT 0.00,
  `status`         enum('requested','prepared','delivered','cancelled') NOT NULL DEFAULT 'requested',
  `record_mode`     enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `created_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bar_preorder_status` (`status`),
  KEY `idx_bar_preorder_screening` (`screening_id`),
  CONSTRAINT `fk_bar_preorder_screening` FOREIGN KEY (`screening_id`)
    REFERENCES `screenings` (`screening_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 84: bar configuration (occupancy thresholds + manual override).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('bar_occupancy_lively', '6', 'Rev. 84: Auslastungsschwelle „Lebendig" (aktive Tisch-/Vorbestellungen)'),
  ('bar_occupancy_peak', '12', 'Rev. 84: Auslastungsschwelle „Peak" (aktive Tisch-/Vorbestellungen)'),
  ('bar_occupancy_override', '', 'Rev. 84: manueller Auslastungs-Override (quiet|lively|peak oder leer)');
-- BAR-SEED-ANCHOR

-- Rev. 84: bar drink seeds (fixed ID band 1–12, idempotent).
INSERT IGNORE INTO `bar_drinks`
  (`id`, `category`, `name`, `name_en`, `tasting_notes`, `tasting_notes_en`,
   `glass_icon`, `film_pairing`, `abv`, `price`, `is_active`, `sort_order`) VALUES
(1, 'signature', 'Crimson Carpet Spritz', 'Crimson Carpet Spritz',
 'Bitter, spritzig, Hibiskus und Grapefruit', 'Bitter, sparkling, hibiscus and grapefruit',
 'cocktail', 'Rote-Teppich-Premieren', 9.0, 13.50, 1, 10),
(2, 'signature', 'Midnight Screening', 'Midnight Screening',
 'Rauchig, dunkle Schokolade, Bourbon, Orange', 'Smoky, dark chocolate, bourbon, orange',
 'cocktail', 'Spätvorstellungen & Thriller', 22.0, 14.90, 1, 20),
(3, 'signature', 'Gold Rush Fizz', 'Gold Rush Fizz',
 'Honig, Zitrone, Ingwer, Prosecco', 'Honey, lemon, ginger, prosecco',
 'sparkle', 'Gala-Abende & Previews', 10.0, 12.90, 1, 30),
(4, 'champagne', 'CineHouse Cuvée Brut', 'CineHouse Cuvée Brut',
 'Feinperlig, Brioche, Zitrusfrüchte', 'Fine bubbles, brioche, citrus',
 'gem', NULL, 12.0, 59.00, 1, 40),
(5, 'wine', 'Riesling Kabinett (0,2 l)', 'Riesling Kabinett (0.2 l)',
 'Fruchtig, mineralisch, Apfel', 'Fruity, mineral, apple',
 'drink', NULL, 10.0, 8.50, 1, 50),
(6, 'wine', 'Spätburgunder Reserva (0,2 l)', 'Pinot Noir Reserva (0.2 l)',
 'Samtig, Kirsche, dezente Eiche', 'Velvety, cherry, subtle oak',
 'drink', NULL, 13.0, 9.90, 1, 60),
(7, 'spirit', 'Single Malt 12 Jahre', 'Single Malt 12 years',
 'Malzig, Vanille, Trockenfrüchte', 'Malty, vanilla, dried fruit',
 'gem', NULL, 40.0, 12.50, 1, 70),
(8, 'spirit', 'Aged Rum Reserva', 'Aged Rum Reserva',
 'Karamell, Banane, Gewürze', 'Caramel, banana, spices',
 'gem', NULL, 38.0, 11.50, 1, 80),
(9, 'mocktail', 'Zero-Proof Noir', 'Zero-Proof Noir',
 'Schwarze Johannisbeere, Tonic, Limette', 'Blackcurrant, tonic, lime',
 'cocktail', NULL, NULL, 9.50, 1, 90),
(10, 'mocktail', 'Sunset Amber', 'Sunset Amber',
 'Blutorange, Ingwer, Soda', 'Blood orange, ginger, soda',
 'sparkle', NULL, NULL, 8.90, 1, 100),
(11, 'snack', 'Artisanal Bar Nuts', 'Artisanal Bar Nuts',
 'Geröstet, honig-glasiert, Meersalz', 'Roasted, honey-glazed, sea salt',
 'popcorn', NULL, NULL, 6.50, 1, 110),
(12, 'snack', 'Truffle Popcorn', 'Truffle Popcorn',
 'Trüffelöl, Parmesan, Schnittlauch', 'Truffle oil, parmesan, chives',
 'popcorn', NULL, NULL, 7.50, 1, 120);

-- Rev. 84 (S3c): bar permission bindings.
-- Rev. 92: legacy role-ID seed removed — bar.manage / bar.preorders are part
-- of the consolidated union seeds (bar.manage: 1, 4, 10, 15; preorders: 4, 9).

SELECT 'cinehausdb.sql OK (Rev. 84 S3a bar)' AS status;

-- ===========================================================================
-- Rev. 84 (S4a): workforce & payroll foundation (guarded, idempotent).
--   * holidays      – public holiday calendar (date + name + optional region)
--   * tip_pools      – daily tip pool per zone (distribution by net hours)
--   * ALTERs       – time_entries.cost_center (kino/gastronomie/bar)
--                    + shifts.zone (hall/lounge/club/restaurant/bar planning)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `holidays` (
  `holiday_date` date NOT NULL,
  `name`        varchar(80) NOT NULL,
  `region`      varchar(40) NULL DEFAULT NULL,
  PRIMARY KEY (`holiday_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tip_pools` (
  `id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_date`   date NOT NULL,
  `zone`          varchar(40) NOT NULL DEFAULT 'bar',
  `amount`        decimal(8,2) NOT NULL,
  `distributed_at` datetime NULL DEFAULT NULL,
  `record_mode`    enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  PRIMARY KEY (`id`),
  KEY `idx_tip_pool_date` (`service_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTER: cost center on time entries (legacy databases).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'time_entries'
      AND COLUMN_NAME = 'cost_center') = 0,
  'ALTER TABLE `time_entries` ADD COLUMN `cost_center`
     enum(''kino'',''gastronomie'',''bar'') NULL DEFAULT NULL AFTER `project`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Guarded ALTER: shift zone (legacy databases; Rev. 83 shifts table).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'shifts'
      AND COLUMN_NAME = 'zone') = 0,
  'ALTER TABLE `shifts` ADD COLUMN `zone` varchar(40) NULL DEFAULT NULL AFTER `end_time`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 84: payroll surcharge percentages (config, applied by payroll_rules.php).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('payroll_surcharge_night', '25', 'Rev. 84: Nachtzuschlag 23–06 Uhr in Prozent'),
  ('payroll_surcharge_weekend', '25', 'Rev. 84: Wochenendzuschlag (Sa/So) in Prozent'),
  ('payroll_surcharge_holiday', '100', 'Rev. 84: Feiertagszuschlag in Prozent');

SELECT 'cinehausdb.sql OK (Rev. 84 S4a payroll)' AS status;

-- ===========================================================================
-- Rev. 84 (S5a): account mode isolation + ops zones (guarded, idempotent).
--   * members.account_mode enum(prod|dev|sim) — D6 environment isolation
--   * record_mode (D6) on the existing ledger tables
--   * ops_zones — floor/zone registry for the operations board
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND COLUMN_NAME = 'account_mode') = 0,
  'ALTER TABLE `members` ADD COLUMN `account_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod'' AFTER `role`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'payments'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `payments` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'invoices'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `invoices` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_transactions'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `pos_transactions` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'time_entries'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `time_entries` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'shifts'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `shifts` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `ops_zones` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`       varchar(40) NOT NULL,
  `label`      varchar(120) NOT NULL,
  `label_en`    varchar(120) NULL DEFAULT NULL,
  `kind`       enum('foyer','halls','lounges','club','kitchen','bar') NOT NULL,
  `sort_order`  int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ops_zone_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ops_zones` (`id`, `code`, `label`, `label_en`, `kind`, `sort_order`) VALUES
  (1, 'foyer',   'Foyer & Kasse',        'Foyer & box office',   'foyer',   10),
  (2, 'halls',   'Hauptsäle 1–10',       'Main halls 1–10',      'halls',   20),
  (3, 'lounges', 'Luxury Lounges 11–14', 'Luxury lounges 11–14', 'lounges', 30),
  (4, 'club',    'Member Club 15',       'Member club 15',       'club',    40),
  (5, 'kitchen', 'Küche',                'Kitchen',              'kitchen', 50),
  (6, 'bar',     'Bar',                  'Bar',                  'bar',     60);

-- Rev. 84 (S5d): operations board permission bindings.
-- Rev. 92: legacy role-ID seed removed — floors.view / floors.manage are part
-- of the consolidated union seeds (view: 1, 2, 4, 15; manage: 1, 15, 16).

SELECT 'cinehausdb.sql OK (Rev. 84 S5a modes+zones)' AS status;

-- ===========================================================================
-- Rev. 84 (S6): management AI visibility scopes + Talk permission (guarded).
--   * wiki_articles.visibility enum(public|staff|mgmt|accounting) — the RAG
--     retrieval filters chunks by the caller's RBAC rights (S6c).
--   * talk.use → consolidated union seeds (roles 1, 2, 4); Rev. 92.
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
      AND COLUMN_NAME = 'visibility') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `visibility`
     enum(''public'',''staff'',''mgmt'',''accounting'') NOT NULL DEFAULT ''public''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 92: legacy role-ID seed removed — talk.use is part of the
-- consolidated union seeds (roles 1, 2, 4).

-- Rev. 84 (S6b): curated Talk handover channels (JSON: [{label, token}]).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('talk_handover_rooms', '[]', 'Rev. 84: kuratierte Talk-Übergabe-Kanäle (JSON-Liste [{label, token}])');

SELECT 'cinehausdb.sql OK (Rev. 84 S6 visibility+talk)' AS status;

-- ===========================================================================
-- Rev. 85 (S3): two-tier IAM + multi-instance hub + bilingual content modules.
-- Single guarded schema (root import, idempotent). English canonical identifiers.
-- ===========================================================================

CREATE TABLE IF NOT EXISTS `departments` (
  `department_id` tinyint UNSIGNED NOT NULL,
  `key_name`    varchar(60)  NOT NULL,
  `label_de`       varchar(80)  NOT NULL,
  `label_en`       varchar(80)  NOT NULL,
  `description_de` varchar(255) DEFAULT NULL,
  `description_en` varchar(255) DEFAULT NULL,
  `sort_order`    tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`department_id`), UNIQUE KEY `uk_department_key_name` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `department_permissions` (
  `department_id` tinyint UNSIGNED NOT NULL,
  `permission`         varchar(60) NOT NULL,
  PRIMARY KEY (`department_id`, `permission`),
  CONSTRAINT `fk_dr_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_instances` (
  `instance_id`  int UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_type`  enum('nextcloud','dolibarr','invoiceninja','mail','teamchat','ldap','imdb') NOT NULL,
  `instance_key`  varchar(60) NOT NULL,
  `label_de`      varchar(80) NOT NULL,
  `label_en`      varchar(80) NOT NULL,
  `deployment`   enum('local','cloud') NOT NULL DEFAULT 'local',
  `is_active`     tinyint(1) NOT NULL DEFAULT 1,
  `is_default`    tinyint(1) NOT NULL DEFAULT 0,
  `config_json`   text DEFAULT NULL,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`instance_id`), UNIQUE KEY `uk_instance_key` (`instance_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_endpoints` (
  `id`  int UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id`  int UNSIGNED NOT NULL,
  `endpoint_key`  varchar(60) NOT NULL,
  `base_url`      varchar(255) NOT NULL DEFAULT '',
  `auth_method`   enum('none','api_key','bearer','basic','oauth2') NOT NULL DEFAULT 'none',
  `secret_env_var` varchar(80) DEFAULT NULL,
  `timeout_ms`    int NOT NULL DEFAULT 3000,
  `is_active`     tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`), UNIQUE KEY `uk_endpoint` (`instance_id`, `endpoint_key`),
  CONSTRAINT `fk_ep_instance` FOREIGN KEY (`instance_id`) REFERENCES `service_instances` (`instance_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_sync_logs` (
  `id`      bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id` int UNSIGNED NOT NULL,
  `direction`   enum('pull','push') NOT NULL DEFAULT 'push',
  `status`      enum('ok','error','skipped') NOT NULL DEFAULT 'ok',
  `detail`      text DEFAULT NULL,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_sync_log_instance` (`instance_id`),
  CONSTRAINT `fk_sl_instance` FOREIGN KEY (`instance_id`) REFERENCES `service_instances` (`instance_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `imdb_records` (
  `imdb_record_id`      int UNSIGNED NOT NULL AUTO_INCREMENT,
  `imdb_id`       varchar(20) NOT NULL,
  `title_de`      varchar(160) NOT NULL,
  `title_en`      varchar(160) DEFAULT NULL,
  `original_title` varchar(160) DEFAULT NULL,
  `year`         smallint DEFAULT NULL,
  `rated`        varchar(10) DEFAULT NULL,
  `runtime_min`   smallint DEFAULT NULL,
  `genre_de`      json DEFAULT NULL,
  `genre_en`      json DEFAULT NULL,
  `director`     varchar(120) DEFAULT NULL,
  `cast_json`     json DEFAULT NULL,
  `plot_de`       text DEFAULT NULL,
  `plot_en`       text DEFAULT NULL,
  `poster_url`    varchar(255) DEFAULT NULL,
  `rating`       decimal(3,1) DEFAULT NULL,
  `metascore`    tinyint DEFAULT NULL,
  `film_id`      bigint(20) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`imdb_record_id`), UNIQUE KEY `uk_imdb_id` (`imdb_id`),
  KEY `idx_imdb_film` (`film_id`),
  CONSTRAINT `fk_imdb_film` FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `showtime_editions` (
  `edition_id`       int UNSIGNED NOT NULL AUTO_INCREMENT,
  `edition_key`       varchar(20) NOT NULL,
  `label_de`          varchar(60) NOT NULL,
  `label_en`          varchar(60) NOT NULL,
  `description_de`    varchar(255) DEFAULT NULL,
  `description_en`    varchar(255) DEFAULT NULL,
  `requires_hall_tech` varchar(40) DEFAULT NULL,
  `sort_order`       tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`edition_id`), UNIQUE KEY `uk_edition_key` (`edition_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fanshop_items` (
  `item_id`   int UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku`       varchar(40) NOT NULL,
  `category`  enum('apparel','collectibles','posters','drinkware','toys','giftcards','accessories') NOT NULL DEFAULT 'accessories',
  `name_de`    varchar(160) NOT NULL,
  `name_en`    varchar(160) DEFAULT NULL,
  `description_de` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `price`     decimal(8,2) NOT NULL DEFAULT 0.00,
  `stock`     int NOT NULL DEFAULT 0,
  `image_url`  varchar(255) DEFAULT NULL,
  `dietary_json` json DEFAULT NULL,
  `is_active`  tinyint(1) NOT NULL DEFAULT 1,
  `dolibarr_product_id` varchar(40) DEFAULT NULL,
  PRIMARY KEY (`item_id`), UNIQUE KEY `uk_fanshop_sku` (`sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fanshop_orders` (
  `order_id`    bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` varchar(30) NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status`      enum('open','paid','cancelled','fulfilled') NOT NULL DEFAULT 'open',
  `total`       decimal(10,2) NOT NULL DEFAULT 0.00,
  `record_mode`  enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`), UNIQUE KEY `uk_fanshop_order` (`order_number`),
  CONSTRAINT `fk_fso_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fanshop_order_items` (
  `id`      bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`    bigint UNSIGNED NOT NULL,
  `item_id`     int UNSIGNED NOT NULL,
  `qty`         int NOT NULL DEFAULT 1,
  `unit_price`   decimal(8,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_fsoi_order` FOREIGN KEY (`order_id`) REFERENCES `fanshop_orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fsoi_item` FOREIGN KEY (`item_id`) REFERENCES `fanshop_items` (`item_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_templates` (
  `id`     int UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_key`     varchar(60) NOT NULL,
  `kind`            enum('booking','invoice','voucher','receipt','email') NOT NULL DEFAULT 'booking',
  `locale`          enum('de','en') NOT NULL DEFAULT 'de',
  `name`            varchar(120) NOT NULL,
  `subject`         varchar(200) DEFAULT NULL,
  `body_html`        mediumtext DEFAULT NULL,
  `brand_color`      varchar(7) NOT NULL DEFAULT '#FF2A5F',
  `logo_svg_path`     varchar(255) DEFAULT NULL,
  `placeholders_json` json DEFAULT NULL,
  `is_active`        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`), UNIQUE KEY `uk_template_locale` (`template_key`, `locale`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `organizations` (
  `organization_id`      int UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_number`       varchar(20) NOT NULL,
  `name`                 varchar(160) NOT NULL,
  `kind`                 enum('b2b','school','private') NOT NULL DEFAULT 'b2b',
  `contact_email`         varchar(254) DEFAULT NULL,
  `phone`                varchar(40) DEFAULT NULL,
  `address_json`          json DEFAULT NULL,
  `vat_id`                varchar(40) DEFAULT NULL,
  `dolibarr_thirdparty_id` varchar(40) DEFAULT NULL,
  `is_active`             tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`organization_id`), UNIQUE KEY `uk_organization_customer_number` (`customer_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 85 (S3b): guarded ALTERs (bilingual + tech columns). One sentinel per table.
SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='roles' AND COLUMN_NAME='department_id')=0, 'ALTER TABLE `roles` ADD COLUMN `department_id` tinyint UNSIGNED NULL, ADD COLUMN `label_de` varchar(80) NULL, ADD COLUMN `label_en` varchar(80) NULL, ADD COLUMN `description_de` varchar(255) NULL, ADD COLUMN `description_en` varchar(255) NULL, ADD CONSTRAINT `fk_pr_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE SET NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='members' AND COLUMN_NAME='organization_id')=0, 'ALTER TABLE `members` ADD COLUMN `organization_id` int UNSIGNED NULL, ADD COLUMN `preferred_locale` enum(''de'',''en'') NULL DEFAULT ''de'', ADD CONSTRAINT `fk_member_organization` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`organization_id`) ON DELETE SET NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='halls' AND COLUMN_NAME='tech_features')=0, 'ALTER TABLE `halls` ADD COLUMN `description_de` varchar(255) NULL, ADD COLUMN `description_en` varchar(255) NULL, ADD COLUMN `tech_features` SET(''2d'',''3d'',''imax'',''dolby_atmos'',''dolby_vision'',''4dx'',''dbox'',''hearing_loop'',''audio_description'',''closed_caption'') NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='screenings' AND COLUMN_NAME='edition_id')=0, 'ALTER TABLE `screenings` ADD COLUMN `edition_id` int UNSIGNED NULL, ADD KEY `idx_screening_edition` (`edition_id`), ADD CONSTRAINT `fk_auf_edition` FOREIGN KEY (`edition_id`) REFERENCES `showtime_editions` (`edition_id`) ON DELETE SET NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='films' AND COLUMN_NAME='imdb_id')=0, 'ALTER TABLE `films` ADD COLUMN `imdb_id` varchar(20) NULL, ADD COLUMN `original_title` varchar(160) NULL, ADD COLUMN `rated` varchar(10) NULL, ADD COLUMN `genre_en` json NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='specials' AND COLUMN_NAME='name_en')=0, 'ALTER TABLE `specials` ADD COLUMN `name_en` varchar(100) NULL, ADD COLUMN `description_en` text NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='seat_classes' AND COLUMN_NAME='name_en')=0, 'ALTER TABLE `seat_classes` ADD COLUMN `name_en` varchar(30) NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='snacks' AND COLUMN_NAME='dietary_json')=0, 'ALTER TABLE `snacks` ADD COLUMN `description_de` varchar(255) NULL, ADD COLUMN `description_en` varchar(255) NULL, ADD COLUMN `dietary_json` json NULL, ADD COLUMN `allergen_json` json NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='menu_items' AND COLUMN_NAME='dietary_json')=0, 'ALTER TABLE `menu_items` ADD COLUMN `dietary_json` json NULL, ADD COLUMN `allergen_json` json NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='bar_drinks' AND COLUMN_NAME='dietary_json')=0, 'ALTER TABLE `bar_drinks` ADD COLUMN `dietary_json` json NULL, ADD COLUMN `allergen_json` json NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='vouchers' AND COLUMN_NAME='template_key')=0, 'ALTER TABLE `vouchers` ADD COLUMN `template_key` varchar(60) NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='invoices' AND COLUMN_NAME='template_key')=0, 'ALTER TABLE `invoices` ADD COLUMN `template_key` varchar(60) NULL, ADD COLUMN `locale` enum(''de'',''en'') NOT NULL DEFAULT ''de''', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='reservations' AND COLUMN_NAME='template_key')=0, 'ALTER TABLE `reservations` ADD COLUMN `template_key` varchar(60) NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 85 (S3c) / Rev. 92: seed the 6 departments (bilingual labels).
INSERT INTO `departments` (`department_id`,`key_name`,`label_de`,`label_en`,`description_de`,`description_en`,`sort_order`) VALUES
(1,'dept_executive_admin_backoffice','Führung & Verwaltung','Executive & Back Office','Leitung, Verwaltung, Finanzen, IT','Management, administration, finance, IT',1),
(2,'dept_marketing_events_b2b','Marketing, Events & B2B','Marketing, Events & B2B','Marketing, Events, B2B & Schule','Marketing, events, B2B & school',2),
(3,'dept_front_of_house_service','Einlass & Gästeservice','Front of House & Guest Service','Kasse, Einlass, Gästeservice','Box office, ushers, guest service',3),
(4,'dept_gastronomy_hospitality','Gastronomie & Hospitality','Gastronomy & Hospitality','Restaurant, Bar, Küche, Theken','Restaurant, bar, kitchen, counters',4),
(5,'dept_entertainment_leisure','Entertainment & Freizeit','Entertainment & Leisure','Kinder, Arcade/VR, Foto-Souvenirs','Kids, arcade/VR, photo souvenirs',5),
(6,'dept_tech_facility_safety','Technik, Facility & Sicherheit','Tech, Facility & Safety','Projektion, Gebäude, Sicherheit','Projection, facility, safety',6)
ON DUPLICATE KEY UPDATE `key_name`=VALUES(`key_name`),`label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`),`description_de`=VALUES(`description_de`),`description_en`=VALUES(`description_en`),`sort_order`=VALUES(`sort_order`);

INSERT INTO `department_permissions` (`department_id`,`permission`) VALUES
(1,'management.view'),(1,'employees.view'),(2,'news.manage'),(2,'bookings.view'),(3,'bookings.view'),(3,'tickets.scan'),
(4,'restaurant.manage'),(4,'snacks.manage'),(5,'specials.manage'),(5,'fanshop.use'),(6,'hardware.manage'),(6,'floors.view')
ON DUPLICATE KEY UPDATE `permission`=VALUES(`permission`);

-- Rev. 92: 60 granular roles consolidated into 16 operational roles (6 departments).
-- Removes retired role rows (17-60) + the legacy permission mappings before the
-- consolidated seed below (idempotent; single role-seed source).
DELETE FROM `role_permissions` WHERE `role_id` BETWEEN 1 AND 60;
DELETE FROM `roles` WHERE `role_id` BETWEEN 19 AND 60;
-- Purge the 8 legacy Rev. 39 role names (key collision guard: concessions_bar).
DELETE FROM `roles` WHERE `key_name` IN ('theater_management','program_planning','box_office',
  'admission','concessions_bar','projectionists','marketing_events','accounting');
-- Key-collision guard: Rev. 85 stored 'cinema_management' at role_id 2; the
-- consolidation moves it to role_id 1 — remove the old row before the upsert.
DELETE FROM `roles` WHERE `key_name` = 'cinema_management' AND `role_id` <> 1;

INSERT INTO `roles` (`role_id`,`key_name`,`label`,`sort_order`,`department_id`,`label_de`,`label_en`) VALUES
(1,'cinema_management','Cinema Management',1,1,'Kinoleitung','Cinema Management'),
(2,'program_booking','Program & Booking',2,1,'Programm & Buchung','Program & Booking'),
(3,'finance_controlling','Finance & Controlling',3,1,'Finanzen & Controlling','Finance & Controlling'),
(4,'admin_it_compliance','Administration, IT & Compliance',4,1,'Verwaltung, IT & Compliance','Administration, IT & Compliance'),
(5,'marketing_crm_pr','Marketing, CRM & PR',5,2,'Marketing, CRM & PR','Marketing, CRM & PR'),
(6,'events_b2b_vip','Events, B2B & VIP',6,2,'Events, B2B & VIP','Events, B2B & VIP'),
(7,'customer_support','Customer Support',7,2,'Kundenservice','Customer Support'),
(8,'boxoffice_sales','Box Office & Sales',8,3,'Kasse & Verkauf','Box Office & Sales'),
(9,'usher_guest_service','Usher & Guest Service',9,3,'Einlass & Gästeservice','Usher & Guest Service'),
(10,'concessions_bar','Concessions & Bar',10,4,'Theke & Bar','Concessions & Bar'),
(11,'restaurant_catering','Restaurant & Catering',11,4,'Restaurant & Catering','Restaurant & Catering'),
(12,'kitchen_stewarding','Kitchen & Stewarding',12,4,'Küche & Stewarding','Kitchen & Stewarding'),
(13,'entertainment_host','Entertainment Host',13,5,'Entertainment & Animation','Entertainment Host'),
(14,'projection_media_tech','Projection & Media Tech',14,6,'Vorführung & Medientechnik','Projection & Media Tech'),
(15,'facility_logistics','Facility & Logistics',15,6,'Facility & Logistik','Facility & Logistics'),
(16,'safety_security_haccp','Safety, Security & HACCP',16,6,'Sicherheit, HSE & HACCP','Safety, Security & HACCP'),
(17,'grounds_landscaping','Grounds & Landscaping',17,6,'Gärtner & Geländepflege','Grounds & Landscaping'),
(18,'warehouse_logistics','Warehouse & Logistics',18,6,'Lager & Logistik','Warehouse & Logistics')
ON DUPLICATE KEY UPDATE `key_name`=VALUES(`key_name`),`label`=VALUES(`label`),`sort_order`=VALUES(`sort_order`),`department_id`=VALUES(`department_id`),`label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`);

-- Rev. 92 (consolidated union): every one of the 16 operational roles carries the
-- full permission UNION of the sub-roles it replaces (old 60-role catalogue),
-- incl. the blanket links.use grant that applied to every staff role.
-- Role 1 cinema_management replaces super_admin + cinema_management + duty_shift_supervisor.
INSERT INTO `role_permissions` (`role_id`,`permission`) VALUES
-- 1 cinema_management (super_admin + cinema_management + duty_shift_supervisor)
(1,'ai.use'),(1,'bar.manage'),(1,'bookings.cancel'),(1,'bookings.create'),(1,'bookings.view'),
(1,'concessions.use'),(1,'dashboard.view'),(1,'emergency.trigger'),(1,'employees.view'),(1,'films.manage'),
(1,'floors.manage'),(1,'floors.view'),(1,'halls.view'),(1,'hardware.manage'),(1,'links.use'),
(1,'management.view'),(1,'planner.gantt'),(1,'pos.manage'),(1,'pos.use'),(1,'restaurant.manage'),
(1,'screenings.manage'),(1,'screenings.view'),(1,'shift.handover'),(1,'stats.view'),(1,'talk.use'),
(1,'timetracking.manage'),(1,'timetracking.view'),(1,'vouchers.redeem'),
-- 2 program_booking (scheduling_planning + film_distributor_liaison)
(2,'ai.use'),(2,'b2b.manage'),(2,'chaos.inject'),(2,'emergency.trigger'),(2,'events.manage'),
(2,'films.manage'),(2,'floors.view'),(2,'guestbook.moderate'),(2,'halls.status'),(2,'hardware.manage'),
(2,'links.use'),(2,'news.manage'),(2,'planner.gantt'),(2,'rss.manage'),(2,'screenings.manage'),
(2,'screenings.view'),(2,'sops.view'),(2,'specials.manage'),(2,'stats.view'),(2,'talk.use'),
(2,'timetracking.view'),
-- 3 finance_controlling (accounting/finance + cash/vault + audit + procurement + inventory)
(3,'accounting.export'),(3,'accounting.manage'),(3,'accounting.view'),(3,'auditor.readonly'),
(3,'erp.manage'),(3,'exports.csv'),(3,'invoices.view'),(3,'links.use'),(3,'members.view'),
(3,'payments.view'),(3,'pos.manage'),(3,'receipts.preview'),(3,'services.manage'),(3,'snacks.manage'),
(3,'stats.view'),(3,'timetracking.manage'),(3,'timetracking.view'),
-- 4 admin_it_compliance (administration + training + privacy + IT support)
(4,'api.manage'),(4,'auditor.readonly'),(4,'bar.manage'),(4,'bar.preorders'),(4,'bookings.checkin'),
(4,'bookings.view'),(4,'concessions.use'),(4,'employees.manage'),(4,'employees.view'),(4,'floors.view'),
(4,'iam.manage'),(4,'knowledge.manage'),(4,'links.use'),(4,'lounge.packages'),(4,'restaurant.manage'),
(4,'services.manage'),(4,'snacks.manage'),(4,'system.manage'),(4,'talk.use'),(4,'tickets.scan'),
(4,'timetracking.view'),
-- 5 marketing_crm_pr (campaigns + digital + loyalty/crm + pr/press + content/social)
(5,'bookings.view'),(5,'gallery.manage'),(5,'links.use'),(5,'loyalty.manage'),(5,'news.manage'),
(5,'specials.manage'),(5,'stats.view'),
-- 6 events_b2b_vip (live events + b2b + school + artist/vip + accreditation)
(6,'b2b.manage'),(6,'bookings.checkin'),(6,'bookings.view'),(6,'links.use'),(6,'organization.manage'),
(6,'screenings.manage'),(6,'specials.manage'),(6,'tickets.scan'),
-- 7 customer_support (customer_care_support)
(7,'bookings.view'),(7,'guestbook.moderate'),(7,'links.use'),
-- 8 boxoffice_sales (ticketing_boxoffice + voucher_gift_desk + merch_fan_shop)
(8,'bookings.view'),(8,'fanshop.manage'),(8,'fanshop.use'),(8,'links.use'),(8,'pos.use'),
(8,'vouchers.redeem'),
-- 9 usher_guest_service (ushers + accessibility + vip in-seat + cloakroom + youth protection)
(9,'auditor.readonly'),(9,'bar.preorders'),(9,'bookings.checkin'),(9,'bookings.view'),(9,'links.use'),
(9,'restaurant.manage'),(9,'tickets.scan'),
-- 10 concessions_bar (popcorn production + concessions counter + bar lounge + cafe/dessert)
(10,'bar.manage'),(10,'concessions.use'),(10,'links.use'),(10,'pos.use'),(10,'snacks.manage'),
-- 11 restaurant_catering (restaurant dining service + event banquet catering)
(11,'b2b.manage'),(11,'links.use'),(11,'pos.use'),(11,'restaurant.manage'),
-- 12 kitchen_stewarding (kitchen hot food + backshop/bakery + stewarding/dishwashing)
(12,'links.use'),(12,'restaurant.manage'),(12,'snacks.manage'),
-- 13 entertainment_host (kids birthday animation + arcade/vr/esports + photo/souvenir)
(13,'bookings.view'),(13,'fanshop.use'),(13,'gallery.manage'),(13,'links.use'),(13,'pos.use'),
(13,'specials.manage'),
-- 14 projection_media_tech (projection + premium formats + archive/courier + stage tech + signage)
(14,'cinema_control'),(14,'films.manage'),(14,'gallery.manage'),(14,'halltech.manage'),
(14,'hardware.manage'),(14,'links.use'),(14,'specials.manage'),
-- 15 facility_logistics (warehouse + cleaning + waste + building tech + refrigeration + upholstery + parking)
(15,'bar.manage'),(15,'erp.manage'),(15,'floors.manage'),(15,'floors.view'),(15,'hardware.manage'),
(15,'links.use'),(15,'snacks.manage'),
-- 16 safety_security_haccp (quality/hygiene + fire safety/first aid + security access)
(16,'auditor.readonly'),(16,'emergency.trigger'),(16,'floors.manage'),(16,'links.use'),
(16,'restaurant.manage'),(16,'tickets.scan'),
-- 17 grounds_landscaping (Gärtner / Geländepfleger — grounds, outdoor parking, landscape)
(17,'facility.manage'),(17,'maintenance.manage'),(17,'maps.view'),(17,'floors.view'),(17,'links.use'),
-- 18 warehouse_logistics (Lager & Logistik — warehouse, storage, stock logistics)
(18,'facility.manage'),(18,'maintenance.manage'),(18,'equipment.manage'),(18,'maps.view'),(18,'floors.view'),(18,'links.use');

-- Rev. 85 (S3e): showtime editions, document templates (de/en), multi-instance service registry.
INSERT INTO `showtime_editions` (`edition_id`,`edition_key`,`label_de`,`label_en`,`description_de`,`description_en`,`requires_hall_tech`,`sort_order`) VALUES
(1,'2d_de','2D (Deutsch)','2D (German)',NULL,NULL,'2d',1),
(2,'ov','OV (Originalversion)','OV (Original Version)',NULL,NULL,NULL,2),
(3,'omu','OmU (Original mit Untertiteln)','OmU (Original with subtitles)',NULL,NULL,NULL,3),
(4,'omeu','OmeU (Original, engl. Untertitel)','OmeU (Original, English subs)',NULL,NULL,NULL,4),
(5,'hoerfilm','Hörfilm (Audiodeskription)','Audio Description','Audiodeskription für Sehbehinderte','Audio description for the visually impaired','audio_description',5),
(6,'cc','Untertitel (Closed Captions)','Closed Captions','Untertitel für Hörgeschädigte','Subtitles for the hearing impaired','closed_caption',6),
(7,'3d','3D','3D',NULL,NULL,'3d',7),
(8,'4d','4D Simulation','4D Simulation','Bewegungssitze & Effekte','Motion seats & effects','4d',8),
(9,'imax','IMAX','IMAX',NULL,NULL,'imax',9),
(10,'atmos','Dolby Atmos','Dolby Atmos','Dolby Atmos Raumklang','Dolby Atmos spatial sound','dolby_atmos',10)
ON DUPLICATE KEY UPDATE `label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`),`description_de`=VALUES(`description_de`),`description_en`=VALUES(`description_en`),`requires_hall_tech`=VALUES(`requires_hall_tech`),`sort_order`=VALUES(`sort_order`);

INSERT INTO `document_templates` (`template_key`,`kind`,`locale`,`name`,`subject`,`body_html`,`brand_color`,`placeholders_json`,`is_active`) VALUES
('booking_confirmation','booking','de','Buchungsbestätigung (DE)','Ihre Buchung {{bookingNumber}}','<h1>Buchungsbestätigung</h1><p>Hallo {{customerName}},</p><p>Vorstellung: {{showtime}} · Saal: {{hall}} · Sitze: {{seats}}</p><p>Gesamt: {{total}}</p>','#FF2A5F','["customerName","bookingNumber","showtime","hall","seats","total"]',1),
('booking_confirmation','booking','en','Booking Confirmation (EN)','Your booking {{bookingNumber}}','<h1>Booking Confirmation</h1><p>Hello {{customerName}},</p><p>Showtime: {{showtime}} · Hall: {{hall}} · Seats: {{seats}}</p><p>Total: {{total}}</p>','#FF2A5F','["customerName","bookingNumber","showtime","hall","seats","total"]',1),
('invoice_standard','invoice','de','Rechnung (DE)','Rechnung {{invoiceNumber}}','<h1>Rechnung {{invoiceNumber}}</h1><p>{{customerName}} / {{organizationName}}</p><p>{{vatBreakdown}}</p><p>Gesamt: {{total}}</p>','#FF2A5F','["customerName","organizationName","invoiceNumber","vatBreakdown","total"]',1),
('invoice_standard','invoice','en','Invoice (EN)','Invoice {{invoiceNumber}}','<h1>Invoice {{invoiceNumber}}</h1><p>{{customerName}} / {{organizationName}}</p><p>{{vatBreakdown}}</p><p>Total: {{total}}</p>','#FF2A5F','["customerName","organizationName","invoiceNumber","vatBreakdown","total"]',1),
('voucher_standard','voucher','de','Gutschein (DE)','Ihr Gutschein {{voucherCode}}','<h1>Gutschein</h1><p>Code: {{voucherCode}}</p><p>{{qrCode}}</p>','#FF8C00','["voucherCode","qrCode","customerName"]',1),
('voucher_standard','voucher','en','Voucher (EN)','Your voucher {{voucherCode}}','<h1>Voucher</h1><p>Code: {{voucherCode}}</p><p>{{qrCode}}</p>','#FF8C00','["voucherCode","qrCode","customerName"]',1),
('receipt_pos','receipt','de','Kassenbon (DE)','Kassenbon {{invoiceNumber}}','<h1>Kassenbon</h1><p>{{vatBreakdown}}</p><p>Gesamt: {{total}}</p>','#FF2A5F','["invoiceNumber","vatBreakdown","total"]',1),
('receipt_pos','receipt','en','POS Receipt (EN)','Receipt {{invoiceNumber}}','<h1>Receipt</h1><p>{{vatBreakdown}}</p><p>Total: {{total}}</p>','#FF2A5F','["invoiceNumber","vatBreakdown","total"]',1),
('email_generic','email','de','Allgemeine E-Mail (DE)','Nachricht von CineHouse','<p>Hallo {{customerName}},</p><p>{{showtime}}</p>','#FF2A5F','["customerName","showtime"]',1),
('email_generic','email','en','Generic E-Mail (EN)','Message from CineHouse','<p>Hello {{customerName}},</p><p>{{showtime}}</p>','#FF2A5F','["customerName","showtime"]',1)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`),`subject`=VALUES(`subject`),`body_html`=VALUES(`body_html`),`placeholders_json`=VALUES(`placeholders_json`),`is_active`=VALUES(`is_active`);

INSERT INTO `service_instances` (`service_type`,`instance_key`,`label_de`,`label_en`,`deployment`,`is_active`,`is_default`) VALUES
('nextcloud','nextcloud_local','Nextcloud (lokal)','Nextcloud (local)','local',1,1),
('dolibarr','dolibarr_local','Dolibarr ERP (lokal)','Dolibarr ERP (local)','local',1,1),
('invoiceninja','invoiceninja_local','Invoice Ninja (lokal)','Invoice Ninja (local)','local',1,1),
('mail','mail_local','Mailserver (lokal)','Mail server (local)','local',1,1),
('teamchat','teamchat_local','Team-Chat (lokal)','Team chat (local)','local',1,1),
('ldap','ldap_local','LDAP (lokal)','LDAP (local)','local',1,1),
('nextcloud','nextcloud_cloud','Nextcloud (Cloud)','Nextcloud (cloud)','cloud',0,0),
('dolibarr','dolibarr_cloud','Dolibarr ERP (Cloud)','Dolibarr ERP (cloud)','cloud',0,0),
('invoiceninja','invoiceninja_cloud','Invoice Ninja (Cloud)','Invoice Ninja (cloud)','cloud',0,0),
('mail','mail_cloud','Mailserver (Cloud)','Mail server (cloud)','cloud',0,0),
('teamchat','teamchat_cloud','Team-Chat (Cloud)','Team chat (cloud)','cloud',0,0),
('ldap','ldap_cloud','LDAP (Cloud)','LDAP (cloud)','cloud',0,0)
ON DUPLICATE KEY UPDATE `label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`),`deployment`=VALUES(`deployment`),`is_active`=VALUES(`is_active`),`is_default`=VALUES(`is_default`);

INSERT IGNORE INTO `service_endpoints` (`instance_id`,`endpoint_key`,`base_url`,`auth_method`,`secret_env_var`,`timeout_ms`,`is_active`)
SELECT i.instance_id, e.endpoint_key, e.base_url, e.auth_method, e.secret_env_var, 3000, 1
FROM `service_instances` i
JOIN (SELECT 'nextcloud_local' AS ik,'ocs' AS endpoint_key,'http://nextcloud:80' AS base_url,'basic' AS auth_method,'NEXTCLOUD_ADMIN_PASS' AS secret_env_var
 UNION ALL SELECT 'dolibarr_local','api','http://dolibarr:80','api_key','DOLIBARR_API_KEY'
 UNION ALL SELECT 'invoiceninja_local','api','http://invoice-ninja:9000','api_key','INVOICE_NINJA_API_TOKEN'
 UNION ALL SELECT 'mail_local','api','http://stalwart-mail:8080','api_key','STALWART_ADMIN_TOKEN'
 UNION ALL SELECT 'teamchat_local','ocs','http://nextcloud:80','basic','NEXTCLOUD_ADMIN_PASS'
 UNION ALL SELECT 'ldap_local','bind','ldap://ldap:389','basic','LDAP_BIND_PASS') e ON e.ik = i.instance_key;

-- ===========================================================================
-- Rev. 89: employee self-service — leave & absence requests ("Mein Konto").
-- Guarded, idempotent. status flow: beantragt → genehmigt | abgelehnt | storniert.
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `leave_requests` (
  `id`   bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` bigint(20) UNSIGNED NOT NULL,
  `type`         enum('urlaub','krank') NOT NULL DEFAULT 'urlaub',
  `date_from`         date NOT NULL,
  `date_to`         date NOT NULL,
  `note`       varchar(255) DEFAULT NULL,
  `status`      enum('beantragt','genehmigt','abgelehnt','storniert') NOT NULL DEFAULT 'beantragt',
  `record_mode`  enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_leave_request_member` (`member_id`),
  CONSTRAINT `fk_leave_request_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('urlaub_tage_jahr', '30', 'Rev. 89: annual vacation entitlement (days) for Mein Konto');

SELECT 'cinehausdb.sql OK (Rev. 89 self-service)' AS status;

-- ===========================================================================
-- Rev. 108: Employee master data + search performance (guarded, idempotent).
--   * employees            – employment metadata for staff (FK to members)
--   * employee_availability – weekly shift availability preferences
--   * emergency_contacts   – emergency contact persons per member
--   * FULLTEXT + composite indexes for wiki_articles / news search
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `employees` (
  `id`                   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`            bigint(20) UNSIGNED NOT NULL,
  `employee_number`      varchar(20)     NOT NULL,
  `department_id`        tinyint UNSIGNED NOT NULL,
  `position_de`          varchar(80)     NOT NULL,
  `position_en`          varchar(80)     NOT NULL,
  `employment_type`      enum('full_time','part_time','mini_job','trainee','freelance') NOT NULL DEFAULT 'full_time',
  `hire_date`            date            NOT NULL,
  `termination_date`     date            NULL,
  `salary_band`          varchar(30)     NULL,
  `weekly_hours`         decimal(4,1)    NOT NULL DEFAULT 40.0,
  `tax_id`               varchar(30)     NULL,
  `payroll_id`           varchar(30)     NULL,
  `social_security_nr`   varchar(30)     NULL,
  `supervisor_member_id` bigint(20) UNSIGNED NULL,
  `notes`                text            NULL,
  `created_at`           datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_member` (`member_id`),
  UNIQUE KEY `uq_employee_number` (`employee_number`),
  KEY `idx_emp_department` (`department_id`),
  KEY `idx_emp_dept_hire` (`department_id`,`hire_date`),
  CONSTRAINT `fk_employee_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_employee_department` FOREIGN KEY (`department_id`)
    REFERENCES `departments` (`department_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_employee_supervisor` FOREIGN KEY (`supervisor_member_id`)
    REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_availability` (
  `id`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`       bigint(20) UNSIGNED NOT NULL,
  `day_of_week`     tinyint UNSIGNED NOT NULL COMMENT '1=Monday .. 7=Sunday',
  `available_from`  time NOT NULL,
  `available_until` time NOT NULL,
  `preference`      enum('preferred','neutral','unavailable') NOT NULL DEFAULT 'neutral',
  `note`            varchar(200) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_avail_member` (`member_id`),
  KEY `idx_avail_day` (`day_of_week`),
  CONSTRAINT `fk_avail_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `emergency_contacts` (
  `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`    bigint(20) UNSIGNED NOT NULL,
  `full_name`    varchar(150) NOT NULL,
  `relationship` varchar(60)  NOT NULL,
  `phone`        varchar(30)  NOT NULL,
  `email`        varchar(254) NULL,
  `is_primary`   tinyint(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_emerg_member` (`member_id`),
  CONSTRAINT `fk_emerg_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Search performance: FULLTEXT indexes (wiki content columns: title/content)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='wiki_articles'
     AND INDEX_NAME='ft_wiki_search') = 0,
  'ALTER TABLE `wiki_articles` ADD FULLTEXT INDEX `ft_wiki_search` (`title`,`title_en`,`content`,`content_en`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='wiki_articles'
     AND INDEX_NAME='idx_wiki_cat_active') = 0,
  'ALTER TABLE `wiki_articles` ADD KEY `idx_wiki_cat_active` (`category`,`is_active`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='news'
     AND INDEX_NAME='ft_news_search') = 0,
  'ALTER TABLE `news` ADD FULLTEXT INDEX `ft_news_search` (`title_de`,`title_en`,`text_de`,`text_en`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='news'
     AND INDEX_NAME='idx_news_cat_active_date') = 0,
  'ALTER TABLE `news` ADD KEY `idx_news_cat_active_date` (`category`,`is_active`,`published_at`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='members'
     AND INDEX_NAME='idx_member_name_email') = 0,
  'ALTER TABLE `members` ADD KEY `idx_member_name_email` (`name`,`email`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SELECT 'cinehausdb.sql OK (Rev. 108 employees + search indexes)' AS status;

-- ===========================================================================
-- Rev. 108: Cinema Marketing System + Facility Management + Parking
-- Guarded / idempotent (CREATE TABLE IF NOT EXISTS). App user is DML-only.
-- ===========================================================================

-- --- Marketing: campaigns ------------------------------------------------
CREATE TABLE IF NOT EXISTS `marketing_campaigns` (
  `campaign_id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         varchar(120) NOT NULL,
  `description`  text DEFAULT NULL,
  `status`       enum('draft','active','paused','completed') NOT NULL DEFAULT 'draft',
  `start_date`   date DEFAULT NULL,
  `end_date`     date DEFAULT NULL,
  `priority`     int NOT NULL DEFAULT 0,
  `target_channel`  text DEFAULT NULL COMMENT 'JSON:["web","lobby","preshow","social","email","whatsapp","print"]',
  `target_audience` text DEFAULT NULL COMMENT 'JSON:{"genre","event_type","time_slots"}',
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`campaign_id`),
  KEY `idx_campaign_status_dates` (`status`,`start_date`,`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Marketing: ads/banners ----------------------------------------------
CREATE TABLE IF NOT EXISTS `marketing_ads` (
  `ad_id`        bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id`  bigint(20) UNSIGNED DEFAULT NULL,
  `title`        varchar(120) NOT NULL,
  `type`         enum('poster','banner','commercial','social','email_template','print_template') NOT NULL,
  `media_path`   varchar(255) NOT NULL,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  `assign_channel`  text DEFAULT NULL COMMENT 'JSON array of channels',
  `assign_location_ids` text DEFAULT NULL COMMENT 'JSON array of location/screen ids',
  `start_date`   date DEFAULT NULL,
  `end_date`     date DEFAULT NULL,
  `enabled`      tinyint(1) NOT NULL DEFAULT 1,
  `priority`     int NOT NULL DEFAULT 0,
  `slot_weight`  int NOT NULL DEFAULT 1,
  `impression_count` int NOT NULL DEFAULT 0,
  `click_count`  int NOT NULL DEFAULT 0,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ad_id`),
  KEY `idx_ad_enabled_dates` (`enabled`,`start_date`,`end_date`),
  KEY `idx_ad_campaign` (`campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Marketing: promo codes ----------------------------------------------
CREATE TABLE IF NOT EXISTS `promo_codes` (
  `promo_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`         varchar(32) NOT NULL,
  `campaign_id`  bigint(20) UNSIGNED DEFAULT NULL,
  `type`         enum('discount_pct','discount_fixed','combo_deal','free_item','event_pass') NOT NULL,
  `value`        decimal(10,2) DEFAULT NULL,
  `combo_items`  text DEFAULT NULL COMMENT 'JSON for combo deals',
  `usage_limit`  int DEFAULT NULL,
  `usage_count`  int NOT NULL DEFAULT 0,
  `valid_from`   date DEFAULT NULL,
  `valid_until`  date DEFAULT NULL,
  `target_genre` varchar(50) DEFAULT NULL,
  `target_event_type` varchar(50) DEFAULT NULL,
  `active`       tinyint(1) NOT NULL DEFAULT 1,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`promo_id`),
  UNIQUE KEY `uq_promo_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Marketing: analytics (lightweight) ----------------------------------
CREATE TABLE IF NOT EXISTS `campaign_analytics` (
  `analytics_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id`        bigint(20) UNSIGNED NOT NULL,
  `channel`      varchar(32) NOT NULL,
  `date`         date NOT NULL,
  `impressions`  int NOT NULL DEFAULT 0,
  `clicks`       int NOT NULL DEFAULT 0,
  `conversions`  int NOT NULL DEFAULT 0,
  `reach_estimate` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`analytics_id`),
  UNIQUE KEY `uq_ad_channel_date` (`ad_id`,`channel`,`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Marketing: social posts ---------------------------------------------
CREATE TABLE IF NOT EXISTS `social_posts` (
  `post_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id`  bigint(20) UNSIGNED DEFAULT NULL,
  `platform`     enum('instagram_feed','instagram_story','instagram_reels','facebook_post','facebook_event','tiktok','youtube_shorts') NOT NULL,
  `caption`      text DEFAULT NULL,
  `hashtags`     varchar(500) DEFAULT NULL,
  `media_path`   varchar(255) DEFAULT NULL,
  `aspect_ratio` varchar(10) DEFAULT NULL COMMENT '9:16,1:1,4:5,16:9',
  `scheduled_at` datetime DEFAULT NULL,
  `status`       enum('draft','scheduled','published','failed') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`post_id`),
  KEY `idx_social_platform_status` (`platform`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Marketing: email campaigns ------------------------------------------
CREATE TABLE IF NOT EXISTS `email_campaigns` (
  `email_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          varchar(120) NOT NULL,
  `subject_line`  varchar(200) DEFAULT NULL,
  `body_template` text DEFAULT NULL COMMENT 'HTML with {{placeholders}}',
  `recipient_filter` text DEFAULT NULL COMMENT 'JSON',
  `scheduled_at`  datetime DEFAULT NULL,
  `status`        enum('draft','scheduled','sent','failed') NOT NULL DEFAULT 'draft',
  `sent_count`    int NOT NULL DEFAULT 0,
  `open_count`    int NOT NULL DEFAULT 0,
  `click_count`   int NOT NULL DEFAULT 0,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`email_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Marketing: messenger broadcasts -------------------------------------
CREATE TABLE IF NOT EXISTS `messenger_broadcasts` (
  `broadcast_id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_text`  varchar(1000) NOT NULL,
  `media_path`    varchar(255) DEFAULT NULL,
  `deep_link`     varchar(255) DEFAULT NULL,
  `target_audience` text DEFAULT NULL COMMENT 'JSON',
  `scheduled_at`  datetime DEFAULT NULL,
  `status`        enum('draft','scheduled','sent','failed') NOT NULL DEFAULT 'draft',
  `sent_count`    int NOT NULL DEFAULT 0,
  `opt_in_required` tinyint(1) NOT NULL DEFAULT 1,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`broadcast_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Marketing: text-overlay definitions (text-only editor, NO AI) --------
CREATE TABLE IF NOT EXISTS `text_overlays` (
  `overlay_id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `base_template_path` varchar(255) NOT NULL,
  `label`         varchar(80) NOT NULL,
  `text_fields`   text NOT NULL COMMENT 'JSON:[{id,x,y,width,font_family,font_size,color,align,text}]',
  `output_format` enum('svg','png','jpg','pdf') NOT NULL DEFAULT 'png',
  `last_rendered_at` datetime DEFAULT NULL,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`overlay_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Marketing: event marketing links (event <-> marketing <-> Nextcloud) --
CREATE TABLE IF NOT EXISTS `event_marketing_links` (
  `link_id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_name`    varchar(120) NOT NULL,
  `event_type`    enum('horror_night','halloween','classic','sneak_preview','cult_marathon','kids_matinee','premiere','special') NOT NULL,
  `film_id`       bigint(20) UNSIGNED DEFAULT NULL,
  `screening_date` date DEFAULT NULL,
  `campaign_id`   bigint(20) UNSIGNED DEFAULT NULL,
  `nextcloud_event_data` text DEFAULT NULL COMMENT 'JSON',
  `nextcloud_folder_path` varchar(255) DEFAULT NULL,
  `poster_path`   varchar(255) DEFAULT NULL,
  `social_posts_json` text DEFAULT NULL COMMENT 'JSON array of post ids',
  `email_sent`    tinyint(1) NOT NULL DEFAULT 0,
  `whatsapp_sent` tinyint(1) NOT NULL DEFAULT 0,
  `print_materials_json` text DEFAULT NULL COMMENT 'JSON',
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`link_id`),
  KEY `idx_event_type_date` (`event_type`,`screening_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Facility: rooms / spaces --------------------------------------------
CREATE TABLE IF NOT EXISTS `facility_rooms` (
  `room_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_number`  varchar(20) NOT NULL,
  `name`         varchar(120) NOT NULL,
  `name_en`      varchar(120) DEFAULT NULL,
  `room_type`    enum('auditorium','lobby','concession','restroom_male','restroom_female','restroom_accessible','projection','server_room','storage','office_mgmt','office_admin','staff_break','meeting','electrical','hvac','janitor','emergency_exit','corridor','entrance','ticket_counter','bar','restaurant','vip_lounge','arcade','merchandise','parking_indoor','parking_outdoor','landscape','drop_off') NOT NULL,
  `floor_level`  int NOT NULL DEFAULT 0 COMMENT '0=ground,-1=basement,1+=upper',
  `building_section` varchar(30) DEFAULT NULL COMMENT 'north|south|east|west|central|parking|garden',
  `area_sqm`     decimal(8,2) DEFAULT NULL,
  `capacity`     int NOT NULL DEFAULT 0,
  `has_hall`     tinyint(1) NOT NULL DEFAULT 0,
  `hall_id`      int DEFAULT NULL,
  `coordinates_json` text DEFAULT NULL COMMENT 'JSON:{"x","y","width","height"}',
  `equipment_notes` text DEFAULT NULL,
  `access_level` enum('public','staff','mgmt','technical') NOT NULL DEFAULT 'public',
  `is_active`    tinyint(1) NOT NULL DEFAULT 1,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `uq_room_number` (`room_number`),
  KEY `idx_room_type_floor` (`room_type`,`floor_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Facility: maintenance tasks -----------------------------------------
CREATE TABLE IF NOT EXISTS `maintenance_tasks` (
  `task_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id`      bigint(20) UNSIGNED DEFAULT NULL,
  `category`     enum('cleaning','hvac','electrical','plumbing','projector','it_network','fire_safety','elevator','escalator','parking_equipment','landscape','general') NOT NULL,
  `title`        varchar(120) NOT NULL,
  `description`  text DEFAULT NULL,
  `priority`     enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `frequency`    enum('once','daily','weekly','monthly','quarterly','yearly','on_demand') NOT NULL DEFAULT 'on_demand',
  `assigned_to`  bigint(20) UNSIGNED DEFAULT NULL,
  `status`       enum('open','in_progress','completed','cancelled','overdue') NOT NULL DEFAULT 'open',
  `scheduled_date` date DEFAULT NULL,
  `completed_date` datetime DEFAULT NULL,
  `notes`        text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`task_id`),
  KEY `idx_mtask_status_priority` (`status`,`priority`),
  KEY `idx_mtask_room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Facility: equipment / assets ----------------------------------------
CREATE TABLE IF NOT EXISTS `facility_equipment` (
  `equip_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id`      bigint(20) UNSIGNED DEFAULT NULL,
  `name`         varchar(120) NOT NULL,
  `category`     enum('projector','sound_system','seating','hvac_unit','electrical_panel','fire_extinguisher','cctv_camera','elevator','escalator','vending_machine','pos_terminal','ticket_printer','network_switch','server','backup_generator') NOT NULL,
  `manufacturer` varchar(80) DEFAULT NULL,
  `model`        varchar(80) DEFAULT NULL,
  `serial_number` varchar(60) DEFAULT NULL,
  `install_date` date DEFAULT NULL,
  `warranty_until` date DEFAULT NULL,
  `last_inspection` date DEFAULT NULL,
  `next_inspection` date DEFAULT NULL,
  `status`       enum('operational','maintenance_needed','out_of_order','decommissioned') NOT NULL DEFAULT 'operational',
  `notes`        text DEFAULT NULL,
  PRIMARY KEY (`equip_id`),
  KEY `idx_equip_status_category` (`status`,`category`),
  KEY `idx_equip_room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Facility: parking spaces --------------------------------------------
CREATE TABLE IF NOT EXISTS `parking_spaces` (
  `space_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `zone`         varchar(20) NOT NULL,
  `space_number` varchar(10) NOT NULL,
  `level`        int NOT NULL DEFAULT 0 COMMENT '0=outdoor,1+=indoor',
  `space_type`   enum('standard','disabled','ev_charging','vip','motorcycle','compact') NOT NULL DEFAULT 'standard',
  `is_occupied`  tinyint(1) NOT NULL DEFAULT 0,
  `reservation_member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reserved_until` datetime DEFAULT NULL,
  `hourly_rate`  decimal(6,2) NOT NULL DEFAULT 0,
  `is_active`    tinyint(1) NOT NULL DEFAULT 1,
  `map_coordinates_json` text DEFAULT NULL COMMENT 'JSON:{"x","y"}',
  PRIMARY KEY (`space_id`),
  UNIQUE KEY `uq_parking_zone_number` (`zone`,`space_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --- Rev. 108: marketing config seeds ------------------------------------
INSERT IGNORE INTO `configurations` (`key_name`,`value`,`description`) VALUES
  ('marketing_default_cinema_name','CINEHAUS','Rev. 108: default cinema name for marketing materials'),
  ('marketing_brand_gradient_start','#ff2a5f','Rev. 108: brand gradient start color'),
  ('marketing_brand_gradient_end','#ff8c00','Rev. 108: brand gradient end color'),
  ('marketing_brand_gold','#d4af37','Rev. 108: brand gold/champagne accent color'),
  ('marketing_mascot_style','owl_director','Rev. 108: active mascot concept (CineOwl Professor Reel)'),
  ('marketing_nextcloud_auto_sync','0','Rev. 108: auto-sync templates to Nextcloud on generation');

-- --- Rev. 108: marketing + facility permission seeds (idempotent) --------
-- Role 5 = marketing_crm_pr (dept 2), Role 6 = events_b2b_vip (dept 2),
-- Role 15 = facility_logistics (dept 6), Role 16 = safety_security_haccp (dept 6).
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
  (5,'marketing.manage'),(5,'events.market'),(5,'maps.view'),
  (6,'marketing.manage'),(6,'events.market'),
  (15,'facility.manage'),(15,'maintenance.manage'),(15,'equipment.manage'),
  (15,'parking.manage'),(15,'maps.view'),
  (16,'facility.manage'),(16,'maintenance.manage'),
  (1,'marketing.manage'),(1,'facility.manage'),(1,'maintenance.manage'),
  (1,'equipment.manage'),(1,'parking.manage'),(1,'maps.view'),(1,'events.market');

INSERT IGNORE INTO `department_permissions` (`department_id`,`permission`) VALUES
  (2,'marketing.manage'),(2,'events.market'),(2,'maps.view'),
  (6,'facility.manage'),(6,'maintenance.manage'),(6,'equipment.manage'),
  (6,'parking.manage'),(6,'maps.view');

-- ===========================================================================
-- Rev. 114: Multi-Instance Device Registration, Live Monitoring & Display
-- Configurator. 4 tables + guarded permission seeds.
--   device_counters  - atomic sequential ID generator (POS / DISPLAY)
--   devices          - pending + registered POS terminals and displays
--   master_configs   - reusable multi-display configuration templates
--   display_configs  - per-display config (individual or master-assigned)
-- ===========================================================================

CREATE TABLE IF NOT EXISTS `device_counters` (
  `device_type` VARCHAR(10) NOT NULL PRIMARY KEY COMMENT 'POS or DISPLAY',
  `last_number` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `device_counters` (`device_type`, `last_number`) VALUES ('POS', 0), ('DISPLAY', 0);

CREATE TABLE IF NOT EXISTS `devices` (
  `id`               VARCHAR(20) NOT NULL PRIMARY KEY COMMENT 'e.g. pos-0001, disp-0001',
  `device_type`      ENUM('POS','DISPLAY') NOT NULL,
  `name`             VARCHAR(100) NULL COMMENT 'Optional friendly device name',
  `registration_key` VARCHAR(64) NOT NULL UNIQUE COMMENT 'Pairing key shown on screen',
  `status`           ENUM('pending','registered') NOT NULL DEFAULT 'pending',
  `launch_url`       VARCHAR(255) NULL COMMENT 'Full URL to open this device instance',
  `last_seen_at`     DATETIME NULL COMMENT 'Last heartbeat timestamp',
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_device_status` (`status`),
  INDEX `idx_device_type` (`device_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `master_configs` (
  `id`          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `orientation` INT NOT NULL DEFAULT 0 COMMENT 'Degrees: 0, 90, 180, 270',
  `scenes_json` TEXT NOT NULL COMMENT 'JSON array of scene definitions',
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `display_configs` (
  `display_id`              VARCHAR(20) NOT NULL PRIMARY KEY,
  `active_master_config_id` BIGINT(20) UNSIGNED NULL COMMENT 'NULL = individual config active',
  `orientation`             INT NOT NULL DEFAULT 0,
  `individual_scenes_json`  TEXT NOT NULL COMMENT 'JSON scenes used when no master config assigned',
  `updated_at`              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_dc_device` FOREIGN KEY (`display_id`) REFERENCES `devices`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dc_master` FOREIGN KEY (`active_master_config_id`) REFERENCES `master_configs`(`id`) ON DELETE SET NULL,
  INDEX `idx_dc_master` (`active_master_config_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 114: permission seeds for the new admin routes (idempotent).
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
  (1,'devices.manage'),(1,'displays.configure'),
  (5,'devices.view'),(5,'displays.view'),
  (15,'devices.view');

SELECT 'cinehausdb.sql Rev. 114 device registration + display config OK' AS status;

-- ===========================================================================
-- Rev. 120 (F-035): Gastronomie Management Control Center extension.
-- Module: restaurant (app/modules/restaurant/) — integrated sub-application.
--   * gastro_orders   – KDS-lite order queue (new -> preparing -> ready -> bumped/recalled)
--   * gastro_recipes  – recipe & portion costing lines per menu item (F-023)
--   * gastro_stock    – stock levels with low-stock / critical thresholds (F-018/F-013)
--   * guarded ALTERs  – table_reservations.table_state (F-021), bar_preorders.pickup_code (F-020),
--                       menu_items.cost_price / margin_pct
--   * RBAC seeds      – gastro.manage (ops) + gastro.admin (master data / costing)
-- Root import only (cinehaus_app is DML-only).
-- ===========================================================================

CREATE TABLE IF NOT EXISTS `gastro_orders` (
  `order_id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `table_id`       bigint(20) UNSIGNED NULL DEFAULT NULL,
  `reservation_id` bigint(20) UNSIGNED NULL DEFAULT NULL,
  `order_type`     enum('dine_in','takeaway','seat_service') NOT NULL DEFAULT 'dine_in',
  `status`         enum('new','preparing','ready','bumped','recalled') NOT NULL DEFAULT 'new',
  `priority`       tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `items_json`     json NOT NULL,
  `total_netto`    decimal(8,2) NOT NULL DEFAULT 0.00,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `bumped_at`      datetime NULL DEFAULT NULL,
  `created_by`     bigint(20) UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`order_id`),
  KEY `idx_gastro_orders_status` (`status`),
  KEY `idx_gastro_orders_table` (`table_id`),
  KEY `idx_gastro_orders_reservation` (`reservation_id`),
  KEY `idx_gastro_orders_created` (`created_at`),
  CONSTRAINT `fk_gastro_order_table` FOREIGN KEY (`table_id`)
    REFERENCES `dining_tables` (`dining_table_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gastro_order_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `table_reservations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gastro_recipes` (
  `recipe_id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `menu_item_id`    bigint(20) UNSIGNED NOT NULL,
  `ingredient_name` varchar(120) NOT NULL,
  `quantity`        decimal(10,3) NOT NULL,
  `unit`            varchar(20) NOT NULL DEFAULT 'g',
  `cost_per_unit`   decimal(8,4) NOT NULL DEFAULT 0.0000,
  `portion_yield`   decimal(5,2) NOT NULL DEFAULT 1.00,
  PRIMARY KEY (`recipe_id`),
  KEY `idx_gastro_recipe_item` (`menu_item_id`),
  CONSTRAINT `fk_gastro_recipe_item` FOREIGN KEY (`menu_item_id`)
    REFERENCES `menu_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gastro_stock` (
  `stock_id`            bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ingredient_name`     varchar(120) NOT NULL,
  `current_qty`         decimal(10,3) NOT NULL DEFAULT 0.000,
  `unit`                varchar(20) NOT NULL DEFAULT 'g',
  `threshold_low`       decimal(10,3) NOT NULL DEFAULT 0.000,
  `threshold_critical`  decimal(10,3) NOT NULL DEFAULT 0.000,
  `last_restock_at`     datetime NULL DEFAULT NULL,
  `last_restock_qty`    decimal(10,3) NULL DEFAULT NULL,
  `updated_at`          datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`stock_id`),
  UNIQUE KEY `uq_gastro_stock_ingredient` (`ingredient_name`),
  KEY `idx_gastro_stock_threshold` (`threshold_low`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 120: guarded ALTERs (legacy databases; fresh installs already have the columns).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'menu_items' AND COLUMN_NAME = 'cost_price') = 0,
  'ALTER TABLE `menu_items` ADD COLUMN `cost_price` decimal(8,2) NULL DEFAULT NULL AFTER `price`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'menu_items' AND COLUMN_NAME = 'margin_pct') = 0,
  'ALTER TABLE `menu_items` ADD COLUMN `margin_pct` decimal(5,2) NULL DEFAULT NULL AFTER `cost_price`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'table_reservations' AND COLUMN_NAME = 'table_state') = 0,
  'ALTER TABLE `table_reservations` ADD COLUMN `table_state` enum(''free'',''reserved'',''occupied'',''billing'') NOT NULL DEFAULT ''free'' AFTER `status`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'bar_preorders' AND COLUMN_NAME = 'pickup_code') = 0,
  'ALTER TABLE `bar_preorders` ADD COLUMN `pickup_code` varchar(8) NULL DEFAULT NULL AFTER `status`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 120: RBAC permission seeds (idempotent). gastro.manage mirrors the
-- restaurant.manage role set (1, 4, 9, 11, 12, 16); gastro.admin is seeded to
-- the management/lead roles 1 + 4 (master data & costing).
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
  (1,'gastro.manage'),(1,'gastro.admin'),
  (4,'gastro.manage'),(4,'gastro.admin'),
  (9,'gastro.manage'),(11,'gastro.manage'),(12,'gastro.manage'),(16,'gastro.manage');

SELECT 'cinehausdb.sql Rev. 120 gastronomy management control center OK' AS status;

-- ===========================================================================
-- Rev. 121 (F-036): Gastronomie Management refinements (additive, guarded).
--   * table_reservations.split_count — split/merge bill preparation (POS handover)
--   * KDS queue + floor overview query indexes
-- Root import only (cinehaus_app is DML-only).
-- ===========================================================================

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'table_reservations' AND COLUMN_NAME = 'split_count') = 0,
  'ALTER TABLE `table_reservations` ADD COLUMN `split_count` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 AFTER `table_state`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'gastro_orders'
     AND INDEX_NAME = 'idx_gastro_orders_status_priority') = 0,
  'ALTER TABLE `gastro_orders` ADD INDEX `idx_gastro_orders_status_priority` (`status`, `priority`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'table_reservations'
     AND INDEX_NAME = 'idx_table_res_slot_status') = 0,
  'ALTER TABLE `table_reservations` ADD INDEX `idx_table_res_slot_status` (`slot_start`, `status`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SELECT 'cinehausdb.sql Rev. 121 gastronomy management refinements OK' AS status;

-- ===========================================================================
-- Rev. 124 (Marketing-Unified, client order 2026-12-31): Marketing Module
-- Consolidation + F-103...F-114 — 11 new tables (T-1...T-11) + seeds.
-- Guarded / idempotent (CREATE TABLE IF NOT EXISTS, INSERT IGNORE).
-- Root import only (cinehaus_app is DML-only). Blueprint: PLAN.md §3.2.
-- ===========================================================================

-- T-1 ad_slots (F-077)
CREATE TABLE IF NOT EXISTS `ad_slots` (
  `slot_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(32) NOT NULL, `name` varchar(80) NOT NULL, `name_en` varchar(80) DEFAULT NULL,
  `surface` enum('foyer','kiosk','web','ticket','print') NOT NULL,
  `aspect_ratio` enum('21:9','16:9','9:16','2:3') NOT NULL,
  `max_file_size_kb` int NOT NULL DEFAULT 2048,
  `is_active` tinyint(1) NOT NULL DEFAULT 1, `sort_order` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`slot_id`), UNIQUE KEY `uq_slot_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-2 dayparting_schedules (F-099)
CREATE TABLE IF NOT EXISTS `dayparting_schedules` (
  `schedule_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` bigint UNSIGNED NOT NULL, `campaign_id` bigint UNSIGNED DEFAULT NULL,
  `day_of_week` tinyint UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=all,1=Mon..7=Sun',
  `time_from` time NOT NULL, `time_to` time NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`schedule_id`), KEY `idx_dp_ad` (`ad_id`), KEY `idx_dp_campaign` (`campaign_id`),
  CONSTRAINT `fk_dp_ad` FOREIGN KEY (`ad_id`) REFERENCES `marketing_ads` (`ad_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dp_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `marketing_campaigns` (`campaign_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-3 newsletter_subscribers (F-104)
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `subscriber_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` bigint UNSIGNED DEFAULT NULL, `email` varchar(254) NOT NULL,
  `status` enum('pending_doi','confirmed','unsubscribed','bounced') NOT NULL DEFAULT 'pending_doi',
  `doi_token` varchar(64) DEFAULT NULL, `doi_confirmed_at` datetime DEFAULT NULL,
  `unsubscribed_at` datetime DEFAULT NULL, `interest_tags` json DEFAULT NULL,
  `source` varchar(40) DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`subscriber_id`), UNIQUE KEY `uq_nl_email` (`email`),
  KEY `idx_nl_status` (`status`), KEY `idx_nl_member` (`member_id`),
  CONSTRAINT `fk_nl_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-4 mascot_assets (F-082)
CREATE TABLE IF NOT EXISTS `mascot_assets` (
  `asset_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `pose_key` varchar(40) NOT NULL, `name` varchar(80) NOT NULL,
  `alt_text` varchar(200) NOT NULL, `alt_text_en` varchar(200) DEFAULT NULL,
  `media_ref` varchar(255) NOT NULL COMMENT 'media pool ref',
  `surface_variants` json DEFAULT NULL,
  `aspect_preset` enum('movie_poster','display_landscape','display_portrait','marketing_banner') NOT NULL,
  `do_preview_ref` varchar(255) DEFAULT NULL, `dont_preview_ref` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`asset_id`), UNIQUE KEY `uq_mascot_pose_preset` (`pose_key`,`aspect_preset`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-5 fake_brand_ads (F-078)
CREATE TABLE IF NOT EXISTS `fake_brand_ads` (
  `fake_ad_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(80) NOT NULL, `tagline` varchar(200) DEFAULT NULL, `tagline_en` varchar(200) DEFAULT NULL,
  `category` varchar(40) NOT NULL, `media_ref` varchar(255) NOT NULL,
  `aspect_preset` enum('movie_poster','display_landscape','display_portrait','marketing_banner') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`fake_ad_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-6 utm_links (F-107)
CREATE TABLE IF NOT EXISTS `utm_links` (
  `utm_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint UNSIGNED DEFAULT NULL, `base_url` varchar(255) NOT NULL,
  `utm_source` varchar(60) NOT NULL, `utm_medium` varchar(60) NOT NULL, `utm_campaign` varchar(80) NOT NULL,
  `utm_content` varchar(80) DEFAULT NULL, `utm_term` varchar(80) DEFAULT NULL,
  `qr_svg_ref` varchar(255) DEFAULT NULL, `qr_png_ref` varchar(255) DEFAULT NULL,
  `label` varchar(120) DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`utm_id`), KEY `idx_utm_campaign` (`campaign_id`),
  CONSTRAINT `fk_utm_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `marketing_campaigns` (`campaign_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-7 ab_tests (F-108)
CREATE TABLE IF NOT EXISTS `ab_tests` (
  `ab_test_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL, `test_type` enum('creative','email_subject') NOT NULL,
  `variant_a` varchar(200) NOT NULL, `variant_b` varchar(200) NOT NULL,
  `slot_id` bigint UNSIGNED DEFAULT NULL, `ad_id_a` bigint UNSIGNED DEFAULT NULL,
  `ad_id_b` bigint UNSIGNED DEFAULT NULL, `email_id` bigint UNSIGNED DEFAULT NULL,
  `split_ratio` decimal(3,2) NOT NULL DEFAULT 0.50,
  `status` enum('draft','running','concluded') NOT NULL DEFAULT 'draft',
  `winner` enum('A','B','tie','inconclusive') DEFAULT NULL,
  `impressions_a` int NOT NULL DEFAULT 0, `impressions_b` int NOT NULL DEFAULT 0,
  `clicks_a` int NOT NULL DEFAULT 0, `clicks_b` int NOT NULL DEFAULT 0,
  `started_at` datetime DEFAULT NULL, `ended_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ab_test_id`), KEY `idx_ab_status` (`status`),
  CONSTRAINT `fk_ab_slot` FOREIGN KEY (`slot_id`) REFERENCES `ad_slots` (`slot_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ab_ad_a` FOREIGN KEY (`ad_id_a`) REFERENCES `marketing_ads` (`ad_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ab_ad_b` FOREIGN KEY (`ad_id_b`) REFERENCES `marketing_ads` (`ad_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ab_email` FOREIGN KEY (`email_id`) REFERENCES `email_campaigns` (`email_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-8 trigger_rules (F-109)
CREATE TABLE IF NOT EXISTS `trigger_rules` (
  `rule_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `trigger_event` enum('birthday','abandoned_cart','post_visit_feedback','signup_welcome') NOT NULL,
  `name` varchar(120) NOT NULL, `delay_minutes` int NOT NULL DEFAULT 0,
  `action_type` enum('email','promo_code','push') NOT NULL,
  `action_config` json NOT NULL, `opt_out_respect` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1, `executions_count` int NOT NULL DEFAULT 0,
  `last_executed_at` datetime DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rule_id`), KEY `idx_trigger_event` (`trigger_event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-9 press_kits (F-110)
CREATE TABLE IF NOT EXISTS `press_kits` (
  `kit_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL, `title_en` varchar(160) DEFAULT NULL,
  `body_html` mediumtext DEFAULT NULL, `body_html_en` mediumtext DEFAULT NULL,
  `release_date` date DEFAULT NULL, `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `access_token` varchar(64) DEFAULT NULL, `logo_svg_ref` varchar(255) DEFAULT NULL,
  `media_bundle` json DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`kit_id`), KEY `idx_press_public` (`is_public`,`release_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-10 sponsor_contracts (F-111)
CREATE TABLE IF NOT EXISTS `sponsor_contracts` (
  `contract_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `sponsor_name` varchar(120) NOT NULL, `contact_email` varchar(254) DEFAULT NULL,
  `start_date` date NOT NULL, `end_date` date NOT NULL,
  `ad_slot_id` bigint UNSIGNED DEFAULT NULL, `ad_id` bigint UNSIGNED DEFAULT NULL,
  `total_budget` decimal(10,2) DEFAULT NULL, `spent_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `proof_of_play_count` int NOT NULL DEFAULT 0,
  `status` enum('active','expired','cancelled') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL, `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`contract_id`), KEY `idx_sponsor_dates` (`start_date`,`end_date`),
  KEY `idx_sponsor_status` (`status`),
  CONSTRAINT `fk_sponsor_slot` FOREIGN KEY (`ad_slot_id`) REFERENCES `ad_slots` (`slot_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sponsor_ad` FOREIGN KEY (`ad_id`) REFERENCES `marketing_ads` (`ad_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- T-11 in_app_banners (F-113)
CREATE TABLE IF NOT EXISTS `in_app_banners` (
  `banner_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `placement` enum('top_bar','modal','kiosk_overlay','schedule_alert') NOT NULL,
  `message` varchar(500) NOT NULL, `message_en` varchar(500) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL, `priority` int NOT NULL DEFAULT 0,
  `severity` enum('info','warning','urgent') NOT NULL DEFAULT 'info',
  `start_at` datetime NOT NULL, `end_at` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1, `dismissable` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`banner_id`),
  KEY `idx_banner_active_dates` (`is_active`,`start_at`,`end_at`), KEY `idx_banner_placement` (`placement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seeds: 5 canonical slots (idempotent)
INSERT IGNORE INTO `ad_slots` (`slot_id`,`code`,`name`,`name_en`,`surface`,`aspect_ratio`,`sort_order`) VALUES
  (1,'foyer_ultrawide','Foyer LED-Wand','Foyer LED Wall','foyer','21:9',1),
  (2,'kiosk_interstitial','Kiosk Vollbild','Kiosk Interstitial','kiosk','9:16',2),
  (3,'web_hero','Website Hero Banner','Website Hero Banner','web','16:9',3),
  (4,'ticket_footer','Ticket-Fußzeile','Ticket Footer','ticket','16:9',4),
  (5,'print_a4','Druck A4 Poster','Print A4 Poster','print','2:3',5);
INSERT IGNORE INTO `configurations` (`key_name`,`value`,`description`) VALUES
  ('marketing_doi_token_ttl_days','7','Rev. Marketing-Unified: DOI token validity (days)'),
  ('marketing_social_channels','{}','Rev. Marketing-Unified: connector health JSON (secret_env_var names only)'),
  ('marketing_ai_budget_cap_usd','15','Rev. Marketing-Unified: AI toolbox budget cap per session'),
  ('marketing_trigger_last_run','','Rev. Marketing-Unified: last trigger cron run (datetime)');
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
  (1,'marketing.manage'),(5,'marketing.manage'),(6,'marketing.manage'),(14,'marketing.manage');

-- ---------------------------------------------------------------------------
-- Rev. 122 (Roadmap 04, F-103..F-136): Integration / IAM / ERP / Mail schema.
--   sync_logs              – ERP sync audit trail (F-110/F-112/F-113)
--   idempotency_keys       – dedupe keys for ERP order/invoice pushes (F-111/F-113)
--   device_tokens          – device API v2 scoped pairing tokens (F-131)
--   external_health_checks – SaaS link health check results (F-133)
-- Guarded + idempotent; runs on MySQL 5.7+ / MariaDB 10+.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sync_logs` (
  `id`            bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `integration`   varchar(40) NOT NULL,               -- dolibarr | invoice_ninja
  `entity_type`   varchar(60) NOT NULL,               -- product | order | invoice | client
  `entity_id`     varchar(80) DEFAULT NULL,
  `action`        varchar(40) NOT NULL DEFAULT 'sync',-- create | update | resync | delete
  `direction`     enum('push','pull') NOT NULL DEFAULT 'push',
  `status`        enum('success','failed','partial','skipped') NOT NULL,
  `details_json`  json DEFAULT NULL,
  `error_message` varchar(1000) DEFAULT NULL,
  `duration_ms`   int UNSIGNED DEFAULT NULL,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sync_logs_integration` (`integration`, `entity_type`),
  KEY `idx_sync_logs_status` (`status`),
  KEY `idx_sync_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `idempotency_keys` (
  `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_hash`    char(64) NOT NULL,                    -- SHA-256 of source_type|source_id|integration
  `source_type` varchar(40) NOT NULL,                 -- fanshop_order | booking
  `source_id`   varchar(80) NOT NULL,
  `integration` varchar(40) NOT NULL,                 -- dolibarr | invoice_ninja
  `remote_id`   varchar(80) DEFAULT NULL,             -- ERP-side entity ID
  `created_at`  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_idempotency_key_hash` (`key_hash`),
  KEY `idx_idempotency_source` (`source_type`, `source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `device_tokens` (
  `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `token_hash` char(64) NOT NULL,                     -- SHA-256 of the raw pairing token
  `device_id`  bigint(20) UNSIGNED NOT NULL,
  `scope`      varchar(40) NOT NULL DEFAULT 'read_only',
  `expires_at` datetime NOT NULL,
  `rotated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_device_token_hash` (`token_hash`),
  KEY `idx_device_token_device` (`device_id`),
  KEY `idx_device_token_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `external_health_checks` (
  `id`               bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `link_id`          bigint(20) UNSIGNED DEFAULT NULL,
  `url`              varchar(500) NOT NULL,
  `http_code`        int UNSIGNED DEFAULT NULL,
  `response_time_ms` int UNSIGNED DEFAULT NULL,
  `is_reachable`     tinyint(1) DEFAULT NULL,
  `error_detail`     varchar(500) DEFAULT NULL,
  `checked_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_health_link` (`link_id`),
  KEY `idx_health_checked` (`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- F-115: transactional mail templates (order / ticket / cancellation), DE+EN.
INSERT IGNORE INTO `document_templates`
  (`template_key`,`kind`,`locale`,`name`,`subject`,`body_html`,`brand_color`,`placeholders_json`,`is_active`) VALUES
('order_confirmation','email','de','Bestellbestätigung (DE)','Ihre Bestellung {{orderNumber}}','<h1>Bestellbestätigung</h1><p>Hallo {{customerName}},</p><p>Bestellung: {{orderNumber}} · Summe: {{total}}</p>','#FF2A5F','["customerName","orderNumber","total"]',1),
('order_confirmation','email','en','Order Confirmation (EN)','Your order {{orderNumber}}','<h1>Order confirmation</h1><p>Hello {{customerName}},</p><p>Order: {{orderNumber}} · Total: {{total}}</p>','#FF2A5F','["customerName","orderNumber","total"]',1),
('ticket_issued','email','de','Ticketausstellung (DE)','Ihr Ticket {{ticketCode}}','<h1>Ihr Ticket</h1><p>Hallo {{customerName}},</p><p>Ticket: {{ticketCode}} · Vorstellung: {{showtime}} · Saal: {{hall}}</p>','#FF2A5F','["customerName","ticketCode","showtime","hall"]',1),
('ticket_issued','email','en','Ticket Issued (EN)','Your ticket {{ticketCode}}','<h1>Your ticket</h1><p>Hello {{customerName}},</p><p>Ticket: {{ticketCode}} · Showtime: {{showtime}} · Hall: {{hall}}</p>','#FF2A5F','["customerName","ticketCode","showtime","hall"]',1),
('cancellation','email','de','Stornierung (DE)','Stornierung Ihrer Buchung {{bookingNumber}}','<h1>Stornierung</h1><p>Hallo {{customerName}},</p><p>Ihre Buchung {{bookingNumber}} wurde storniert. Erstattung: {{refundAmount}}</p>','#FF8C00','["customerName","bookingNumber","refundAmount"]',1),
('cancellation','email','en','Cancellation (EN)','Cancellation of your booking {{bookingNumber}}','<h1>Cancellation</h1><p>Hello {{customerName}},</p><p>Your booking {{bookingNumber}} was cancelled. Refund: {{refundAmount}}</p>','#FF8C00','["customerName","bookingNumber","refundAmount"]',1)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`),`subject`=VALUES(`subject`),`body_html`=VALUES(`body_html`),`placeholders_json`=VALUES(`placeholders_json`),`is_active`=VALUES(`is_active`);

-- Rev. 122: new permission keys seeded to the consolidated roles.
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
  (1,'mail.manage'),(4,'mail.manage'),          -- F-115/F-116/F-114
  (1,'office.manage'),(4,'office.manage'),      -- F-109
  (1,'finance.manage'),(3,'finance.manage'),    -- F-121/F-122
  (1,'sim.manage'),(4,'sim.manage'),(14,'sim.manage');  -- F-130

SELECT 'cinehausdb.sql OK (Rev. Marketing-Unified F-103..F-114)' AS status;
SELECT 'Rev. 122 OK (Roadmap 04 F-103..F-136)' AS status;



