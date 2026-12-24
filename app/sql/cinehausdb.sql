-- ---------------------------------------------------------------------------
-- CINEHAUS – CONSOLIDATED FULL SCHEMA (Rev. 39)
--
-- THIS single file replaces ALL former migration files:
--   kino.sql/cinehausdb.sql (Rev. 8) + news_tabelle.sql (Rev. 17)
--   + rev24_zahlungen_rechnungen.sql + rev25_kunde_neu.sql
--   + rev26_bar_lounge_standort.sql + rev27_mitglieder.sql
--   + rev29_sicherheit.sql + ki_aktivieren.sql
-- Rev. 39 adds: PersonalRolle/RolleRecht/MitarbeiterRolle (IAM RBAC),
--   MailOutbox (mail queue), Zahlung offline provider + status.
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

CREATE DATABASE IF NOT EXISTS `cinodamenDB`
  DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;
USE `cinodamenDB`;

-- ---------------------------------------------------------------------------
-- Film (end state incl. Rev. 4 Aktiv, Rev. 8 Beschreibung/Format/Sprache/Premiere,
--       Rev. 11.1 A4 Poster/Trailer, Rev. 24 EN title/description)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Film` (
  `ID_Film`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Titel`       varchar(110) NOT NULL,
  `Genre`       varchar(25)  NOT NULL,
  `FSK`         int(11)      NOT NULL,
  `Laenge`      varchar(25)  NOT NULL,
  `LogenPreis`  DECIMAL(10,2) NOT NULL,
  `Preis`       DECIMAL(10,2) NOT NULL,
  `Aktiv`       tinyint(1)   NOT NULL DEFAULT 1,          -- Rev. 4: Soft-Delete
  `Beschreibung` text        NULL,                        -- Rev. 8: Kurzbeschreibung
  `Format`      enum('2D','3D') NOT NULL DEFAULT '2D',    -- Rev. 8: Format-Tag
  `Sprache`     enum('DE','OV') NOT NULL DEFAULT 'DE',    -- Rev. 8: DE=synchron, OV=Original
  `Premiere`    date         NULL,                        -- Rev. 8: offizieller Start
  `Trailer`     varchar(255) NULL,                        -- Rev. 8 (Phase 3.3): Trailer-URL (YouTube, DE) · DEPRECATED (Rev. 24/45): Web-UI entfernt, nur noch API-Lesefeld (film-Endpunkt)
  `TrailerEnUrl` varchar(255) NULL,                       -- Rev. 11.1 (A4): englischer Trailer (YouTube) · DEPRECATED (Rev. 24/45), siehe Trailer
  `PosterUrl`   varchar(255) NULL,                        -- Rev. 11.1 (A4): real poster (TMDB/upload); empty = generator SVG
  `TitelEn`     varchar(110) NULL,                        -- Rev. 24 (i18n): English title (DE fallback)
  `BeschreibungEn` text       NULL,                       -- Rev. 24 (i18n): English description
  PRIMARY KEY (`ID_Film`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTERs für Rev. 11.1 (A4): TrailerEnUrl + PosterUrl (Bestands-DBs)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'TrailerEnUrl') = 0,
  'ALTER TABLE `Film` ADD COLUMN `TrailerEnUrl` varchar(255) NULL AFTER `Trailer`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'PosterUrl') = 0,
  'ALTER TABLE `Film` ADD COLUMN `PosterUrl` varchar(255) NULL AFTER `TrailerEnUrl`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 24 (i18n): guarded ALTERs for TitelEn/BeschreibungEn (legacy databases)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'TitelEn') = 0,
  'ALTER TABLE `Film` ADD COLUMN `TitelEn` varchar(110) NULL AFTER `PosterUrl`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'BeschreibungEn') = 0,
  'ALTER TABLE `Film` ADD COLUMN `BeschreibungEn` text NULL AFTER `Beschreibung`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Guarded ALTERs for legacy databases (fresh installs: columns already exist)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'Aktiv') = 0,
  'ALTER TABLE `Film` ADD COLUMN `Aktiv` tinyint(1) NOT NULL DEFAULT 1 AFTER `LogenPreis`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'Beschreibung') = 0,
  'ALTER TABLE `Film` ADD COLUMN `Beschreibung` text NULL AFTER `Aktiv`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'Format') = 0,
  'ALTER TABLE `Film` ADD COLUMN `Format` enum(''2D'',''3D'') NOT NULL DEFAULT ''2D'' AFTER `Beschreibung`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'Sprache') = 0,
  'ALTER TABLE `Film` ADD COLUMN `Sprache` enum(''DE'',''OV'') NOT NULL DEFAULT ''DE'' AFTER `Format`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'Premiere') = 0,
  'ALTER TABLE `Film` ADD COLUMN `Premiere` date NULL AFTER `Sprache`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'Trailer') = 0,
  'ALTER TABLE `Film` ADD COLUMN `Trailer` varchar(255) NULL AFTER `Premiere`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Seed: legacy films (Rev. 1/2) – fixed IDs, re-import harmless
INSERT IGNORE INTO `Film` (`ID_Film`, `Titel`, `Genre`, `FSK`, `Laenge`, `LogenPreis`, `Preis`) VALUES
(1, 'Die Schöne und das Biest', 'Fantasy, Abenteuer', 6,  '130 Minuten', 12, 9),
(2, 'Fast & Furious 8',         'Action, Krimi',      12, '136 Minuten', 12, 9),
(3, 'Ghost in the Shell',       'Thriller, Sci-Fi',   16, '107 Minuten', 12, 9),
(4, 'Life',                     'Sci-Fi, Thriller',   16, '105 Minuten', 12, 9),
(5, 'Kong: Skull Island',       'Abenteuer, Action',  12, '119 Minuten', 12, 9),
(6, 'The Boss Baby',            'Animation',           6,  '97 Minuten',  12, 9);

-- Backfill format/language tags for legacy films (only if Premiere never set)
UPDATE `Film` SET `Format` = '2D', `Sprache` = 'DE', `Premiere` = '2017-03-02' WHERE `ID_Film` = 1 AND `Premiere` IS NULL;
UPDATE `Film` SET `Format` = '2D', `Sprache` = 'OV', `Premiere` = '2017-04-13' WHERE `ID_Film` = 2 AND `Premiere` IS NULL;
UPDATE `Film` SET `Format` = '3D', `Sprache` = 'OV', `Premiere` = '2017-03-16' WHERE `ID_Film` = 3 AND `Premiere` IS NULL;
UPDATE `Film` SET `Format` = '2D', `Sprache` = 'OV', `Premiere` = '2017-04-13' WHERE `ID_Film` = 4 AND `Premiere` IS NULL;
UPDATE `Film` SET `Format` = '3D', `Sprache` = 'DE', `Premiere` = '2017-03-09' WHERE `ID_Film` = 5 AND `Premiere` IS NULL;
UPDATE `Film` SET `Format` = '3D', `Sprache` = 'DE', `Premiere` = '2017-03-30' WHERE `ID_Film` = 6 AND `Premiere` IS NULL;

-- Trailers of legacy films (moved from old start page to film detail page,
-- Phase 3.3). Only set if none entered yet.
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=XP6FEDUc7RQ' WHERE `ID_Film` = 1 AND (`Trailer` IS NULL OR `Trailer` = '');
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=6A8aSTPeQKM' WHERE `ID_Film` = 2 AND (`Trailer` IS NULL OR `Trailer` = '');
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=6gpr1fe9rtU' WHERE `ID_Film` = 3 AND (`Trailer` IS NULL OR `Trailer` = '');
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=nafe857DJJw' WHERE `ID_Film` = 4 AND (`Trailer` IS NULL OR `Trailer` = '');
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=OZI456zhMz4' WHERE `ID_Film` = 5 AND (`Trailer` IS NULL OR `Trailer` = '');
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=YcSc0Zq9RmE' WHERE `ID_Film` = 6 AND (`Trailer` IS NULL OR `Trailer` = '');

-- Seed: current films (Rev. 8, Phase 2.1) – film 10 is the upcoming premiere
INSERT IGNORE INTO `Film`
  (`ID_Film`, `Titel`, `Genre`, `FSK`, `Laenge`, `LogenPreis`, `Preis`, `Aktiv`, `Beschreibung`, `Format`, `Sprache`, `Premiere`) VALUES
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
CREATE TABLE IF NOT EXISTS `Saal` (
  `ID_Saal` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`    varchar(25) DEFAULT NULL,
  `Typ`     enum('gross','klein','imax','lounge','club') NOT NULL DEFAULT 'klein',
  `Formate` enum('2D','2D+3D') NOT NULL DEFAULT '2D',   -- Rev. 20: 3D-Fähigkeit je Saal (Rot + IMAX)
  PRIMARY KEY (`ID_Saal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add hall-type column / extend enum for legacy databases (idempotent):
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Saal' AND COLUMN_NAME = 'Typ') = 0,
  'ALTER TABLE `Saal` ADD COLUMN `Typ` enum(''gross'',''klein'',''imax'',''lounge'',''club'') NOT NULL DEFAULT ''klein'' AFTER `Name`',
  'ALTER TABLE `Saal` MODIFY `Typ` enum(''gross'',''klein'',''imax'',''lounge'',''club'') NOT NULL DEFAULT ''klein'''));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 20: add formats column (2D vs. 2D+3D) for legacy databases.
-- (Must run AFTER the type ALTER: AFTER `Typ` requires the type column.)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Saal' AND COLUMN_NAME = 'Formate') = 0,
  'ALTER TABLE `Saal` ADD COLUMN `Formate` enum(''2D'',''2D+3D'') NOT NULL DEFAULT ''2D'' AFTER `Typ`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 9 halls (colour names, Rev. 20): IDs 1 (Rot), 2 (Blau), 7 (Violett = IMAX) large
-- (80 seats; Rot AND IMAX run 2D+3D), IDs 3–6 small (30 seats),
-- IDs 8–9 luxury lounges Gold/Platin (25 seats, events only).
INSERT IGNORE INTO `Saal` (`ID_Saal`, `Name`, `Typ`) VALUES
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
UPDATE `Saal` SET `Name` = 'Rot',    `Typ` = 'gross' WHERE `ID_Saal` = 1;
UPDATE `Saal` SET `Name` = 'Blau',   `Typ` = 'gross' WHERE `ID_Saal` = 2;
UPDATE `Saal` SET `Name` = 'Grün',   `Typ` = 'klein' WHERE `ID_Saal` = 3;
UPDATE `Saal` SET `Name` = 'Gelb',   `Typ` = 'klein' WHERE `ID_Saal` = 4;
UPDATE `Saal` SET `Name` = 'Orange', `Typ` = 'klein' WHERE `ID_Saal` = 5;
UPDATE `Saal` SET `Name` = 'Türkis', `Typ` = 'klein' WHERE `ID_Saal` = 6;

-- Rev. 20: type backfill for the special halls + 2D/3D capability (idempotent).
--   Hall 1 Rot:            large hall, additionally 3D-capable (2D + 3D)
--   Hall 7 Violett:        IMAX hall (large, 2D + 3D)
--   Halls 8/9 Gold/Platin: luxury lounges (25 recliner seats, events only)
UPDATE `Saal` SET `Typ` = 'imax'   WHERE `ID_Saal` = 7;
UPDATE `Saal` SET `Typ` = 'lounge' WHERE `ID_Saal` IN (8, 9);
UPDATE `Saal` SET `Formate` = '2D+3D' WHERE `ID_Saal` IN (1, 7);
UPDATE `Saal` SET `Formate` = '2D'    WHERE `ID_Saal` NOT IN (1, 7);

-- ---------------------------------------------------------------------------
-- Seat class: seat categories cheap → expensive (Rev. 2)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Sitzklasse` (
  `ID_Klasse` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`      varchar(30)   NOT NULL,
  `Preis`     decimal(6,2)  NOT NULL,
  `Farbe`     char(7)       NOT NULL DEFAULT '#0d6efd',
  PRIMARY KEY (`ID_Klasse`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `Sitzklasse` (`ID_Klasse`, `Name`, `Preis`, `Farbe`) VALUES
(1, 'Standard', 8.50,  '#0d6efd'),
(2, 'Komfort',  11.00, '#198754'),
(3, 'Loge',     15.00, '#fd7e14'),
(4, 'Lounge',   25.00, '#b8860b');   -- Rev. 11/A3: luxury lounge halls (recliner)

-- ---------------------------------------------------------------------------
-- Special (Rev. 8, Phase 2.2): specials & deals from ONE data basis
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Special` (
  `ID`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`         varchar(100) NOT NULL,
  `Beschreibung` text         NULL,
  `Kategorie`    enum('special','deal','event') NOT NULL DEFAULT 'special',  -- Rev. 21: + event
  `ID_Film`      bigint(20) UNSIGNED NULL,                        -- Rev. 21: Film-Verknüpfung (Events)
  `Aktiv`        tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 21 (R1): extend category enum by 'event' + add ID_Film column/FK for
-- legacy databases (idempotent; FK only after the column ALTER).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Special'
     AND COLUMN_NAME = 'Kategorie' AND COLUMN_TYPE NOT LIKE '%event%') > 0,
  'ALTER TABLE `Special` MODIFY `Kategorie` enum(''special'',''deal'',''event'') NOT NULL DEFAULT ''special''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Special' AND COLUMN_NAME = 'ID_Film') = 0,
  'ALTER TABLE `Special` ADD COLUMN `ID_Film` bigint(20) UNSIGNED NULL AFTER `Kategorie`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Special'
     AND CONSTRAINT_NAME = 'FK_Special_Film') = 0,
  'ALTER TABLE `Special` ADD CONSTRAINT `FK_Special_Film`
     FOREIGN KEY (`ID_Film`) REFERENCES `Film` (`ID_Film`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `Special` (`ID`, `Name`, `Beschreibung`, `Kategorie`, `Aktiv`) VALUES
(1, 'Preview-Vorpremieren', 'Sehen Sie die neuen Highlights several Tage vor dem offiziellen Start – exklusiv bei uns im CINEHAUS.', 'special', 1),
(2, 'Kinderkino', 'Filmnachmittage für die ganze Familie: kindgerechte Filme, Popcorn und Saft im Ticketpreis enthalten.', 'special', 1),
(3, 'Seniorenkino', 'Mittwochs 14 Uhr: ruhiger Nachmittag, ermäßigter Eintritt, heiße Getränke im Preis enthalten.', 'special', 1),
(4, 'Mittwochs-Überraschung', 'Jeden Mittwoch ein Überraschungsfilm – 1× Popcorn und 1× Getränk für nur 5,60 €!', 'deal', 1),
(5, 'Studenten & Azubis', 'Mit gültigem Ausweis 20 % Rabatt auf alle Standard-Tickets – an der Kinokasse einlösbar.', 'deal', 1),
(6, 'Familien-Deal', 'An allen Spieltagen: 4 Kinotickets für den Preis von 3 – einfach an der Kasse zeigen.', 'deal', 1);

-- Seed: Rev. 21 (R1) – ONE-OFF special screenings („event") linked to a film.
-- Possible in large hall, small hall AND luxury lounge (lounge only via special).
INSERT IGNORE INTO `Special` (`ID`, `Name`, `Beschreibung`, `Kategorie`, `ID_Film`, `Aktiv`) VALUES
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
-- are seeded further below, AFTER the `Auffuehrung` table has been created.
-- (Rev. 30 order fix: the old position inserted into a table that did not
-- exist yet on fresh installs.)

-- Rev. 21 (R5): trailer URLs for current films (all IDs verified via YouTube
-- oEmbed / Piped search API; only set while the field is still empty).
-- Films 8/9: official trailer (EN audio) in the DE field → one button; EN field stays empty.
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=58UIDGaVZzs',
                  `TrailerEnUrl` = 'https://www.youtube.com/watch?v=2W4E6N_Ci0M'
 WHERE `ID_Film` = 7 AND (`Trailer` IS NULL OR `Trailer` = '');
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=73_1biulkYk'
 WHERE `ID_Film` = 8 AND (`Trailer` IS NULL OR `Trailer` = '');
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=LEjhY15eCx0'
 WHERE `ID_Film` = 9 AND (`Trailer` IS NULL OR `Trailer` = '');
UPDATE `Film` SET `Trailer` = 'https://www.youtube.com/watch?v=2JZXCoR3bPc',
                  `TrailerEnUrl` = 'https://www.youtube.com/watch?v=7p_CJxjzH88'
 WHERE `ID_Film` = 10 AND (`Trailer` IS NULL OR `Trailer` = '');

-- (The Rev. 21/30 RSS `Konfiguration` seeds live in the Konfiguration section
--  below: they must run AFTER the table exists AND after the `Wert` column was
--  widened to TEXT – the rss_quellen JSON exceeds varchar(255). Importing them
--  here broke fresh installs with ERROR 1146 / data-too-long.)

-- ---------------------------------------------------------------------------
-- User (Rev. 4, FR-1/FR-2): argon2id hash, role. Rev. 30 (client order):
--   * Email becomes OPTIONAL – administrators/employees log in with their
--     USERNAME only (no email required); customers still register with email
--   * role enum extended by 'mitarbeiter' (employee, below 'mgmt')
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Benutzer` (
  `ID_Benutzer` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Email`       varchar(254) NULL,
  `Name`        varchar(150) DEFAULT NULL,
  `PassHash`    varchar(255) NOT NULL,
  `Rolle`       enum('kunde','mgmt','mitarbeiter') NOT NULL DEFAULT 'kunde',
  `Aktiv`       tinyint(1)   NOT NULL DEFAULT 1,
  `CreatedAt`   datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Benutzer`),
  UNIQUE KEY `UQ_Benutzer_Email` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 30: guarded ALTERs for legacy databases (nullable email + new role)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
     AND COLUMN_NAME = 'Email' AND IS_NULLABLE = 'NO') > 0,
  'ALTER TABLE `Benutzer` MODIFY `Email` varchar(254) NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
     AND COLUMN_NAME = 'Rolle' AND COLUMN_TYPE NOT LIKE '%mitarbeiter%') > 0,
  'ALTER TABLE `Benutzer` MODIFY `Rolle` enum(''kunde'',''mgmt'',''mitarbeiter'') NOT NULL DEFAULT ''kunde''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- LoginVersuch (Rev. 4, FR-2): rate limiting for login attempts
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `LoginVersuch` (
  `ID`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Email` varchar(254) NOT NULL,
  `IP`    varchar(45)  NOT NULL,
  `Erfolg` tinyint(1)  NOT NULL DEFAULT 0,
  `Zeit`  datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  KEY `IDX_LoginVersuch_Email_Zeit` (`Email`, `Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- AenderungsLog (Rev. 4, FR-4): audit log
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `AenderungsLog` (
  `ID`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Zeit`        datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ID_Benutzer` bigint(20) UNSIGNED DEFAULT NULL,
  `Aktion`      varchar(100) NOT NULL,
  `Objekt`      varchar(150) DEFAULT NULL,
  `Detail`      text,
  PRIMARY KEY (`ID`),
  KEY `IDX_AenderungsLog_Zeit` (`Zeit`),
  CONSTRAINT `FK_AenderungsLog_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Konfiguration (Rev. 6): central, admin-editable settings
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Konfiguration` (
  `Schlüssel`    varchar(64)  NOT NULL,
  `Wert`         varchar(255) NOT NULL,
  `Beschreibung` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`Schlüssel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('paar_zuschlag', '4.00', 'Zuschlag in EUR pro Pärchensitz (wird auf den Sitzklassen-Preis aufgeschlagen)');

-- ---------------------------------------------------------------------------
-- Rev. 9 (P9/P10): AI integration – defaults + KiLog (docs: docs/02_architecture_and_design/02_data_model.md)
-- ---------------------------------------------------------------------------
-- Widen the value column to TEXT idempotently (for long ki_system_prompts):
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Konfiguration'
     AND COLUMN_NAME = 'Wert' AND DATA_TYPE = 'varchar') = 1,
  'ALTER TABLE `Konfiguration` MODIFY `Wert` TEXT NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 21 (R4) / Rev. 30: RSS configuration for the news page (admin-editable
-- under System → General settings). Rev. 30 (client order): the legacy single
-- feed (tagesschau) is REMOVED and the verified DE/EN cinema+series feed list
-- below is integrated. ON DUPLICATE KEY UPDATE forces the new list on existing
-- installations (old feeds deleted); admin edits afterwards stay until the
-- next re-import of this file. Placed here (after CREATE + TEXT widening) so
-- fresh installs work – do not move it back above the Konfiguration section.
INSERT INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('news_rss_url',   '', 'LEGACY (Rev. 21) single feed URL – emptied in Rev. 30 (old feed removed)'),
  ('news_rss_aktiv', '1', 'Rev. 21: RSS section on the news page on/off')
ON DUPLICATE KEY UPDATE `Wert` = VALUES(`Wert`);

-- Rev. 30: verified feed sources (checked Dec 2026, all confirmed live):
--   DE: Serienjunkies.de, KINO.de, KINOFANS.com, Filmdienst.de
--   EN: Variety, The Hollywood Reporter, Deadline
-- (FILMSTARTS.de currently offers NO public RSS feed – all common paths return
--  404; German coverage is carried by the four DE feeds above. See
--  docs/01_project_requirements/requirement_rev30_employees_management_pos.md)
INSERT INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('rss_quellen',
   '[{"id":1,"name":"Serienjunkies.de – News (DE)","url":"https://www.serienjunkies.de/rss/news.xml","aktiv":true},{"id":2,"name":"KINO.de – Film- und Kino-News (DE)","url":"https://www.kino.de/rss/movienews","aktiv":true},{"id":3,"name":"KINOFANS.com – News (DE)","url":"https://kinofans.com/category/news/feed/","aktiv":true},{"id":4,"name":"Filmdienst – Magazin (DE)","url":"https://www.filmdienst.de/rss/magazin","aktiv":true},{"id":5,"name":"Variety (EN)","url":"https://variety.com/feed/","aktiv":true},{"id":6,"name":"The Hollywood Reporter (EN)","url":"https://www.hollywoodreporter.com/feed/","aktiv":true},{"id":7,"name":"Deadline (EN)","url":"https://deadline.com/feed/","aktiv":true}]',
   'Rev. 30: RSS feed sources (JSON; admin-editable under System → General)'),
  ('rss_quellen_zusatz', '[]', 'Rev. 30: extra source list retired – all feeds live in rss_quellen')
ON DUPLICATE KEY UPDATE `Wert` = VALUES(`Wert`);

-- AI defaults (admin-editable under Administration → AI; keys stay env references).
-- Rev. 11 (client order): ki_aktiv is ACTIVE by default ('1'); the kill switch
-- stays available under Administration → AI at any time. (The former helper file
-- ki_aktivieren.sql was merged into this file in Rev. 30.)
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('ki_aktiv',       '1',                           'KI global an/aus (Not-Aus-Schalter; Default an)'),
  -- Rev. 48: keine Voreinstellungen mehr – Betreiber trägt Endpoint und Modell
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
-- for the KiLog cost estimate (USD per 1M tokens) and retention defaults for
-- app/cli/prune.php. Registry is optional: empty/invalid JSON falls back to
-- the ki_* / comfyui_* keys (see app/includes/ai.php ki_provider_registry()).
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('ai_provider',
   '{"chat":[{"name":"ki_endpoint","typ":"extern"}],"embeddings":[],"image":[{"name":"auto","typ":"lokal"}]}',
   'Rev. 45: Provider-Registry (JSON) chat/embeddings/image; leer = Fallback auf ki_* / comfyui_*'),
  ('ki_preis_1m_ein', '0', 'Rev. 45: Preis je 1M Input-Tokens in USD (KiLog-Kostenschätzung, 0 = ohne)'),
  ('ki_preis_1m_aus', '0', 'Rev. 45: Preis je 1M Output-Tokens in USD (KiLog-Kostenschätzung, 0 = ohne)'),
  ('retention_kilog_tage', '90', 'Rev. 45: Aufbewahrung KiLog in Tagen (cli/prune.php)'),
  ('retention_api_tage',   '30', 'Rev. 45: Aufbewahrung ApiZugriff in Tagen (cli/prune.php)'),
  ('retention_login_tage', '30', 'Rev. 45: Aufbewahrung LoginVersuch in Tagen (cli/prune.php)'),
  ('retention_chat_tage',  '30', 'Rev. 45: Aufbewahrung ChatNachricht in Tagen (cli/prune.php)');

INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('ai_rate_limit_pro_min', '60', 'Rev. 45: Rate-Limit KI-Endpunkte (Aufrufe pro Minute je IP; api/ai.php)'),
  ('retention_idem_tage',   '1',  'Rev. 45: Aufbewahrung ApiIdempotenz (Idempotency-Keys) in Tagen (cli/prune.php)'),
  ('rag_cache_ttl_sek',     '300', 'Rev. 45: RAG-TTL-Cache in Sekunden (0 = aus; includes/rag.php)');

CREATE TABLE IF NOT EXISTS `KiLog` (
  `ID_KiLog`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Zeit`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Zweck`      enum('chat','embed','playground') NOT NULL,
  `Modell`     varchar(120) NOT NULL,
  `Tokens_in`  int NOT NULL DEFAULT 0,
  `Tokens_out` int NOT NULL DEFAULT 0,
  `Dauer_ms`   int NOT NULL DEFAULT 0,
  `Fehler`     varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ID_KiLog`),
  KEY `IDX_KiLog_Zeit` (`Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chat history of the cinema-bot widget (Rev. 9, phase P12):
CREATE TABLE IF NOT EXISTS `ChatNachricht` (
  `ID_Chat`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Session_ID`  char(64) NOT NULL,                        -- PHP-Session (Gäste + Eingeloggte)
  `ID_Benutzer` bigint(20) UNSIGNED DEFAULT NULL,         -- reserviert für Konto-Bindung
  `Rolle`       enum('system','user','assistant') NOT NULL,
  `Inhalt`      text NOT NULL,
  `Erstellt`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Chat`),
  KEY `IDX_Chat_Session` (`Session_ID`, `Erstellt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- gaestebuch (guest book / reviews)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gaestebuch` (
  `id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(150) DEFAULT NULL,
  `mail` varchar(100) DEFAULT NULL,
  `text` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Rev. 46 (M4): film ratings & reviews moderation (gaestebuch extension)
--   * ID_Film / ID_Benutzer / Bewertung / Erstellt — re-declared guarded so the
--     single schema file stays self-sufficient (03_archive_migration.sql adds
--     the same columns with ADD COLUMN IF NOT EXISTS — both are idempotent)
--   * Status enum('pending','approved','rejected') — default 'pending';
--     pre-existing rows are set to 'approved' ONCE when the column is added
--   * UQ_Gaestebuch_UserFilm (ID_Film, ID_Benutzer) — one rating per user/film
--   * IDX_Gaestebuch_Film_Status — aggregate queries (approved rows only)
-- ---------------------------------------------------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND COLUMN_NAME = 'ID_Film') = 0,
  'ALTER TABLE `gaestebuch` ADD COLUMN `ID_Film` bigint(20) UNSIGNED NULL AFTER `text`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND COLUMN_NAME = 'ID_Benutzer') = 0,
  'ALTER TABLE `gaestebuch` ADD COLUMN `ID_Benutzer` bigint(20) UNSIGNED NULL AFTER `ID_Film`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND COLUMN_NAME = 'Bewertung') = 0,
  'ALTER TABLE `gaestebuch` ADD COLUMN `Bewertung` tinyint(3) UNSIGNED NULL AFTER `ID_Benutzer`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND COLUMN_NAME = 'Erstellt') = 0,
  'ALTER TABLE `gaestebuch` ADD COLUMN `Erstellt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `Bewertung`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Status column + one-time approval of pre-existing (legacy/seeded) rows.
SET @had_status = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
    AND COLUMN_NAME = 'Status');
SET @sql = IF(@had_status = 0,
  'ALTER TABLE `gaestebuch` ADD COLUMN `Status` enum(''pending'',''approved'',''rejected'') NOT NULL DEFAULT ''pending'' AFTER `Erstellt`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(@had_status = 0, 'UPDATE `gaestebuch` SET `Status` = ''approved''', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- One rating per user per film (NULL pairs stay unconstrained → legacy rows OK).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND INDEX_NAME = 'UQ_Gaestebuch_UserFilm') = 0,
  'ALTER TABLE `gaestebuch` ADD UNIQUE KEY `UQ_Gaestebuch_UserFilm` (`ID_Film`,`ID_Benutzer`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND INDEX_NAME = 'IDX_Gaestebuch_Film_Status') = 0,
  'ALTER TABLE `gaestebuch` ADD KEY `IDX_Gaestebuch_Film_Status` (`ID_Film`,`Status`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- Auffuehrung (screenings; end state incl. Rev. 8 ID_Special → Special, nullable FK)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Auffuehrung` (
  `ID_Auffuehrung` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Datum`  date NOT NULL,
  `Uhrzeit` time NOT NULL,
  `ID_Saal` bigint(20) UNSIGNED DEFAULT NULL,
  `ID_Film` bigint(20) UNSIGNED DEFAULT NULL,
  `ID_Special` bigint(20) UNSIGNED DEFAULT NULL,   -- Rev. 8: Special/Deal-Zuordnung
  PRIMARY KEY (`ID_Auffuehrung`),
  KEY `IDX_Auffuehrung_Film` (`ID_Film`),
  KEY `IDX_Auffuehrung_Special` (`ID_Special`),
  CONSTRAINT `FK_Auffuehrung_Film` FOREIGN KEY (`ID_Film`) REFERENCES `Film` (`ID_Film`),
  CONSTRAINT `FK_Auffuehrung_Saal` FOREIGN KEY (`ID_Saal`) REFERENCES `Saal` (`ID_Saal`),
  CONSTRAINT `FK_Auffuehrung_Special` FOREIGN KEY (`ID_Special`) REFERENCES `Special` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTER for legacy databases (add column + FK)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Auffuehrung' AND COLUMN_NAME = 'ID_Special') = 0,
  'ALTER TABLE `Auffuehrung` ADD COLUMN `ID_Special` bigint(20) UNSIGNED NULL AFTER `ID_Film`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Auffuehrung'
     AND CONSTRAINT_NAME = 'FK_Auffuehrung_Special') = 0,
  'ALTER TABLE `Auffuehrung` ADD CONSTRAINT `FK_Auffuehrung_Special`
     FOREIGN KEY (`ID_Special`) REFERENCES `Special` (`ID`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Auffuehrung'
     AND INDEX_NAME = 'IDX_Auffuehrung_Special') = 0,
  'ALTER TABLE `Auffuehrung` ADD KEY `IDX_Auffuehrung_Special` (`ID_Special`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Seed: legacy screenings (Rev. 1). The 2017 demo dates are moved once to
-- the coming week so the program stays lively.
INSERT IGNORE INTO `Auffuehrung` (`ID_Auffuehrung`, `Datum`, `Uhrzeit`, `ID_Saal`, `ID_Film`) VALUES
(1, '2017-04-18', '11:15:00', 1, 1),
(2, '2017-04-18', '11:15:00', 2, 6),
(3, '2017-04-18', '14:00:00', 1, 2),
(4, '2017-04-18', '23:00:00', 2, 4),
(5, '2017-04-18', '23:00:00', 1, 5);

UPDATE `Auffuehrung`
   SET `Datum` = DATE_ADD(CURDATE(), INTERVAL ((`ID_Auffuehrung` - 1) % 7) DAY)
 WHERE `Datum` = '2017-04-18';

-- Seed: screenings of the new films (Rev. 8) – dates relative to import day
INSERT IGNORE INTO `Auffuehrung` (`ID_Auffuehrung`, `Datum`, `Uhrzeit`, `ID_Saal`, `ID_Film`, `ID_Special`) VALUES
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
INSERT IGNORE INTO `Auffuehrung` (`ID_Auffuehrung`, `Datum`, `Uhrzeit`, `ID_Saal`, `ID_Film`, `ID_Special`) VALUES
(15, '2026-12-12', '19:00:00', 1, 10, 1),
(16, '2026-12-14', '20:00:00', 2, 10, 1),
(17, '2026-12-16', '18:00:00', 1, 10, 1);

-- Seed: special/deal screenings (preview, kids cinema, senior cinema, deals)
INSERT IGNORE INTO `Auffuehrung` (`ID_Auffuehrung`, `Datum`, `Uhrzeit`, `ID_Saal`, `ID_Film`, `ID_Special`) VALUES
(18, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '10:30:00', 4, 9, 2),   -- Kinderkino
(19, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '10:30:00', 4, 9, 2),   -- Kinderkino
(20, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '14:00:00', 5, 2, 3),   -- Seniorenkino
(21, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '14:00:00', 5, 2, 3),   -- Seniorenkino
(22, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '18:00:00', 6, 4, 4),   -- Mittwochs-Überraschung
(23, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '18:00:00', 6, 5, 4),   -- Mittwochs-Überraschung
(24, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '22:00:00', 2, 8, 5);   -- Studenten & Azubis

-- Seed: Rev. 21 (R1) – event screenings in different hall sizes (incl. lounge).
-- (Moved here in Rev. 30: the table now exists at this point.)
INSERT IGNORE INTO `Auffuehrung` (`ID_Auffuehrung`, `Datum`, `Uhrzeit`, `ID_Saal`, `ID_Film`, `ID_Special`) VALUES
  (25, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '18:00:00', 3, 9,  7),   -- community screening (small hall)
  (26, '2026-12-17',                         '19:30:00', 7, 10, 8),   -- premiere event (IMAX, premiere night)
  (27, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  '20:00:00', 8, 10, 9);   -- lounge gala (Gold)

-- ---------------------------------------------------------------------------
-- Platz (seats; end state incl. Rev. 6 Sitztyp/PaarGruppe)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Platz` (
  `Reihe`    int(5) NOT NULL,
  `Spalte`   int(11) NOT NULL,
  `ID_Saal`  bigint(20) UNSIGNED NOT NULL,
  `ID_Klasse` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `Sitztyp`  enum('normal','paar') NOT NULL DEFAULT 'normal',   -- Rev. 6
  `PaarGruppe` tinyint(3) UNSIGNED NULL,                        -- Rev. 6
  PRIMARY KEY (`Reihe`, `Spalte`, `ID_Saal`),
  KEY `IDX_Platz_Saal` (`ID_Saal`),
  CONSTRAINT `FK_Platz_Saal` FOREIGN KEY (`ID_Saal`) REFERENCES `Saal` (`ID_Saal`),
  CONSTRAINT `FK_Platz_Klasse` FOREIGN KEY (`ID_Klasse`) REFERENCES `Sitzklasse` (`ID_Klasse`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Platz' AND COLUMN_NAME = 'Sitztyp') = 0,
  'ALTER TABLE `Platz` ADD COLUMN `Sitztyp` enum(''normal'',''paar'') NOT NULL DEFAULT ''normal'' AFTER `ID_Klasse`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Platz' AND COLUMN_NAME = 'PaarGruppe') = 0,
  'ALTER TABLE `Platz` ADD COLUMN `PaarGruppe` tinyint(3) UNSIGNED NULL AFTER `Sitztyp`',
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
-- Note: Res_beinh_Platz has no FK on Platz; old seat assignments remain as
-- booking history, the seating chart itself is rebuilt here.
DELETE FROM `Platz`;

-- Large halls (incl. IMAX hall 7): 8 × 10 = 80
INSERT IGNORE INTO `Platz` (`Reihe`, `Spalte`, `ID_Saal`, `ID_Klasse`, `Sitztyp`, `PaarGruppe`)
SELECT r.Reihe, sp.Spalte, s.ID_Saal,
       CASE WHEN r.Reihe <= 3 THEN 1 WHEN r.Reihe <= 6 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 1 AS ID_Saal UNION ALL SELECT 2 UNION ALL SELECT 7) s
CROSS JOIN (SELECT 1 AS Reihe UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
             UNION ALL SELECT 7 UNION ALL SELECT 8) r
CROSS JOIN (SELECT 1 AS Spalte UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
             UNION ALL SELECT 9 UNION ALL SELECT 10) sp;

-- Small halls: 5 × 6 = 30
INSERT IGNORE INTO `Platz` (`Reihe`, `Spalte`, `ID_Saal`, `ID_Klasse`, `Sitztyp`, `PaarGruppe`)
SELECT r.Reihe, sp.Spalte, s.ID_Saal,
       CASE WHEN r.Reihe <= 2 THEN 1 WHEN r.Reihe <= 4 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 3 AS ID_Saal UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) s
CROSS JOIN (SELECT 1 AS Reihe UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS Spalte UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5 UNION ALL SELECT 6) sp;

-- Luxury lounge halls: 5 × 5 = 25, seat class 4 („Lounge“, recliner)
INSERT IGNORE INTO `Platz` (`Reihe`, `Spalte`, `ID_Saal`, `ID_Klasse`, `Sitztyp`, `PaarGruppe`)
SELECT r.Reihe, sp.Spalte, s.ID_Saal, 4, 'normal', NULL
FROM (SELECT 8 AS ID_Saal UNION ALL SELECT 9) s
CROSS JOIN (SELECT 1 AS Reihe UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS Spalte UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5) sp;

-- Couple seats large halls (A3): 2× balcony (back row 8) + 2× comfort (row 5)
UPDATE `Platz` SET `Sitztyp` = 'paar', `PaarGruppe` = 1 WHERE `ID_Saal` IN (1,2,7) AND `Reihe` = 8 AND `Spalte` IN (1,2);
UPDATE `Platz` SET `Sitztyp` = 'paar', `PaarGruppe` = 2 WHERE `ID_Saal` IN (1,2,7) AND `Reihe` = 8 AND `Spalte` IN (9,10);
UPDATE `Platz` SET `Sitztyp` = 'paar', `PaarGruppe` = 3 WHERE `ID_Saal` IN (1,2,7) AND `Reihe` = 5 AND `Spalte` IN (1,2);
UPDATE `Platz` SET `Sitztyp` = 'paar', `PaarGruppe` = 4 WHERE `ID_Saal` IN (1,2,7) AND `Reihe` = 5 AND `Spalte` IN (9,10);

-- Couple seat small halls (A3): EXACTLY ONE per hall – last row, center
UPDATE `Platz` SET `Sitztyp` = 'paar', `PaarGruppe` = 1 WHERE `ID_Saal` IN (3,4,5,6) AND `Reihe` = 5 AND `Spalte` IN (3,4);


-- ---------------------------------------------------------------------------
-- Reservierung (booking; end state incl. Rev. 4 ID_Benutzer/Status and
-- Rev. 8 GesamtPreis/ID_Gutschein for the checkout integration)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Reservierung` (
  `ID_Reservierung` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Auffuehrung` bigint(20) UNSIGNED DEFAULT NULL,
  `ID_Benutzer` bigint(20) UNSIGNED DEFAULT NULL,             -- Rev. 4
  `Name`   varchar(150) DEFAULT NULL,
  `Mail`   varchar(100) DEFAULT NULL,
  `Anzahl` int(11)      DEFAULT NULL,
  `Status` enum('reserviert','abgeholt','storniert') NOT NULL DEFAULT 'reserviert',
  `GesamtPreis` decimal(8,2) DEFAULT NULL,                    -- Rev. 8: nach Gutschein
  `ID_Gutschein` bigint(20) UNSIGNED DEFAULT NULL,            -- Rev. 8: eingelöster Gutschein
  PRIMARY KEY (`ID_Reservierung`),
  KEY `IDX_Reservierung_Auffuehrung` (`ID_Auffuehrung`),
  CONSTRAINT `FK_Reservierung_Auffuehrung` FOREIGN KEY (`ID_Auffuehrung`) REFERENCES `Auffuehrung` (`ID_Auffuehrung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTERs for legacy databases
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND COLUMN_NAME = 'ID_Benutzer') = 0,
  'ALTER TABLE `Reservierung` ADD COLUMN `ID_Benutzer` bigint(20) UNSIGNED NULL AFTER `ID_Auffuehrung`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND COLUMN_NAME = 'Status') = 0,
  'ALTER TABLE `Reservierung` ADD COLUMN `Status` enum(''reserviert'',''abgeholt'',''storniert'') NOT NULL DEFAULT ''reserviert'' AFTER `Anzahl`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND COLUMN_NAME = 'GesamtPreis') = 0,
  'ALTER TABLE `Reservierung` ADD COLUMN `GesamtPreis` decimal(8,2) NULL AFTER `Status`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND COLUMN_NAME = 'ID_Gutschein') = 0,
  'ALTER TABLE `Reservierung` ADD COLUMN `ID_Gutschein` bigint(20) UNSIGNED NULL AFTER `GesamtPreis`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND CONSTRAINT_NAME = 'FK_Reservierung_Benutzer') = 0,
  'ALTER TABLE `Reservierung` ADD CONSTRAINT `FK_Reservierung_Benutzer`
     FOREIGN KEY (`ID_Benutzer`) REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- Gutschein (voucher; Rev. 8, phase 2.3)
-- Circular FK: Reservierung.ID_Gutschein ↔ Gutschein.ID_Reservierung.
-- Both columns are nullable; the FK onto Reservierung is added only AFTER
-- this table via guarded ALTER (see end of script).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Gutschein` (
  `ID`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`     bigint(20) UNSIGNED DEFAULT NULL,          -- Eigentümer (Konto)
  `Code`            varchar(32) NOT NULL,                      -- kryptografisch erzeugt
  `Typ`             enum('betrag','prozent') NOT NULL,
  `Wert`            decimal(6,2) NOT NULL,
  `Status`          enum('offen','eingeloest','gesperrt') NOT NULL DEFAULT 'offen',
  `EingeloestAm`    datetime DEFAULT NULL,
  `ID_Reservierung` bigint(20) UNSIGNED DEFAULT NULL,
  `ErstelltAm`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `UQ_Gutschein_Code` (`Code`),
  KEY `IDX_Gutschein_Benutzer` (`ID_Benutzer`),
  CONSTRAINT `FK_Gutschein_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded MODIFY for legacy databases: add 'gesperrt' as extra status
-- (admin can disable vouchers without deleting them).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Gutschein'
     AND COLUMN_NAME = 'Status' AND COLUMN_TYPE NOT LIKE '%gesperrt%') > 0,
  'ALTER TABLE `Gutschein` MODIFY COLUMN `Status` enum(''offen'',''eingeloest'',''gesperrt'') NOT NULL DEFAULT ''offen''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- Snack (Rev. 8, phase 2.4): catalogue from market research (Dec 2026).
-- Sizes are own price levels (Groesse + VolumenMl/GewichtG), never text suffixes.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Snack` (
  `ID`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Kategorie`   enum('getraenk','snack','essen','special','suesse','eis','menue') NOT NULL,
  `Name`        varchar(100) NOT NULL,
  `Beschreibung` varchar(255) DEFAULT NULL,
  `Groesse`     varchar(30)  DEFAULT NULL,        -- Portionslabel („klein“, „0,5 l“, „groß“)
  `VolumenMl`   int(11)      DEFAULT NULL,        -- Getränke: Füllmenge in ml
  `GewichtG`    int(11)      DEFAULT NULL,        -- Snacks/Süßes/Eis: Gewicht in g
  `Preis`       decimal(6,2) NOT NULL,
  `Allergene`   varchar(255) DEFAULT NULL,        -- optionale Allergen-/Zusatzstoff-Hinweise
  `Aktiv`       tinyint(1)   NOT NULL DEFAULT 1,  -- Soft-Delete (Phase 4)
  `Kombifaehig` tinyint(1)   NOT NULL DEFAULT 1,  -- Rev. 11.1 (A2): im Kombi-Builder kombinierbar?
  PRIMARY KEY (`ID`),
  KEY `IDX_Snack_Kategorie` (`Kategorie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTER for Rev. 11.1 (A2): Kombifaehig (legacy databases)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Snack' AND COLUMN_NAME = 'Kombifaehig') = 0,
  'ALTER TABLE `Snack` ADD COLUMN `Kombifaehig` tinyint(1) NOT NULL DEFAULT 1 AFTER `Aktiv`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Seed: drinks (soft drinks, water, energy, beer, hot drinks)
INSERT IGNORE INTO `Snack`
  (`ID`, `Kategorie`, `Name`, `Beschreibung`, `Groesse`, `VolumenMl`, `GewichtG`, `Preis`, `Allergene`, `Aktiv`) VALUES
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
INSERT IGNORE INTO `Snack`
  (`ID`, `Kategorie`, `Name`, `Beschreibung`, `Groesse`, `VolumenMl`, `GewichtG`, `Preis`, `Allergene`, `Aktiv`) VALUES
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
INSERT IGNORE INTO `Snack`
  (`ID`, `Kategorie`, `Name`, `Beschreibung`, `Groesse`, `VolumenMl`, `GewichtG`, `Preis`, `Allergene`, `Aktiv`) VALUES
(41, 'suesse', 'M&M\'s',                 NULL, 'Beutel', NULL, 95,  2.90, 'Milch, Soja, Farbstoffe', 1),
(42, 'suesse', 'Kino-Süßwaren-Mix',      NULL, 'Beutel', NULL, 150, 2.50, 'Farbstoffe', 1),
(43, 'suesse', 'Schokoriegel',           NULL, 'Riegel', NULL, 50,  1.80, 'Milch, Soja, kann Nüsse enthalten', 1),
(44, 'suesse', 'Lakritz',                NULL, 'Beutel', NULL, 100, 2.20, 'Weizen', 1),
(45, 'suesse', 'Süßwaren-Beutel (Wechsel-Sortiment)', NULL, 'Beutel', NULL, 200, 3.50, NULL, 1);

-- Seed: ice cream
INSERT IGNORE INTO `Snack`
  (`ID`, `Kategorie`, `Name`, `Beschreibung`, `Groesse`, `VolumenMl`, `GewichtG`, `Preis`, `Allergene`, `Aktiv`) VALUES
(46, 'eis', 'Eisbecher Vanille',  NULL, 'Becher', 200, NULL, 3.50, 'Milch', 1),
(47, 'eis', 'Eisbecher Schoko',   NULL, 'Becher', 200, NULL, 3.50, 'Milch, Soja', 1),
(48, 'eis', 'Eiskugel-Magnum Classic', NULL, 'Kegel', 100, NULL, 3.90, 'Milch, kann Nüsse enthalten', 1),
(49, 'eis', 'Flutschi Zitrone',   NULL, 'Kegel', NULL, NULL, 1.50, NULL, 1),
(50, 'eis', 'Calippo Schoko',     NULL, 'Kegel', NULL, NULL, 1.50, 'Milch, Soja', 1);

-- Seed: value/combo menus (fixed combinations, discount vs. single items)
INSERT IGNORE INTO `Snack`
  (`ID`, `Kategorie`, `Name`, `Beschreibung`, `Groesse`, `VolumenMl`, `GewichtG`, `Preis`, `Allergene`, `Aktiv`) VALUES
(51, 'menue', 'Kino-Menü Kinder', 'Kleines Popcorn + Fruchtsaft', 'feste Kombination', 250, NULL, 3.90, 'Farbstoffe', 1),
(52, 'menue', 'Kino-Menü Solo',   'Popcorn klein + Mineralwasser 0,25 l', 'feste Kombination', 250, NULL, 5.90, NULL, 1),
(53, 'menue', 'Kino-Menü Duo',    '2× Popcorn mittel + 2× Softdrink 0,5 l', 'feste Kombination', 1000, NULL, 12.90, NULL, 1),
(54, 'menue', 'Kino-Menü Family', '4× Popcorn groß + 4× Softdrink 0,5 l', 'feste Kombination', 2000, NULL, 20.90, NULL, 1);

-- ---------------------------------------------------------------------------
-- Res_position (Rev. 8, phase 2.4): snacks/menus per booking.
-- The unit price is a snapshot at booking time (later price changes do not
-- alter old bookings). UNIQUE prevents duplicate positions.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Res_position` (
  `ID`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Reservierung` bigint(20) UNSIGNED NOT NULL,
  `ID_Snack`        bigint(20) UNSIGNED NOT NULL,
  `Anzahl`          int(11) UNSIGNED NOT NULL DEFAULT 1,
  `Einzelpreis`     decimal(6,2) NOT NULL,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `UQ_ResPosition_Res_Snack` (`ID_Reservierung`, `ID_Snack`),
  CONSTRAINT `FK_ResPosition_Res` FOREIGN KEY (`ID_Reservierung`)
    REFERENCES `Reservierung` (`ID_Reservierung`) ON DELETE CASCADE,
  CONSTRAINT `FK_ResPosition_Snack` FOREIGN KEY (`ID_Snack`)
    REFERENCES `Snack` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Res_beinh_Platz: occupied seats per screening (Rev. 2).
-- UNIQUE(ID_Auffuehrung,Reihe,Spalte) prevents double bookings even under
-- simultaneous requests (DB level, not just PHP validation).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `Res_beinh_Platz` (
  `ID_Reservierung` bigint(20) UNSIGNED NOT NULL,
  `ID_Auffuehrung` bigint(20) UNSIGNED NOT NULL,
  `Reihe`  int(11) NOT NULL,
  `Spalte` int(11) NOT NULL,
  PRIMARY KEY (`ID_Reservierung`, `Reihe`, `Spalte`),
  UNIQUE KEY `UQ_Sitz_belegt` (`ID_Auffuehrung`, `Reihe`, `Spalte`),
  CONSTRAINT `FK_ResPlatz_Res` FOREIGN KEY (`ID_Reservierung`) REFERENCES `Reservierung` (`ID_Reservierung`),
  CONSTRAINT `FK_ResPlatz_Auffuehrung` FOREIGN KEY (`ID_Auffuehrung`) REFERENCES `Auffuehrung` (`ID_Auffuehrung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Add the circular voucher FKs now (both tables exist):
--   Reservierung.ID_Gutschein → Gutschein.ID  (after voucher redemption)
--   Gutschein.ID_Reservierung → Reservierung.ID (ON DELETE SET NULL)
-- ---------------------------------------------------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND CONSTRAINT_NAME = 'FK_Reservierung_Gutschein') = 0,
  'ALTER TABLE `Reservierung` ADD CONSTRAINT `FK_Reservierung_Gutschein`
     FOREIGN KEY (`ID_Gutschein`) REFERENCES `Gutschein` (`ID`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Gutschein'
     AND CONSTRAINT_NAME = 'FK_Gutschein_Reservierung') = 0,
  'ALTER TABLE `Gutschein` ADD CONSTRAINT `FK_Gutschein_Reservierung`
     FOREIGN KEY (`ID_Reservierung`) REFERENCES `Reservierung` (`ID_Reservierung`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- Rev. 9 (P11): knowledge base for the cinema bot – WikiArtikel + KiChunk (RAG).
-- Embeddings as float32 little-endian BLOB; similarity search in PHP
-- (brute-force cosine, see includes/rag.php) – no vector database needed.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `WikiArtikel` (
  `ID_Wiki`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Titel`        varchar(200) NOT NULL,
  `TitelEN`      varchar(200) NULL DEFAULT NULL,
  `Inhalt`       mediumtext   NOT NULL,
  `InhaltEN`     mediumtext   NULL DEFAULT NULL,
  `Sprache`      enum('de','en','both') NOT NULL DEFAULT 'de',
  `Kategorie`    varchar(60)  NOT NULL DEFAULT 'Allgemein',
  `Aktiv`        tinyint(1)   NOT NULL DEFAULT 1,
  `Erstellt`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Aktualisiert` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Wiki`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 45: guarded ALTERs für Bestands-DBs (CREATE TABLE IF NOT EXISTS greift dort nicht).
-- rag_suche()/Admin-Wissen nutzen TitelEN, InhaltEN, Sprache (Rev. 43) – fehlten in
-- älteren Volumes und brachen die Wissensbasis-Suche (PDOException 1054).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'WikiArtikel'
     AND COLUMN_NAME = 'TitelEN') = 0,
  'ALTER TABLE `WikiArtikel` ADD COLUMN `TitelEN` varchar(200) NULL DEFAULT NULL AFTER `Titel`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'WikiArtikel'
     AND COLUMN_NAME = 'InhaltEN') = 0,
  'ALTER TABLE `WikiArtikel` ADD COLUMN `InhaltEN` mediumtext NULL DEFAULT NULL AFTER `Inhalt`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'WikiArtikel'
     AND COLUMN_NAME = 'Sprache') = 0,
  'ALTER TABLE `WikiArtikel` ADD COLUMN `Sprache` enum(''de'',''en'',''both'') NOT NULL DEFAULT ''de'' AFTER `InhaltEN`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `KiChunk` (
  `ID_Chunk`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Wiki`   bigint(20) UNSIGNED NOT NULL,
  `Seq`       int NOT NULL DEFAULT 0,
  `Text`      mediumtext NOT NULL,
  `Embedding` longblob   NOT NULL,
  `Modell`    varchar(120) NOT NULL,
  PRIMARY KEY (`ID_Chunk`),
  KEY `IDX_KiChunk_Wiki` (`ID_Wiki`),
  CONSTRAINT `FK_KiChunk_Wiki` FOREIGN KEY (`ID_Wiki`)
    REFERENCES `WikiArtikel` (`ID_Wiki`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: verified knowledge articles (fixed IDs, idempotent). Maintenance/extension:
-- Administration → Knowledge (admin_knowledge); indexing produces the embeddings.
INSERT IGNORE INTO `WikiArtikel` (`ID_Wiki`, `Titel`, `Kategorie`, `Inhalt`) VALUES
(1, 'Öffnungszeiten & Kontakt', 'Allgemein',
'Das CINEHAUS ist täglich geöffnet: montags bis donnerstags von 14:00 bis 23:00 Uhr,
freitags und samstags von 11:00 bis 24:00 Uhr, sonntags und an Feiertagen von 11:00
bis 22:30 Uhr. Die Kinokasse schließt jeweils 30 Minuten nach dem letzten Start.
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

-- ---------------------------------------------------------------------------
-- Rev. 9 (P13/P14): REST API + webhooks (ERP/CRM/POS sync)
-- ---------------------------------------------------------------------------
-- Bookings gain a change timestamp (webhook sync + revenue CSV).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND COLUMN_NAME = 'GeaendertAm') = 0,
  'ALTER TABLE `Reservierung` ADD COLUMN `GeaendertAm` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Outgoing webhooks (targets for ERP/CRM/POS), HMAC-signed POSTs.
CREATE TABLE IF NOT EXISTS `Webhook` (
  `ID`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `URL`      varchar(255) NOT NULL,
  `Event`    enum('reservierung_geaendert') NOT NULL DEFAULT 'reservierung_geaendert',
  `Aktiv`    tinyint(1)   NOT NULL DEFAULT 1,
  `Erstellt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Log of webhook deliveries (success/failure per target).
-- Rev. 46 (M-2): retry queue for failed webhook deliveries (exponential backoff,
-- processed by cli/webhook_cron.php; max 5 attempts then dropped).
CREATE TABLE IF NOT EXISTS `WebhookQueue` (
  `ID`               bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Webhook`       bigint(20) UNSIGNED NOT NULL,
  `Event`            varchar(60) NOT NULL,
  `Payload`          text NOT NULL,
  `Versuche`         smallint(6) NOT NULL DEFAULT 0,
  `NaechsterVersuch` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Erstellt`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID`),
  KEY `IDX_WebhookQueue_faellig` (`NaechsterVersuch`),
  CONSTRAINT `FK_WebhookQueue_Webhook` FOREIGN KEY (`ID_Webhook`)
    REFERENCES `Webhook` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `WebhookLog` (
  `ID`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Zeit`            datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ID_Webhook`      bigint(20) UNSIGNED DEFAULT NULL,
  `ID_Reservierung` bigint(20) UNSIGNED DEFAULT NULL,
  `Erfolg`          tinyint(1) NOT NULL DEFAULT 0,
  `Info`            varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `IDX_WebhookLog_Zeit` (`Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Access log of the REST API (rate limit + analytics).
CREATE TABLE IF NOT EXISTS `ApiZugriff` (
  `ID`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Zeit`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `IP`       varchar(45) NOT NULL,
  `Endpunkt` varchar(60) NOT NULL,
  `Erfolg`   tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID`),
  KEY `IDX_ApiZugriff_Zeit` (`Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 45 (G9-04): Idempotency-Key-Speicher für POST-Endpunkte (z. B. api/ai.php).
-- Ein Key gilt max. 24 h (Prune über app/cli/prune.php, retention_idem_tage).
CREATE TABLE IF NOT EXISTS `ApiIdempotenz` (
  `Schluessel` varchar(128) NOT NULL,
  `Endpunkt`   varchar(60) NOT NULL,
  `Status`     smallint UNSIGNED NOT NULL,
  `Antwort`    mediumtext NOT NULL,
  `Erstellt`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`Schluessel`),
  KEY `IDX_ApiIdempotenz_Erstellt` (`Erstellt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contact requests from the chat widget (Rev. 10: „Mit einem Menschen sprechen“ –
-- handover from the same conversation, see includes/chat + pages/chat_endpunkt.php).
CREATE TABLE IF NOT EXISTS `KontaktAnfrage` (
  `ID`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Zeit`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Session_ID` char(64)   NOT NULL,                         -- Spam-Limit je Session
  `Name`       varchar(150) NOT NULL,
  `Email`      varchar(254) NOT NULL,
  `Nachricht`  text         NOT NULL,
  `Status`     enum('neu','bearbeitet') NOT NULL DEFAULT 'neu',
  PRIMARY KEY (`ID`),
  KEY `IDX_KontaktAnfrage_Zeit` (`Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- News (Rev. 17): public news with mini-CMS. (Merged from the former
-- app/sql/news_tabelle.sql in Rev. 30 – no separate migration file anymore.)
-- CMS rules: active flag + GueltigBis (expiry date) – expired entries
-- disappear automatically from the public list (Administration → News).
-- Bilingual: DE and EN fields (EN optional, DE fallback).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `News` (
  `ID`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Kategorie`    varchar(40)  NOT NULL DEFAULT 'Allgemein',
  `TitelDE`      varchar(160) NOT NULL,
  `TextDE`       text         NOT NULL,
  `TitelEN`      varchar(160) DEFAULT NULL,
  `TextEN`       text         DEFAULT NULL,
  `PubliziertAm` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `GueltigBis`   date         DEFAULT NULL,                        -- NULL = unbegrenzt
  `Aktiv`        tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID`),
  KEY `IDX_News_Publiziert` (`PubliziertAm`),
  KEY `IDX_News_Aktiv_Gueltig` (`Aktiv`, `GueltigBis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Configuration values for P11/P13/P14 (keys/secrets never in the DB itself).
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('ki_embedding_modell', '',                'Eigenes Embedding-Modell für RAG (zwingend für RAG; Rev. 48: kein Fallback aufs Chat-Modell)'),
  ('api_token_env',       'KINO_API_TOKEN',  'Name der Env-Variable mit dem REST-API-Token (Token-Wert NIEMALS hier)'),
  ('webhook_secret_env',  'KINO_WEBHOOK_SECRET', 'Name der Env-Variable für die Webhook-HMAC-Signatur'),
  ('webhook_last_run',    '',                'Zeitstempel des letzten Webhook-Laufs (verwaltet von cli/webhook_cron.php)');

-- Combo discount rules (Rev. 11.1, A2): percentage discount on snack positions,
-- active from N positions (sum of quantities). Default: discount off (0 %).
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('kombi_rabatt_prozent', '0', 'Kombi-Rabatt in % auf Snack-Positionen (0 = aus)'),
  ('kombi_rabatt_ab',      '3', 'Mindestanzahl Snack-Positionen (Stück gesamt) für Kombi-Rabatt');

-- ---------------------------------------------------------------------------
-- Rev. 24: payment system + email/PDF invoices (merged in Rev. 30 from the
--          former app/sql/rev24_zahlungen_rechnungen.sql – no separate file)
-- ---------------------------------------------------------------------------
ALTER TABLE `Benutzer`    ADD COLUMN IF NOT EXISTS `KundenNummer` varchar(20) NULL AFTER `Rolle`;
ALTER TABLE `Reservierung` ADD COLUMN IF NOT EXISTS `BuchungsNummer` varchar(30) NULL AFTER `Status`;

-- Rev. 24: unique keys for customer/booking numbers (legacy databases)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
     AND INDEX_NAME = 'UQ_Benutzer_KundenNummer') = 0,
  'ALTER TABLE `Benutzer` ADD UNIQUE KEY `UQ_Benutzer_KundenNummer` (`KundenNummer`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
     AND INDEX_NAME = 'UQ_Reservierung_BuchungsNummer') = 0,
  'ALTER TABLE `Reservierung` ADD UNIQUE KEY `UQ_Reservierung_BuchungsNummer` (`BuchungsNummer`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 24: backfill missing numbers on existing data (ID-paced, unique)
UPDATE `Benutzer` SET `KundenNummer` = CONCAT('K-', LPAD(`ID_Benutzer`, 6, '0'))
 WHERE `KundenNummer` IS NULL;

UPDATE `Reservierung`
   SET `BuchungsNummer` = CONCAT('B-', DATE_FORMAT(COALESCE(`GeaendertAm`, NOW()), '%Y'), '-', LPAD(`ID_Reservierung`, 5, '0'))
 WHERE `BuchungsNummer` IS NULL;

-- Rev. 25: user profile fields + season/target-group specials + config
-- (client order "Neu_Kunde_Anfforderung", merged from rev25_kunde_neu.sql)
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Telefon`       varchar(40)  NULL AFTER `KundenNummer`;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Geburtsdatum`  date         NULL AFTER `Telefon`;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Strasse`       varchar(120) NULL AFTER `Geburtsdatum`;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Plz`           varchar(10)  NULL AFTER `Strasse`;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Ort`           varchar(80)  NULL AFTER `Plz`;
ALTER TABLE `Special`  ADD COLUMN IF NOT EXISTS `Saison`        enum('weihnachten','ostern','herbst','halloween','other') NULL AFTER `Kategorie`;
ALTER TABLE `Special`  ADD COLUMN IF NOT EXISTS `Zielgruppe`    enum('alle','kinder','familie','erwachsene') NOT NULL DEFAULT 'alle' AFTER `Saison`;

INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('oeffnung_zeit_text',
   'Mo–Fr 14:00–23:00 Uhr · Sa/So 12:00–23:30 Uhr · Kinokasse öffnet 30 Min. vor der ersten Vorführung und schließt 30 Min. nach der letzten',
   'Öffnungszeiten-Text für den Webseiten-Footer (Admin → System → Öffnungszeiten)'),
  ('ki_chat_vorschlaege',
   '["Was läuft heute?","Welche Filme sind ab 18?","Gibt es Familienangebote?","Wie werde ich Mitglied?"]',
   'Chatbot-Schnellfragen (JSON-Liste; Admin → System → Chat-Schnellfragen)');
-- (The Rev. 25 extra RSS list "rss_quellen_zusatz" was retired in Rev. 30 –
--  all feeds live in rss_quellen now; see the RSS section near the top.)

-- Seed: seasonal example specials (research categories; target groups
-- kids/family/adults). Inactive (Aktiv=0) until maintained by management.
INSERT INTO `Special` (`Name`, `Beschreibung`, `Kategorie`, `ID_Film`, `Aktiv`, `Saison`, `Zielgruppe`)
SELECT 'Weihnachts-Kinoklassiker', 'Monatlich wechselnde Weihnachtsklassiker zur Winterzeit – gemütliche Vorstellung mit Punsch-Stube an der Kinoleiste.', 'special', NULL, 0, 'weihnachten', 'familie'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Special` WHERE `Name` = 'Weihnachts-Kinoklassiker');

INSERT INTO `Special` (`Name`, `Beschreibung`, `Kategorie`, `ID_Film`, `Aktiv`, `Saison`, `Zielgruppe`)
SELECT 'Oster-Kinofrühling', 'Familienprogramm rund um Ostern: Früh üben wir Kino – Kindermatinee mit Schminken und Bastel-Ecke.', 'special', NULL, 0, 'ostern', 'kinder'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Special` WHERE `Name` = 'Oster-Kinofrühling');

INSERT INTO `Special` (`Name`, `Beschreibung`, `Kategorie`, `ID_Film`, `Aktiv`, `Saison`, `Zielgruppe`)
SELECT 'Herbst-Horror Nights', 'Oktober/Halloween: Horrorspezial mit Gruselimbus, Kürbis-Popcorn und Laterne-Leuchtbuch-Aktion.', 'special', NULL, 0, 'halloween', 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Special` WHERE `Name` = 'Herbst-Horror Nights');

CREATE TABLE IF NOT EXISTS `Zahlung` (
  `ID_Zahlung`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Reservierung` bigint(20) UNSIGNED DEFAULT NULL,
  `Anbieter`         enum('paypal','stripe','kreditkarte') NOT NULL DEFAULT 'stripe',
  `Modus`            enum('simulation','live')              NOT NULL DEFAULT 'simulation',
  `TransaktionId`    varchar(120) DEFAULT NULL,
  `Betrag`           decimal(8,2) NOT NULL,
  `Waehrung`         char(3)      NOT NULL DEFAULT 'EUR',
  `Status`           enum('ausstehend','bestätigt','fehlgeschlagen','erstattet')
                     NOT NULL DEFAULT 'ausstehend',
  `Grund`            varchar(255) DEFAULT NULL,
  `Zeit`             datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Zahlung`),
  KEY `IDX_Zahlung_Reservierung` (`ID_Reservierung`),
  KEY `IDX_Zahlung_Status_Zeit` (`Status`, `Zeit`),
  CONSTRAINT `FK_Zahlung_Reservierung` FOREIGN KEY (`ID_Reservierung`)
    REFERENCES `Reservierung` (`ID_Reservierung`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Rev. 39 (§5.1, T-206): Offline-Zahlung ("an der Kinokasse zahlen") für den
-- Core-only-Betrieb. Guarded ALTERs erweitern die Enums idempotent, ohne
-- bestehende Zeilen zu verlieren.
--   Anbieter += 'offline'  ·  Status += 'offen'
-- ---------------------------------------------------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Zahlung'
     AND COLUMN_NAME = 'Anbieter' AND COLUMN_TYPE NOT LIKE '%offline%') > 0,
  'ALTER TABLE `Zahlung` MODIFY `Anbieter` enum(''paypal'',''stripe'',''kreditkarte'',''offline'') NOT NULL DEFAULT ''stripe''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Zahlung'
     AND COLUMN_NAME = 'Status' AND COLUMN_TYPE NOT LIKE '%offen%') > 0,
  'ALTER TABLE `Zahlung` MODIFY `Status` enum(''ausstehend'',''offen'',''bestätigt'',''fehlgeschlagen'',''erstattet'') NOT NULL DEFAULT ''ausstehend''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- Rev. 39 (§5.1, T-205): Mail-Outbox. Wenn der Mail-Simulator bzw. SMTP nicht
-- erreichbar ist, blockiert KEINE Buchung – die Mail wird hier gepuffert und
-- von app/cli/mail_queue.php (Cron/GUI) später zugestellt.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `MailOutbox` (
  `ID_Mail`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Empfaenger`   varchar(254) NOT NULL,
  `Betreff`      varchar(200) NOT NULL,
  `Text`         mediumtext   NOT NULL,
  `AnlagenJson`  mediumtext   NULL,           -- [{"name":…,"daten_b64":…}]
  `Status`       enum('offen','gesendet','fehler') NOT NULL DEFAULT 'offen',
  `Versuche`     int UNSIGNED NOT NULL DEFAULT 0,
  `LetzterFehler` varchar(255) NULL,
  `Erstellt`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `GesendetAm`   datetime NULL,
  PRIMARY KEY (`ID_Mail`),
  KEY `IDX_MailOutbox_Status` (`Status`, `Erstellt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('mail_outbox_max_versuche', '5', 'Rev. 39: Zustellversuche, danach Status fehler (Admin → System)'),
  ('mail_outbox_batch',        '25', 'Rev. 39: Mails pro Lauf von cli/mail_queue.php');

CREATE TABLE IF NOT EXISTS `Rechnung` (
  `ID_Rechnung`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `RechnungsNummer`  varchar(30)  NOT NULL,
  `ID_Reservierung`  bigint(20) UNSIGNED DEFAULT NULL,
  `KundenNummer`     varchar(20) DEFAULT NULL,
  `Typ`              enum('rechnung','buchungsbestaetigung') NOT NULL DEFAULT 'rechnung',
  `BetragNetto`      decimal(8,2) NOT NULL,
  `BetragUst`        decimal(8,2) NOT NULL,
  `BetragBrutto`     decimal(8,2) NOT NULL,
  `Datum`            date         NOT NULL,
  `Status`           enum('offen','bezahlt','storniert') NOT NULL DEFAULT 'offen',
  `PdfPfad`          varchar(255) DEFAULT NULL,
  `Erstellt`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Rechnung`),
  UNIQUE KEY `UQ_Rechnung_Nummer` (`RechnungsNummer`),
  KEY `IDX_Rechnung_Reservierung` (`ID_Reservierung`),
  CONSTRAINT `FK_Rechnung_Reservierung` FOREIGN KEY (`ID_Reservierung`)
    REFERENCES `Reservierung` (`ID_Reservierung`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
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
SELECT s.ID_Saal, s.Name, s.Typ,
       COUNT(p.Reihe) AS plaetze,
       COALESCE(SUM(p.Sitztyp = 'paar'), 0) AS paar_sitze,
       COUNT(DISTINCT p.PaarGruppe) AS paar_gruppen
FROM Saal s LEFT JOIN Platz p ON p.ID_Saal = s.ID_Saal
GROUP BY s.ID_Saal, s.Name, s.Typ
ORDER BY s.ID_Saal;

SELECT
  (SELECT COUNT(*) FROM Film)          AS filme,
  (SELECT COUNT(*) FROM Special)       AS specials_deals,
  (SELECT COUNT(*) FROM Snack)         as snacks,
  (SELECT COUNT(*) FROM Auffuehrung WHERE Datum >= CURDATE()) AS vorstellungen_kommend,
  (SELECT COUNT(*) FROM Konfiguration) AS konfiguration;

-- ---------------------------------------------------------------------------
-- Rev. 26: bar & lounge concept + location new-build (merged in Rev. 30 from
-- the former app/sql/rev26_bar_lounge_standort.sql – no separate file anymore)
-- ---------------------------------------------------------------------------
ALTER TABLE `Snack` MODIFY `Kategorie` enum(
    'getraenk','snack','essen','special','suesse','eis','menue',
    'bar_cocktail','bar_alkoholfrei','fingerfood'
) NOT NULL;

INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('standort_info_text',
   'CINEHAUS Neubau im Gewerbegebiet zwischen Frankfurt am Main und Bad Homburg – nicht in der Innenstadt, dafür kostenloser Kundenparkplatz direkt vor dem Haus.',
   'Standorthinweis für Footer + Belege');

-- Seed: Bar – cocktails (research: German bar classics, €6.50–8.90)
INSERT IGNORE INTO `Snack`
  (ID, Kategorie, Name, Beschreibung, Groesse, VolumenMl, GewichtG, Preis, Allergene, Aktiv, Kombifaehig) VALUES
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
INSERT IGNORE INTO `Snack`
  (ID, Kategorie, Name, Beschreibung, Groesse, VolumenMl, GewichtG, Preis, Allergene, Aktiv, Kombifaehig) VALUES
  (9421,'bar_alkoholfrei','Virgin Mojito','Minze, Limette, Rohrzucker, Sodawasser – ohne Alkohol','0,3 l',300,NULL,5.50,NULL,1,1),
  (9422,'bar_alkoholfrei','Virgin Cosmopolitan','Cranberry, Limette, Traubensaft-Kick – ohne Alkohol','0,2 l',200,NULL,5.50,NULL,1,1),
  (9423,'bar_alkoholfrei','Alkoholfreier Spritzer','Alkoholfreier Schaumwein mit Sodawasser & Zitrus','0,25 l',250,NULL,5.90,'Sulfite',1,1),
  (9424,'bar_alkoholfrei','Alkoholfreies Bier (0.0%)','Vom Fass, 0.0 % Vol.','0,33 l',330,NULL,4.50,'Gerste; Glutein',1,1),
  (9425,'bar_alkoholfrei','Haus-Limonade','Hausmarke: frische Minze-Zitrus-Mischung','0,4 l',400,NULL,3.90,NULL,1,1),
  (9426,'bar_alkoholfrei','Apfelschorle','Trüber Apfelsaft mit Sprudel','0,4 l',400,NULL,3.50,NULL,1,1),
  (9427,'bar_alkoholfrei','Cola / Mixgetranke','Cola, Sprite oder Fanta aus dem Kühlung','0,33 l',330,NULL,3.50,NULL,1,1);

-- Seed: Bar – finger food (research: cinema/bistro standards, €4.90–7.90)
INSERT IGNORE INTO `Snack`
  (ID, Kategorie, Name, Beschreibung, Groesse, VolumenMl, GewichtG, Preis, Allergene, Aktiv, Kombifaehig) VALUES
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
INSERT INTO `Special` (`Name`, `Beschreibung`, `Kategorie`, `ID_Film`, `Aktiv`, `Zielgruppe`)
SELECT 'Lounge Signature', 'Luxury-Lounge-Paket: Platz in einer Luxury Lounge + Auswahl unserer Bar-Spritzer/Cocktails plus Fingerfood-Platte. Buchbar zu Pärchensitz-Loge in Saal Gold/Platin.', 'special', NULL, 1, 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Special` WHERE `Name` = 'Lounge Signature');

INSERT INTO `Special` (`Name`, `Beschreibung`, `Kategorie`, `ID_Film`, `Aktiv`, `Zielgruppe`)
SELECT 'Premiere Complete', 'Komplettpaket für Premiere-Events in der Luxury Lounge: reservierter Lounge-Sitz, Small Plates & Fingerfood à Wahl, Softdrinks oder Alkoholfrei-Alternative aus der Bar — rundum-sorglos beim Filmpremieren-Abend.', 'event', NULL, 1, 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Special` WHERE `Name` = 'Premiere Complete');

INSERT INTO `Special` (`Name`, `Beschreibung`, `Kategorie`, `ID_Film`, `Aktiv`, `Zielgruppe`)
SELECT 'Fingerfood-&-Spritzer-Abend', 'Entspannter Bar-Abend: 2 Fingerfood-Sets aus der Bar + 2 Spritzer/Cocktails nach Wahl. Auch als Add-on zu Lounge-Buchungen kombinierbar.', 'special', NULL, 1, 'alle'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Special` WHERE `Name` = 'Fingerfood-&-Spritzer-Abend');

-- ---------------------------------------------------------------------------
-- Rev. 27: membership program (OPT-IN; merged in Rev. 30 from the former
-- app/sql/rev27_mitglieder.sql – no separate file anymore)
-- ---------------------------------------------------------------------------
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Mitgliedschaft` enum('keine','monat','jahr') NOT NULL DEFAULT 'keine';
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `MitgliedSeit` date NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `MitgliedBis` date NULL;

CREATE TABLE IF NOT EXISTS `MitgliedAbo` (
  `ID_Abo`        bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`   bigint(20) UNSIGNED NOT NULL,
  `Typ`           enum('monat','jahr') NOT NULL,
  `Status`        enum('aktiv','gekuendigt','abgelaufen') NOT NULL DEFAULT 'aktiv',
  `StartDatum`    date NOT NULL,
  `GueltigBis`    date NOT NULL,
  `Preis`         decimal(8,2) NOT NULL,
  `TransaktionId` varchar(120) DEFAULT NULL,
  `Erstellt`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Abo`),
  KEY `IDX_MitgliedAbo_Benutzer` (`ID_Benutzer`),
  KEY `IDX_MitgliedAbo_Status` (`Status`, `GueltigBis`),
  CONSTRAINT `FK_MitgliedAbo_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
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
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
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
-- The login account itself stays in `Benutzer` (role 'mgmt'/'mitarbeiter');
-- administrators/employees log in with USERNAME only (Email is optional).
CREATE TABLE IF NOT EXISTS `Mitarbeiter` (
  `ID_Mitarbeiter`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`     bigint(20) UNSIGNED NOT NULL,          -- login account (FK)
  `PersonalNummer`  varchar(20) DEFAULT NULL,              -- e.g. P-000001
  `Rolle`           enum('admin','mitarbeiter') NOT NULL DEFAULT 'mitarbeiter',
  `Abteilung`       varchar(60) DEFAULT NULL,              -- e.g. Kasse, Betrieb, Service
  `Notiz`           varchar(255) DEFAULT NULL,
  `ID_ErstelltVon`  bigint(20) UNSIGNED DEFAULT NULL,      -- creating admin (FK)
  `Erstellt`        datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Mitarbeiter`),
  UNIQUE KEY `UQ_Mitarbeiter_Benutzer` (`ID_Benutzer`),
  UNIQUE KEY `UQ_Mitarbeiter_PersonalNummer` (`PersonalNummer`),
  KEY `IDX_Mitarbeiter_Rolle` (`Rolle`),
  CONSTRAINT `FK_Mitarbeiter_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `FK_Mitarbeiter_ErstelltVon` FOREIGN KEY (`ID_ErstelltVon`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin Interface: ordered list of management areas reachable from the
-- website after staff login (client order: a list that can grow by future
-- sections). JSON list – new areas are simply appended, order = list order.
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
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
--   PersonalRolle    role catalogue (key = LDAP cn = Nextcloud group)
--   RolleRecht       permission keys per role (English, shared with LDAP/NC)
--   MitarbeiterRolle 1..n roles per employee (Quelle lokal|ldap)
--
-- `Benutzer.Rolle` stays for compatibility: mgmt ⇔ global admin,
-- mitarbeiter ⇔ ≥ 1 role. Customers (kunde) never get roles.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `PersonalRolle` (
  `ID_Rolle`     tinyint UNSIGNED NOT NULL,
  `Schluessel`   varchar(40) NOT NULL,          -- role key = LDAP cn = NC group
  `Bezeichnung`  varchar(80) NOT NULL,
  `Sortierung`   tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_Rolle`), UNIQUE KEY `uk_schluessel` (`Schluessel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `RolleRecht` (
  `ID_Rolle`  tinyint UNSIGNED NOT NULL,
  `Recht`     varchar(60) NOT NULL,             -- e.g. 'bookings.checkin'
  PRIMARY KEY (`ID_Rolle`, `Recht`),
  CONSTRAINT `fk_rr_rolle` FOREIGN KEY (`ID_Rolle`)
    REFERENCES `PersonalRolle` (`ID_Rolle`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `MitarbeiterRolle` (
  `ID_Benutzer` bigint(20) UNSIGNED NOT NULL,
  `ID_Rolle`    tinyint UNSIGNED NOT NULL,
  `Quelle`      enum('lokal','ldap') NOT NULL DEFAULT 'lokal',
  `SeitAm`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Benutzer`, `ID_Rolle`),
  CONSTRAINT `fk_mr_ben`   FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `fk_mr_rolle` FOREIGN KEY (`ID_Rolle`)
    REFERENCES `PersonalRolle` (`ID_Rolle`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTERs: link DB user ⇔ LDAP uid, auth source, pending push flag.
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
     AND COLUMN_NAME = 'LdapUid') = 0,
  'ALTER TABLE `Benutzer` ADD COLUMN `LdapUid` varchar(64) NULL AFTER `Rolle`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
     AND COLUMN_NAME = 'AuthQuelle') = 0,
  'ALTER TABLE `Benutzer` ADD COLUMN `AuthQuelle` enum(''lokal'',''ldap'') NOT NULL DEFAULT ''lokal'' AFTER `LdapUid`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
     AND COLUMN_NAME = 'LdapSyncOffen') = 0,
  'ALTER TABLE `Benutzer` ADD COLUMN `LdapSyncOffen` tinyint(1) NOT NULL DEFAULT 0 AFTER `AuthQuelle`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Unique index on LdapUid (guarded – NULLs are allowed multiple times).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
     AND INDEX_NAME = 'UQ_Benutzer_LdapUid') = 0,
  'ALTER TABLE `Benutzer` ADD UNIQUE KEY `UQ_Benutzer_LdapUid` (`LdapUid`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `PersonalRolle` (`ID_Rolle`, `Schluessel`, `Bezeichnung`, `Sortierung`) VALUES
  (1, 'theater_management', 'Theaterleitung',        1),
  (2, 'program_planning',   'Programmplanung',       2),
  (3, 'box_office',         'Kasse',                 3),
  (4, 'admission',          'Einlass',               4),
  (5, 'concessions_bar',    'Bar & Snacks',          5),
  (6, 'projectionists',     'Vorführung/Technik',    6),
  (7, 'marketing_events',   'Marketing & Events',    7),
  (8, 'accounting',         'Buchhaltung',           8);

INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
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
INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
  (7, 'guestbook.moderate');

-- Rev. 45 (G6-03): Employee-KI-Werkzeug – Recht `ai.use` für ausgewählte Rollen
-- (Theaterleitung, Programmplanung, Kasse, Marketing & Events; mgmt hat es ohnehin).
INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
  (1, 'ai.use'), (2, 'ai.use'), (3, 'ai.use'), (7, 'ai.use');

-- ---------------------------------------------------------------------------
-- Test & demo data (static parts – client order Rev. 30: ALL test data in
-- ONE file). Account-based data (users with runtime argon2id password hashes,
-- dynamic bookings, vouchers) is created by:  php app/cli/seed_all.php
-- ---------------------------------------------------------------------------
-- Demo news (IDs 6001–6007; relative ages days/weeks/months/years; 6007 is
-- deliberately expired to demo the CMS "auto-vanish" archive behaviour):
INSERT IGNORE INTO `News` (`ID`, `Kategorie`, `TitelDE`, `TextDE`, `TitelEN`, `TextEN`, `PubliziertAm`, `GueltigBis`, `Aktiv`) VALUES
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
INSERT IGNORE INTO `gaestebuch` (`id`, `name`, `mail`, `text`, `Status`) VALUES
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
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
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
-- allein: FilmReihe, CastCrew, FilmCastCrew, SpecialCastCrew und die
-- Archiv-Spalten der Tabelle Film. Archivseite, Persoenlichkeiten-API und
-- Admin-Filmarchiv lieferten dann still eine leere Liste (archive_filters.php
-- und personalities.php fangen Throwable ab und geben [] zurueck).
-- ===========================================================================

-- 1) Film series / franchises -------------------------------------------------
CREATE TABLE IF NOT EXISTS `FilmReihe` (
  `ID_Reihe`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`         varchar(110) NOT NULL,
  `Beschreibung` text NULL,
  PRIMARY KEY (`ID_Reihe`),
  UNIQUE KEY `UQ_FilmReihe_Name` (`Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Film: Archiv-Metadaten ---------------------------------------------------
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `is_classic`       tinyint(1) NOT NULL DEFAULT 0 AFTER `Aktiv`;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `series_id`        bigint(20) UNSIGNED NULL AFTER `is_classic`;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `series_order`     int(11) NULL AFTER `series_id`;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `Erscheinungsjahr` smallint(6) NULL AFTER `series_order`;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `Regisseur`        varchar(120) NULL AFTER `Erscheinungsjahr`;

-- 2b) Genre verbreitern (varchar(25) -> varchar(60), echte Multi-Genre-Labels) --
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND COLUMN_NAME = 'Genre' AND CHARACTER_MAXIMUM_LENGTH < 60) > 0,
  'ALTER TABLE `Film` MODIFY `Genre` varchar(60) NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3) Indizes fuer die Archivfilter (guarded) ----------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND INDEX_NAME = 'IDX_Film_classic') = 0,
  'ALTER TABLE `Film` ADD KEY `IDX_Film_classic` (`is_classic`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND INDEX_NAME = 'IDX_Film_serie') = 0,
  'ALTER TABLE `Film` ADD KEY `IDX_Film_serie` (`series_id`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND INDEX_NAME = 'IDX_Film_jahr') = 0,
  'ALTER TABLE `Film` ADD KEY `IDX_Film_jahr` (`Erscheinungsjahr`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4) Fremdschluessel Film.series_id -> FilmReihe.ID_Reihe (guarded) -----------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND CONSTRAINT_NAME = 'FK_Film_Reihe') = 0,
  'ALTER TABLE `Film` ADD CONSTRAINT `FK_Film_Reihe`
     FOREIGN KEY (`series_id`) REFERENCES `FilmReihe` (`ID_Reihe`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
-- 5) gaestebuch (Rezensionen): Film-/Benutzerbezug, Bewertung, Zeitstempel ----
ALTER TABLE `gaestebuch` ADD COLUMN IF NOT EXISTS `ID_Film`     bigint(20) UNSIGNED NULL AFTER `text`;
ALTER TABLE `gaestebuch` ADD COLUMN IF NOT EXISTS `ID_Benutzer` bigint(20) UNSIGNED NULL AFTER `ID_Film`;
ALTER TABLE `gaestebuch` ADD COLUMN IF NOT EXISTS `Bewertung`   tinyint(3) UNSIGNED NULL AFTER `ID_Benutzer`;
ALTER TABLE `gaestebuch` ADD COLUMN IF NOT EXISTS `Erstellt`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `Bewertung`;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND INDEX_NAME = 'IDX_Gaestebuch_Film') = 0,
  'ALTER TABLE `gaestebuch` ADD KEY `IDX_Gaestebuch_Film` (`ID_Film`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND CONSTRAINT_NAME = 'FK_Gaestebuch_Film') = 0,
  'ALTER TABLE `gaestebuch` ADD CONSTRAINT `FK_Gaestebuch_Film`
     FOREIGN KEY (`ID_Film`) REFERENCES `Film` (`ID_Film`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND CONSTRAINT_NAME = 'FK_Gaestebuch_Benutzer') = 0,
  'ALTER TABLE `gaestebuch` ADD CONSTRAINT `FK_Gaestebuch_Benutzer`
     FOREIGN KEY (`ID_Benutzer`) REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 6) Cast/Crew-Persoenlichkeiten (zweisprachig: Original + optional Englisch) --
CREATE TABLE IF NOT EXISTS `CastCrew` (
  `ID_Person`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`           varchar(150) NOT NULL,
  `NameEn`         varchar(150) DEFAULT NULL,
  `Rolle`          varchar(60)  NOT NULL DEFAULT 'Schauspieler:in',
  `RolleEn`        varchar(60)  DEFAULT NULL,
  `Beschreibung`   text NULL,
  `BeschreibungEn` text NULL,
  `Geburtsjahr`    smallint(6) DEFAULT NULL,
  `Land`           varchar(80) DEFAULT NULL,
  `Aktiv`          tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_Person`),
  KEY `IDX_CastCrew_Name` (`Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `FilmCastCrew` (
  `ID_Film`     bigint(20) UNSIGNED NOT NULL,
  `ID_Person`   bigint(20) UNSIGNED NOT NULL,
  `Rolle`       varchar(60) DEFAULT NULL,
  `Sortierung`  smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_Film`, `ID_Person`),
  KEY `IDX_FilmCastCrew_Person` (`ID_Person`),
  CONSTRAINT `FK_FilmCastCrew_Film` FOREIGN KEY (`ID_Film`)
    REFERENCES `Film` (`ID_Film`) ON DELETE CASCADE,
  CONSTRAINT `FK_FilmCastCrew_Person` FOREIGN KEY (`ID_Person`)
    REFERENCES `CastCrew` (`ID_Person`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `SpecialCastCrew` (
  `ID_Special`   bigint(20) UNSIGNED NOT NULL,
  `ID_Person`    bigint(20) UNSIGNED NOT NULL,
  `Sortierung`   smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_Special`, `ID_Person`),
  KEY `IDX_SpecialCastCrew_Person` (`ID_Person`),
  CONSTRAINT `FK_SpecialCastCrew_Special` FOREIGN KEY (`ID_Special`)
    REFERENCES `Special` (`ID`) ON DELETE CASCADE,
  CONSTRAINT `FK_SpecialCastCrew_Person` FOREIGN KEY (`ID_Person`)
    REFERENCES `CastCrew` (`ID_Person`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- 7) Seeds (INSERT IGNORE = idempotent; Zeilen mit fehlendem Film werden von
--    IGNORE uebersprungen, damit ein Fresh-Install konsistent bleibt) ---------
INSERT IGNORE INTO `FilmReihe` (`ID_Reihe`, `Name`, `Beschreibung`) VALUES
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

INSERT IGNORE INTO `CastCrew`
 (`ID_Person`,`Name`,`NameEn`,`Rolle`,`RolleEn`,`Beschreibung`,`BeschreibungEn`,`Geburtsjahr`,`Land`,`Aktiv`) VALUES
 (1,'George Lucas',NULL,'Regie & Produktion','Director & Producer','Erfinder von Star Wars und Mitgründer von Industrial Light & Magic – Ehrengast der Star-Wars-Launch-Events.','Creator of Star Wars and co-founder of Industrial Light & Magic – guest of honour at the Star Wars launch events.',1944,'USA',1),
 (2,'Harrison Ford',NULL,'Schauspieler','Actor','Darsteller von Han Solo (Star Wars) und Indiana Jones – sein Gesicht prägt die Blockbuster der 1980er.','Played Han Solo (Star Wars) and Indiana Jones – the face of the 1980s blockbusters.',1942,'USA',1),
 (3,'Tom Holland',NULL,'Schauspieler','Actor','Hauptdarsteller der Spider-Man-Reihe im Marvel Cinematic Universe – von Homecoming (2017) bis Brand New Day (2026).','Lead actor of the MCU Spider-Man series – from Homecoming (2017) to Brand New Day (2026).',1996,'Großbritannien',1),
 (4,'Johnny Depp',NULL,'Schauspieler','Actor','Verkörperte Captain Jack Sparrow in Pirates of the Caribbean – Stargast der Piraten-Reihe.','Played Captain Jack Sparrow in Pirates of the Caribbean – guest star of the franchise.',1963,'USA',1),
 (5,'Tom Hanks',NULL,'Schauspieler / Synchronstimme','Actor / Voice','Die Stimme von Woody in Toy Story und mehrfacher Oscar-Preisträger.','The voice of Woody in Toy Story and multiple Academy Award winner.',1956,'USA',1);

INSERT IGNORE INTO `FilmCastCrew` (`ID_Film`,`ID_Person`,`Sortierung`) VALUES
 (43,1,0),(125,1,0),(126,1,0),
 (43,2,0),(125,2,0),(126,2,0),
 (109,3,0),(61,3,0),(133,3,0),(134,3,0),
 (127,4,0),(128,4,0),
 (113,5,0),(129,5,0),(130,5,0);

INSERT IGNORE INTO `SpecialCastCrew` (`ID_Special`, `ID_Person`, `Sortierung`)
SELECT sp.ID, 1, 0 FROM `Special` sp WHERE sp.Name LIKE 'Star Wars%' ORDER BY sp.ID LIMIT 1;
INSERT IGNORE INTO `SpecialCastCrew` (`ID_Special`, `ID_Person`, `Sortierung`)
SELECT sp.ID, 2, 0 FROM `Special` sp WHERE sp.Name LIKE 'Star Wars%' ORDER BY sp.ID LIMIT 1;

-- ===========================================================================
-- Rev. 53: audit hardening + SaaS extensions (all statements idempotent):
--   * Sitzsperre        – pessimistic seat locking (5-minute hold, P1-2)
--   * Film DECIMAL(10,2) for LogenPreis/Preis (P1-3)
--   * hot-path indexes   – Res_beinh_Platz/Auffuehrung (P1-5, guarded)
--   * Preisregel         – dynamic pricing rules (P3-1)
--   * TreuePunkte + Benutzer.TreuePunkteGuthaben – loyalty engine (P3-3)
--   * Reservierung.QrHash – signed QR e-ticket payload (P3-2)
-- ===========================================================================

-- 1) Pessimistic seat locking -------------------------------------------------
CREATE TABLE IF NOT EXISTS `Sitzsperre` (
  `ID_Sperre`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Auffuehrung` bigint(20) UNSIGNED NOT NULL,
  `Reihe`          smallint(6) NOT NULL,
  `Spalte`         smallint(6) NOT NULL,
  `ID_Benutzer`    bigint(20) UNSIGNED NULL,
  `Erstellt`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Sperre`),
  UNIQUE KEY `uq_auffuehrung_sitz` (`ID_Auffuehrung`,`Reihe`,`Spalte`),
  KEY `idx_auffuehrung` (`ID_Auffuehrung`),
  KEY `idx_erstellt` (`Erstellt`),
  CONSTRAINT `FK_Sitzsperre_Auffuehrung` FOREIGN KEY (`ID_Auffuehrung`)
    REFERENCES `Auffuehrung` (`ID_Auffuehrung`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) DECIMAL(10,2) for the two remaining double money columns (guarded) --------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'LogenPreis'
      AND DATA_TYPE <> 'decimal') > 0,
  'ALTER TABLE `Film` MODIFY `LogenPreis` DECIMAL(10,2) NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film' AND COLUMN_NAME = 'Preis'
      AND DATA_TYPE <> 'decimal') > 0,
  'ALTER TABLE `Film` MODIFY `Preis` DECIMAL(10,2) NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3) Hot-path indexes (guarded by leading-column check; Reservierung/Zahlung/
--    Rechnung indexes already exist in their table definitions) ----------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Res_beinh_Platz'
      AND COLUMN_NAME = 'ID_Auffuehrung' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `Res_beinh_Platz` ADD INDEX `IDX_Res_beinh_Platz_Auffuehrung` (`ID_Auffuehrung`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Auffuehrung'
      AND COLUMN_NAME = 'Datum' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `Auffuehrung` ADD INDEX `IDX_Auffuehrung_Datum` (`Datum`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Auffuehrung'
      AND COLUMN_NAME = 'ID_Saal' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `Auffuehrung` ADD INDEX `IDX_Auffuehrung_Saal` (`ID_Saal`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4) Dynamic pricing rules (demand-based ticket pricing, Rev. 53 P3-1) ---------
CREATE TABLE IF NOT EXISTS `Preisregel` (
  `ID_Regel`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`           varchar(80) NOT NULL,
  `ID_Film`        bigint(20) UNSIGNED NULL,
  `ID_Saal`        bigint(20) UNSIGNED NULL,
  `Wochentag`      enum('mo','di','mi','do','fr','sa','so') NULL,
  `UhrzeitVon`     time NULL,
  `UhrzeitBis`     time NULL,
  `Multiplikator`  decimal(5,2) NOT NULL DEFAULT 1.00,
  `RabattBetrag`   decimal(10,2) NULL,
  `Aktiv`          tinyint(1) NOT NULL DEFAULT 1,
  `Erstellt`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Regel`),
  KEY `idx_film` (`ID_Film`),
  KEY `idx_saal` (`ID_Saal`),
  KEY `idx_wochentag` (`Wochentag`),
  KEY `idx_aktiv` (`Aktiv`),
  CONSTRAINT `FK_Preisregel_Film` FOREIGN KEY (`ID_Film`) REFERENCES `Film` (`ID_Film`) ON DELETE CASCADE,
  CONSTRAINT `FK_Preisregel_Saal` FOREIGN KEY (`ID_Saal`) REFERENCES `Saal` (`ID_Saal`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: three default pricing rules (idempotent via NOT EXISTS guards)
INSERT INTO `Preisregel` (`Name`, `Wochentag`, `UhrzeitVon`, `UhrzeitBis`, `Multiplikator`, `RabattBetrag`, `Aktiv`)
SELECT 'Weekend surcharge Saturday (+20%)', 'sa', NULL, NULL, 1.20, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Preisregel` WHERE `Name` = 'Weekend surcharge Saturday (+20%)');

INSERT INTO `Preisregel` (`Name`, `Wochentag`, `UhrzeitVon`, `UhrzeitBis`, `Multiplikator`, `RabattBetrag`, `Aktiv`)
SELECT 'Weekend surcharge Sunday (+20%)', 'so', NULL, NULL, 1.20, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Preisregel` WHERE `Name` = 'Weekend surcharge Sunday (+20%)');

INSERT INTO `Preisregel` (`Name`, `Wochentag`, `UhrzeitVon`, `UhrzeitBis`, `Multiplikator`, `RabattBetrag`, `Aktiv`)
SELECT 'Late-night surcharge (22:00-23:59, +10%)', NULL, '22:00:00', '23:59:00', 1.10, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `Preisregel` WHERE `Name` = 'Late-night surcharge (22:00-23:59, +10%)');

-- 5) Loyalty points engine (Rev. 53 P3-3) --------------------------------------
CREATE TABLE IF NOT EXISTS `TreuePunkte` (
  `ID_Punkt`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`      bigint(20) UNSIGNED NOT NULL,
  `Punkte`           int(11) NOT NULL,
  `Quelle`           enum('booking','refund','bonus','redeem','signup') NOT NULL,
  `ID_Reservierung`  bigint(20) UNSIGNED NULL,
  `Notiz`            varchar(200) NULL,
  `Erstellt`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Punkt`),
  KEY `idx_benutzer` (`ID_Benutzer`),
  CONSTRAINT `FK_TreuePunkte_Benutzer` FOREIGN KEY (`ID_Benutzer`) REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `FK_TreuePunkte_Reservierung` FOREIGN KEY (`ID_Reservierung`) REFERENCES `Reservierung` (`ID_Reservierung`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
      AND COLUMN_NAME = 'TreuePunkteGuthaben') = 0,
  'ALTER TABLE `Benutzer` ADD COLUMN `TreuePunkteGuthaben` int(11) NOT NULL DEFAULT 0 AFTER `MitgliedBis`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('loyalty_points_per_euro',     '10',   'Rev. 53: loyalty points granted per EUR 1 spent'),
  ('loyalty_euro_per_100_points', '5.00', 'Rev. 53: EUR value per 100 loyalty points on redemption');

-- 6) QR e-ticket payload column (guarded; signed JSON, see includes/qr_ticket.php)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
      AND COLUMN_NAME = 'QrHash') = 0,
  'ALTER TABLE `Reservierung` ADD COLUMN `QrHash` text NULL AFTER `BuchungsNummer`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ===========================================================================
-- Rev. 54: performance follow-up (guarded, idempotent)
--   * composite index Reservierung(Status, GeaendertAm)
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Reservierung'
      AND INDEX_NAME='IDX_Reservierung_Status_GeaendertAm') = 0,
  'ALTER TABLE `Reservierung` ADD INDEX `IDX_Reservierung_Status_GeaendertAm` (`Status`, `GeaendertAm`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 57: single-tenant deployment — the multi-tenant (Mandant), staff shift
-- (Schicht), analytics (TagesKPI) and AI forecasting (Prognose) extensions were
-- removed. Existing databases keep their old tables harmlessly; no new data is
-- written to them.

-- ===========================================================================
-- Rev. 60A (T2.5): standalone Kassensystem — register tables + Kasse permission
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `KassenSession` (
  `ID_KassenSession` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`      bigint(20) UNSIGNED NOT NULL,
  `EroeffnetAm`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `GeschlossenAm`    datetime NULL,
  `Startbestand`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `IstBestand`       DECIMAL(10,2) NULL,
  `Differenz`        DECIMAL(10,2) NULL,
  `Status`           enum('offen','geschlossen') NOT NULL DEFAULT 'offen',
  `Notiz`            varchar(255) NULL,
  PRIMARY KEY (`ID_KassenSession`),
  KEY `IDX_KassenSession_Status` (`Status`),
  KEY `IDX_KassenSession_Benutzer` (`ID_Benutzer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 68 (Slice 2): Z-Report columns on legacy KassenSession tables (guarded).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'KassenSession'
      AND COLUMN_NAME = 'IstBestand') = 0,
  'ALTER TABLE `KassenSession` ADD COLUMN `IstBestand` DECIMAL(10,2) NULL AFTER `Startbestand`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'KassenSession'
      AND COLUMN_NAME = 'Differenz') = 0,
  'ALTER TABLE `KassenSession` ADD COLUMN `Differenz` DECIMAL(10,2) NULL AFTER `IstBestand`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `KassenTransaktion` (
  `ID_KassenTransaktion` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_KassenSession`     bigint(20) UNSIGNED NOT NULL,
  `ID_Reservierung`      bigint(20) UNSIGNED NULL,
  `ID_Benutzer`          bigint(20) UNSIGNED NOT NULL,
  `Typ`                  enum('ticket','snack','combo','storno') NOT NULL DEFAULT 'ticket',
  `BetragBrutto`         DECIMAL(10,2) NOT NULL,
  `Waehrung`             char(3) NOT NULL DEFAULT 'EUR',
  `ErstelltAm`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_KassenTransaktion`),
  KEY `IDX_KassenTransaktion_Session` (`ID_KassenSession`),
  KEY `IDX_KassenTransaktion_Reservierung` (`ID_Reservierung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `KassenZahlung` (
  `ID_KassenZahlung`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_KassenTransaktion` bigint(20) UNSIGNED NOT NULL,
  `Zahlungsart`          enum('bar','karte') NOT NULL,
  `Betrag`               DECIMAL(10,2) NOT NULL,
  `Gegeben`              DECIMAL(10,2) NULL,
  `Rueckgeld`            DECIMAL(10,2) NULL,
  `TerminalRef`          varchar(64) NULL,
  `Status`               enum('simuliert','bestaetigt','fehlgeschlagen') NOT NULL DEFAULT 'simuliert',
  `Zeit`                 datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_KassenZahlung`),
  KEY `IDX_KassenZahlung_Transaktion` (`ID_KassenTransaktion`),
  KEY `IDX_KassenZahlung_Zeit` (`Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kasse role (`box_office`, PersonalRolle ID 3) gets pos.use (idempotent guard)
INSERT INTO `RolleRecht` (`ID_Rolle`, `Recht`)
SELECT 3, 'pos.use' FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `RolleRecht` WHERE `ID_Rolle` = 3 AND `Recht` = 'pos.use'
);

-- ===========================================================================
-- Rev. 60B (T3.1): external SaaS link registry + links permissions
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `ExternerLink` (
  `ID_ExternerLink` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`            varchar(100) NOT NULL,
  `Beschreibung`    varchar(255) NULL,
  `UrlVorlage`      varchar(255) NOT NULL,
  `Icon`            varchar(32)  NOT NULL DEFAULT 'info',
  `LdapGruppe`      varchar(80)  NULL,
  `Sortierung`      int(11)      NOT NULL DEFAULT 100,
  `Aktiv`           tinyint(1)   NOT NULL DEFAULT 1,
  `ErstelltAm`      datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_ExternerLink`),
  KEY `IDX_ExternerLink_Aktiv` (`Aktiv`, `Sortierung`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ExternerLink`
  (`ID_ExternerLink`, `Name`, `Beschreibung`, `UrlVorlage`, `Icon`, `LdapGruppe`, `Sortierung`, `Aktiv`)
VALUES
  (1, 'Nextcloud', 'Groupware & Dateien', '${NEXTCLOUD_URL}', 'key', NULL, 10, 1),
  (2, 'Externes Buchungssystem', 'Platzhalter – URL in .env setzen', '${EXT_BOOKING_URL}', 'ticket', NULL, 20, 0);

-- Rev. 81: fix the typo in the seeded Nextcloud link description (idempotent, no-op once fixed).
UPDATE `ExternerLink` SET `Beschreibung` = 'Groupware & Dateien'
 WHERE `ID_ExternerLink` = 1 AND `Beschreibung` = 'Gruppenware & Dateien';

-- links.use for every staff role (idempotent guard)
INSERT INTO `RolleRecht` (`ID_Rolle`, `Recht`)
SELECT pr.ID_Rolle, 'links.use' FROM `PersonalRolle` pr
WHERE NOT EXISTS (
  SELECT 1 FROM `RolleRecht` rr WHERE rr.ID_Rolle = pr.ID_Rolle AND rr.Recht = 'links.use'
);


-- ===========================================================================
-- Rev. 63: Member Area Expansion + Catalog/Archive/Collections (idempotent)
--   * Benutzer extended master data (guarded ADD COLUMN IF NOT EXISTS)
--   * MitgliedPraeferenz         – normalised member preferences
--   * TreueStufe / TreuePraemie / MitgliedPraemie – loyalty tiers + rewards wallet
--   * Merkliste / Sitzpraeferenz – watchlist + saved seat preferences
--   * FilmJournal                – personal movie journal + ratings
--   * GruppenBuchung / GruppenTeilnehmer / GruppenSitz – group booking + split-pay
--   * FilmKollektion / KollektionFilm – curated collections / theme weeks
--   Static seeds: 4 loyalty tiers, 5 reward templates, config flags.
--   Dynamic data (150 members, 22 movies, 30 archive/classics, 8 collections)
--   is created by: php app/cli/seed_all.php (Rev. 63 seeders).
-- ===========================================================================

-- 1) Extended member master data on Benutzer (additive, guarded) -------------
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Land`             varchar(60)  NOT NULL DEFAULT 'DE';
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `BevorzugterSaal`  bigint(20) UNSIGNED NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `FavoritenGenres`  varchar(200) NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `SprachPraeferenz` enum('DE','OV','OmU','Dubbed') NOT NULL DEFAULT 'DE';
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Barrierefreiheit` varchar(200) NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `NewsletterOptIn`  tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `PushOptIn`        tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `MitgliederID`     varchar(20) NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `QrMitgliederCode` varchar(64) NULL;
-- Rev. 65 (OT-001): LoyaltyTier uses the portable information_schema PREPARE guard
-- (works on MySQL + MariaDB, unlike the MariaDB-only ADD COLUMN IF NOT EXISTS).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
      AND COLUMN_NAME = 'LoyaltyTier') = 0,
  'ALTER TABLE `Benutzer` ADD COLUMN `LoyaltyTier` enum(''bronze'',''silver'',''gold'',''platinum'') NOT NULL DEFAULT ''bronze''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Unique member ID (guarded; NULLs may repeat) + FK BevorzugterSaal → Saal
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
      AND INDEX_NAME = 'UQ_Benutzer_MitgliederID') = 0,
  'ALTER TABLE `Benutzer` ADD UNIQUE KEY `UQ_Benutzer_MitgliederID` (`MitgliederID`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
      AND CONSTRAINT_NAME = 'FK_Benutzer_BevorzugterSaal') = 0,
  'ALTER TABLE `Benutzer` ADD CONSTRAINT `FK_Benutzer_BevorzugterSaal`
     FOREIGN KEY (`BevorzugterSaal`) REFERENCES `Saal` (`ID_Saal`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Normalised member preferences (server-side truth for personalisation) ---
CREATE TABLE IF NOT EXISTS `MitgliedPraeferenz` (
  `ID_Praeferenz` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`   bigint(20) UNSIGNED NOT NULL,
  `PraeferenzTyp` enum('genre','auditorium','language','accessibility') NOT NULL,
  `Wert`          varchar(120) NOT NULL,
  `Prioritaet`    tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `Erstellt`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Praeferenz`),
  KEY `IDX_MitgliedPraeferenz_Benutzer` (`ID_Benutzer`),
  CONSTRAINT `FK_MitgliedPraeferenz_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Loyalty tiers + rewards wallet (Feature 1: CineClub) ---------------------
CREATE TABLE IF NOT EXISTS `TreueStufe` (
  `ID_Stufe`      tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Schluessel`    varchar(20) NOT NULL,          -- bronze|silver|gold|platinum
  `Bezeichnung`   varchar(60) NOT NULL,
  `MinPunkte`     int(11) NOT NULL DEFAULT 0,
  `RabattProzent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `Vorteile`      text NULL,                     -- JSON array of perk strings
  `Sortierung`    tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `Aktiv`         tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_Stufe`),
  UNIQUE KEY `UQ_TreueStufe_Schluessel` (`Schluessel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `TreueStufe`
  (`ID_Stufe`,`Schluessel`,`Bezeichnung`,`MinPunkte`,`RabattProzent`,`Vorteile`,`Sortierung`,`Aktiv`) VALUES
 (1,'bronze','Bronze',0,0.00,'["Punkte sammeln bei jedem Ticket- und Snack-Kauf","Geburtstags-Gruß"]',1,1),
 (2,'silver','Silber',500,2.00,'["2 % Mitglieder-Bonus auf Tickets","Früher Zugang zu Previews"]',2,1),
 (3,'gold','Gold',1500,5.00,'["5 % Bonus auf Tickets","Kostenloses Popcorn-Upgrade (1x/Monat)","Watchlist-Benachrichtigungen"]',3,1),
 (4,'platinum','Platin',4000,10.00,'["10 % Bonus auf Tickets","Freie Platzwahl in der Komfortklasse","Lounge-Einladungen","Persönlicher Kinobetreuer"]',4,1);

-- Rev. 65 (OT-001): backfill LoyaltyTier from the points-based tier threshold
-- (idempotent: only rows whose stored tier differs from the derived tier change).
UPDATE `Benutzer` b
   SET b.`LoyaltyTier` = COALESCE((
         SELECT s.`Schluessel` FROM `TreueStufe` s
          WHERE s.`Aktiv` = 1 AND s.`MinPunkte` <= b.`TreuePunkteGuthaben`
          ORDER BY s.`MinPunkte` DESC LIMIT 1), 'bronze')
 WHERE b.`LoyaltyTier` <> COALESCE((
         SELECT s.`Schluessel` FROM `TreueStufe` s
          WHERE s.`Aktiv` = 1 AND s.`MinPunkte` <= b.`TreuePunkteGuthaben`
          ORDER BY s.`MinPunkte` DESC LIMIT 1), 'bronze');

CREATE TABLE IF NOT EXISTS `TreuePraemie` (
  `ID_Praemie`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`         varchar(80) NOT NULL,
  `Beschreibung` varchar(255) NULL,
  `PunkteKosten` int(11) NOT NULL,
  `Typ`          enum('freiticket','snack','rabatt','vip') NOT NULL DEFAULT 'rabatt',
  `Wert`         decimal(8,2) NULL,
  `Aktiv`        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_Praemie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `TreuePraemie`
  (`ID_Praemie`,`Name`,`Beschreibung`,`PunkteKosten`,`Typ`,`Wert`,`Aktiv`) VALUES
 (1,'Popcorn-Upgrade (klein zu mittel)','Einmalig beim nächsten Kinobesuch einlösbar.',300,'snack',1.50,1),
 (2,'5-Euro-Gutschein','Rabattgutschein für Tickets oder Snacks.',250,'rabatt',5.00,1),
 (3,'Freiticket Standardklasse','Ein reguläres Kinoticket (Standardklasse) nach Wahl.',500,'freiticket',8.50,1),
 (4,'Kombi-Upgrade','1x Getränk + 1x Popcorn klein gratis zum Ticket.',800,'snack',4.50,1),
 (5,'VIP-Premieren-Zugang','Bevorzugter Einlass zu einer Premiere nach Wahl.',1200,'vip',0.00,1);

CREATE TABLE IF NOT EXISTS `MitgliedPraemie` (
  `ID_MitgliedPraemie` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`        bigint(20) UNSIGNED NOT NULL,
  `ID_Praemie`         bigint(20) UNSIGNED NOT NULL,
  `Code`               varchar(32) NOT NULL,
  `Status`             enum('offen','eingeloest','abgelaufen') NOT NULL DEFAULT 'offen',
  `GueltigBis`         date NULL,
  `EingeloestAm`       datetime NULL,
  `Erstellt`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_MitgliedPraemie`),
  UNIQUE KEY `UQ_MitgliedPraemie_Code` (`Code`),
  KEY `IDX_MitgliedPraemie_Benutzer` (`ID_Benutzer`),
  CONSTRAINT `FK_MitgliedPraemie_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `FK_MitgliedPraemie_Praemie` FOREIGN KEY (`ID_Praemie`)
    REFERENCES `TreuePraemie` (`ID_Praemie`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Watchlist + saved seat preferences (Feature 2: CinePass) ----------------
CREATE TABLE IF NOT EXISTS `Merkliste` (
  `ID_Merkliste`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`     bigint(20) UNSIGNED NOT NULL,
  `ID_Film`         bigint(20) UNSIGNED NOT NULL,
  `Benachrichtigen` tinyint(1) NOT NULL DEFAULT 1,
  `HinzugefuegtAm`  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Merkliste`),
  UNIQUE KEY `UQ_Merkliste_Benutzer_Film` (`ID_Benutzer`,`ID_Film`),
  KEY `IDX_Merkliste_Film` (`ID_Film`),
  CONSTRAINT `FK_Merkliste_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `FK_Merkliste_Film` FOREIGN KEY (`ID_Film`)
    REFERENCES `Film` (`ID_Film`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Sitzpraeferenz` (
  `ID_Sitzpraeferenz` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`       bigint(20) UNSIGNED NOT NULL,
  `ID_Saal`           bigint(20) UNSIGNED NOT NULL,
  `Reihe`             smallint(6) NOT NULL,
  `Spalte`            smallint(6) NOT NULL,
  `Notiz`             varchar(120) NULL,
  `Erstellt`          datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Sitzpraeferenz`),
  UNIQUE KEY `UQ_Sitzpraeferenz_Benutzer_Saal` (`ID_Benutzer`,`ID_Saal`),
  CONSTRAINT `FK_Sitzpraeferenz_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `FK_Sitzpraeferenz_Saal` FOREIGN KEY (`ID_Saal`)
    REFERENCES `Saal` (`ID_Saal`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Movie journal + private ratings (Feature 4) ------------------------------
CREATE TABLE IF NOT EXISTS `FilmJournal` (
  `ID_Journal`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`     bigint(20) UNSIGNED NOT NULL,
  `ID_Film`         bigint(20) UNSIGNED NOT NULL,
  `ID_Reservierung` bigint(20) UNSIGNED NULL,
  `BesuchtAm`       date NOT NULL,
  `Bewertung`       tinyint(3) UNSIGNED NULL,      -- private rating 1..5
  `Notiz`           text NULL,
  `Erstellt`        datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Journal`),
  KEY `IDX_FilmJournal_Benutzer` (`ID_Benutzer`,`BesuchtAm`),
  KEY `IDX_FilmJournal_Film` (`ID_Film`),
  CONSTRAINT `FK_FilmJournal_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `FK_FilmJournal_Film` FOREIGN KEY (`ID_Film`)
    REFERENCES `Film` (`ID_Film`) ON DELETE CASCADE,
  CONSTRAINT `FK_FilmJournal_Reservierung` FOREIGN KEY (`ID_Reservierung`)
    REFERENCES `Reservierung` (`ID_Reservierung`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Private screening / group booking + split-pay (Feature 3) ---------------
CREATE TABLE IF NOT EXISTS `GruppenBuchung` (
  `ID_Gruppe`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Ersteller`   bigint(20) UNSIGNED NOT NULL,
  `ID_Auffuehrung` bigint(20) UNSIGNED NOT NULL,
  `Code`           varchar(12) NOT NULL,
  `Titel`          varchar(120) NULL,
  `Status`         enum('offen','reserviert','bezahlt','storniert') NOT NULL DEFAULT 'offen',
  `GesamtBetrag`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `ErstelltAm`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Gruppe`),
  UNIQUE KEY `UQ_GruppenBuchung_Code` (`Code`),
  KEY `IDX_GruppenBuchung_Auffuehrung` (`ID_Auffuehrung`),
  CONSTRAINT `FK_GruppenBuchung_Ersteller` FOREIGN KEY (`ID_Ersteller`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `FK_GruppenBuchung_Auffuehrung` FOREIGN KEY (`ID_Auffuehrung`)
    REFERENCES `Auffuehrung` (`ID_Auffuehrung`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `GruppenTeilnehmer` (
  `ID_Teilnehmer` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Gruppe`     bigint(20) UNSIGNED NOT NULL,
  `ID_Benutzer`   bigint(20) UNSIGNED NULL,
  `Name`          varchar(150) NOT NULL,
  `Email`         varchar(254) NULL,
  `Anteil`        DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `Status`        enum('eingeladen','beigetreten','bezahlt') NOT NULL DEFAULT 'eingeladen',
  `BeigetretenAm` datetime NULL,
  `BezahltAm`     datetime NULL,
  PRIMARY KEY (`ID_Teilnehmer`),
  KEY `IDX_GruppenTeilnehmer_Gruppe` (`ID_Gruppe`),
  CONSTRAINT `FK_GruppenTeilnehmer_Gruppe` FOREIGN KEY (`ID_Gruppe`)
    REFERENCES `GruppenBuchung` (`ID_Gruppe`) ON DELETE CASCADE,
  CONSTRAINT `FK_GruppenTeilnehmer_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `GruppenSitz` (
  `ID_Gruppe`      bigint(20) UNSIGNED NOT NULL,
  `ID_Auffuehrung` bigint(20) UNSIGNED NOT NULL,
  `Reihe`          smallint(6) NOT NULL,
  `Spalte`         smallint(6) NOT NULL,
  PRIMARY KEY (`ID_Gruppe`,`Reihe`,`Spalte`),
  CONSTRAINT `FK_GruppenSitz_Gruppe` FOREIGN KEY (`ID_Gruppe`)
    REFERENCES `GruppenBuchung` (`ID_Gruppe`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7) Curated film collections / theme weeks (Pillar D) -----------------------
CREATE TABLE IF NOT EXISTS `FilmKollektion` (
  `ID_Kollektion`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`           varchar(120) NOT NULL,
  `NameEn`         varchar(120) NULL,
  `Beschreibung`   text NULL,
  `BeschreibungEn` text NULL,
  `Typ`            enum('theme_week','director_spotlight','genre_series','oscar_winners','restored_4k','special_event') NOT NULL DEFAULT 'theme_week',
  `CoverUrl`       varchar(255) NULL,
  `StartDatum`     date NULL,
  `EndDatum`       date NULL,
  `Aktiv`          tinyint(1) NOT NULL DEFAULT 1,
  `Erstellt`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Kollektion`),
  UNIQUE KEY `UQ_FilmKollektion_Name` (`Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `KollektionFilm` (
  `ID_Kollektion` bigint(20) UNSIGNED NOT NULL,
  `ID_Film`       bigint(20) UNSIGNED NOT NULL,
  `Sortierung`    int(11) NOT NULL DEFAULT 0,
  `Notiz`         varchar(200) NULL,
  PRIMARY KEY (`ID_Kollektion`,`ID_Film`),
  KEY `IDX_KollektionFilm_Film` (`ID_Film`),
  CONSTRAINT `FK_KollektionFilm_Kollektion` FOREIGN KEY (`ID_Kollektion`)
    REFERENCES `FilmKollektion` (`ID_Kollektion`) ON DELETE CASCADE,
  CONSTRAINT `FK_KollektionFilm_Film` FOREIGN KEY (`ID_Film`)
    REFERENCES `Film` (`ID_Film`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8) Feature flags for the member area (admin-toggleable) ---------------------
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`,`Wert`,`Beschreibung`) VALUES
 ('gruppe_max_teilnehmer','8','Rev. 63: maximale Teilnehmer je Gruppenbuchung'),
 ('journal_aktiv','1','Rev. 63: Film-Journal & Bewertungen im Mitgliederbereich aktiv'),
 ('merkliste_aktiv','1','Rev. 63: Merkliste (Watchlist) im Mitgliederbereich aktiv'),
 ('loyalty_tier_aktiv','1','Rev. 63: Treue-Stufen (Bronze/Silber/Gold/Platin) aktiv'),
 ('loyalty_tier_rabatt_aktiv','0','Rev. 63: Stufen-Rabatt (TreueStufe.RabattProzent) im Checkout aktiv (0=aus, Default)');

-- ===========================================================================
-- Rev. 67 (WP3): accounting subpage (Buchungen / Rechnungswesen) —
-- the Buchhaltung role (PersonalRolle 8) gets accounting.view; Admin (mgmt)
-- keeps access via the hat_rolle('mgmt') short-circuit. Idempotent guard.
-- ===========================================================================
INSERT INTO `RolleRecht` (`ID_Rolle`, `Recht`)
SELECT 8, 'accounting.view' FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `RolleRecht` WHERE `ID_Rolle` = 8 AND `Recht` = 'accounting.view'
);

-- ===========================================================================
-- Rev. 71 (Slice 1): Country-specific VAT (Umsatzsteuer) — configurable country
-- + rate catalogue, and tax breakdown columns on POS transactions.
--   * Konfiguration.ust_land        — country code (DE default; DE=19 % mandatory)
--   * UStSatz                       — country → VAT rate catalogue (DE 19.00)
--   * KassenTransaktion.BetragNetto / BetragUst / UStProzent (guarded ALTERs)
-- ===========================================================================
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('ust_land',         'DE', 'Rev. 71: Ländercode der Umsatzsteuer (DE Standard, AT, CH)'),
  ('ust_satz_prozent', '19', 'Rev. 71: USt-Satz in % für das gewählte Land (Standard DE=19)');

CREATE TABLE IF NOT EXISTS `UStSatz` (
  `Land`        char(2)      NOT NULL,
  `SatzProzent` DECIMAL(5,2) NOT NULL,
  `Bezeichnung` varchar(60)  NOT NULL DEFAULT '',
  PRIMARY KEY (`Land`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `UStSatz` (`Land`, `SatzProzent`, `Bezeichnung`) VALUES
  ('DE', 19.00, 'Deutschland – Regelsteuersatz'),
  ('AT', 20.00, 'Österreich – Normalsteuersatz'),
  ('CH',  8.10, 'Schweiz – Normalsatz');

-- Guarded ALTERs: tax breakdown on POS transactions (KassenTransaktion)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'KassenTransaktion'
      AND COLUMN_NAME = 'BetragNetto') = 0,
  'ALTER TABLE `KassenTransaktion` ADD COLUMN `BetragNetto` DECIMAL(10,2) NULL AFTER `BetragBrutto`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'KassenTransaktion'
      AND COLUMN_NAME = 'BetragUst') = 0,
  'ALTER TABLE `KassenTransaktion` ADD COLUMN `BetragUst` DECIMAL(10,2) NULL AFTER `BetragNetto`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'KassenTransaktion'
      AND COLUMN_NAME = 'UStProzent') = 0,
  'ALTER TABLE `KassenTransaktion` ADD COLUMN `UStProzent` DECIMAL(5,2) NULL AFTER `BetragUst`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ===========================================================================
-- Rev. 73: Employee time tracking (lightweight overlay on Benutzer/Mitarbeiter).
--   * MitarbeiterZeiterfassung — clock-in/out sessions (open session per user)
--   * ZeiterfassungPause       — individual breaks within a session
--   * Quelle                  — 'lokal' | 'ldap' (works with LDAP OFF)
--   * Konfiguration keys      — external accounting config (feature toggle OFF)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `MitarbeiterZeiterfassung` (
  `ID_Zeiterfassung` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`      bigint(20) UNSIGNED NOT NULL,
  `GestartetAm`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `BeendetAm`        datetime NULL DEFAULT NULL,
  `PauseSekunden`    int NOT NULL DEFAULT 0,
  `Projekt`          varchar(100) NULL DEFAULT NULL,
  `Notiz`            varchar(500) NULL DEFAULT NULL,
  `Quelle`           enum('lokal','ldap') NOT NULL DEFAULT 'lokal',
  PRIMARY KEY (`ID_Zeiterfassung`),
  KEY `IDX_Zeiterfassung_Benutzer` (`ID_Benutzer`),
  KEY `IDX_Zeiterfassung_GestartetAm` (`GestartetAm`),
  CONSTRAINT `FK_Zeiterfassung_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ZeiterfassungPause` (
  `ID_Pause`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Zeiterfassung`  bigint(20) UNSIGNED NOT NULL,
  `GestartetAm`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `BeendetAm`         datetime NULL DEFAULT NULL,
  PRIMARY KEY (`ID_Pause`),
  KEY `IDX_Pause_Zeiterfassung` (`ID_Zeiterfassung`),
  CONSTRAINT `FK_Pause_Zeiterfassung` FOREIGN KEY (`ID_Zeiterfassung`)
    REFERENCES `MitarbeiterZeiterfassung` (`ID_Zeiterfassung`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 73: External accounting/invoicing configuration defaults (toggle OFF).
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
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
INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
  (1, 'timetracking.view'), (1, 'timetracking.manage'),
  (2, 'timetracking.view'), (3, 'timetracking.view'),
  (4, 'timetracking.view'), (5, 'timetracking.view'),
  (6, 'timetracking.view'), (7, 'timetracking.view'),
  (8, 'timetracking.view'), (8, 'timetracking.manage'),
  (8, 'accounting.export');

-- Rev. 73 marker replaced by the Rev. 80 status marker below.

-- ===========================================================================
-- Rev. 80: payment methods per user (Benutzer.Zahlungsinfo, JSON) + staff discount config.
--   * Token/last-4 references only — never raw PAN or CVC.
--   * Guarded ALTER via information_schema (legacy databases).
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
     AND COLUMN_NAME = 'Zahlungsinfo') = 0,
  'ALTER TABLE `Benutzer` ADD COLUMN `Zahlungsinfo` text NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 80: staff discount display configuration (Mein Konto → Mitarbeiterrabatte).
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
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
INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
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
--   * Konfiguration   – default SSO keys (empty = auto/env; no secrets here).
-- ===========================================================================
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('authentik_aktiv', '', 'Rev. 82: Authentik SSO tri-state activation (empty=auto flag, 1=on, 0=off)'),
  ('sso_manuell_aktiv', '0', 'Rev. 82: manual SSO endpoint override active (0=env defaults)'),
  ('sso_auto_redirect', '0', 'Rev. 82: auto-redirect the login form to Authentik (0/1)');

SELECT 'cinehausdb.sql OK (Rev. 82)' AS status;

-- ===========================================================================
-- Rev. 71: Cinema Control Center support tables (idempotent, additive only)
--   * KDM               – key delivery messages per film/hall (traffic lights)
--   * SaalSensor        – latest climate readings per hall (HVAC/CO₂ autopilot)
--   * BetriebsUebergabe – shift handover logbook (chronological)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `KDM` (
  `ID_KDM`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Film`     bigint(20) UNSIGNED NOT NULL,
  `ID_Saal`     bigint(20) UNSIGNED NOT NULL,
  `GueltigVon`  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `GueltigBis`  datetime NOT NULL,
  `Status`      varchar(20) NOT NULL DEFAULT 'aktiv',
  PRIMARY KEY (`ID_KDM`),
  KEY `IDX_KDM_Film` (`ID_Film`),
  KEY `IDX_KDM_Saal` (`ID_Saal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `SaalSensor` (
  `ID_Sensor`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Saal`     bigint(20) UNSIGNED NOT NULL,
  `Temperatur`  decimal(5,2) NULL DEFAULT NULL,
  `Co2`         int NULL DEFAULT NULL,
  `Luftfeuchte` decimal(5,2) NULL DEFAULT NULL,
  `Zeit`        datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Sensor`),
  KEY `IDX_Sensor_Saal` (`ID_Saal`),
  KEY `IDX_Sensor_Zeit` (`Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `BetriebsUebergabe` (
  `ID_Uebergabe` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`  bigint(20) UNSIGNED NOT NULL,
  `Zeit`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Inhalt`       varchar(1000) NOT NULL,
  `Schicht`      varchar(40) NOT NULL DEFAULT '',
  PRIMARY KEY (`ID_Uebergabe`),
  KEY `IDX_Uebergabe_Zeit` (`Zeit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'cinehausdb.sql OK (Rev. 71 Cinema Control)' AS status;

-- ===========================================================================
-- Rev. 83 (S20, ADR-Rev83-04b): Shift Scheduling re-added (Rev. 57 removed the
-- former Schicht schema). Minimal, guarded, additive:
--   * Schicht — planned staff shifts (user, start, end, note, status)
--   * RBAC: reuses existing `employees.manage` (no new role seeds; mgmt
--     short-circuits) — route gate admin_shifts => employees.manage.
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `Schicht` (
  `ID_Schicht`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer` bigint(20) UNSIGNED NOT NULL,
  `Beginn`      datetime NOT NULL,
  `Ende`        datetime NOT NULL,
  `Notiz`       varchar(255) NULL DEFAULT NULL,
  `Status`      enum('geplant','bestaetigt','abgesagt') NOT NULL DEFAULT 'geplant',
  `ErstelltAm`  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Schicht`),
  KEY `IDX_Schicht_Benutzer` (`ID_Benutzer`),
  KEY `IDX_Schicht_Beginn` (`Beginn`),
  CONSTRAINT `FK_Schicht_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'cinehausdb.sql OK (Rev. 83 S20 shifts)' AS status;

-- ===========================================================================
-- Rev. 83 (S23): bilingual snack names (EN secondary). Guarded ALTER —
-- additive only, safe on legacy databases. Page wiring for EN display follows
-- the bilingual sweep (DE fallback stays the default).
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Snack'
      AND COLUMN_NAME = 'NameEn') = 0,
  'ALTER TABLE `Snack` ADD COLUMN `NameEn` varchar(120) NULL AFTER `Name`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SELECT 'cinehausdb.sql OK (Rev. 83 S23 snack i18n)' AS status;

-- ===========================================================================
-- Rev. 84 (S2a): CineHouse gastronomy & restaurant domain (guarded, idempotent).
--   * Saal 10–15 (D2): 10 standard (large), 11–14 luxury lounges, 15 member
--     club lounge (enum value `club`, guarded Saal.Typ ALTER above).
--   * New tables (English identifiers, AGENT §9.1): MenuItem, MenuPlan,
--     DiningTable, TableReservation (RecordMode D6 from day one).
-- ===========================================================================
INSERT IGNORE INTO `Saal` (`ID_Saal`, `Name`, `Typ`, `Formate`) VALUES
  (10, 'Smaragd',           'gross',  '2D'),
  (11, 'Lounge Rubin',      'lounge', '2D'),
  (12, 'Lounge Saphir',     'lounge', '2D'),
  (13, 'Lounge Onyx',       'lounge', '2D'),
  (14, 'Lounge Champagner', 'lounge', '2D'),
  (15, 'Member Club',       'club',   '2D');

-- Rev. 84: seats for halls 10–15 (same import-rebuild pattern as halls 1–9).
-- Hall 10 (large): 8 × 10 = 80, classes 1–3 by row.
INSERT IGNORE INTO `Platz` (`Reihe`, `Spalte`, `ID_Saal`, `ID_Klasse`, `Sitztyp`, `PaarGruppe`)
SELECT r.Reihe, sp.Spalte, 10,
       CASE WHEN r.Reihe <= 3 THEN 1 WHEN r.Reihe <= 6 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 1 AS Reihe UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
       UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8) r
CROSS JOIN (SELECT 1 AS Spalte UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
       UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
       UNION ALL SELECT 9 UNION ALL SELECT 10) sp;

-- Lounges 11–14 + Member Club 15: 5 × 5 = 25 recliner seats, seat class 4.
INSERT IGNORE INTO `Platz` (`Reihe`, `Spalte`, `ID_Saal`, `ID_Klasse`, `Sitztyp`, `PaarGruppe`)
SELECT r.Reihe, sp.Spalte, s.ID_Saal, 4, 'normal', NULL
FROM (SELECT 11 AS ID_Saal UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14
        UNION ALL SELECT 15) s
CROSS JOIN (SELECT 1 AS Reihe UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS Spalte UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5) sp;

-- Rev. 84: gastronomy configuration (kitchen toggle + lounge upgrade + slot grid).
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('gastro_kitchen_open', '1', 'Rev. 84: Küchenstatus Restaurant (1 = geöffnet, 0 = geschlossen)'),
  ('gastro_lounge_upgrade_price', '15.00', 'Rev. 84: Aufpreis Lounge-/Club-Upgrade pro Ticket (EUR)'),
  ('gastro_slot_buffer_minutes', '30', 'Rev. 84: Rasterweite der Tisch-Zeitfenster in Minuten');

CREATE TABLE IF NOT EXISTS `MenuItem` (
  `ID_MenuItem`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Category`      enum('starters','mains','desserts','vegan','kids') NOT NULL,
  `Name`          varchar(120) NOT NULL,
  `NameEn`        varchar(160) NULL DEFAULT NULL,
  `Description`   varchar(255) NULL DEFAULT NULL,
  `DescriptionEn` varchar(255) NULL DEFAULT NULL,
  `Dietary`       varchar(120) NULL DEFAULT NULL,   -- JSON list (vegetarian, vegan, gluten_free, ...)
  `Allergens`     varchar(255) NULL DEFAULT NULL,
  `Price`         decimal(6,2) NOT NULL,
  `InSeat`        tinyint(1) NOT NULL DEFAULT 0,    -- eligible for in-seat dining (hall type lounge/club)
  `Active`        tinyint(1) NOT NULL DEFAULT 1,
  `SortOrder`     int NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_MenuItem`),
  KEY `IDX_MenuItem_Category` (`Category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `MenuPlan` (
  `ID_MenuPlan`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Kind`          enum('premiere','seasonal','dinner') NOT NULL DEFAULT 'dinner',
  `Title`         varchar(160) NOT NULL,
  `TitleEn`       varchar(160) NULL DEFAULT NULL,
  `Description`   varchar(500) NULL DEFAULT NULL,
  `DescriptionEn` varchar(500) NULL DEFAULT NULL,
  `FilmId`        bigint(20) UNSIGNED NULL DEFAULT NULL,
  `ValidFrom`     date NULL DEFAULT NULL,
  `ValidTo`       date NULL DEFAULT NULL,
  `Courses`       tinyint NOT NULL DEFAULT 2,
  `Price`         decimal(6,2) NOT NULL,
  `Active`        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_MenuPlan`),
  KEY `IDX_MenuPlan_Kind` (`Kind`),
  KEY `IDX_MenuPlan_Film` (`FilmId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `DiningTable` (
  `ID_DiningTable` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Label`          varchar(60) NOT NULL,
  `Area`           enum('restaurant','bar','lounge') NOT NULL DEFAULT 'restaurant',
  `Seats`          tinyint NOT NULL DEFAULT 2,
  `Active`         tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_DiningTable`),
  KEY `IDX_DiningTable_Area` (`Area`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `TableReservation` (
  `ID_TableReservation` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_DiningTable`      bigint(20) UNSIGNED NULL DEFAULT NULL,
  `ID_Benutzer`         bigint(20) UNSIGNED NULL DEFAULT NULL,
  `GuestName`           varchar(120) NOT NULL,
  `GuestEmail`          varchar(190) NOT NULL,
  `GuestPhone`          varchar(40) NULL DEFAULT NULL,
  `PartySize`           tinyint NOT NULL DEFAULT 2,
  `Area`                enum('restaurant','bar','lounge') NOT NULL DEFAULT 'restaurant',
  `SlotStart`           datetime NOT NULL,
  `SlotEnd`             datetime NOT NULL,
  `ID_Auffuehrung`      bigint(20) UNSIGNED NULL DEFAULT NULL,
  `Kind`                enum('pre','post','walkin') NOT NULL DEFAULT 'walkin',
  `Status`              enum('requested','confirmed','cancelled') NOT NULL DEFAULT 'requested',
  `Note`                varchar(255) NULL DEFAULT NULL,
  `RecordMode`          enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `CreatedAt`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_TableReservation`),
  KEY `IDX_TableRes_Area` (`Area`),
  KEY `IDX_TableRes_Slot` (`SlotStart`),
  KEY `IDX_TableRes_Screening` (`ID_Auffuehrung`),
  CONSTRAINT `FK_TableRes_Table` FOREIGN KEY (`ID_DiningTable`)
    REFERENCES `DiningTable` (`ID_DiningTable`) ON DELETE SET NULL,
  CONSTRAINT `FK_TableRes_Screening` FOREIGN KEY (`ID_Auffuehrung`)
    REFERENCES `Auffuehrung` (`ID_Auffuehrung`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 84: gastronomy seeds (fixed ID bands 1–15 / 1–4 / 1–10, idempotent).
INSERT IGNORE INTO `MenuItem`
  (`ID_MenuItem`, `Category`, `Name`, `NameEn`, `Description`, `DescriptionEn`,
   `Dietary`, `Allergens`, `Price`, `InSeat`, `Active`, `SortOrder`) VALUES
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
INSERT IGNORE INTO `MenuPlan`
  (`ID_MenuPlan`, `Kind`, `Title`, `TitleEn`, `Description`, `DescriptionEn`,
   `FilmId`, `ValidFrom`, `ValidTo`, `Courses`, `Price`, `Active`) VALUES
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
INSERT IGNORE INTO `DiningTable` (`ID_DiningTable`, `Label`, `Area`, `Seats`, `Active`) VALUES
(1, 'R1', 'restaurant', 2, 1), (2, 'R2', 'restaurant', 2, 1), (3, 'R3', 'restaurant', 4, 1),
(4, 'R4', 'restaurant', 4, 1), (5, 'R5', 'restaurant', 6, 1),
(6, 'L1 (Velvet Booth)', 'lounge', 4, 1), (7, 'L2 (Velvet Booth)', 'lounge', 4, 1),
(8, 'B1 (Bar Side)', 'bar', 2, 1), (9, 'B2 (Bar Side)', 'bar', 2, 1),
(10, 'L3 (Window)', 'lounge', 6, 1);

SELECT 'cinehausdb.sql OK (Rev. 84 S2a gastronomy)' AS status;

-- Rev. 84 (S2c): gastronomy permission bindings.
--   restaurant.manage → Theaterleitung (1) + Bar & Snacks (5); mgmt short-circuits.
INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
  (1, 'restaurant.manage'), (5, 'restaurant.manage');

SELECT 'cinehausdb.sql OK (Rev. 84 S2c gastronomy rbac)' AS status;

-- ===========================================================================
-- Rev. 84 (S3a): CineHouse luxury bar & lounge domain (guarded, idempotent).
--   * BarDrink     – signature cocktails, champagne, wine, spirits, mocktails,
--                    bar snacks (tasting notes, glass icon, film pairing, DE/EN)
--   * BarPreorder  – queue-free pre-orders (screening link + pickup slot)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `BarDrink` (
  `ID_BarDrink`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Category`       enum('signature','champagne','wine','spirit','mocktail','snack') NOT NULL,
  `Name`           varchar(120) NOT NULL,
  `NameEn`         varchar(160) NULL DEFAULT NULL,
  `TastingNotes`   varchar(255) NULL DEFAULT NULL,
  `TastingNotesEn` varchar(255) NULL DEFAULT NULL,
  `GlassIcon`      varchar(40) NULL DEFAULT NULL,   -- icon key (drink, cocktail, gem, ...)
  `FilmPairing`    varchar(160) NULL DEFAULT NULL,
  `Abv`            decimal(4,1) NULL DEFAULT NULL,  -- alcohol by volume (NULL = alcohol-free)
  `Price`          decimal(6,2) NOT NULL,
  `Active`         tinyint(1) NOT NULL DEFAULT 1,
  `SortOrder`      int NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_BarDrink`),
  KEY `IDX_BarDrink_Category` (`Category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `BarPreorder` (
  `ID_BarPreorder` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`    bigint(20) UNSIGNED NULL DEFAULT NULL,
  `GuestName`      varchar(120) NOT NULL,
  `GuestEmail`     varchar(190) NOT NULL,
  `ID_Auffuehrung` bigint(20) UNSIGNED NULL DEFAULT NULL,
  `PickupSlot`     enum('preshow','intermission') NOT NULL DEFAULT 'preshow',
  `ItemsJson`      text NOT NULL,                   -- [{"id":1,"qty":2}]
  `Total`          decimal(8,2) NOT NULL DEFAULT 0.00,
  `Status`         enum('requested','prepared','delivered','cancelled') NOT NULL DEFAULT 'requested',
  `RecordMode`     enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `CreatedAt`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_BarPreorder`),
  KEY `IDX_BarPreorder_Status` (`Status`),
  KEY `IDX_BarPreorder_Screening` (`ID_Auffuehrung`),
  CONSTRAINT `FK_BarPreorder_Screening` FOREIGN KEY (`ID_Auffuehrung`)
    REFERENCES `Auffuehrung` (`ID_Auffuehrung`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 84: bar configuration (occupancy thresholds + manual override).
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('bar_occupancy_lively', '6', 'Rev. 84: Auslastungsschwelle „Lebendig" (aktive Tisch-/Vorbestellungen)'),
  ('bar_occupancy_peak', '12', 'Rev. 84: Auslastungsschwelle „Peak" (aktive Tisch-/Vorbestellungen)'),
  ('bar_occupancy_override', '', 'Rev. 84: manueller Auslastungs-Override (quiet|lively|peak oder leer)');
-- BAR-SEED-ANCHOR

-- Rev. 84: bar drink seeds (fixed ID band 1–12, idempotent).
INSERT IGNORE INTO `BarDrink`
  (`ID_BarDrink`, `Category`, `Name`, `NameEn`, `TastingNotes`, `TastingNotesEn`,
   `GlassIcon`, `FilmPairing`, `Abv`, `Price`, `Active`, `SortOrder`) VALUES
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
INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
  (1, 'bar.manage'), (5, 'bar.manage'), (5, 'bar.preorders');

SELECT 'cinehausdb.sql OK (Rev. 84 S3a bar)' AS status;

-- ===========================================================================
-- Rev. 84 (S4a): workforce & payroll foundation (guarded, idempotent).
--   * Holiday      – public holiday calendar (date + name + optional region)
--   * TipPool      – daily tip pool per zone (distribution by net hours)
--   * ALTERs       – MitarbeiterZeiterfassung.CostCenter (kino/gastronomie/bar)
--                    + Schicht.Zone (hall/lounge/club/restaurant/bar planning)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `Holiday` (
  `HolidayDate` date NOT NULL,
  `Name`        varchar(80) NOT NULL,
  `Region`      varchar(40) NULL DEFAULT NULL,
  PRIMARY KEY (`HolidayDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `TipPool` (
  `ID_TipPool`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ServiceDate`   date NOT NULL,
  `Zone`          varchar(40) NOT NULL DEFAULT 'bar',
  `Amount`        decimal(8,2) NOT NULL,
  `DistributedAt` datetime NULL DEFAULT NULL,
  `RecordMode`    enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  PRIMARY KEY (`ID_TipPool`),
  KEY `IDX_TipPool_Date` (`ServiceDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTER: cost center on time entries (legacy databases).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'MitarbeiterZeiterfassung'
      AND COLUMN_NAME = 'CostCenter') = 0,
  'ALTER TABLE `MitarbeiterZeiterfassung` ADD COLUMN `CostCenter`
     enum(''kino'',''gastronomie'',''bar'') NULL DEFAULT NULL AFTER `Projekt`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Guarded ALTER: shift zone (legacy databases; Rev. 83 Schicht table).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Schicht'
      AND COLUMN_NAME = 'Zone') = 0,
  'ALTER TABLE `Schicht` ADD COLUMN `Zone` varchar(40) NULL DEFAULT NULL AFTER `Ende`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 84: payroll surcharge percentages (config, applied by payroll_rules.php).
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('payroll_surcharge_night', '25', 'Rev. 84: Nachtzuschlag 23–06 Uhr in Prozent'),
  ('payroll_surcharge_weekend', '25', 'Rev. 84: Wochenendzuschlag (Sa/So) in Prozent'),
  ('payroll_surcharge_holiday', '100', 'Rev. 84: Feiertagszuschlag in Prozent');

SELECT 'cinehausdb.sql OK (Rev. 84 S4a payroll)' AS status;

-- ===========================================================================
-- Rev. 84 (S5a): account mode isolation + ops zones (guarded, idempotent).
--   * Benutzer.AccountMode enum(prod|dev|sim) — D6 environment isolation
--   * RecordMode (D6) on the existing ledger tables
--   * OpsZone — floor/zone registry for the operations board
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
      AND COLUMN_NAME = 'AccountMode') = 0,
  'ALTER TABLE `Benutzer` ADD COLUMN `AccountMode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod'' AFTER `Rolle`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Reservierung'
      AND COLUMN_NAME = 'RecordMode') = 0,
  'ALTER TABLE `Reservierung` ADD COLUMN `RecordMode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Zahlung'
      AND COLUMN_NAME = 'RecordMode') = 0,
  'ALTER TABLE `Zahlung` ADD COLUMN `RecordMode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Rechnung'
      AND COLUMN_NAME = 'RecordMode') = 0,
  'ALTER TABLE `Rechnung` ADD COLUMN `RecordMode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'KassenTransaktion'
      AND COLUMN_NAME = 'RecordMode') = 0,
  'ALTER TABLE `KassenTransaktion` ADD COLUMN `RecordMode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'MitarbeiterZeiterfassung'
      AND COLUMN_NAME = 'RecordMode') = 0,
  'ALTER TABLE `MitarbeiterZeiterfassung` ADD COLUMN `RecordMode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Schicht'
      AND COLUMN_NAME = 'RecordMode') = 0,
  'ALTER TABLE `Schicht` ADD COLUMN `RecordMode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `OpsZone` (
  `ID_OpsZone` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Code`       varchar(40) NOT NULL,
  `Label`      varchar(120) NOT NULL,
  `LabelEn`    varchar(120) NULL DEFAULT NULL,
  `Kind`       enum('foyer','halls','lounges','club','kitchen','bar') NOT NULL,
  `SortOrder`  int NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_OpsZone`),
  UNIQUE KEY `UQ_OpsZone_Code` (`Code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `OpsZone` (`ID_OpsZone`, `Code`, `Label`, `LabelEn`, `Kind`, `SortOrder`) VALUES
  (1, 'foyer',   'Foyer & Kasse',        'Foyer & box office',   'foyer',   10),
  (2, 'halls',   'Hauptsäle 1–10',       'Main halls 1–10',      'halls',   20),
  (3, 'lounges', 'Luxury Lounges 11–14', 'Luxury lounges 11–14', 'lounges', 30),
  (4, 'club',    'Member Club 15',       'Member club 15',       'club',    40),
  (5, 'kitchen', 'Küche',                'Kitchen',              'kitchen', 50),
  (6, 'bar',     'Bar',                  'Bar',                  'bar',     60);

-- Rev. 84 (S5d): operations board permission bindings.
--   floors.view   → Theaterleitung (1), Bar & Snacks (5), Vorführung/Technik (6)
--   floors.manage → Theaterleitung (1); mgmt short-circuits.
INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
  (1, 'floors.view'), (1, 'floors.manage'), (5, 'floors.view'), (6, 'floors.view');

SELECT 'cinehausdb.sql OK (Rev. 84 S5a modes+zones)' AS status;

-- ===========================================================================
-- Rev. 84 (S6): management AI visibility scopes + Talk permission (guarded).
--   * WikiArtikel.Visibility enum(public|staff|mgmt|accounting) — the RAG
--     retrieval filters chunks by the caller's RBAC rights (S6c).
--   * talk.use → Theaterleitung (1), Kasse (3), Bar & Snacks (5), Technik (6).
-- ===========================================================================
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'WikiArtikel'
      AND COLUMN_NAME = 'Visibility') = 0,
  'ALTER TABLE `WikiArtikel` ADD COLUMN `Visibility`
     enum(''public'',''staff'',''mgmt'',''accounting'') NOT NULL DEFAULT ''public''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES
  (1, 'talk.use'), (3, 'talk.use'), (5, 'talk.use'), (6, 'talk.use');

-- Rev. 84 (S6b): curated Talk handover channels (JSON: [{label, token}]).
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`, `Wert`, `Beschreibung`) VALUES
  ('talk_handover_rooms', '[]', 'Rev. 84: kuratierte Talk-Übergabe-Kanäle (JSON-Liste [{label, token}])');

SELECT 'cinehausdb.sql OK (Rev. 84 S6 visibility+talk)' AS status;

-- ===========================================================================
-- Rev. 85 (S3): two-tier IAM + multi-instance hub + bilingual content modules.
-- Single guarded schema (root import, idempotent). English canonical identifiers.
-- ===========================================================================

CREATE TABLE IF NOT EXISTS `Department` (
  `ID_Department` tinyint UNSIGNED NOT NULL,
  `Schluessel`    varchar(60)  NOT NULL,
  `LabelDe`       varchar(80)  NOT NULL,
  `LabelEn`       varchar(80)  NOT NULL,
  `DescriptionDe` varchar(255) DEFAULT NULL,
  `DescriptionEn` varchar(255) DEFAULT NULL,
  `Sortierung`    tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_Department`), UNIQUE KEY `uk_department_schluessel` (`Schluessel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `DepartmentRecht` (
  `ID_Department` tinyint UNSIGNED NOT NULL,
  `Recht`         varchar(60) NOT NULL,
  PRIMARY KEY (`ID_Department`, `Recht`),
  CONSTRAINT `fk_dr_department` FOREIGN KEY (`ID_Department`) REFERENCES `Department` (`ID_Department`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ServiceIntegrationInstance` (
  `ID_Instance`  int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ServiceType`  enum('nextcloud','dolibarr','invoiceninja','mail','teamchat','ldap','imdb') NOT NULL,
  `InstanceKey`  varchar(60) NOT NULL,
  `LabelDe`      varchar(80) NOT NULL,
  `LabelEn`      varchar(80) NOT NULL,
  `Deployment`   enum('local','cloud') NOT NULL DEFAULT 'local',
  `IsActive`     tinyint(1) NOT NULL DEFAULT 1,
  `IsDefault`    tinyint(1) NOT NULL DEFAULT 0,
  `ConfigJson`   text DEFAULT NULL,
  `CreatedAt`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Instance`), UNIQUE KEY `uk_instance_key` (`InstanceKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ServiceEndpoint` (
  `ID_Endpoint`  int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Instance`  int UNSIGNED NOT NULL,
  `EndpointKey`  varchar(60) NOT NULL,
  `BaseUrl`      varchar(255) NOT NULL DEFAULT '',
  `AuthMethod`   enum('none','api_key','bearer','basic','oauth2') NOT NULL DEFAULT 'none',
  `SecretEnvVar` varchar(80) DEFAULT NULL,
  `TimeoutMs`    int NOT NULL DEFAULT 3000,
  `IsActive`     tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_Endpoint`), UNIQUE KEY `uk_endpoint` (`ID_Instance`, `EndpointKey`),
  CONSTRAINT `fk_ep_instance` FOREIGN KEY (`ID_Instance`) REFERENCES `ServiceIntegrationInstance` (`ID_Instance`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ServiceSyncLog` (
  `ID_Log`      bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Instance` int UNSIGNED NOT NULL,
  `Direction`   enum('pull','push') NOT NULL DEFAULT 'push',
  `Status`      enum('ok','error','skipped') NOT NULL DEFAULT 'ok',
  `Detail`      text DEFAULT NULL,
  `CreatedAt`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Log`), KEY `IDX_synclog_instance` (`ID_Instance`),
  CONSTRAINT `fk_sl_instance` FOREIGN KEY (`ID_Instance`) REFERENCES `ServiceIntegrationInstance` (`ID_Instance`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ImdbRecord` (
  `ID_Imdb`      int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ImdbId`       varchar(20) NOT NULL,
  `TitleDe`      varchar(160) NOT NULL,
  `TitleEn`      varchar(160) DEFAULT NULL,
  `OriginalTitle` varchar(160) DEFAULT NULL,
  `Year`         smallint DEFAULT NULL,
  `Rated`        varchar(10) DEFAULT NULL,
  `RuntimeMin`   smallint DEFAULT NULL,
  `GenreDe`      json DEFAULT NULL,
  `GenreEn`      json DEFAULT NULL,
  `Director`     varchar(120) DEFAULT NULL,
  `CastJson`     json DEFAULT NULL,
  `PlotDe`       text DEFAULT NULL,
  `PlotEn`       text DEFAULT NULL,
  `PosterUrl`    varchar(255) DEFAULT NULL,
  `Rating`       decimal(3,1) DEFAULT NULL,
  `Metascore`    tinyint DEFAULT NULL,
  `ID_Film`      bigint(20) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`ID_Imdb`), UNIQUE KEY `uk_imdb_id` (`ImdbId`),
  KEY `IDX_imdb_film` (`ID_Film`),
  CONSTRAINT `fk_imdb_film` FOREIGN KEY (`ID_Film`) REFERENCES `Film` (`ID_Film`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ShowtimeEdition` (
  `ID_Edition`       int UNSIGNED NOT NULL AUTO_INCREMENT,
  `EditionKey`       varchar(20) NOT NULL,
  `LabelDe`          varchar(60) NOT NULL,
  `LabelEn`          varchar(60) NOT NULL,
  `DescriptionDe`    varchar(255) DEFAULT NULL,
  `DescriptionEn`    varchar(255) DEFAULT NULL,
  `RequiresHallTech` varchar(40) DEFAULT NULL,
  `Sortierung`       tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID_Edition`), UNIQUE KEY `uk_edition_key` (`EditionKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `FanShopItem` (
  `ID_Item`   int UNSIGNED NOT NULL AUTO_INCREMENT,
  `Sku`       varchar(40) NOT NULL,
  `Category`  enum('apparel','collectibles','posters','drinkware','toys','giftcards','accessories') NOT NULL DEFAULT 'accessories',
  `NameDe`    varchar(160) NOT NULL,
  `NameEn`    varchar(160) DEFAULT NULL,
  `DescriptionDe` text DEFAULT NULL,
  `DescriptionEn` text DEFAULT NULL,
  `Price`     decimal(8,2) NOT NULL DEFAULT 0.00,
  `Stock`     int NOT NULL DEFAULT 0,
  `ImageUrl`  varchar(255) DEFAULT NULL,
  `DietaryJson` json DEFAULT NULL,
  `IsActive`  tinyint(1) NOT NULL DEFAULT 1,
  `ID_DolibarrProduct` varchar(40) DEFAULT NULL,
  PRIMARY KEY (`ID_Item`), UNIQUE KEY `uk_fanshop_sku` (`Sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `FanShopOrder` (
  `ID_Order`    bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `OrderNumber` varchar(30) NOT NULL,
  `ID_Benutzer` bigint(20) UNSIGNED DEFAULT NULL,
  `Status`      enum('open','paid','cancelled','fulfilled') NOT NULL DEFAULT 'open',
  `Total`       decimal(10,2) NOT NULL DEFAULT 0.00,
  `RecordMode`  enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `CreatedAt`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Order`), UNIQUE KEY `uk_fanshop_order` (`OrderNumber`),
  CONSTRAINT `fk_fso_user` FOREIGN KEY (`ID_Benutzer`) REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `FanShopOrderItem` (
  `ID_Pos`      bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Order`    bigint UNSIGNED NOT NULL,
  `ID_Item`     int UNSIGNED NOT NULL,
  `Qty`         int NOT NULL DEFAULT 1,
  `UnitPrice`   decimal(8,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`ID_Pos`),
  CONSTRAINT `fk_fsoi_order` FOREIGN KEY (`ID_Order`) REFERENCES `FanShopOrder` (`ID_Order`) ON DELETE CASCADE,
  CONSTRAINT `fk_fsoi_item` FOREIGN KEY (`ID_Item`) REFERENCES `FanShopItem` (`ID_Item`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `DocumentTemplate` (
  `ID_Template`     int UNSIGNED NOT NULL AUTO_INCREMENT,
  `TemplateKey`     varchar(60) NOT NULL,
  `Kind`            enum('booking','invoice','voucher','receipt','email') NOT NULL DEFAULT 'booking',
  `Locale`          enum('de','en') NOT NULL DEFAULT 'de',
  `Name`            varchar(120) NOT NULL,
  `Subject`         varchar(200) DEFAULT NULL,
  `BodyHtml`        mediumtext DEFAULT NULL,
  `BrandColor`      varchar(7) NOT NULL DEFAULT '#FF2A5F',
  `LogoSvgPath`     varchar(255) DEFAULT NULL,
  `PlaceholdersJson` json DEFAULT NULL,
  `IsActive`        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_Template`), UNIQUE KEY `uk_template_locale` (`TemplateKey`, `Locale`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `Organization` (
  `ID_Organization`      int UNSIGNED NOT NULL AUTO_INCREMENT,
  `CustomerNumber`       varchar(20) NOT NULL,
  `Name`                 varchar(160) NOT NULL,
  `Kind`                 enum('b2b','school','private') NOT NULL DEFAULT 'b2b',
  `ContactEmail`         varchar(254) DEFAULT NULL,
  `Phone`                varchar(40) DEFAULT NULL,
  `AddressJson`          json DEFAULT NULL,
  `VatId`                varchar(40) DEFAULT NULL,
  `ID_DolibarrThirdparty` varchar(40) DEFAULT NULL,
  `IsActive`             tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`ID_Organization`), UNIQUE KEY `uk_org_customer_number` (`CustomerNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rev. 85 (S3b): guarded ALTERs (bilingual + tech columns). One sentinel per table.
SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='PersonalRolle' AND COLUMN_NAME='ID_Department')=0, 'ALTER TABLE `PersonalRolle` ADD COLUMN `ID_Department` tinyint UNSIGNED NULL, ADD COLUMN `LabelDe` varchar(80) NULL, ADD COLUMN `LabelEn` varchar(80) NULL, ADD COLUMN `DescriptionDe` varchar(255) NULL, ADD COLUMN `DescriptionEn` varchar(255) NULL, ADD CONSTRAINT `fk_pr_department` FOREIGN KEY (`ID_Department`) REFERENCES `Department` (`ID_Department`) ON DELETE SET NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Benutzer' AND COLUMN_NAME='ID_Organization')=0, 'ALTER TABLE `Benutzer` ADD COLUMN `ID_Organization` int UNSIGNED NULL, ADD COLUMN `PreferredLocale` enum(''de'',''en'') NULL DEFAULT ''de'', ADD CONSTRAINT `fk_ben_org` FOREIGN KEY (`ID_Organization`) REFERENCES `Organization` (`ID_Organization`) ON DELETE SET NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Saal' AND COLUMN_NAME='TechFeatures')=0, 'ALTER TABLE `Saal` ADD COLUMN `DescriptionDe` varchar(255) NULL, ADD COLUMN `DescriptionEn` varchar(255) NULL, ADD COLUMN `TechFeatures` SET(''2d'',''3d'',''imax'',''dolby_atmos'',''dolby_vision'',''4dx'',''dbox'',''hearing_loop'',''audio_description'',''closed_caption'') NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Auffuehrung' AND COLUMN_NAME='ID_Edition')=0, 'ALTER TABLE `Auffuehrung` ADD COLUMN `ID_Edition` int UNSIGNED NULL, ADD KEY `IDX_Auffuehrung_Edition` (`ID_Edition`), ADD CONSTRAINT `fk_auf_edition` FOREIGN KEY (`ID_Edition`) REFERENCES `ShowtimeEdition` (`ID_Edition`) ON DELETE SET NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Film' AND COLUMN_NAME='ImdbId')=0, 'ALTER TABLE `Film` ADD COLUMN `ImdbId` varchar(20) NULL, ADD COLUMN `OriginalTitle` varchar(160) NULL, ADD COLUMN `Rated` varchar(10) NULL, ADD COLUMN `GenreEn` json NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Special' AND COLUMN_NAME='NameEn')=0, 'ALTER TABLE `Special` ADD COLUMN `NameEn` varchar(100) NULL, ADD COLUMN `BeschreibungEn` text NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Sitzklasse' AND COLUMN_NAME='NameEn')=0, 'ALTER TABLE `Sitzklasse` ADD COLUMN `NameEn` varchar(30) NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Snack' AND COLUMN_NAME='DietaryJson')=0, 'ALTER TABLE `Snack` ADD COLUMN `DescriptionDe` varchar(255) NULL, ADD COLUMN `DescriptionEn` varchar(255) NULL, ADD COLUMN `DietaryJson` json NULL, ADD COLUMN `AllergenJson` json NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='MenuItem' AND COLUMN_NAME='DietaryJson')=0, 'ALTER TABLE `MenuItem` ADD COLUMN `DietaryJson` json NULL, ADD COLUMN `AllergenJson` json NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='BarDrink' AND COLUMN_NAME='DietaryJson')=0, 'ALTER TABLE `BarDrink` ADD COLUMN `DietaryJson` json NULL, ADD COLUMN `AllergenJson` json NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Gutschein' AND COLUMN_NAME='TemplateKey')=0, 'ALTER TABLE `Gutschein` ADD COLUMN `TemplateKey` varchar(60) NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Rechnung' AND COLUMN_NAME='TemplateKey')=0, 'ALTER TABLE `Rechnung` ADD COLUMN `TemplateKey` varchar(60) NULL, ADD COLUMN `Locale` enum(''de'',''en'') NOT NULL DEFAULT ''de''', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinodamenDB' AND TABLE_NAME='Reservierung' AND COLUMN_NAME='TemplateKey')=0, 'ALTER TABLE `Reservierung` ADD COLUMN `TemplateKey` varchar(60) NULL', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rev. 85 (S3c): seed 6 departments + 60 roles (bilingual labels). Remaps legacy IDs 1-8 in place.
INSERT INTO `Department` (`ID_Department`,`Schluessel`,`LabelDe`,`LabelEn`,`DescriptionDe`,`DescriptionEn`,`Sortierung`) VALUES
(1,'dept_executive_admin_backoffice','Führung & Verwaltung','Executive & Back Office','Leitung, Verwaltung, Finanzen, IT','Management, administration, finance, IT',1),
(2,'dept_marketing_events_b2b','Marketing, Events & B2B','Marketing, Events & B2B','Marketing, Events, B2B & Schule','Marketing, events, B2B & school',2),
(3,'dept_front_of_house_service','Einlass & Gästeservice','Front of House & Guest Service','Kasse, Einlass, Gästeservice','Box office, ushers, guest service',3),
(4,'dept_gastronomy_hospitality','Gastronomie & Hospitality','Gastronomy & Hospitality','Restaurant, Bar, Küche, Theken','Restaurant, bar, kitchen, counters',4),
(5,'dept_entertainment_leisure','Entertainment & Freizeit','Entertainment & Leisure','Kinder, Arcade/VR, Foto-Souvenirs','Kids, arcade/VR, photo souvenirs',5),
(6,'dept_tech_facility_safety','Technik, Facility & Sicherheit','Tech, Facility & Safety','Projektion, Gebäude, Sicherheit','Projection, facility, safety',6)
ON DUPLICATE KEY UPDATE `Schluessel`=VALUES(`Schluessel`),`LabelDe`=VALUES(`LabelDe`),`LabelEn`=VALUES(`LabelEn`),`DescriptionDe`=VALUES(`DescriptionDe`),`DescriptionEn`=VALUES(`DescriptionEn`),`Sortierung`=VALUES(`Sortierung`);

INSERT INTO `DepartmentRecht` (`ID_Department`,`Recht`) VALUES
(1,'management.view'),(1,'employees.view'),(2,'news.manage'),(2,'bookings.view'),(3,'bookings.view'),(3,'tickets.scan'),
(4,'restaurant.manage'),(4,'snacks.manage'),(5,'specials.manage'),(5,'fanshop.use'),(6,'hardware.manage'),(6,'floors.view')
ON DUPLICATE KEY UPDATE `Recht`=VALUES(`Recht`);

INSERT INTO `PersonalRolle` (`ID_Rolle`,`Schluessel`,`Bezeichnung`,`Sortierung`,`ID_Department`,`LabelDe`,`LabelEn`) VALUES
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
ON DUPLICATE KEY UPDATE `Schluessel`=VALUES(`Schluessel`),`Bezeichnung`=VALUES(`Bezeichnung`),`Sortierung`=VALUES(`Sortierung`),`ID_Department`=VALUES(`ID_Department`),`LabelDe`=VALUES(`LabelDe`),`LabelEn`=VALUES(`LabelEn`);

-- Rev. 85 (S3d): role -> permission bindings (union engine base). super_admin uses mgmt short-circuit.
INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`,`Recht`) VALUES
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
INSERT INTO `ShowtimeEdition` (`ID_Edition`,`EditionKey`,`LabelDe`,`LabelEn`,`DescriptionDe`,`DescriptionEn`,`RequiresHallTech`,`Sortierung`) VALUES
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
ON DUPLICATE KEY UPDATE `LabelDe`=VALUES(`LabelDe`),`LabelEn`=VALUES(`LabelEn`),`DescriptionDe`=VALUES(`DescriptionDe`),`DescriptionEn`=VALUES(`DescriptionEn`),`RequiresHallTech`=VALUES(`RequiresHallTech`),`Sortierung`=VALUES(`Sortierung`);

INSERT INTO `DocumentTemplate` (`TemplateKey`,`Kind`,`Locale`,`Name`,`Subject`,`BodyHtml`,`BrandColor`,`PlaceholdersJson`,`IsActive`) VALUES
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
ON DUPLICATE KEY UPDATE `Name`=VALUES(`Name`),`Subject`=VALUES(`Subject`),`BodyHtml`=VALUES(`BodyHtml`),`PlaceholdersJson`=VALUES(`PlaceholdersJson`),`IsActive`=VALUES(`IsActive`);

INSERT INTO `ServiceIntegrationInstance` (`ServiceType`,`InstanceKey`,`LabelDe`,`LabelEn`,`Deployment`,`IsActive`,`IsDefault`) VALUES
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
ON DUPLICATE KEY UPDATE `LabelDe`=VALUES(`LabelDe`),`LabelEn`=VALUES(`LabelEn`),`Deployment`=VALUES(`Deployment`),`IsActive`=VALUES(`IsActive`),`IsDefault`=VALUES(`IsDefault`);

INSERT IGNORE INTO `ServiceEndpoint` (`ID_Instance`,`EndpointKey`,`BaseUrl`,`AuthMethod`,`SecretEnvVar`,`TimeoutMs`,`IsActive`)
SELECT i.ID_Instance, e.EndpointKey, e.BaseUrl, e.AuthMethod, e.SecretEnvVar, 3000, 1
FROM `ServiceIntegrationInstance` i
JOIN (SELECT 'nextcloud_local' AS ik,'ocs' AS EndpointKey,'http://nextcloud:80' AS BaseUrl,'basic' AS AuthMethod,'NEXTCLOUD_ADMIN_PASS' AS SecretEnvVar
 UNION ALL SELECT 'dolibarr_local','api','http://dolibarr:80','api_key','DOLIBARR_API_KEY'
 UNION ALL SELECT 'invoiceninja_local','api','http://invoice-ninja:9000','api_key','INVOICE_NINJA_API_TOKEN'
 UNION ALL SELECT 'mail_local','api','http://stalwart-mail:8080','api_key','STALWART_ADMIN_TOKEN'
 UNION ALL SELECT 'teamchat_local','ocs','http://nextcloud:80','basic','NEXTCLOUD_ADMIN_PASS'
 UNION ALL SELECT 'ldap_local','bind','ldap://ldap:389','basic','LDAP_BIND_PASS') e ON e.ik = i.InstanceKey;
