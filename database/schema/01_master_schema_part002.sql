-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'role' AND COLUMN_TYPE NOT LIKE '%mitarbeiter%') > 0,
  'ALTER TABLE `members` MODIFY `role` enum(''kunde'',''mgmt'',''mitarbeiter'') NOT NULL DEFAULT ''kunde''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(254) NOT NULL,
  `ip_address`    varchar(45)  NOT NULL,
  `success` tinyint(1)  NOT NULL DEFAULT 0,
  `created_at`  datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempt_email_created_at` (`email`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_log` (
  `id`          bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`        datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action`      varchar(100) NOT NULL,
  `object`      varchar(150) DEFAULT NULL,
  `detail`      text,
  PRIMARY KEY (`id`),
  KEY `idx_audit_log_created_at` (`created_at`),
  CONSTRAINT `fk_audit_log_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `configurations` (
  `key_name`    varchar(64)  NOT NULL,
  `value`         varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('paar_zuschlag', '4.00', 'Zuschlag in EUR pro Pärchensitz (wird auf den Sitzklassen-Preis aufgeschlagen)');

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'configurations'
     AND COLUMN_NAME = 'value' AND DATA_TYPE = 'varchar') = 1,
  'ALTER TABLE `configurations` MODIFY `value` TEXT NOT NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

INSERT INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('news_rss_url',   '', 'LEGACY (Rev. 21) single feed URL – emptied in Rev. 30 (old feed removed)'),
  ('news_rss_aktiv', '1', 'Rev. 21: RSS section on the news page on/off')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

INSERT INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('rss_quellen',
   '[{"id":1,"name":"Serienjunkies.de – News (DE)","url":"https://www.serienjunkies.de/rss/news.xml","aktiv":true},{"id":2,"name":"KINO.de – Film- und Kino-News (DE)","url":"https://www.kino.de/rss/movienews","aktiv":true},{"id":3,"name":"KINOFANS.com – News (DE)","url":"https://kinofans.com/category/news/feed/","aktiv":true},{"id":4,"name":"Filmdienst – Magazin (DE)","url":"https://www.filmdienst.de/rss/magazin","aktiv":true},{"id":5,"name":"Variety (EN)","url":"https://variety.com/feed/","aktiv":true},{"id":6,"name":"The Hollywood Reporter (EN)","url":"https://www.hollywoodreporter.com/feed/","aktiv":true},{"id":7,"name":"Deadline (EN)","url":"https://deadline.com/feed/","aktiv":true}]',
   'Rev. 30: RSS feed sources (JSON; admin-editable under System → General)'),
  ('rss_quellen_zusatz', '[]', 'Rev. 30: extra source list retired – all feeds live in rss_quellen')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ki_aktiv',       '1',                           'KI global an/aus (Not-Aus-Schalter; Default an)'),
  
  
  ('ki_endpoint',    '',                            'OpenAI-kompatible Base-URL (Ollama/LM Studio/llama.cpp/vLLM/Cloud)'),
  ('ki_modell',      '',                            'Modellname der gewählten Runtime (vom Betreiber eintragen)'),
  ('ki_api_key_env', '',                            'Name einer Env-Variable mit API-Key (Key-Wert NIEMALS hier)'),
  ('ki_temperature', '0.7',                         'Generierungs-Temperatur (0 bis 1)'),
  ('ki_max_tokens',  '1024',                        'Maximale Antwortlänge in Tokens'),
  ('ki_rag_topk',    '4',                           'Anzahl Wissens-Treffer im Kontext (ab Phase P11)'),
  
  
  
  ('ki_provider_typ',  'lokal',                     'AI-Provider-Typ: lokal (host.docker.internal) | extern | cloud'),
  ('ki_api_key',       '',                          'API-Key für den AI-Endpoint (verschlüsselt; leer = keiner)'),
  
  ('comfyui_provider', 'auto',                      'Bild-Generator: auto | a1111 | comfyui | pollinations | svg | none'),
  ('comfyui_url',      '',                          'ComfyUI/A1111 Base-URL (leer = Env-Fallback KINO_IMG_BASE_URL)'),
  ('comfyui_api_key',  '',                          'API-Key für den Bild-Generator (verschlüsselt; leer = keiner)');

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ai_provider',
   '{"chat":[{"name":"ki_endpoint","typ":"extern"}],"embeddings":[],"image":[{"name":"auto","typ":"lokal"}]}',
   'Rev. 45: Provider-Registry (JSON) chat/embeddings/image; leer = Fallback auf ki_* / comfyui_*'),
  ('ki_preis_1m_ein', '0', 'Rev. 45: Preis je 1M Input-Tokens in USD (KiLog-Kostenschätzung, 0 = ohne)'),
  ('ki_preis_1m_aus', '0', 'Rev. 45: Preis je 1M Output-Tokens in USD (KiLog-Kostenschätzung, 0 = ohne)'),
  ('retention_kilog_tage', '90', 'Rev. 45: Aufbewahrung KiLog in Tagen (cli/prune.php)'),
  ('retention_api_tage',   '30', 'Rev. 45: Aufbewahrung ApiZugriff in Tagen (cli/prune.php)'),
  ('retention_login_tage', '30', 'Rev. 45: Aufbewahrung LoginVersuch in Tagen (cli/prune.php)'),
  ('retention_chat_tage',  '30', 'Rev. 45: Aufbewahrung ChatNachricht in Tagen (cli/prune.php)');

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('ai_rate_limit_pro_min', '60', 'Rev. 45: Rate-Limit KI-Endpunkte (Aufrufe pro Minute je IP; api/ai.php)'),
  ('retention_idem_tage',   '1',  'Rev. 45: Aufbewahrung ApiIdempotenz (Idempotency-Keys) in Tagen (cli/prune.php)'),
  ('rag_cache_ttl_sek',     '300', 'Rev. 45: RAG-TTL-Cache in Sekunden (0 = aus; includes/rag.php)');

CREATE TABLE IF NOT EXISTS `ai_logs` (
  `ai_log_id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at`       datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `purpose`      enum('chat','embed','playground') NOT NULL,
  `model`     varchar(120) NOT NULL,
  `tokens_in`  int NOT NULL DEFAULT 0,
  `tokens_out` int NOT NULL DEFAULT 0,
  `duration_ms`   int NOT NULL DEFAULT 0,
  `error_message`     varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ai_log_id`),
  KEY `idx_ai_log_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_messages` (
  `chat_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id`  char(64) NOT NULL,                        
  `member_id` bigint(20) UNSIGNED DEFAULT NULL,         
  `role`       enum('system','user','assistant') NOT NULL,
  `content`      text NOT NULL,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`chat_id`),
  KEY `idx_chat_session` (`session_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reviews` (
  `id`   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(150) DEFAULT NULL,
  `mail` varchar(100) DEFAULT NULL,
  `text` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'film_id') = 0,
  'ALTER TABLE `reviews` ADD COLUMN `film_id` bigint(20) UNSIGNED NULL AFTER `text`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'member_id') = 0,
  'ALTER TABLE `reviews` ADD COLUMN `member_id` bigint(20) UNSIGNED NULL AFTER `film_id`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'rating') = 0,
  'ALTER TABLE `reviews` ADD COLUMN `rating` tinyint(3) UNSIGNED NULL AFTER `member_id`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND COLUMN_NAME = 'created_at') = 0,
  'ALTER TABLE `reviews` ADD COLUMN `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `rating`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @had_status = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
    AND COLUMN_NAME = 'status');

SET @sql = IF(@had_status = 0,
  'ALTER TABLE `reviews` ADD COLUMN `status` enum(''pending'',''approved'',''rejected'') NOT NULL DEFAULT ''pending'' AFTER `created_at`',
  'SELECT 1');

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = IF(@had_status = 0, 'UPDATE `reviews` SET `status` = ''approved''', 'SELECT 1');

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND INDEX_NAME = 'uq_reviews_user_film') = 0,
  'ALTER TABLE `reviews` ADD UNIQUE KEY `uq_reviews_user_film` (`film_id`,`member_id`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND INDEX_NAME = 'idx_reviews_film_status') = 0,
  'ALTER TABLE `reviews` ADD KEY `idx_reviews_film_status` (`film_id`,`status`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `screenings` (
  `screening_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `date`  date NOT NULL,
  `screening_time` time NOT NULL,
  `hall_id` bigint(20) UNSIGNED DEFAULT NULL,
  `film_id` bigint(20) UNSIGNED DEFAULT NULL,
  `special_id` bigint(20) UNSIGNED DEFAULT NULL,   
  PRIMARY KEY (`screening_id`),
  KEY `idx_screening_film` (`film_id`),
  KEY `idx_screening_special` (`special_id`),
  CONSTRAINT `fk_screening_film` FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`),
  CONSTRAINT `fk_screening_hall` FOREIGN KEY (`hall_id`) REFERENCES `halls` (`hall_id`),
  CONSTRAINT `fk_screening_special` FOREIGN KEY (`special_id`) REFERENCES `specials` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings' AND COLUMN_NAME = 'special_id') = 0,
  'ALTER TABLE `screenings` ADD COLUMN `special_id` bigint(20) UNSIGNED NULL AFTER `film_id`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings'
     AND CONSTRAINT_NAME = 'fk_screening_special') = 0,
  'ALTER TABLE `screenings` ADD CONSTRAINT `fk_screening_special`
     FOREIGN KEY (`special_id`) REFERENCES `specials` (`id`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'screenings'
     AND INDEX_NAME = 'idx_screening_special') = 0,
  'ALTER TABLE `screenings` ADD KEY `idx_screening_special` (`special_id`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

UPDATE `screenings`
   SET `date` = DATE_ADD(CURDATE(), INTERVAL ((`screening_id` - 1) % 7) DAY)
 WHERE `date` = '2017-04-18';

CREATE TABLE IF NOT EXISTS `seats` (
  `seat_row`    int(5) NOT NULL,
  `seat_column`   int(11) NOT NULL,
  `hall_id`  bigint(20) UNSIGNED NOT NULL,
  `seat_class_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `seat_type`  enum('normal','paar') NOT NULL DEFAULT 'normal',   
  `pair_group` tinyint(3) UNSIGNED NULL,                        
  PRIMARY KEY (`seat_row`, `seat_column`, `hall_id`),
  KEY `idx_seat_hall` (`hall_id`),
  CONSTRAINT `fk_seat_hall` FOREIGN KEY (`hall_id`) REFERENCES `halls` (`hall_id`),
  CONSTRAINT `fk_seat_class` FOREIGN KEY (`seat_class_id`) REFERENCES `seat_classes` (`seat_class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'seats' AND COLUMN_NAME = 'seat_type') = 0,
  'ALTER TABLE `seats` ADD COLUMN `seat_type` enum(''normal'',''paar'') NOT NULL DEFAULT ''normal'' AFTER `seat_class_id`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'seats' AND COLUMN_NAME = 'pair_group') = 0,
  'ALTER TABLE `seats` ADD COLUMN `pair_group` tinyint(3) UNSIGNED NULL AFTER `seat_type`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;
