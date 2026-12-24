-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 46 (M-5): CAST/CREW MIGRATION (DOWN)
-- Reverts app/sql/09_castcrew_migration.sql (drops the join tables first).
-- Import:  sudo mariadb -u root < app/sql/09_castcrew_migration_down.sql
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `cinodamenDB`;

DROP TABLE IF EXISTS `SpecialCastCrew`;
DROP TABLE IF EXISTS `FilmCastCrew`;
DROP TABLE IF EXISTS `CastCrew`;

SELECT '09_castcrew_migration_down OK' AS ergebnis;
