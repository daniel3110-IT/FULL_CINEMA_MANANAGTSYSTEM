-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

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

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('accounting_external_enabled', '0', 'Rev. 73: Externe Buchhaltungs-/Rechnungsanbindung an/aus (Default AUS)'),
  ('accounting_external_api_url', '',  'Rev. 73: API-Basis-URL des externen Buchhaltungssystems (verschlüsselt)'),
  ('accounting_external_api_key', '',  'Rev. 73: API-Key des externen Buchhaltungssystems (verschlüsselt)'),
  ('accounting_invoice_api_endpoint', '', 'Rev. 73: Rechnungs-API-Endpunkt (verschlüsselt, optional)'),
  ('accounting_export_csv',       '1', 'Rev. 73: CSV-Export für Buchhaltung aktiv'),
  ('accounting_export_json',      '0', 'Rev. 73: JSON-Export für Buchhaltung aktiv'),
  ('accounting_export_datev_xml', '1', 'Rev. 73: DATEV-kompatibler XML-Export aktiv'),
  ('accounting_datev_mapping',    '{}', 'Rev. 73: DATEV-Spaltenmapping (JSON)');

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'payment_info') = 0,
  'ALTER TABLE `members` ADD COLUMN `payment_info` text NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('mitarbeiter_rabatt_prozent', '20', 'Rev. 80: Mitarbeiterrabatt in Prozent (Anzeige Mein Konto)'),
  ('mitarbeiter_rabatt_bedingungen', 'Nur fuer aktive Mitarbeiter:innen; nicht mit anderen Rabatten kombinierbar; Ausweis an der Kasse erforderlich.', 'Rev. 80: Mitarbeiterrabatt Nutzungsbedingungen');

SELECT 'cinehausdb.sql OK (Rev. 71)' AS status;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('authentik_aktiv', '', 'Rev. 82: Authentik SSO tri-state activation (empty=auto flag, 1=on, 0=off)'),
  ('sso_manuell_aktiv', '0', 'Rev. 82: manual SSO endpoint override active (0=env defaults)'),
  ('sso_auto_redirect', '0', 'Rev. 82: auto-redirect the login form to Authentik (0/1)');

SELECT 'cinehausdb.sql OK (Rev. 82)' AS status;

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

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'snacks'
      AND COLUMN_NAME = 'name_en') = 0,
  'ALTER TABLE `snacks` ADD COLUMN `name_en` varchar(120) NULL AFTER `name`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SELECT 'cinehausdb.sql OK (Rev. 83 S23 snack i18n)' AS status;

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
  `dietary`       varchar(120) NULL DEFAULT NULL,   
  `allergens`     varchar(255) NULL DEFAULT NULL,
  `price`         decimal(6,2) NOT NULL,
  `in_seat`        tinyint(1) NOT NULL DEFAULT 0,    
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

SELECT 'cinehausdb.sql OK (Rev. 84 S2a gastronomy)' AS status;

SELECT 'cinehausdb.sql OK (Rev. 84 S2c gastronomy rbac)' AS status;

CREATE TABLE IF NOT EXISTS `bar_drinks` (
  `id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category`       enum('signature','champagne','wine','spirit','mocktail','snack') NOT NULL,
  `name`           varchar(120) NOT NULL,
  `name_en`         varchar(160) NULL DEFAULT NULL,
  `tasting_notes`   varchar(255) NULL DEFAULT NULL,
  `tasting_notes_en` varchar(255) NULL DEFAULT NULL,
  `glass_icon`      varchar(40) NULL DEFAULT NULL,   
  `film_pairing`    varchar(160) NULL DEFAULT NULL,
  `abv`            decimal(4,1) NULL DEFAULT NULL,  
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
  `items_json`      text NOT NULL,                   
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

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('bar_occupancy_lively', '6', 'Rev. 84: Auslastungsschwelle „Lebendig" (aktive Tisch-/Vorbestellungen)'),
  ('bar_occupancy_peak', '12', 'Rev. 84: Auslastungsschwelle „Peak" (aktive Tisch-/Vorbestellungen)'),
  ('bar_occupancy_override', '', 'Rev. 84: manueller Auslastungs-Override (quiet|lively|peak oder leer)');

SELECT 'cinehausdb.sql OK (Rev. 84 S3a bar)' AS status;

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

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'time_entries'
      AND COLUMN_NAME = 'cost_center') = 0,
  'ALTER TABLE `time_entries` ADD COLUMN `cost_center`
     enum(''kino'',''gastronomie'',''bar'') NULL DEFAULT NULL AFTER `project`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'shifts'
      AND COLUMN_NAME = 'zone') = 0,
  'ALTER TABLE `shifts` ADD COLUMN `zone` varchar(40) NULL DEFAULT NULL AFTER `end_time`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('payroll_surcharge_night', '25', 'Rev. 84: Nachtzuschlag 23–06 Uhr in Prozent'),
  ('payroll_surcharge_weekend', '25', 'Rev. 84: Wochenendzuschlag (Sa/So) in Prozent'),
  ('payroll_surcharge_holiday', '100', 'Rev. 84: Feiertagszuschlag in Prozent');

SELECT 'cinehausdb.sql OK (Rev. 84 S4a payroll)' AS status;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND COLUMN_NAME = 'account_mode') = 0,
  'ALTER TABLE `members` ADD COLUMN `account_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod'' AFTER `role`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'payments'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `payments` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;
