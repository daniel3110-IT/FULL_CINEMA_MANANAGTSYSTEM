-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'invoices'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `invoices` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'pos_transactions'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `pos_transactions` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'time_entries'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `time_entries` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'shifts'
      AND COLUMN_NAME = 'record_mode') = 0,
  'ALTER TABLE `shifts` ADD COLUMN `record_mode`
     enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `ops_zones` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`       varchar(40) NOT NULL,
  `label`      varchar(120) NOT NULL,
  `label_en`    varchar(120) NULL DEFAULT NULL,
  `kind`       enum('foyer','halls','lounges','club','kitchen','bar') NOT NULL,
  `sort_order`  int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ops_zone_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'cinehausdb.sql OK (Rev. 84 S5a modes+zones)' AS status;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'wiki_articles'
      AND COLUMN_NAME = 'visibility') = 0,
  'ALTER TABLE `wiki_articles` ADD COLUMN `visibility`
     enum(''public'',''staff'',''mgmt'',''accounting'') NOT NULL DEFAULT ''public''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('talk_handover_rooms', '[]', 'Rev. 84: kuratierte Talk-Übergabe-Kanäle (JSON-Liste [{label, token}])');

SELECT 'cinehausdb.sql OK (Rev. 84 S6 visibility+talk)' AS status;

CREATE TABLE IF NOT EXISTS `departments` (
  `department_id` tinyint UNSIGNED NOT NULL,
  `key_name`    varchar(60)  NOT NULL,
  `label_de`       varchar(80)  NOT NULL,
  `label_en`       varchar(80)  NOT NULL,
  `description_de` varchar(255) DEFAULT NULL,
  `description_en` varchar(255) DEFAULT NULL,
  `sort_order`    tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`department_id`), UNIQUE KEY `uk_department_key_name` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `department_permissions` (
  `department_id` tinyint UNSIGNED NOT NULL,
  `permission`         varchar(60) NOT NULL,
  PRIMARY KEY (`department_id`, `permission`),
  CONSTRAINT `fk_dr_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_instances` (
  `instance_id`  int UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_type`  enum('nextcloud','dolibarr','invoiceninja','mail','teamchat','ldap','imdb') NOT NULL,
  `instance_key`  varchar(60) NOT NULL,
  `label_de`      varchar(80) NOT NULL,
  `label_en`      varchar(80) NOT NULL,
  `deployment`   enum('local','cloud') NOT NULL DEFAULT 'local',
  `is_active`     tinyint(1) NOT NULL DEFAULT 1,
  `is_default`    tinyint(1) NOT NULL DEFAULT 0,
  `config_json`   text DEFAULT NULL,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`instance_id`), UNIQUE KEY `uk_instance_key` (`instance_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_endpoints` (
  `id`  int UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id`  int UNSIGNED NOT NULL,
  `endpoint_key`  varchar(60) NOT NULL,
  `base_url`      varchar(255) NOT NULL DEFAULT '',
  `auth_method`   enum('none','api_key','bearer','basic','oauth2') NOT NULL DEFAULT 'none',
  `secret_env_var` varchar(80) DEFAULT NULL,
  `timeout_ms`    int NOT NULL DEFAULT 3000,
  `is_active`     tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`), UNIQUE KEY `uk_endpoint` (`instance_id`, `endpoint_key`),
  CONSTRAINT `fk_ep_instance` FOREIGN KEY (`instance_id`) REFERENCES `service_instances` (`instance_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_sync_logs` (
  `id`      bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id` int UNSIGNED NOT NULL,
  `direction`   enum('pull','push') NOT NULL DEFAULT 'push',
  `status`      enum('ok','error','skipped') NOT NULL DEFAULT 'ok',
  `detail`      text DEFAULT NULL,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `idx_sync_log_instance` (`instance_id`),
  CONSTRAINT `fk_sl_instance` FOREIGN KEY (`instance_id`) REFERENCES `service_instances` (`instance_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `imdb_records` (
  `imdb_record_id`      int UNSIGNED NOT NULL AUTO_INCREMENT,
  `imdb_id`       varchar(20) NOT NULL,
  `title_de`      varchar(160) NOT NULL,
  `title_en`      varchar(160) DEFAULT NULL,
  `original_title` varchar(160) DEFAULT NULL,
  `year`         smallint DEFAULT NULL,
  `rated`        varchar(10) DEFAULT NULL,
  `runtime_min`   smallint DEFAULT NULL,
  `genre_de`      json DEFAULT NULL,
  `genre_en`      json DEFAULT NULL,
  `director`     varchar(120) DEFAULT NULL,
  `cast_json`     json DEFAULT NULL,
  `plot_de`       text DEFAULT NULL,
  `plot_en`       text DEFAULT NULL,
  `poster_url`    varchar(255) DEFAULT NULL,
  `rating`       decimal(3,1) DEFAULT NULL,
  `metascore`    tinyint DEFAULT NULL,
  `film_id`      bigint(20) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`imdb_record_id`), UNIQUE KEY `uk_imdb_id` (`imdb_id`),
  KEY `idx_imdb_film` (`film_id`),
  CONSTRAINT `fk_imdb_film` FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `showtime_editions` (
  `edition_id`       int UNSIGNED NOT NULL AUTO_INCREMENT,
  `edition_key`       varchar(20) NOT NULL,
  `label_de`          varchar(60) NOT NULL,
  `label_en`          varchar(60) NOT NULL,
  `description_de`    varchar(255) DEFAULT NULL,
  `description_en`    varchar(255) DEFAULT NULL,
  `requires_hall_tech` varchar(40) DEFAULT NULL,
  `sort_order`       tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`edition_id`), UNIQUE KEY `uk_edition_key` (`edition_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fanshop_items` (
  `item_id`   int UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku`       varchar(40) NOT NULL,
  `category`  enum('apparel','collectibles','posters','drinkware','toys','giftcards','accessories') NOT NULL DEFAULT 'accessories',
  `name_de`    varchar(160) NOT NULL,
  `name_en`    varchar(160) DEFAULT NULL,
  `description_de` text DEFAULT NULL,
  `description_en` text DEFAULT NULL,
  `price`     decimal(8,2) NOT NULL DEFAULT 0.00,
  `stock`     int NOT NULL DEFAULT 0,
  `image_url`  varchar(255) DEFAULT NULL,
  `dietary_json` json DEFAULT NULL,
  `is_active`  tinyint(1) NOT NULL DEFAULT 1,
  `dolibarr_product_id` varchar(40) DEFAULT NULL,
  PRIMARY KEY (`item_id`), UNIQUE KEY `uk_fanshop_sku` (`sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fanshop_orders` (
  `order_id`    bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` varchar(30) NOT NULL,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status`      enum('open','paid','cancelled','fulfilled') NOT NULL DEFAULT 'open',
  `total`       decimal(10,2) NOT NULL DEFAULT 0.00,
  `record_mode`  enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`), UNIQUE KEY `uk_fanshop_order` (`order_number`),
  CONSTRAINT `fk_fso_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fanshop_order_items` (
  `id`      bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id`    bigint UNSIGNED NOT NULL,
  `item_id`     int UNSIGNED NOT NULL,
  `qty`         int NOT NULL DEFAULT 1,
  `unit_price`   decimal(8,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_fsoi_order` FOREIGN KEY (`order_id`) REFERENCES `fanshop_orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fsoi_item` FOREIGN KEY (`item_id`) REFERENCES `fanshop_items` (`item_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_templates` (
  `id`     int UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_key`     varchar(60) NOT NULL,
  `kind`            enum('booking','invoice','voucher','receipt','email') NOT NULL DEFAULT 'booking',
  `locale`          enum('de','en') NOT NULL DEFAULT 'de',
  `name`            varchar(120) NOT NULL,
  `subject`         varchar(200) DEFAULT NULL,
  `body_html`        mediumtext DEFAULT NULL,
  `brand_color`      varchar(7) NOT NULL DEFAULT '#FF2A5F',
  `logo_svg_path`     varchar(255) DEFAULT NULL,
  `placeholders_json` json DEFAULT NULL,
  `is_active`        tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`), UNIQUE KEY `uk_template_locale` (`template_key`, `locale`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `organizations` (
  `organization_id`      int UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_number`       varchar(20) NOT NULL,
  `name`                 varchar(160) NOT NULL,
  `kind`                 enum('b2b','school','private') NOT NULL DEFAULT 'b2b',
  `contact_email`         varchar(254) DEFAULT NULL,
  `phone`                varchar(40) DEFAULT NULL,
  `address_json`          json DEFAULT NULL,
  `vat_id`                varchar(40) DEFAULT NULL,
  `dolibarr_thirdparty_id` varchar(40) DEFAULT NULL,
  `is_active`             tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`organization_id`), UNIQUE KEY `uk_organization_customer_number` (`customer_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='roles' AND COLUMN_NAME='department_id')=0, 'ALTER TABLE `roles` ADD COLUMN `department_id` tinyint UNSIGNED NULL, ADD COLUMN `label_de` varchar(80) NULL, ADD COLUMN `label_en` varchar(80) NULL, ADD COLUMN `description_de` varchar(255) NULL, ADD COLUMN `description_en` varchar(255) NULL, ADD CONSTRAINT `fk_pr_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE SET NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='members' AND COLUMN_NAME='organization_id')=0, 'ALTER TABLE `members` ADD COLUMN `organization_id` int UNSIGNED NULL, ADD COLUMN `preferred_locale` enum(''de'',''en'') NULL DEFAULT ''de'', ADD CONSTRAINT `fk_member_organization` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`organization_id`) ON DELETE SET NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='halls' AND COLUMN_NAME='tech_features')=0, 'ALTER TABLE `halls` ADD COLUMN `description_de` varchar(255) NULL, ADD COLUMN `description_en` varchar(255) NULL, ADD COLUMN `tech_features` SET(''2d'',''3d'',''imax'',''dolby_atmos'',''dolby_vision'',''4dx'',''dbox'',''hearing_loop'',''audio_description'',''closed_caption'') NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='screenings' AND COLUMN_NAME='edition_id')=0, 'ALTER TABLE `screenings` ADD COLUMN `edition_id` int UNSIGNED NULL, ADD KEY `idx_screening_edition` (`edition_id`), ADD CONSTRAINT `fk_auf_edition` FOREIGN KEY (`edition_id`) REFERENCES `showtime_editions` (`edition_id`) ON DELETE SET NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='films' AND COLUMN_NAME='imdb_id')=0, 'ALTER TABLE `films` ADD COLUMN `imdb_id` varchar(20) NULL, ADD COLUMN `original_title` varchar(160) NULL, ADD COLUMN `rated` varchar(10) NULL, ADD COLUMN `genre_en` json NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='specials' AND COLUMN_NAME='name_en')=0, 'ALTER TABLE `specials` ADD COLUMN `name_en` varchar(100) NULL, ADD COLUMN `description_en` text NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='seat_classes' AND COLUMN_NAME='name_en')=0, 'ALTER TABLE `seat_classes` ADD COLUMN `name_en` varchar(30) NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='snacks' AND COLUMN_NAME='dietary_json')=0, 'ALTER TABLE `snacks` ADD COLUMN `description_de` varchar(255) NULL, ADD COLUMN `description_en` varchar(255) NULL, ADD COLUMN `dietary_json` json NULL, ADD COLUMN `allergen_json` json NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='menu_items' AND COLUMN_NAME='dietary_json')=0, 'ALTER TABLE `menu_items` ADD COLUMN `dietary_json` json NULL, ADD COLUMN `allergen_json` json NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='bar_drinks' AND COLUMN_NAME='dietary_json')=0, 'ALTER TABLE `bar_drinks` ADD COLUMN `dietary_json` json NULL, ADD COLUMN `allergen_json` json NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='vouchers' AND COLUMN_NAME='template_key')=0, 'ALTER TABLE `vouchers` ADD COLUMN `template_key` varchar(60) NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;
