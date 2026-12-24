-- ---------------------------------------------------------------------------
-- CINEHAUS – Slice 2: POS Z-Report / Tagesabschluss columns (Rev. 68)
--
-- The Z-Report modal in the Kassensystem (admin_pos) records the counted cash
-- (IstBestand) and the discrepancy (Differenz = Ist - Soll) on close so the
-- Buchungen / Rechnungswesen analytics (admin_accounting) can display them.
--
-- Idempotent: guarded via information_schema (works on MySQL + MariaDB).
-- Target stack: MariaDB 11 (dev 11.4 / prod 11).
--
-- Import (dev container):
--   docker exec -i cinehaus-db mariadb -u root -p"$MARIADB_ROOT_PASS" < app/sql/13_pos_zreport_columns.sql
-- Import (host):
--   sudo mariadb -u root < app/sql/13_pos_zreport_columns.sql
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `cinodamenDB`;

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

SELECT '13_pos_zreport_columns.sql OK (Rev. 68)' AS status;
