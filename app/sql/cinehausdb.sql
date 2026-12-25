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
-- created by:  php app/cli/seed_all.php  (one command, all seeders).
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
-- Hall (end state Rev. 20 – Frankfurt new-build: 9 halls named after colours;
--        3 large [Rot = 2D+3D, Blau, Violett = IMAX 2D+3D],
--        4 small [Grün/Gelb/Orange/Türkis], 2 luxury lounges [Gold/Platin])
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `halls` (
  `hall_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`    varchar(25) DEFAULT NULL,
  `type`     enum('gross','klein','imax','lounge','club') NOT NULL DEFAULT 'klein',
  `formats` enum('2D','2D+3D') NOT NULL DEFAULT '2D',   -- Rev. 20: 3D-Fähigkeit je halls (Rot + IMAX)
  PRIMARY KEY (`hall_id`)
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

-- 9 halls (colour names, Rev. 20): IDs 1 (Rot), 2 (Blau), 7 (Violett = IMAX) large
-- (80 seats; Rot AND IMAX run 2D+3D), IDs 3–6 small (30 seats),
-- IDs 8–9 luxury lounges Gold/Platin (25 seats, events only).
INSERT IGNORE INTO `halls` (`hall_id`, `name`, `type`) VALUES
  (1, 'Rot', 'gross'),
  (2, 'Blau', 'gross'),
  (3, 'Grün', 'klein'),
  (4, 'Gelb', 'klein'),
  (5, 'Orange', 'klein'),
  (6, 'Türkis', 'klein'),
  (7, 'Violett', 'imax'),
  (8, 'Gold', 'lounge'),
  (9, 'Platin', 'lounge');

-- Legacy databases: migrate existing halls 1–6 to colour names + correct types.
UPDATE `halls` SET `name` = 'Rot',    `type` = 'gross' WHERE `hall_id` = 1;
UPDATE `halls` SET `name` = 'Blau',   `type` = 'gross' WHERE `hall_id` = 2;
UPDATE `halls` SET `name` = 'Grün',   `type` = 'klein' WHERE `hall_id` = 3;
UPDATE `halls` SET `name` = 'Gelb',   `type` = 'klein' WHERE `hall_id` = 4;
UPDATE `halls` SET `name` = 'Orange', `type` = 'klein' WHERE `hall_id` = 5;
UPDATE `halls` SET `name` = 'Türkis', `type` = 'klein' WHERE `hall_id` = 6;

-- Rev. 20: type backfill for the special halls + 2D/3D capability (idempotent).
--   Hall 1 Rot:            large hall, additionally 3D-capable (2D + 3D)
--   Hall 7 Violett:        IMAX hall (large, 2D + 3D)
--   Halls 8/9 Gold/Platin: luxury lounges (25 recliner seats, events only)
UPDATE `halls` SET `type` = 'imax'   WHERE `hall_id` = 7;
UPDATE `halls` SET `type` = 'lounge' WHERE `hall_id` IN (8, 9);
UPDATE `halls` SET `formats` = '2D+3D' WHERE `hall_id` IN (1, 7);
UPDATE `halls` SET `formats` = '2D'    WHERE `hall_id` NOT IN (1, 7);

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
-- app/cli/prune.php. Registry is optional: empty/invalid JSON falls back to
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

-- Seed: legacy screenings (Rev. 1). The 2017 demo dates are moved once to
-- the coming week so the program stays lively.
INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`) VALUES
(1, '2017-04-18', '11:15:00', 1, 1),
(2, '2017-04-18', '11:15:00', 2, 6),
(3, '2017-04-18', '14:00:00', 1, 2),
(4, '2017-04-18', '23:00:00', 2, 4),
(5, '2017-04-18', '23:00:00', 1, 5);

UPDATE `screenings`
   SET `date` = DATE_ADD(CURDATE(), INTERVAL ((`screening_id` - 1) % 7) DAY)
 WHERE `date` = '2017-04-18';

-- Seed: screenings of the new films (Rev. 8) – dates relative to import day
INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
(6,  DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '18:30:00', 1, 7,  NULL),
(7,  DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '20:15:00', 2, 7,  NULL),
(8,  DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '16:45:00', 1, 7,  NULL),
(9,  DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '19:00:00', 2, 8,  NULL),
(10, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '21:30:00', 1, 8,  NULL),
(11, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '17:15:00', 3, 8,  NULL),
(12, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '11:00:00', 3, 9,  NULL),
(13, DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '15:30:00', 4, 9,  NULL),
(14, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '19:45:00', 3, 9,  NULL);

-- Seed: premiere „Avatar: Fire and Ash“ (film 10, start 17 Dec 2026) with
-- preview screenings BEFORE the start – via special „Preview-Vorpremieren“ (1).
INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
(15, '2026-12-12', '19:00:00', 1, 10, 1),
(16, '2026-12-14', '20:00:00', 2, 10, 1),
(17, '2026-12-16', '18:00:00', 1, 10, 1);

-- Seed: special/deal screenings (preview, kids cinema, senior cinema, deals)
INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
(18, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '10:30:00', 4, 9, 2),   -- Kinderkino
(19, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '10:30:00', 4, 9, 2),   -- Kinderkino
(20, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '14:00:00', 5, 2, 3),   -- Seniorenkino
(21, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '14:00:00', 5, 2, 3),   -- Seniorenkino
(22, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '18:00:00', 6, 4, 4),   -- Mittwochs-Überraschung
(23, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '18:00:00', 6, 5, 4),   -- Mittwochs-Überraschung
(24, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '22:00:00', 2, 8, 5);   -- Studenten & Azubis

-- Seed: Rev. 21 (R1) – event screenings in different hall sizes (incl. lounge).
-- (Moved here in Rev. 30: the table now exists at this point.)
INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
  (25, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '18:00:00', 3, 9,  7),   -- community screening (small hall)
  (26, '2026-12-17',                         '19:30:00', 7, 10, 8),   -- premiere event (IMAX, premiere night)
  (27, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  '20:00:00', 8, 10, 9);   -- lounge gala (Gold)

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

-- Rebuild seats (deterministic, Rev. 11/A3 – expectation:
--   80/80/80 (large incl. IMAX), 30/30/30/30 (small), 25/25 (lounge)):
--   Large halls (1, 2, 7=IMAX): 8 rows × 10 seats = 80
--     rows 1–3 standard, 4–6 comfort, 7–8 balcony
--     couple seats per hall: 2× balcony (row 8, columns 1-2 and 9-10)
--                          + 2× comfort (row 5, columns 1-2 and 9-10)
--   Small halls (3–6): 5 rows × 6 seats = 30 – EXACTLY ONE couple seat:
--     last row (5), center (columns 3-4)
--   Lounge halls (8, 9): 5 rows × 5 seats = 25 – seat class 4 „Lounge“
-- note: reservation_seats has no FK on seats; old seat assignments remain as
-- booking history, the seating chart itself is rebuilt here.
DELETE FROM `seats`;

-- Large halls (incl. IMAX hall 7): 8 × 10 = 80
INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id,
       CASE WHEN r.seat_row <= 3 THEN 1 WHEN r.seat_row <= 6 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 1 AS hall_id UNION ALL SELECT 2 UNION ALL SELECT 7) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
             UNION ALL SELECT 7 UNION ALL SELECT 8) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
             UNION ALL SELECT 9 UNION ALL SELECT 10) sp;

-- Small halls: 5 × 6 = 30
INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id,
       CASE WHEN r.seat_row <= 2 THEN 1 WHEN r.seat_row <= 4 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 3 AS hall_id UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5 UNION ALL SELECT 6) sp;

-- Luxury lounge halls: 5 × 5 = 25, seat class 4 („Lounge“, recliner)
INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id, 4, 'normal', NULL
FROM (SELECT 8 AS hall_id UNION ALL SELECT 9) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5) sp;

-- Couple seats large halls (A3): 2× balcony (back row 8) + 2× comfort (row 5)
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 1 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 8 AND `seat_column` IN (1,2);
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 2 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 8 AND `seat_column` IN (9,10);
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 3 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 5 AND `seat_column` IN (1,2);
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 4 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 5 AND `seat_column` IN (9,10);

-- Couple seat small halls (A3): EXACTLY ONE per hall – last row, center
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 1 WHERE `hall_id` IN (3,4,5,6) AND `seat_row` = 5 AND `seat_column` IN (3,4);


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
-- processed by cli/webhook_cron.php; max 5 attempts then dropped).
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
-- Ein Key gilt max. 24 h (Prune über app/cli/prune.php, retention_idem_tage).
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

-- Configuration values for P11/P13/P14 (keys/secrets never in the DB itself).
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ki_embedding_modell', '',                'Eigenes Embedding-Modell für RAG (zwingend für RAG; Rev. 48: kein Fallback aufs Chat-Modell)'),
  ('api_token_env',       'KINO_API_TOKEN',  'Name der Env-Variable mit dem REST-API-Token (Token-Wert NIEMALS hier)'),
  ('webhook_secret_env',  'KINO_WEBHOOK_SECRET', 'Name der Env-Variable für die Webhook-HMAC-Signatur'),
  ('webhook_last_run',    '',                'Zeitstempel des letzten Webhook-Laufs (verwaltet von cli/webhook_cron.php)');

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
-- von app/cli/mail_queue.php (Cron/GUI) später zugestellt.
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
  ('firma_strasse',    'Kinoweg 1',                              'Firmenstraße für Belege'),
  ('firma_ort',        '61194 Nidderau',                         'Firmen PLZ/Ort für Belege'),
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
   'CINEHAUS Neubau im Gewerbegebiet zwischen Frankfurt am Main und Bad Homburg – nicht in der Innenstadt, dafür kostenloser Kundenparkplatz direkt vor dem Haus.',
   'Standorthinweis für Footer + Belege');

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
-- Employee table: admins AND employees live here (client order: admins are
-- employees too; employees are subordinate and can only be created by admins).
-- The login account itself stays in `members` (role 'mgmt'/'mitarbeiter');
-- administrators/employees log in with USERNAME only (email is optional).
CREATE TABLE IF NOT EXISTS `employees` (
  `id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`     bigint(20) UNSIGNED NOT NULL,          -- login account (FK)
  `employee_number`  varchar(20) DEFAULT NULL,              -- e.g. P-000001
  `role`           enum('admin','mitarbeiter') NOT NULL DEFAULT 'mitarbeiter',
  `department`       varchar(60) DEFAULT NULL,              -- e.g. Kasse, Betrieb, Service
  `note`           varchar(255) DEFAULT NULL,
  `created_by_member_id`  bigint(20) UNSIGNED DEFAULT NULL,      -- creating admin (FK)
  `created_at`        datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_member` (`member_id`),
  UNIQUE KEY `uq_employee_employee_number` (`employee_number`),
  KEY `idx_employee_role` (`role`),
  CONSTRAINT `fk_employee_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_employee_created_by_member` FOREIGN KEY (`created_by_member_id`)
    REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

INSERT IGNORE INTO `roles` (`role_id`, `key_name`, `label`, `sort_order`) VALUES
  (1, 'theater_management', 'Theaterleitung',        1),
  (2, 'program_planning',   'Programmplanung',       2),
  (3, 'box_office',         'Kasse',                 3),
  (4, 'admission',          'Einlass',               4),
  (5, 'concessions_bar',    'Bar & Snacks',          5),
  (6, 'projectionists',     'Vorführung/Technik',    6),
  (7, 'marketing_events',   'Marketing & Events',    7),
  (8, 'accounting',         'Buchhaltung',           8);

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (1, 'dashboard.view'), (1, 'stats.view'), (1, 'employees.view'),
  (1, 'screenings.view'), (1, 'management.view'),
  (2, 'films.manage'), (2, 'screenings.manage'), (2, 'halls.view'),
  (2, 'planner.gantt'),
  (3, 'pos.use'), (3, 'bookings.create'), (3, 'bookings.cancel'),
  (3, 'vouchers.redeem'), (3, 'bookings.view'),
  (4, 'bookings.view'), (4, 'bookings.checkin'),
  (5, 'snacks.manage'), (5, 'bar.manage'), (5, 'lounge.packages'),
  (6, 'screenings.view'), (6, 'halls.status'), (6, 'sops.view'),
  (7, 'news.manage'), (7, 'specials.manage'), (7, 'events.manage'),
  (7, 'rss.manage'),
  (8, 'payments.view'), (8, 'invoices.view'), (8, 'receipts.preview'),
  (8, 'exports.csv'), (8, 'members.view');

-- G5-02 (C-04, Rev. 45): missing rights — idempotent.
-- guestbook.moderate is assigned to marketing_events (role 7).
-- The following rights are mgmt-only by design (global-admin short-circuit in
-- hat_recht()); they are intentionally NOT bound to any employee role:
-- system.manage, employees.manage, ai.manage, knowledge.manage, api.manage,
-- nextcloud.manage, containers.view.
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (7, 'guestbook.moderate');

-- Rev. 45 (G6-03): Employee-KI-Werkzeug – permission `ai.use` für ausgewählte Rollen
-- (Theaterleitung, Programmplanung, Kasse, Marketing & Events; mgmt hat es ohnehin).
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (1, 'ai.use'), (2, 'ai.use'), (3, 'ai.use'), (7, 'ai.use');

-- ---------------------------------------------------------------------------
-- Test & demo data (static parts – client order Rev. 30: ALL test data in
-- ONE file). Account-based data (users with runtime argon2id password hashes,
-- dynamic bookings, vouchers) is created by:  php app/cli/seed_all.php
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

-- Rev. 57: single-tenant deployment — the multi-tenant (Mandant), staff shift
-- (shifts), analytics (TagesKPI) and AI forecasting (Prognose) extensions were
-- removed. Existing databases keep their old tables harmlessly; no new data is
-- written to them.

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

-- Kasse role (`box_office`, roles ID 3) gets pos.use (idempotent guard)
INSERT INTO `role_permissions` (`role_id`, `permission`)
SELECT 3, 'pos.use' FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `role_permissions` WHERE `role_id` = 3 AND `permission` = 'pos.use'
);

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

-- links.use for every staff role (idempotent guard)
INSERT INTO `role_permissions` (`role_id`, `permission`)
SELECT pr.role_id, 'links.use' FROM `roles` pr
WHERE NOT EXISTS (
  SELECT 1 FROM `role_permissions` rr WHERE rr.role_id = pr.role_id AND rr.permission = 'links.use'
);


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
--   is created by: php app/cli/seed_all.php (Rev. 63 seeders).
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
-- Rev. 67 (WP3): accounting subpage (Buchungen / Rechnungswesen) —
-- the Buchhaltung role (roles 8) gets accounting.view; Admin (mgmt)
-- keeps access via the hat_rolle('mgmt') short-circuit. Idempotent guard.
-- ===========================================================================
INSERT INTO `role_permissions` (`role_id`, `permission`)
SELECT 8, 'accounting.view' FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `role_permissions` WHERE `role_id` = 8 AND `permission` = 'accounting.view'
);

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
--   timetracking.view   → all 8 employee roles (self clock-in/out in the
--                         Management-Interface "Zeiterfassung" page).
--   timetracking.manage → Theaterleitung (1) + Buchhaltung (8): clock for
--                         others + see all employees (mgmt short-circuits too).
--   accounting.export   → Buchhaltung (8): structured exports.
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (1, 'timetracking.view'), (1, 'timetracking.manage'),
  (2, 'timetracking.view'), (3, 'timetracking.view'),
  (4, 'timetracking.view'), (5, 'timetracking.view'),
  (6, 'timetracking.view'), (7, 'timetracking.view'),
  (8, 'timetracking.view'), (8, 'timetracking.manage'),
  (8, 'accounting.export');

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
-- Rev. 71: Cinema Control Center + extended RBAC permissions (idempotent)
--   * cinema_control    – mgmt-ONLY by design (no employee role is bound; the
--                         global-admin short-circuit in hat_recht() is the only
--                         grant — same pattern as system.manage/api.manage).
--   * hardware.manage   – theater_management (1), projectionists (6)
--   * chaos.inject      – projectionists (6)
--   * emergency.trigger – theater_management (1), projectionists (6)
--   * shift.handover    – theater_management (1), box_office (3)
--   * concessions.use   – box_office (3), concessions_bar (5)
--   * b2b.manage        – marketing_events (7)
--   * auditor.readonly  – accounting (8): render-only mode (darf_schreiben())
--   * tickets.scan      – admission (4): admin_scan gate queue
-- ===========================================================================
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (1, 'hardware.manage'), (1, 'emergency.trigger'), (1, 'shift.handover'),
  (3, 'shift.handover'), (3, 'concessions.use'),
  (4, 'tickets.scan'),
  (5, 'concessions.use'),
  (6, 'hardware.manage'), (6, 'chaos.inject'), (6, 'emergency.trigger'),
  (7, 'b2b.manage'),
  (8, 'auditor.readonly');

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
--   restaurant.manage → Theaterleitung (1) + Bar & Snacks (5); mgmt short-circuits.
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (1, 'restaurant.manage'), (5, 'restaurant.manage');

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
--   bar.manage    → Theaterleitung (1) + Bar & Snacks (5); mgmt short-circuits.
--   bar.preorders → Bar & Snacks (5): pickup queue handling.
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (1, 'bar.manage'), (5, 'bar.manage'), (5, 'bar.preorders');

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
--   floors.view   → Theaterleitung (1), Bar & Snacks (5), Vorführung/Technik (6)
--   floors.manage → Theaterleitung (1); mgmt short-circuits.
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (1, 'floors.view'), (1, 'floors.manage'), (5, 'floors.view'), (6, 'floors.view');

SELECT 'cinehausdb.sql OK (Rev. 84 S5a modes+zones)' AS status;

-- ===========================================================================
-- Rev. 84 (S6): management AI visibility scopes + Talk permission (guarded).
--   * wiki_articles.visibility enum(public|staff|mgmt|accounting) — the RAG
--     retrieval filters chunks by the caller's RBAC rights (S6c).
--   * talk.use → Theaterleitung (1), Kasse (3), Bar & Snacks (5), Technik (6).
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
      AND COLUMN_NAME = 'visibility') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `visibility`
     enum(''public'',''staff'',''mgmt'',''accounting'') NOT NULL DEFAULT ''public''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission`) VALUES
  (1, 'talk.use'), (3, 'talk.use'), (5, 'talk.use'), (6, 'talk.use');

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

-- Rev. 85 (S3c): seed 6 departments + 60 roles (bilingual labels). Remaps legacy IDs 1-8 in place.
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

INSERT INTO `roles` (`role_id`,`key_name`,`label`,`sort_order`,`department_id`,`label_de`,`label_en`) VALUES
(1,'super_admin','Super Admin',1,1,'Super-Admin','Super Admin'),
(2,'cinema_management','Cinema Management',2,1,'Kinoleitung','Cinema Management'),
(3,'duty_shift_supervisor','Duty Shift Supervisor',3,1,'Schichtleitung','Duty Shift Supervisor'),
(4,'administration','Administration',4,1,'Verwaltung','Administration'),
(5,'staff_trainer_onboarding','Staff Trainer & Onboarding',5,1,'Schulung & Onboarding','Staff Trainer & Onboarding'),
(6,'scheduling_planning','Scheduling & Planning',6,1,'Programmplanung','Scheduling & Planning'),
(7,'film_distributor_liaison','Film Distributor Liaison',7,1,'Verleih-Koordination','Film Distributor Liaison'),
(8,'accounting_finance','Accounting & Finance',8,1,'Buchhaltung & Finanzen','Accounting & Finance'),
(9,'cash_vault_control','Cash Vault Control',9,1,'Tresor & Kassenkontrolle','Cash Vault Control'),
(10,'audit_revenue_assurance','Audit & Revenue Assurance',10,1,'Revision & Erlössicherung','Audit & Revenue Assurance'),
(11,'procurement_purchasing','Procurement & Purchasing',11,1,'Einkauf & Beschaffung','Procurement & Purchasing'),
(12,'inventory_stock_control','Inventory & Stock Control',12,1,'Bestand & Lagerkontrolle','Inventory & Stock Control'),
(13,'data_privacy_compliance','Data Privacy & Compliance',13,1,'Datenschutz & Compliance','Data Privacy & Compliance'),
(14,'it_support','IT Support',14,1,'IT-Support','IT Support'),
(15,'marketing_campaigns','Marketing Campaigns',15,2,'Marketing-Kampagnen','Marketing Campaigns'),
(16,'digital_performance_marketing','Digital Performance Marketing',16,2,'Digitales Performance-Marketing','Digital Performance Marketing'),
(17,'loyalty_crm_manager','Loyalty & CRM Manager',17,2,'Treue- & CRM-Management','Loyalty & CRM Manager'),
(18,'pr_press_sponsorship','PR, Press & Sponsorship',18,2,'PR, Presse & Sponsoring','PR, Press & Sponsorship'),
(19,'live_events_premieres','Live Events & Premieres',19,2,'Live-Events & Premieren','Live Events & Premieres'),
(20,'b2b_corporate_events','B2B Corporate Events',20,2,'B2B-Firmenevents','B2B Corporate Events'),
(21,'school_education_coordinator','School & Education Coordinator',21,2,'Schul- & Bildungskoordination','School & Education Coordinator'),
(22,'artist_vip_relations','Artist & VIP Relations',22,2,'Künstler- & VIP-Betreuung','Artist & VIP Relations'),
(23,'accreditation_guestlist_desk','Accreditation & Guestlist Desk',23,2,'Akkreditierung & Gästeliste','Accreditation & Guestlist Desk'),
(24,'content_social_media','Content & Social Media',24,2,'Content & Social Media','Content & Social Media'),
(25,'customer_care_support','Customer Care & Support',25,2,'Kundenservice & Support','Customer Care & Support'),
(26,'ticketing_boxoffice','Ticketing & Box Office',26,3,'Kasse & Ticketing','Ticketing & Box Office'),
(27,'voucher_gift_desk','Voucher & Gift Desk',27,3,'Gutschein- & Geschenkservice','Voucher & Gift Desk'),
(28,'merch_fan_shop','Merch & Fan Shop',28,3,'Merch & Fan-Shop','Merch & Fan Shop'),
(29,'guest_service_ushers','Guest Service & Ushers',29,3,'Einlass & Gästebetreuung','Guest Service & Ushers'),
(30,'accessibility_inclusion_guide','Accessibility & Inclusion Guide',30,3,'Barrierefreiheit & Inklusion','Accessibility & Inclusion Guide'),
(31,'vip_inseat_service','VIP In-Seat Service',31,3,'VIP-Platzservice','VIP In-Seat Service'),
(32,'cloakroom_lost_found','Cloakroom & Lost & Found',32,3,'Garderobe & Fundsachen','Cloakroom & Lost & Found'),
(33,'youth_protection_compliance','Youth Protection Compliance',33,3,'Jugendschutz-Compliance','Youth Protection Compliance'),
(34,'restaurant_dining_service','Restaurant Dining Service',34,4,'Restaurant-Service','Restaurant Dining Service'),
(35,'kitchen_hot_food','Kitchen Hot Food',35,4,'Küche & Warmküche','Kitchen Hot Food'),
(36,'event_banquet_catering','Event Banquet Catering',36,4,'Event- & Bankett-Catering','Event Banquet Catering'),
(37,'backshop_bakery','Backshop & Bakery',37,4,'Backshop & Bäckerei','Backshop & Bakery'),
(38,'popcorn_nachos_production','Popcorn & Nachos Production',38,4,'Popcorn- & Nachos-Produktion','Popcorn & Nachos Production'),
(39,'bar_cocktail_lounge','Bar & Cocktail Lounge',39,4,'Bar & Cocktail-Lounge','Bar & Cocktail Lounge'),
(40,'cafe_dessert_gelato','Café, Dessert & Gelato',40,4,'Café, Dessert & Eis','Café, Dessert & Gelato'),
(41,'concessions_counter','Concessions Counter',41,4,'Snack- & Getränketheke','Concessions Counter'),
(42,'stewarding_dishwashing','Stewarding & Dishwashing',42,4,'Stewarding & Spülküche','Stewarding & Dishwashing'),
(43,'kids_birthday_animation','Kids Birthday & Animation',43,5,'Kindergeburtstag & Animation','Kids Birthday & Animation'),
(44,'arcade_vr_esports','Arcade, VR & Esports',44,5,'Arcade, VR & E-Sports','Arcade, VR & Esports'),
(45,'photo_souvenir_point','Photo & Souvenir Point',45,5,'Foto- & Souvenir-Point','Photo & Souvenir Point'),
(46,'projection_cinema_tech','Projection & Cinema Tech',46,6,'Vorführung & Kinotechnik','Projection & Cinema Tech'),
(47,'premium_format_imax_3d','Premium Format IMAX & 3D',47,6,'Premium-Formate IMAX & 3D','Premium Format IMAX & 3D'),
(48,'film_print_archive_courier','Film Print Archive & Courier',48,6,'Filmarchiv & Kurier','Film Print Archive & Courier'),
(49,'stage_live_event_tech','Stage & Live Event Tech',49,6,'Bühnen- & Eventtechnik','Stage & Live Event Tech'),
(50,'digital_signage_media_ops','Digital Signage & Media Ops',50,6,'Digital Signage & Medienbetrieb','Digital Signage & Media Ops'),
(51,'warehouse_logistics','Warehouse & Logistics',51,6,'Lager & Logistik','Warehouse & Logistics'),
(52,'quality_hygiene_officer','Quality & Hygiene Officer',52,6,'Qualität & Hygiene (HACCP)','Quality & Hygiene Officer'),
(53,'cleaning_housekeeping','Cleaning & Housekeeping',53,6,'Reinigung & Housekeeping','Cleaning & Housekeeping'),
(54,'waste_disposal_recycling','Waste Disposal & Recycling',54,6,'Entsorgung & Recycling','Waste Disposal & Recycling'),
(55,'facility_building_tech','Facility & Building Tech',55,6,'Gebäude- & Haustechnik','Facility & Building Tech'),
(56,'refrigeration_dispensing_tech','Refrigeration & Dispensing Tech',56,6,'Kühl- & Zapftechnik','Refrigeration & Dispensing Tech'),
(57,'upholstery_seating_carpentry','Upholstery, Seating & Carpentry',57,6,'Polsterei, Sitze & Schreinerei','Upholstery, Seating & Carpentry'),
(58,'parking_exterior_grounds','Parking & Exterior Grounds',58,6,'Parken & Außenanlagen','Parking & Exterior Grounds'),
(59,'fire_safety_first_aid','Fire Safety & First Aid',59,6,'Brandschutz & Erste Hilfe','Fire Safety & First Aid'),
(60,'security_access_control','Security & Access Control',60,6,'Security & Zutrittskontrolle','Security & Access Control')
ON DUPLICATE KEY UPDATE `key_name`=VALUES(`key_name`),`label`=VALUES(`label`),`sort_order`=VALUES(`sort_order`),`department_id`=VALUES(`department_id`),`label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`);

-- Rev. 85 (S3d): role -> permission bindings (union engine base). super_admin uses mgmt short-circuit.
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
(2,'management.view'),(2,'stats.view'),(2,'screenings.manage'),(2,'employees.view'),
(3,'pos.manage'),(3,'shift.handover'),(3,'employees.view'),(3,'floors.view'),
(4,'employees.manage'),(4,'iam.manage'),(4,'employees.view'),
(5,'employees.view'),(5,'knowledge.manage'),
(6,'screenings.manage'),(6,'planner.gantt'),(6,'films.manage'),
(7,'films.manage'),(7,'stats.view'),
(8,'accounting.view'),(8,'accounting.manage'),(8,'receipts.preview'),
(9,'pos.manage'),(9,'accounting.view'),
(10,'auditor.readonly'),(10,'stats.view'),
(11,'services.manage'),(11,'erp.manage'),
(12,'snacks.manage'),(12,'erp.manage'),
(13,'system.manage'),(13,'auditor.readonly'),
(14,'system.manage'),(14,'services.manage'),(14,'api.manage'),
(15,'news.manage'),(15,'specials.manage'),
(16,'news.manage'),(16,'stats.view'),
(17,'loyalty.manage'),(17,'bookings.view'),
(18,'news.manage'),(18,'gallery.manage'),
(19,'specials.manage'),(19,'screenings.manage'),
(20,'b2b.manage'),(20,'organization.manage'),
(21,'b2b.manage'),(21,'organization.manage'),
(22,'bookings.view'),(22,'specials.manage'),
(23,'bookings.checkin'),(23,'tickets.scan'),
(24,'news.manage'),(24,'gallery.manage'),
(25,'bookings.view'),(25,'guestbook.moderate'),
(26,'pos.use'),(26,'bookings.view'),
(27,'vouchers.redeem'),(27,'bookings.view'),
(28,'fanshop.manage'),(28,'fanshop.use'),
(29,'tickets.scan'),(29,'bookings.checkin'),
(30,'tickets.scan'),(30,'bookings.view'),
(31,'restaurant.manage'),(31,'bar.preorders'),
(32,'bookings.view'),
(33,'tickets.scan'),(33,'auditor.readonly'),
(34,'restaurant.manage'),(34,'pos.use'),
(35,'restaurant.manage'),
(36,'restaurant.manage'),(36,'b2b.manage'),
(37,'snacks.manage'),(37,'restaurant.manage'),
(38,'snacks.manage'),
(39,'bar.manage'),(39,'pos.use'),
(40,'snacks.manage'),(40,'bar.manage'),
(41,'concessions.use'),(41,'pos.use'),
(42,'restaurant.manage'),
(43,'specials.manage'),(43,'bookings.view'),
(44,'fanshop.use'),(44,'pos.use'),
(45,'gallery.manage'),(45,'fanshop.use'),
(46,'hardware.manage'),(46,'cinema_control'),
(47,'hardware.manage'),(47,'halltech.manage'),
(48,'films.manage'),
(49,'hardware.manage'),(49,'specials.manage'),
(50,'gallery.manage'),(50,'hardware.manage'),
(51,'snacks.manage'),(51,'erp.manage'),
(52,'auditor.readonly'),(52,'restaurant.manage'),
(53,'floors.view'),
(54,'floors.view'),
(55,'hardware.manage'),(55,'floors.manage'),
(56,'hardware.manage'),(56,'bar.manage'),
(57,'hardware.manage'),
(58,'floors.view'),
(59,'emergency.trigger'),(59,'floors.manage'),
(60,'emergency.trigger'),(60,'tickets.scan');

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
