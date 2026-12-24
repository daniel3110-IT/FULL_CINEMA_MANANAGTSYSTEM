-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 46 (M-5): CAST/CREW PERSONALITIES MIGRATION (UP)
--
-- Adds the i18n-aware cast/crew personality entity for special launch events:
--   * CastCrew        personality master (original language + English, EN
--                     falls back to the original when empty)
--   * FilmCastCrew    film link (role in the film, ordering)
--   * SpecialCastCrew event link (Special rows, e.g. launch events)
--
-- IDEMPOTENT: CREATE TABLE IF NOT EXISTS (rerun = no change, no errors).
-- Down migration: app/sql/09_castcrew_migration_down.sql
-- Seed data:      app/sql/10_seed_film_expansion.sql
--
-- Import:  sudo mariadb -u root < app/sql/09_castcrew_migration.sql
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `cinodamenDB`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cinodamenDB`;

-- 1) Personality master (bilingual: original + optional English) ---------------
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

-- 2) Film link (film detail + archive filter/API) ------------------------------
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

-- 3) Event link (Special launch events) ----------------------------------------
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

SELECT '09_castcrew_migration OK' AS ergebnis;
