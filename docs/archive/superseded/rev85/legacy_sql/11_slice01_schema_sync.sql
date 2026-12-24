-- ---------------------------------------------------------------------------
-- CINEHAUS – Slice 1: SCHEMA SYNC MIGRATION (Rev. 66)
--
-- Brings legacy/partially-migrated cinodamenDB databases in line with the
-- consolidated schema (app/sql/cinehausdb.sql). Fixes the reported live
-- PDO crashes:
--   * SQLSTATE[42S02] Table 'cinodamenDB.GruppenBuchung' doesn't exist
--                     (controllers/member.php:181, Mein CineClub → Gruppenkino)
--   * SQLSTATE[42S22] Unknown column 'Land' in 'SELECT'
--                     (controllers/member.php:192, Mein CineClub → Profil)
--   * SQLSTATE[42S02] Table 'cinodamenDB.ExternerLink' doesn't exist
--                     (controllers/admin_external_links.php:77)
--   * SQLSTATE[42S02] Table 'cinodamenDB.KassenSession' doesn't exist
--                     (includes/pos_session.php:14, Kassensystem / POS)
--
-- Contents:
--   1) Kassensystem (POS): KassenSession / KassenTransaktion / KassenZahlung
--   2) ExternerLink registry + default seed rows
--   3) Group booking: GruppenBuchung / GruppenTeilnehmer / GruppenSitz
--   4) Benutzer extended member master data (profile tab columns)
--   5) Member-area feature tables (TreueStufe, TreuePraemie, MitgliedPraemie,
--      TreuePunkte, MitgliedPraeferenz, Merkliste, Sitzpraeferenz, FilmJournal)
--   6) Film collections: FilmKollektion / KollektionFilm
--   7) Archive metadata on Film + FilmReihe (archive management / filters)
--
-- IDEMPOTENT: CREATE TABLE IF NOT EXISTS + ADD COLUMN IF NOT EXISTS (MariaDB
-- 10.2+) + INSERT IGNORE + information_schema guards. Safe to run repeatedly.
-- Target stack: MariaDB 11 (dev 11.4 / prod 11).
--
-- Import (dev container, recommended):
--   docker exec -i cinehaus-db mariadb -u root -p"$MARIADB_ROOT_PASS" < app/sql/11_slice01_schema_sync.sql
-- Import (host):
--   sudo mariadb -u root < app/sql/11_slice01_schema_sync.sql
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `cinodamenDB`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cinodamenDB`;

-- ===========================================================================
-- 1) Kassensystem (POS) tables — from cinehausdb.sql Rev. 60A
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `KassenSession` (
  `ID_KassenSession` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`      bigint(20) UNSIGNED NOT NULL,
  `EroeffnetAm`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `GeschlossenAm`    datetime NULL,
  `Startbestand`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `Status`           enum('offen','geschlossen') NOT NULL DEFAULT 'offen',
  `Notiz`            varchar(255) NULL,
  PRIMARY KEY (`ID_KassenSession`),
  KEY `IDX_KassenSession_Status` (`Status`),
  KEY `IDX_KassenSession_Benutzer` (`ID_Benutzer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- Kasse role (box_office = PersonalRolle ID 3) gets pos.use (guarded by table
-- existence; RolleRecht has a composite PK so INSERT IGNORE deduplicates).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'RolleRecht') > 0,
  'INSERT IGNORE INTO `RolleRecht` (`ID_Rolle`, `Recht`) VALUES (3, ''pos.use'')',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ===========================================================================
-- 2) ExternerLink registry — from cinehausdb.sql Rev. 60B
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
  (1, 'Nextcloud', 'Gruppenware & Dateien', '${NEXTCLOUD_URL}', 'key', NULL, 10, 1),
  (2, 'Externes Buchungssystem', 'Platzhalter – URL in .env setzen', '${EXT_BOOKING_URL}', 'ticket', NULL, 20, 0);

-- ===========================================================================
-- 3) Group booking / split-pay — from cinehausdb.sql Rev. 63
-- ===========================================================================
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

-- ===========================================================================
-- 4) Benutzer extended member master data — from cinehausdb.sql Rev. 63+
--    (profile tab SELECT: Land, SprachPraeferenz, FavoritenGenres,
--     BevorzugterSaal, NewsletterOptIn, PushOptIn, Plz; loyalty: MitgliedBis,
--     Mitgliedschaft, TreuePunkteGuthaben; identity: MitgliederID, QrMitgliederCode)
-- ===========================================================================
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Land`             varchar(60)  NOT NULL DEFAULT 'DE';
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Strasse`          varchar(120) NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Plz`              varchar(10)  NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Ort`              varchar(80)  NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `BevorzugterSaal`  bigint(20) UNSIGNED NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `FavoritenGenres`  varchar(200) NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `SprachPraeferenz` enum('DE','OV','OmU','Dubbed') NOT NULL DEFAULT 'DE';
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Barrierefreiheit` varchar(200) NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `NewsletterOptIn`  tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `PushOptIn`        tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `MitgliederID`     varchar(20) NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `QrMitgliederCode` varchar(64) NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `Mitgliedschaft`   enum('keine','monat','jahr') NOT NULL DEFAULT 'keine';
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `MitgliedBis`      date NULL;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `TreuePunkteGuthaben` int(11) NOT NULL DEFAULT 0;
ALTER TABLE `Benutzer` ADD COLUMN IF NOT EXISTS `LoyaltyTier`      enum('bronze','silver','gold','platinum') NOT NULL DEFAULT 'bronze';

-- Unique member ID (guarded; NULLs may repeat)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
      AND INDEX_NAME = 'UQ_Benutzer_MitgliederID') = 0,
  'ALTER TABLE `Benutzer` ADD UNIQUE KEY `UQ_Benutzer_MitgliederID` (`MitgliederID`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- FK BevorzugterSaal → Saal (guarded)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Benutzer'
      AND CONSTRAINT_NAME = 'FK_Benutzer_BevorzugterSaal') = 0,
  'ALTER TABLE `Benutzer` ADD CONSTRAINT `FK_Benutzer_BevorzugterSaal`
     FOREIGN KEY (`BevorzugterSaal`) REFERENCES `Saal` (`ID_Saal`) ON DELETE SET NULL',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ===========================================================================
-- 5) Member-area feature tables — from cinehausdb.sql Rev. 63 (club tab etc.)
-- ===========================================================================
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

CREATE TABLE IF NOT EXISTS `TreueStufe` (
  `ID_Stufe`      tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Schluessel`    varchar(20) NOT NULL,
  `Bezeichnung`   varchar(60) NOT NULL,
  `MinPunkte`     int(11) NOT NULL DEFAULT 0,
  `RabattProzent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `Vorteile`      text NULL,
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
  CONSTRAINT `FK_TreuePunkte_Benutzer` FOREIGN KEY (`ID_Benutzer`)
    REFERENCES `Benutzer` (`ID_Benutzer`) ON DELETE CASCADE,
  CONSTRAINT `FK_TreuePunkte_Reservierung` FOREIGN KEY (`ID_Reservierung`)
    REFERENCES `Reservierung` (`ID_Reservierung`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `FilmJournal` (
  `ID_Journal`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ID_Benutzer`     bigint(20) UNSIGNED NOT NULL,
  `ID_Film`         bigint(20) UNSIGNED NOT NULL,
  `ID_Reservierung` bigint(20) UNSIGNED NULL,
  `BesuchtAm`       date NOT NULL,
  `Bewertung`       tinyint(3) UNSIGNED NULL,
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

-- ===========================================================================
-- 6) Film collections — from cinehausdb.sql Rev. 63 (Pillar D)
-- ===========================================================================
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

-- ===========================================================================
-- 7) Archive metadata — from app/sql/03_archive_migration.sql (Rev. 44)
--    (archive filters: is_classic, series, year; used by Filmarchiv UI)
-- ===========================================================================
CREATE TABLE IF NOT EXISTS `FilmReihe` (
  `ID_Reihe`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Name`         varchar(110) NOT NULL,
  `Beschreibung` text NULL,
  PRIMARY KEY (`ID_Reihe`),
  UNIQUE KEY `UQ_FilmReihe_Name` (`Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `is_classic`       tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `series_id`        bigint(20) UNSIGNED NULL;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `series_order`     int(11) NULL;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `Erscheinungsjahr` smallint(6) NULL;
ALTER TABLE `Film` ADD COLUMN IF NOT EXISTS `Regisseur`        varchar(120) NULL;

-- Index for fast archive filtering (guarded)
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinodamenDB' AND TABLE_NAME = 'Film'
      AND INDEX_NAME = 'IDX_Film_classic') = 0,
  'ALTER TABLE `Film` ADD KEY `IDX_Film_classic` (`is_classic`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Feature flags used by the member area (idempotent defaults)
INSERT IGNORE INTO `Konfiguration` (`Schlüssel`,`Wert`,`Beschreibung`) VALUES
 ('gruppe_max_teilnehmer','8','Rev. 63: maximale Teilnehmer je Gruppenbuchung'),
 ('journal_aktiv','1','Rev. 63: Film-Journal & Bewertungen im Mitgliederbereich aktiv'),
 ('merkliste_aktiv','1','Rev. 63: Merkliste (Watchlist) im Mitgliederbereich aktiv');

-- Done — verify with:
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='cinodamenDB'
--     AND TABLE_NAME IN ('KassenSession','ExternerLink','GruppenBuchung','FilmKollektion');
