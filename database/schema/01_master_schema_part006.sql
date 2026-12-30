-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND CONSTRAINT_NAME = 'fk_reviews_film') = 0,
  'ALTER TABLE `reviews` ADD CONSTRAINT `fk_reviews_film`
     FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`) ON DELETE SET NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND CONSTRAINT_NAME = 'fk_reviews_member') = 0,
  'ALTER TABLE `reviews` ADD CONSTRAINT `fk_reviews_member`
     FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `cast_crew` (
  `person_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           varchar(150) NOT NULL,
  `name_en`         varchar(150) DEFAULT NULL,
  `role`          varchar(60)  NOT NULL DEFAULT 'Schauspieler:in',
  `role_en`        varchar(60)  DEFAULT NULL,
  `description`   text NULL,
  `description_en` text NULL,
  `birth_year`    smallint(6) DEFAULT NULL,
  `country`           varchar(80) DEFAULT NULL,
  `is_active`          tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`person_id`),
  KEY `idx_castcrew_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `film_cast_crew` (
  `film_id`     bigint(20) UNSIGNED NOT NULL,
  `person_id`   bigint(20) UNSIGNED NOT NULL,
  `role`       varchar(60) DEFAULT NULL,
  `sort_order`  smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`film_id`, `person_id`),
  KEY `idx_film_cast_crew_person` (`person_id`),
  CONSTRAINT `fk_film_cast_crew_film` FOREIGN KEY (`film_id`)
    REFERENCES `films` (`film_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_film_cast_crew_person` FOREIGN KEY (`person_id`)
    REFERENCES `cast_crew` (`person_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `special_cast_crew` (
  `special_id`   bigint(20) UNSIGNED NOT NULL,
  `person_id`    bigint(20) UNSIGNED NOT NULL,
  `sort_order`   smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`special_id`, `person_id`),
  KEY `idx_special_cast_crew_person` (`person_id`),
  CONSTRAINT `fk_special_cast_crew_special` FOREIGN KEY (`special_id`)
    REFERENCES `specials` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_special_cast_crew_person` FOREIGN KEY (`person_id`)
    REFERENCES `cast_crew` (`person_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seat_locks` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `screening_id` bigint(20) UNSIGNED NOT NULL,
  `seat_row`          smallint(6) NOT NULL,
  `seat_column`         smallint(6) NOT NULL,
  `member_id`    bigint(20) UNSIGNED NULL,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_screening_seat` (`screening_id`,`seat_row`,`seat_column`),
  KEY `idx_screening` (`screening_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_seat_lock_screening` FOREIGN KEY (`screening_id`)
    REFERENCES `screenings` (`screening_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'loge_price'
      AND DATA_TYPE <> 'decimal') > 0,
  'ALTER TABLE `films` MODIFY `loge_price` DECIMAL(10,2) NOT NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'price'
      AND DATA_TYPE <> 'decimal') > 0,
  'ALTER TABLE `films` MODIFY `price` DECIMAL(10,2) NOT NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservation_seats'
      AND COLUMN_NAME = 'screening_id' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `reservation_seats` ADD INDEX `idx_reservation_beinh_seat_screening` (`screening_id`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings'
      AND COLUMN_NAME = 'date' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `screenings` ADD INDEX `idx_screening_date` (`date`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings'
      AND COLUMN_NAME = 'hall_id' AND SEQ_IN_INDEX = 1) = 0,
  'ALTER TABLE `screenings` ADD INDEX `idx_screening_hall` (`hall_id`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `pricing_rules` (
  `id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           varchar(80) NOT NULL,
  `film_id`        bigint(20) UNSIGNED NULL,
  `hall_id`        bigint(20) UNSIGNED NULL,
  `weekday`      enum('mo','di','mi','do','fr','sa','so') NULL,
  `time_from`     time NULL,
  `time_to`     time NULL,
  `multiplier`  decimal(5,2) NOT NULL DEFAULT 1.00,
  `discount_amount`   decimal(10,2) NULL,
  `is_active`          tinyint(1) NOT NULL DEFAULT 1,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_film` (`film_id`),
  KEY `idx_hall` (`hall_id`),
  KEY `idx_weekday` (`weekday`),
  KEY `idx_active` (`is_active`),
  CONSTRAINT `fk_pricing_rule_film` FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pricing_rule_hall` FOREIGN KEY (`hall_id`) REFERENCES `halls` (`hall_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loyalty_points` (
  `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`      bigint(20) UNSIGNED NOT NULL,
  `points`           int(11) NOT NULL,
  `source`           enum('booking','refund','bonus','redeem','signup') NOT NULL,
  `reservation_id`  bigint(20) UNSIGNED NULL,
  `note`            varchar(200) NULL,
  `created_at`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_member` (`member_id`),
  CONSTRAINT `fk_treuepunkte_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_treuepunkte_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND COLUMN_NAME = 'loyalty_points_balance') = 0,
  'ALTER TABLE `members` ADD COLUMN `loyalty_points_balance` int(11) NOT NULL DEFAULT 0 AFTER `member_until`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('loyalty_points_per_euro',     '10',   'Rev. 53: loyalty points granted per EUR 1 spent'),
  ('loyalty_euro_per_100_points', '5.00', 'Rev. 53: EUR value per 100 loyalty points on redemption');

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
      AND COLUMN_NAME = 'qr_hash') = 0,
  'ALTER TABLE `reservations` ADD COLUMN `qr_hash` text NULL AFTER `booking_number`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='reservations'
      AND INDEX_NAME='idx_reservation_status_updated_at') = 0,
  'ALTER TABLE `reservations` ADD INDEX `idx_reservation_status_updated_at` (`status`, `updated_at`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `pos_sessions` (
  `pos_session_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`      bigint(20) UNSIGNED NOT NULL,
  `opened_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at`    datetime NULL,
  `opening_balance`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `actual_balance`       DECIMAL(10,2) NULL,
  `difference`        DECIMAL(10,2) NULL,
  `status`           enum('offen','geschlossen') NOT NULL DEFAULT 'offen',
  `note`            varchar(255) NULL,
  PRIMARY KEY (`pos_session_id`),
  KEY `idx_pos_session_status` (`status`),
  KEY `idx_pos_session_member` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_sessions'
      AND COLUMN_NAME = 'actual_balance') = 0,
  'ALTER TABLE `pos_sessions` ADD COLUMN `actual_balance` DECIMAL(10,2) NULL AFTER `opening_balance`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_sessions'
      AND COLUMN_NAME = 'difference') = 0,
  'ALTER TABLE `pos_sessions` ADD COLUMN `difference` DECIMAL(10,2) NULL AFTER `actual_balance`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `pos_transactions` (
  `transaction_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pos_session_id`     bigint(20) UNSIGNED NOT NULL,
  `reservation_id`      bigint(20) UNSIGNED NULL,
  `member_id`          bigint(20) UNSIGNED NOT NULL,
  `type`                  enum('ticket','snack','combo','storno') NOT NULL DEFAULT 'ticket',
  `gross_amount`         DECIMAL(10,2) NOT NULL,
  `currency`             char(3) NOT NULL DEFAULT 'EUR',
  `created_at`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  KEY `idx_pos_transaction_session` (`pos_session_id`),
  KEY `idx_pos_transaction_reservation` (`reservation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pos_payments` (
  `id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_id` bigint(20) UNSIGNED NOT NULL,
  `payment_method`          enum('bar','karte') NOT NULL,
  `amount`               DECIMAL(10,2) NOT NULL,
  `amount_given`              DECIMAL(10,2) NULL,
  `change_returned`            DECIMAL(10,2) NULL,
  `terminal_ref`          varchar(64) NULL,
  `status`               enum('simuliert','bestaetigt','fehlgeschlagen') NOT NULL DEFAULT 'simuliert',
  `created_at`                 datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pos_payment_transaction` (`transaction_id`),
  KEY `idx_pos_payment_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `external_links` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            varchar(100) NOT NULL,
  `description`    varchar(255) NULL,
  `url_template`      varchar(255) NOT NULL,
  `icon`            varchar(32)  NOT NULL DEFAULT 'info',
  `ldap_group`      varchar(80)  NULL,
  `sort_order`      int(11)      NOT NULL DEFAULT 100,
  `is_active`           tinyint(1)   NOT NULL DEFAULT 1,
  `created_at`      datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_external_link_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `external_links` SET `description` = 'Groupware & Dateien'
 WHERE `id` = 1 AND `description` = 'Gruppenware & Dateien';

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `country`             varchar(60)  NOT NULL DEFAULT 'DE';

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `preferred_hall_id`  bigint(20) UNSIGNED NULL;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `favorite_genres`  varchar(200) NULL;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `language_preference` enum('DE','OV','OmU','Dubbed') NOT NULL DEFAULT 'DE';

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `accessibility` varchar(200) NULL;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `newsletter_opt_in`  tinyint(1) NOT NULL DEFAULT 0;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `push_opt_in`        tinyint(1) NOT NULL DEFAULT 0;
