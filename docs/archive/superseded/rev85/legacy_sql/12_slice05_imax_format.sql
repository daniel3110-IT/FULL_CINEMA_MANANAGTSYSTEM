-- ---------------------------------------------------------------------------
-- CINEHAUS – Slice 5: IMAX MOVIE FORMAT VARIANTS (Rev. 66)
--
-- Adds IMAX as an assignable movie format/version. A film can exist as:
--   * Standard 2D or 3D              -> '2D' | '3D'
--   * IMAX only                      -> 'IMAX'
--   * Both versions simultaneously   -> '2D+IMAX' | '3D+IMAX'
-- (Standard + IMAX screenings can be scheduled independently — the hall
-- validation in controllers/admin_schedule.php restricts IMAX films to the
-- IMAX hall "Violett", which already carries Saal.Formate = '2D+3D').
--
-- IDEMPOTENT: guarded via information_schema — only ALTERs when the enum has
-- no IMAX variant yet. Safe to run repeatedly.
-- Target stack: MariaDB 11 (dev 11.4 / prod 11).
--
-- Import (dev container, recommended):
--   docker exec -i cinehaus-db mariadb -u root -p"$MARIADB_ROOT_PASS" < app/sql/12_slice05_imax_format.sql
-- Import (host):
--   sudo mariadb -u root < app/sql/12_slice05_imax_format.sql
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `cinodamenDB`;

-- 1) Extend Film.Format enum with IMAX variants (idempotent guard).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND COLUMN_NAME = 'Format' AND COLUMN_TYPE NOT LIKE '%IMAX%') > 0,
  'ALTER TABLE `Film` MODIFY `Format` enum(''2D'',''3D'',''IMAX'',''2D+IMAX'',''3D+IMAX'') NOT NULL DEFAULT ''2D''',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Verify the IMAX hall keeps its 3D capability (Violett = ID 7, typ imax).
UPDATE `Saal` SET `Typ` = 'imax' WHERE `ID_Saal` = 7;
UPDATE `Saal` SET `Formate` = '2D+3D' WHERE `ID_Saal` = 7;

-- Done — verify with:
--   SHOW COLUMNS FROM Film LIKE 'Format';   -- enum includes IMAX variants
--   SELECT ID_Saal, Name, Typ, Formate FROM Saal WHERE Typ = 'imax';
