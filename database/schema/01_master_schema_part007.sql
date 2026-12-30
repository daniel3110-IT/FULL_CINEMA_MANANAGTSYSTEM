-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `membership_id`     varchar(20) NULL;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `qr_membership_code` varchar(64) NULL;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND COLUMN_NAME = 'loyalty_tier') = 0,
  'ALTER TABLE `members` ADD COLUMN `loyalty_tier` enum(''bronze'',''silver'',''gold'',''platinum'') NOT NULL DEFAULT ''bronze''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND INDEX_NAME = 'uq_member_membership_id') = 0,
  'ALTER TABLE `members` ADD UNIQUE KEY `uq_member_membership_id` (`membership_id`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
      AND CONSTRAINT_NAME = 'fk_member_preferred_hall') = 0,
  'ALTER TABLE `members` ADD CONSTRAINT `fk_member_preferred_hall`
     FOREIGN KEY (`preferred_hall_id`) REFERENCES `halls` (`hall_id`) ON DELETE SET NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `member_preferences` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`   bigint(20) UNSIGNED NOT NULL,
  `preference_type` enum('genre','auditorium','language','accessibility') NOT NULL,
  `value`          varchar(120) NOT NULL,
  `priority`    tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `created_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_member_preference_member` (`member_id`),
  CONSTRAINT `fk_member_preference_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loyalty_tiers` (
  `id`      tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_name`    varchar(20) NOT NULL,          
  `label`   varchar(60) NOT NULL,
  `min_points`     int(11) NOT NULL DEFAULT 0,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `perks`      text NULL,                     
  `sort_order`    tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `is_active`         tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loyalty_tier_key_name` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `loyalty_tiers`
  (`id`,`key_name`,`label`,`min_points`,`discount_percent`,`perks`,`sort_order`,`is_active`) VALUES
 (1,'bronze','Bronze',0,0.00,'["Punkte sammeln bei jedem Ticket- und Snack-Kauf","Geburtstags-Gruß"]',1,1),
 (2,'silver','Silber',500,2.00,'["2 % Mitglieder-Bonus auf Tickets","Früher Zugang zu Previews"]',2,1),
 (3,'gold','Gold',1500,5.00,'["5 % Bonus auf Tickets","Kostenloses Popcorn-Upgrade (1x/Monat)","Watchlist-Benachrichtigungen"]',3,1),
 (4,'platinum','Platin',4000,10.00,'["10 % Bonus auf Tickets","Freie Platzwahl in der Komfortklasse","Lounge-Einladungen","Persönlicher Kinobetreuer"]',4,1);

UPDATE `members` b
   SET b.`loyalty_tier` = COALESCE((
         SELECT s.`key_name` FROM `loyalty_tiers` s
          WHERE s.`is_active` = 1 AND s.`min_points` <= b.`loyalty_points_balance`
          ORDER BY s.`min_points` DESC LIMIT 1), 'bronze')
 WHERE b.`loyalty_tier` <> COALESCE((
         SELECT s.`key_name` FROM `loyalty_tiers` s
          WHERE s.`is_active` = 1 AND s.`min_points` <= b.`loyalty_points_balance`
          ORDER BY s.`min_points` DESC LIMIT 1), 'bronze');

CREATE TABLE IF NOT EXISTS `loyalty_rewards` (
  `reward_id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         varchar(80) NOT NULL,
  `description` varchar(255) NULL,
  `points_cost` int(11) NOT NULL,
  `type`          enum('freiticket','snack','rabatt','vip') NOT NULL DEFAULT 'rabatt',
  `value`         decimal(8,2) NULL,
  `is_active`        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`reward_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `loyalty_rewards`
  (`reward_id`,`name`,`description`,`points_cost`,`type`,`value`,`is_active`) VALUES
 (1,'Popcorn-Upgrade (klein zu mittel)','Einmalig beim nächsten Kinobesuch einlösbar.',300,'snack',1.50,1),
 (2,'5-Euro-Gutschein','Rabattgutschein für Tickets oder Snacks.',250,'rabatt',5.00,1),
 (3,'Freiticket Standardklasse','Ein reguläres Kinoticket (Standardklasse) nach Wahl.',500,'freiticket',8.50,1),
 (4,'Kombi-Upgrade','1x Getränk + 1x Popcorn klein gratis zum Ticket.',800,'snack',4.50,1),
 (5,'VIP-Premieren-Zugang','Bevorzugter Einlass zu einer Premiere nach Wahl.',1200,'vip',0.00,1);

CREATE TABLE IF NOT EXISTS `member_rewards` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`        bigint(20) UNSIGNED NOT NULL,
  `reward_id`         bigint(20) UNSIGNED NOT NULL,
  `code`               varchar(32) NOT NULL,
  `status`             enum('offen','eingeloest','abgelaufen') NOT NULL DEFAULT 'offen',
  `valid_until`         date NULL,
  `redeemed_at`       datetime NULL,
  `created_at`           datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member_reward_code` (`code`),
  KEY `idx_member_reward_member` (`member_id`),
  CONSTRAINT `fk_member_reward_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_member_reward_reward` FOREIGN KEY (`reward_id`)
    REFERENCES `loyalty_rewards` (`reward_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `watchlist` (
  `id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`     bigint(20) UNSIGNED NOT NULL,
  `film_id`         bigint(20) UNSIGNED NOT NULL,
  `notify` tinyint(1) NOT NULL DEFAULT 1,
  `added_at`  datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_watchlist_member_film` (`member_id`,`film_id`),
  KEY `idx_watchlist_film` (`film_id`),
  CONSTRAINT `fk_watchlist_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_watchlist_film` FOREIGN KEY (`film_id`)
    REFERENCES `films` (`film_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seat_preferences` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`       bigint(20) UNSIGNED NOT NULL,
  `hall_id`           bigint(20) UNSIGNED NOT NULL,
  `seat_row`             smallint(6) NOT NULL,
  `seat_column`            smallint(6) NOT NULL,
  `note`             varchar(120) NULL,
  `created_at`          datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seat_preference_member_hall` (`member_id`,`hall_id`),
  CONSTRAINT `fk_seat_preference_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_seat_preference_hall` FOREIGN KEY (`hall_id`)
    REFERENCES `halls` (`hall_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `film_journal` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`     bigint(20) UNSIGNED NOT NULL,
  `film_id`         bigint(20) UNSIGNED NOT NULL,
  `reservation_id` bigint(20) UNSIGNED NULL,
  `visited_at`       date NOT NULL,
  `rating`       tinyint(3) UNSIGNED NULL,      
  `note`           text NULL,
  `created_at`        datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_film_journal_member` (`member_id`,`visited_at`),
  KEY `idx_film_journal_film` (`film_id`),
  CONSTRAINT `fk_film_journal_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_film_journal_film` FOREIGN KEY (`film_id`)
    REFERENCES `films` (`film_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_film_journal_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_bookings` (
  `group_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `creator_member_id`   bigint(20) UNSIGNED NOT NULL,
  `screening_id` bigint(20) UNSIGNED NOT NULL,
  `code`           varchar(12) NOT NULL,
  `title`          varchar(120) NULL,
  `status`         enum('offen','reserviert','bezahlt','storniert') NOT NULL DEFAULT 'offen',
  `total_amount`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`group_id`),
  UNIQUE KEY `uq_group_booking_code` (`code`),
  KEY `idx_group_booking_screening` (`screening_id`),
  CONSTRAINT `fk_group_booking_creator` FOREIGN KEY (`creator_member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_group_booking_screening` FOREIGN KEY (`screening_id`)
    REFERENCES `screenings` (`screening_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_participants` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`     bigint(20) UNSIGNED NOT NULL,
  `member_id`   bigint(20) UNSIGNED NULL,
  `name`          varchar(150) NOT NULL,
  `email`         varchar(254) NULL,
  `share_amount`        DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `status`        enum('eingeladen','beigetreten','bezahlt') NOT NULL DEFAULT 'eingeladen',
  `joined_at` datetime NULL,
  `paid_at`     datetime NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group_participant_group` (`group_id`),
  CONSTRAINT `fk_group_participant_group` FOREIGN KEY (`group_id`)
    REFERENCES `group_bookings` (`group_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_group_participant_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_seats` (
  `group_id`      bigint(20) UNSIGNED NOT NULL,
  `screening_id` bigint(20) UNSIGNED NOT NULL,
  `seat_row`          smallint(6) NOT NULL,
  `seat_column`         smallint(6) NOT NULL,
  PRIMARY KEY (`group_id`,`seat_row`,`seat_column`),
  CONSTRAINT `fk_group_seat_group` FOREIGN KEY (`group_id`)
    REFERENCES `group_bookings` (`group_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `film_collections` (
  `collection_id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           varchar(120) NOT NULL,
  `name_en`         varchar(120) NULL,
  `description`   text NULL,
  `description_en` text NULL,
  `type`            enum('theme_week','director_spotlight','genre_series','oscar_winners','restored_4k','special_event') NOT NULL DEFAULT 'theme_week',
  `cover_url`       varchar(255) NULL,
  `start_date`     date NULL,
  `end_date`       date NULL,
  `is_active`          tinyint(1) NOT NULL DEFAULT 1,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`collection_id`),
  UNIQUE KEY `uq_film_collection_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `collection_films` (
  `collection_id` bigint(20) UNSIGNED NOT NULL,
  `film_id`       bigint(20) UNSIGNED NOT NULL,
  `sort_order`    int(11) NOT NULL DEFAULT 0,
  `note`         varchar(200) NULL,
  PRIMARY KEY (`collection_id`,`film_id`),
  KEY `idx_collection_film_film` (`film_id`),
  CONSTRAINT `fk_collection_film_kollektion` FOREIGN KEY (`collection_id`)
    REFERENCES `film_collections` (`collection_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_collection_film_film` FOREIGN KEY (`film_id`)
    REFERENCES `films` (`film_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`,`value`,`description`) VALUES
 ('gruppe_max_teilnehmer','8','Rev. 63: maximale Teilnehmer je Gruppenbuchung'),
 ('journal_aktiv','1','Rev. 63: Film-Journal & Bewertungen im Mitgliederbereich aktiv'),
 ('merkliste_aktiv','1','Rev. 63: Merkliste (Watchlist) im Mitgliederbereich aktiv'),
 ('loyalty_tier_aktiv','1','Rev. 63: Treue-Stufen (Bronze/Silber/Gold/Platin) aktiv'),
 ('loyalty_tier_rabatt_aktiv','0','Rev. 63: Stufen-Rabatt (TreueStufe.RabattProzent) im Checkout aktiv (0=aus, Default)');

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ust_land',         'DE', 'Rev. 71: Ländercode der Umsatzsteuer (DE Standard, AT, CH)'),
  ('ust_satz_prozent', '19', 'Rev. 71: USt-Satz in % für das gewählte Land (Standard DE=19)');

CREATE TABLE IF NOT EXISTS `tax_rates` (
  `country`        char(2)      NOT NULL,
  `rate_percent` DECIMAL(5,2) NOT NULL,
  `label` varchar(60)  NOT NULL DEFAULT '',
  PRIMARY KEY (`country`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_transactions'
      AND COLUMN_NAME = 'net_amount') = 0,
  'ALTER TABLE `pos_transactions` ADD COLUMN `net_amount` DECIMAL(10,2) NULL AFTER `gross_amount`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_transactions'
      AND COLUMN_NAME = 'tax_amount') = 0,
  'ALTER TABLE `pos_transactions` ADD COLUMN `tax_amount` DECIMAL(10,2) NULL AFTER `net_amount`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_transactions'
      AND COLUMN_NAME = 'tax_percent') = 0,
  'ALTER TABLE `pos_transactions` ADD COLUMN `tax_percent` DECIMAL(5,2) NULL AFTER `tax_amount`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `time_entries` (
  `time_entry_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`      bigint(20) UNSIGNED NOT NULL,
  `started_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ended_at`        datetime NULL DEFAULT NULL,
  `break_seconds`    int NOT NULL DEFAULT 0,
  `project`          varchar(100) NULL DEFAULT NULL,
  `note`            varchar(500) NULL DEFAULT NULL,
  `source`           enum('lokal','ldap') NOT NULL DEFAULT 'lokal',
  PRIMARY KEY (`time_entry_id`),
  KEY `idx_time_entry_member` (`member_id`),
  KEY `idx_time_entry_started_at` (`started_at`),
  CONSTRAINT `fk_time_entry_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
