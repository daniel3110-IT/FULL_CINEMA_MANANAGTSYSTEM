-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 44: ARCHIVE / FILM SERIES / METADATA MIGRATION (UP)
--
-- Adds the schema required for:
--   * Classics identification        -> Film.is_classic
--   * Film series / franchises       -> FilmReihe table + Film.series_id / series_order
--   * Archive year / era filtering   -> Film.Erscheinungsjahr
--   * Director metadata              -> Film.Regisseur
--   * Wider genre labels             -> Film.Genre varchar(25) -> varchar(60)
--
-- IDEMPOTENT: safe to run repeatedly (IF NOT EXISTS + guarded index/FK checks).
-- Down migration: app/sql/03_archive_migration_down.sql
--
-- Import:  sudo mariadb -u root < app/sql/03_archive_migration.sql
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `cinodamenDB`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cinodamenDB`;

-- ---------------------------------------------------------------------------
-- 1) FilmReihe (film series / franchises)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `FilmReihe` (
  `ID_Reihe`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`         varchar(110) NOT NULL,
  `Beschreibung` text NULL,
  PRIMARY KEY (`ID_Reihe`),
  UNIQUE KEY `UQ_FilmReihe_Name` (`Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2) Film: new metadata columns (MariaDB: ADD COLUMN IF NOT EXISTS)
-- ---------------------------------------------------------------------------
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `is_classic`       tinyint(1) NOT NULL DEFAULT 0 AFTER `Aktiv`;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `series_id`        bigint(20) UNSIGNED NULL AFTER `is_classic`;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `series_order`     int(11) NULL AFTER `series_id`;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `Erscheinungsjahr` smallint(6) NULL AFTER `series_order`;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `Regisseur`        varchar(120) NULL AFTER `Erscheinungsjahr`;

-- 2b) Widen Genre for real multi-genre labels (varchar(25) -> varchar(60)).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND COLUMN_NAME = 'Genre' AND CHARACTER_MAXIMUM_LENGTH < 60) > 0,
  'ALTER TABLE `Film` MODIFY `Genre` varchar(60) NOT NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 3) Indexes for fast archive filtering (guarded)
-- ---------------------------------------------------------------------------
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

-- ---------------------------------------------------------------------------
-- 4) Foreign key Film.series_id -> FilmReihe.ID_Reihe (guarded)
-- ---------------------------------------------------------------------------
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND CONSTRAINT_NAME = 'FK_Film_Reihe') = 0,
  'ALTER TABLE `Film` ADD CONSTRAINT `FK_Film_Reihe`
     FOREIGN KEY (`series_id`) REFERENCES `FilmReihe` (`ID_Reihe`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 5) gaestebuch (reviews): link to film + user, add rating & timestamp
-- ---------------------------------------------------------------------------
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

SELECT '03_archive_migration OK' AS ergebnis;
