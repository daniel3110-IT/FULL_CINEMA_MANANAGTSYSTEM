-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 44: ARCHIVE / FILM SERIES MIGRATION (DOWN)
--
-- WARNING: DESTRUCTIVE. Removes all series/classic metadata.
-- Run only to roll back the Rev. 44 up-migration.
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
USE `cinodamenDB`;

-- 1) Drop FK first (needs the column still present).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND CONSTRAINT_NAME = 'FK_Film_Reihe') > 0,
  'ALTER TABLE `Film` DROP FOREIGN KEY `FK_Film_Reihe`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Drop indexes (guarded).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND INDEX_NAME = 'IDX_Film_classic') > 0,
  'ALTER TABLE `Film` DROP KEY `IDX_Film_classic`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND INDEX_NAME = 'IDX_Film_serie') > 0,
  'ALTER TABLE `Film` DROP KEY `IDX_Film_serie`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND INDEX_NAME = 'IDX_Film_jahr') > 0,
  'ALTER TABLE `Film` DROP KEY `IDX_Film_jahr`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3) Drop columns (MariaDB: DROP COLUMN IF EXISTS).
ALTER TABLE `Film` DROP COLUMN IF EXISTS `Regisseur`;
ALTER TABLE `Film` DROP COLUMN IF EXISTS `Erscheinungsjahr`;
ALTER TABLE `Film` DROP COLUMN IF EXISTS `series_order`;
ALTER TABLE `Film` DROP COLUMN IF EXISTS `series_id`;
ALTER TABLE `Film` DROP COLUMN IF EXISTS `is_classic`;

-- 4) Revert gaestebuch review extensions (FKs → index → columns)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND CONSTRAINT_NAME = 'FK_Gaestebuch_Benutzer') > 0,
  'ALTER TABLE `gaestebuch` DROP FOREIGN KEY `FK_Gaestebuch_Benutzer`', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'gaestebuch'
      AND CONSTRAINT_NAME = 'FK_Gaestebuch_Film') > 0,
  'ALTER TABLE `gaestebuch` DROP FOREIGN KEY `FK_Gaestebuch_Film`', 'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE `gaestebuch` DROP INDEX IF EXISTS `IDX_Gaestebuch_Film`;
ALTER TABLE `gaestebuch` DROP COLUMN IF EXISTS `Erstellt`;
ALTER TABLE `gaestebuch` DROP COLUMN IF EXISTS `Bewertung`;
ALTER TABLE `gaestebuch` DROP COLUMN IF EXISTS `ID_Benutzer`;
ALTER TABLE `gaestebuch` DROP COLUMN IF EXISTS `ID_Film`;

-- 5) Drop the series table.
DROP TABLE IF EXISTS `FilmReihe`;

SELECT '03_archive_migration_down OK' AS ergebnis;
