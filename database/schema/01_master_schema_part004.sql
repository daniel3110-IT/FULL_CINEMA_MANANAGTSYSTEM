-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

CREATE TABLE IF NOT EXISTS `api_access_logs` (
  `id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address`       varchar(45) NOT NULL,
  `endpoint` varchar(60) NOT NULL,
  `success`   tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_api_access_log_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_idempotency` (
  `key_name` varchar(128) NOT NULL,
  `endpoint`   varchar(60) NOT NULL,
  `status`     smallint UNSIGNED NOT NULL,
  `response_body`    mediumtext NOT NULL,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`key_name`),
  KEY `idx_api_idempotency_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_requests` (
  `id`         bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `session_id` char(64)   NOT NULL,                         
  `name`       varchar(150) NOT NULL,
  `email`      varchar(254) NOT NULL,
  `message`  text         NOT NULL,
  `status`     enum('neu','bearbeitet') NOT NULL DEFAULT 'neu',
  PRIMARY KEY (`id`),
  KEY `idx_contact_request_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `news` (
  `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category`    varchar(40)  NOT NULL DEFAULT 'Allgemein',
  `title_de`      varchar(160) NOT NULL,
  `text_de`       text         NOT NULL,
  `title_en`      varchar(160) DEFAULT NULL,
  `text_en`       text         DEFAULT NULL,
  `published_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `valid_until`   date         DEFAULT NULL,                        
  `is_active`        tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_news_published_at` (`published_at`),
  KEY `idx_news_active_valid` (`is_active`, `valid_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'news' AND COLUMN_NAME = 'summary_de') = 0,
  'ALTER TABLE `news` ADD COLUMN `summary_de` varchar(300) DEFAULT NULL AFTER `text_de`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'news' AND COLUMN_NAME = 'summary_en') = 0,
  'ALTER TABLE `news` ADD COLUMN `summary_en` varchar(300) DEFAULT NULL AFTER `text_en`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'news' AND COLUMN_NAME = 'tags') = 0,
  'ALTER TABLE `news` ADD COLUMN `tags` varchar(255) DEFAULT NULL AFTER `category`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `signage_screens` (
  `id`                bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`              varchar(120) NOT NULL,
  `slug`              varchar(120) NOT NULL,
  `pairing_code`      char(6)      DEFAULT NULL,
  `is_paired`         tinyint(1)   NOT NULL DEFAULT 0,
  `layout_mode`       enum('FOYER_SPLIT','BOX_OFFICE_COLS','AUDITORIUM_DOOR','CONCESSION_BOARD') NOT NULL DEFAULT 'FOYER_SPLIT',
  `orientation`       enum('LANDSCAPE','PORTRAIT') NOT NULL DEFAULT 'LANDSCAPE',
  `auditorium_id`     bigint(20) UNSIGNED DEFAULT NULL,
  `lead_time_min`     int(11)      NOT NULL DEFAULT 15,
  `grace_period_min`  int(11)      NOT NULL DEFAULT 10,
  `ticker_text`       text         DEFAULT NULL,
  `doors_open_override` tinyint(1) NOT NULL DEFAULT 0,
  `sync_version`      bigint(20) UNSIGNED NOT NULL DEFAULT 1,
  `last_ping_at`      datetime     DEFAULT NULL,
  `created_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_signage_screen_slug` (`slug`),
  UNIQUE KEY `uq_signage_screen_pairing` (`pairing_code`),
  KEY `idx_signage_screen_auditorium` (`auditorium_id`),
  CONSTRAINT `fk_signage_screen_auditorium` FOREIGN KEY (`auditorium_id`)
    REFERENCES `halls` (`hall_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `brand_craft_assets` (
  `id`                bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`              varchar(160) NOT NULL,
  `engine`            enum('VECTORCRAFT','PHOTOCRAFT') NOT NULL DEFAULT 'VECTORCRAFT',
  `target_channel`    enum('DISPLAY_AD','TICKET_TEMPLATE','INVOICE_TEMPLATE','VOUCHER_FLYER','WEB_PROMO') NOT NULL DEFAULT 'DISPLAY_AD',
  `style_preset`      enum('CARTOON_COMIC','RETRO_POSTER','3D_STYLIZED','ULTRA_REALISTIC','MINIMAL_THERMAL','CORPORATE_CLEAN') NOT NULL DEFAULT 'CORPORATE_CLEAN',
  `asset_url`         varchar(255) NOT NULL,
  `template_markup`   text         DEFAULT NULL,
  `config_json`       text         DEFAULT NULL,
  `is_active_default` tinyint(1)   NOT NULL DEFAULT 0,
  `created_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_craft_target` (`target_channel`),
  KEY `idx_craft_engine` (`engine`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signage_playlist_items` (
  `id`                bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`             varchar(160) NOT NULL,
  `media_type`        enum('COMING_SOON','CONCESSION_AD','TRAILER_VIDEO','SPONSOR_SLIDE','CRAFT_CAMPAIGN') NOT NULL DEFAULT 'SPONSOR_SLIDE',
  `media_url`         varchar(255) DEFAULT NULL,
  `craft_asset_id`    bigint(20) UNSIGNED DEFAULT NULL,
  `duration_sec`      int(11)      NOT NULL DEFAULT 10,
  `release_date`      date         DEFAULT NULL,
  `active_from`       datetime     DEFAULT NULL,
  `active_until`      datetime     DEFAULT NULL,
  `daily_start_time`  time         DEFAULT NULL,
  `daily_end_time`    time         DEFAULT NULL,
  `sort_order`        int(11)      NOT NULL DEFAULT 0,
  `is_active`         tinyint(1)   NOT NULL DEFAULT 1,
  `created_at`        datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_playlist_media_type` (`media_type`),
  KEY `idx_playlist_active` (`is_active`),
  CONSTRAINT `fk_playlist_craft_asset` FOREIGN KEY (`craft_asset_id`)
    REFERENCES `brand_craft_assets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signage_screen_playlists` (
  `screen_id`         bigint(20) UNSIGNED NOT NULL,
  `playlist_item_id`  bigint(20) UNSIGNED NOT NULL,
  `sort_order`        int(11)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`screen_id`, `playlist_item_id`),
  KEY `idx_ssp_item` (`playlist_item_id`),
  CONSTRAINT `fk_ssp_screen` FOREIGN KEY (`screen_id`)
    REFERENCES `signage_screens` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ssp_item` FOREIGN KEY (`playlist_item_id`)
    REFERENCES `signage_playlist_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signage_admission_state` (
  `auditorium_id` bigint(20) UNSIGNED NOT NULL,
  `doors_open`    tinyint(1)   NOT NULL DEFAULT 0,
  `updated_at`    datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`auditorium_id`),
  CONSTRAINT `fk_admission_hall` FOREIGN KEY (`auditorium_id`)
    REFERENCES `halls` (`hall_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'snacks' AND COLUMN_NAME = 'is_sold_out') = 0,
  'ALTER TABLE `snacks` ADD COLUMN `is_sold_out` tinyint(1) NOT NULL DEFAULT 0 AFTER `combinable`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ki_embedding_modell', '',                'Eigenes Embedding-Modell für RAG (zwingend für RAG; Rev. 48: kein Fallback aufs Chat-Modell)'),
  ('api_token_env',       'KINO_API_TOKEN',  'Name der Env-Variable mit dem REST-API-Token (Token-Wert NIEMALS hier)'),
  ('webhook_secret_env',  'KINO_WEBHOOK_SECRET', 'Name der Env-Variable für die Webhook-HMAC-Signatur'),
  ('webhook_last_run',    '',                'Zeitstempel des letzten Webhook-Laufs (verwaltet von dev_and_test/tes_seed/webhook_cron.php)');

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('kombi_rabatt_prozent', '0', 'Kombi-Rabatt in % auf Snack-Positionen (0 = aus)'),
  ('kombi_rabatt_ab',      '3', 'Mindestanzahl Snack-Positionen (Stück gesamt) für Kombi-Rabatt');

ALTER TABLE `members`    ADD COLUMN IF NOT EXISTS `customer_number` varchar(20) NULL AFTER `role`;

ALTER TABLE `reservations` ADD COLUMN IF NOT EXISTS `booking_number` varchar(30) NULL AFTER `status`;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND INDEX_NAME = 'uq_member_customer_number') = 0,
  'ALTER TABLE `members` ADD UNIQUE KEY `uq_member_customer_number` (`customer_number`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reservations'
     AND INDEX_NAME = 'uq_reservation_booking_number') = 0,
  'ALTER TABLE `reservations` ADD UNIQUE KEY `uq_reservation_booking_number` (`booking_number`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

UPDATE `members` SET `customer_number` = CONCAT('K-', LPAD(`member_id`, 6, '0'))
 WHERE `customer_number` IS NULL;

UPDATE `reservations`
   SET `booking_number` = CONCAT('B-', DATE_FORMAT(COALESCE(`updated_at`, NOW()), '%Y'), '-', LPAD(`reservation_id`, 5, '0'))
 WHERE `booking_number` IS NULL;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `phone`       varchar(40)  NULL AFTER `customer_number`;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `date_of_birth`  date         NULL AFTER `phone`;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `street`       varchar(120) NULL AFTER `date_of_birth`;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `postal_code`           varchar(10)  NULL AFTER `street`;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `city`           varchar(80)  NULL AFTER `postal_code`;

ALTER TABLE `specials`  ADD COLUMN IF NOT EXISTS `season`        enum('weihnachten','ostern','herbst','halloween','other') NULL AFTER `category`;

ALTER TABLE `specials`  ADD COLUMN IF NOT EXISTS `target_group`    enum('alle','kinder','familie','erwachsene') NOT NULL DEFAULT 'alle' AFTER `season`;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('oeffnung_zeit_text',
   'Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr · Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.',
   'Öffnungszeiten-Text für den Webseiten-Footer (Admin → System → Öffnungszeiten)'),
  ('ki_chat_vorschlaege',
   '["Was läuft heute?","Welche Filme sind ab 18?","Gibt es Familienangebote?","Wie werde ich Mitglied?"]',
   'Chatbot-Schnellfragen (JSON-Liste; Admin → System → Chat-Schnellfragen)');

UPDATE `configurations`
   SET `value` = 'Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr · Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.'
 WHERE `key_name` = 'oeffnung_zeit_text'
   AND `value` = 'Mo–Fr 14:00–23:00 Uhr · Sa/So 12:00–23:30 Uhr · Kinokasse öffnet 30 Min. vor der ersten Vorführung und schließt 30 Min. nach der letzten';

CREATE TABLE IF NOT EXISTS `payments` (
  `id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `provider`         enum('paypal','stripe','kreditkarte') NOT NULL DEFAULT 'stripe',
  `mode`            enum('simulation','live')              NOT NULL DEFAULT 'simulation',
  `transaction_id`    varchar(120) DEFAULT NULL,
  `amount`           decimal(8,2) NOT NULL,
  `currency`         char(3)      NOT NULL DEFAULT 'EUR',
  `status`           enum('ausstehend','bestätigt','fehlgeschlagen','erstattet')
                     NOT NULL DEFAULT 'ausstehend',
  `reason`            varchar(255) DEFAULT NULL,
  `created_at`             datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payment_reservation` (`reservation_id`),
  KEY `idx_payment_status_created_at` (`status`, `created_at`),
  CONSTRAINT `fk_payment_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'payments'
     AND COLUMN_NAME = 'provider' AND COLUMN_TYPE NOT LIKE '%offline%') > 0,
  'ALTER TABLE `payments` MODIFY `provider` enum(''paypal'',''stripe'',''kreditkarte'',''offline'') NOT NULL DEFAULT ''stripe''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'payments'
     AND COLUMN_NAME = 'status' AND COLUMN_TYPE NOT LIKE '%offen%') > 0,
  'ALTER TABLE `payments` MODIFY `status` enum(''ausstehend'',''offen'',''bestätigt'',''fehlgeschlagen'',''erstattet'') NOT NULL DEFAULT ''ausstehend''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `mail_outbox` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient`   varchar(254) NOT NULL,
  `subject`      varchar(200) NOT NULL,
  `text`         mediumtext   NOT NULL,
  `attachments_json`  mediumtext   NULL,           
  `status`       enum('offen','gesendet','fehler') NOT NULL DEFAULT 'offen',
  `attempts`     int UNSIGNED NOT NULL DEFAULT 0,
  `last_error` varchar(255) NULL,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_at`   datetime NULL,
  PRIMARY KEY (`id`),
  KEY `idx_mail_outbox_status` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('mail_outbox_max_versuche', '5', 'Rev. 39: Zustellversuche, danach Status fehler (Admin → System)'),
  ('mail_outbox_batch',        '25', 'Rev. 39: Mails pro Lauf von cli/mail_queue.php');
