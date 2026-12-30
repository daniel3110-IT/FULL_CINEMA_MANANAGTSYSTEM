-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

DEALLOCATE PREPARE stmt;

DELETE FROM `seats`;

UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 1 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 8 AND `seat_column` IN (1,2);

UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 2 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 8 AND `seat_column` IN (9,10);

UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 3 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 5 AND `seat_column` IN (1,2);

UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 4 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 5 AND `seat_column` IN (9,10);

UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 1 WHERE `hall_id` IN (3,4,5,6) AND `seat_row` = 5 AND `seat_column` IN (3,4);

CREATE TABLE IF NOT EXISTS `reservations` (
  `reservation_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `screening_id` bigint(20) UNSIGNED DEFAULT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,             
  `name`   varchar(150) DEFAULT NULL,
  `mail`   varchar(100) DEFAULT NULL,
  `quantity` int(11)      DEFAULT NULL,
  `status` enum('reserviert','abgeholt','storniert') NOT NULL DEFAULT 'reserviert',
  `total_price` decimal(8,2) DEFAULT NULL,                    
  `voucher_id` bigint(20) UNSIGNED DEFAULT NULL,            
  PRIMARY KEY (`reservation_id`),
  KEY `idx_reservation_screening` (`screening_id`),
  CONSTRAINT `fk_reservation_screening` FOREIGN KEY (`screening_id`) REFERENCES `screenings` (`screening_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'member_id') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `member_id` bigint(20) UNSIGNED NULL AFTER `screening_id`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'status') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `status` enum(''reserviert'',''abgeholt'',''storniert'') NOT NULL DEFAULT ''reserviert'' AFTER `quantity`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'total_price') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `total_price` decimal(8,2) NULL AFTER `status`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'voucher_id') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `voucher_id` bigint(20) UNSIGNED NULL AFTER `total_price`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND CONSTRAINT_NAME = 'fk_reservation_member') = 0,
  'ALTER TABLE `reservations` ADD CONSTRAINT `fk_reservation_member`
     FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `vouchers` (
  `id`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`     bigint(20) UNSIGNED DEFAULT NULL,          
  `code`            varchar(32) NOT NULL,                      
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

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'vouchers'
     AND COLUMN_NAME = 'status' AND COLUMN_TYPE NOT LIKE '%gesperrt%') > 0,
  'ALTER TABLE `vouchers` MODIFY COLUMN `status` enum(''offen'',''eingeloest'',''gesperrt'') NOT NULL DEFAULT ''offen''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `snacks` (
  `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category`   enum('getraenk','snack','essen','special','suesse','eis','menue') NOT NULL,
  `name`        varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `size_label`     varchar(30)  DEFAULT NULL,        
  `volume_ml`   int(11)      DEFAULT NULL,        
  `weight_grams`    int(11)      DEFAULT NULL,        
  `price`       decimal(6,2) NOT NULL,
  `allergens`   varchar(255) DEFAULT NULL,        
  `is_active`       tinyint(1)   NOT NULL DEFAULT 1,  
  `combinable` tinyint(1)   NOT NULL DEFAULT 1,  
  PRIMARY KEY (`id`),
  KEY `idx_snack_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'snacks' AND COLUMN_NAME = 'combinable') = 0,
  'ALTER TABLE `snacks` ADD COLUMN `combinable` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_active`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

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

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND CONSTRAINT_NAME = 'fk_reservation_voucher') = 0,
  'ALTER TABLE `reservations` ADD CONSTRAINT `fk_reservation_voucher`
     FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'vouchers'
     AND CONSTRAINT_NAME = 'fk_voucher_reservation') = 0,
  'ALTER TABLE `vouchers` ADD CONSTRAINT `fk_voucher_reservation`
     FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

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

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
     AND COLUMN_NAME = 'title_en') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `title_en` varchar(200) NULL DEFAULT NULL AFTER `title`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
     AND COLUMN_NAME = 'content_en') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `content_en` mediumtext NULL DEFAULT NULL AFTER `content`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
     AND COLUMN_NAME = 'language') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `language` enum(''de'',''en'',''both'') NOT NULL DEFAULT ''de'' AFTER `content_en`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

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

UPDATE `wiki_articles`
   SET `content` = 'Öffnungszeiten: Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr.
Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.
Die Kinokasse schließt jeweils 30 Minuten nach dem letzten Start.
Telefonische Anfragen sind montags bis samstags von 12:00 bis 18:00 Uhr möglich;
schriftlich erreicht uns das Team über das Gästebuch auf dieser Webseite.'
 WHERE `wiki_id` = 1
   AND `content` LIKE 'Das CINEHAUS ist täglich geöffnet: montags bis donnerstags von 14:00%';

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND COLUMN_NAME = 'updated_at') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `webhooks` (
  `id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `url`      varchar(255) NOT NULL,
  `event`    enum('reservierung_geaendert') NOT NULL DEFAULT 'reservierung_geaendert',
  `is_active`    tinyint(1)   NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
