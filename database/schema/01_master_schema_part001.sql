-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

SET NAMES utf8mb4;

SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `cinemagsys`
  DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;

USE `cinemagsys`;

CREATE TABLE IF NOT EXISTS `films` (
  `film_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       varchar(110) NOT NULL,
  `genre`       varchar(25)  NOT NULL,
  `age_rating`         int(11)      NOT NULL,
  `duration`      varchar(25)  NOT NULL,
  `loge_price`  DECIMAL(10,2) NOT NULL,
  `price`       DECIMAL(10,2) NOT NULL,
  `is_active`       tinyint(1)   NOT NULL DEFAULT 1,          
  `description` text        NULL,                        
  `format`      enum('2D','3D') NOT NULL DEFAULT '2D',    
  `language`     enum('DE','OV') NOT NULL DEFAULT 'DE',    
  `premiere_date`    date         NULL,                        
  `trailer_url`     varchar(255) NULL,                        
  `trailer_en_url` varchar(255) NULL,                       
  `poster_url`   varchar(255) NULL,                        
  `title_en`     varchar(110) NULL,                        
  `description_en` text       NULL,                       
  PRIMARY KEY (`film_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'trailer_en_url') = 0,
  'ALTER TABLE `films` ADD COLUMN `trailer_en_url` varchar(255) NULL AFTER `trailer_url`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'poster_url') = 0,
  'ALTER TABLE `films` ADD COLUMN `poster_url` varchar(255) NULL AFTER `trailer_en_url`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'title_en') = 0,
  'ALTER TABLE `films` ADD COLUMN `title_en` varchar(110) NULL AFTER `poster_url`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'description_en') = 0,
  'ALTER TABLE `films` ADD COLUMN `description_en` text NULL AFTER `description`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'is_active') = 0,
  'ALTER TABLE `films` ADD COLUMN `is_active` tinyint(1) NOT NULL DEFAULT 1 AFTER `loge_price`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'description') = 0,
  'ALTER TABLE `films` ADD COLUMN `description` text NULL AFTER `is_active`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'format') = 0,
  'ALTER TABLE `films` ADD COLUMN `format` enum(''2D'',''3D'') NOT NULL DEFAULT ''2D'' AFTER `description`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'language') = 0,
  'ALTER TABLE `films` ADD COLUMN `language` enum(''DE'',''OV'') NOT NULL DEFAULT ''DE'' AFTER `format`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'premiere_date') = 0,
  'ALTER TABLE `films` ADD COLUMN `premiere_date` date NULL AFTER `language`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films' AND COLUMN_NAME = 'trailer_url') = 0,
  'ALTER TABLE `films` ADD COLUMN `trailer_url` varchar(255) NULL AFTER `premiere_date`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

UPDATE `films` SET `format` = '2D', `language` = 'DE', `premiere_date` = '2017-03-02' WHERE `film_id` = 1 AND `premiere_date` IS NULL;

UPDATE `films` SET `format` = '2D', `language` = 'OV', `premiere_date` = '2017-04-13' WHERE `film_id` = 2 AND `premiere_date` IS NULL;

UPDATE `films` SET `format` = '3D', `language` = 'OV', `premiere_date` = '2017-03-16' WHERE `film_id` = 3 AND `premiere_date` IS NULL;

UPDATE `films` SET `format` = '2D', `language` = 'OV', `premiere_date` = '2017-04-13' WHERE `film_id` = 4 AND `premiere_date` IS NULL;

UPDATE `films` SET `format` = '3D', `language` = 'DE', `premiere_date` = '2017-03-09' WHERE `film_id` = 5 AND `premiere_date` IS NULL;

UPDATE `films` SET `format` = '3D', `language` = 'DE', `premiere_date` = '2017-03-30' WHERE `film_id` = 6 AND `premiere_date` IS NULL;

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=XP6FEDUc7RQ' WHERE `film_id` = 1 AND (`trailer_url` IS NULL OR `trailer_url` = '');

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=6A8aSTPeQKM' WHERE `film_id` = 2 AND (`trailer_url` IS NULL OR `trailer_url` = '');

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=6gpr1fe9rtU' WHERE `film_id` = 3 AND (`trailer_url` IS NULL OR `trailer_url` = '');

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=nafe857DJJw' WHERE `film_id` = 4 AND (`trailer_url` IS NULL OR `trailer_url` = '');

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=OZI456zhMz4' WHERE `film_id` = 5 AND (`trailer_url` IS NULL OR `trailer_url` = '');

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=YcSc0Zq9RmE' WHERE `film_id` = 6 AND (`trailer_url` IS NULL OR `trailer_url` = '');

CREATE TABLE IF NOT EXISTS `halls` (
  `hall_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`    varchar(25) DEFAULT NULL,
  `type`     enum('gross','klein','imax','lounge','club') NOT NULL DEFAULT 'klein',
  `formats` enum('2D','2D+3D') NOT NULL DEFAULT '2D',   
  PRIMARY KEY (`hall_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'type') = 0,
  'ALTER TABLE `halls` ADD COLUMN `type` enum(''gross'',''klein'',''imax'',''lounge'',''club'') NOT NULL DEFAULT ''klein'' AFTER `name`',
  'ALTER TABLE `halls` MODIFY `type` enum(''gross'',''klein'',''imax'',''lounge'',''club'') NOT NULL DEFAULT ''klein'''));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'halls' AND COLUMN_NAME = 'formats') = 0,
  'ALTER TABLE `halls` ADD COLUMN `formats` enum(''2D'',''2D+3D'') NOT NULL DEFAULT ''2D'' AFTER `type`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

UPDATE `halls` SET `name` = 'Rot',    `type` = 'gross' WHERE `hall_id` = 1;

UPDATE `halls` SET `name` = 'Blau',   `type` = 'gross' WHERE `hall_id` = 2;

UPDATE `halls` SET `name` = 'Grün',   `type` = 'klein' WHERE `hall_id` = 3;

UPDATE `halls` SET `name` = 'Gelb',   `type` = 'klein' WHERE `hall_id` = 4;

UPDATE `halls` SET `name` = 'Orange', `type` = 'klein' WHERE `hall_id` = 5;

UPDATE `halls` SET `name` = 'Türkis', `type` = 'klein' WHERE `hall_id` = 6;

UPDATE `halls` SET `type` = 'imax'   WHERE `hall_id` = 7;

UPDATE `halls` SET `type` = 'lounge' WHERE `hall_id` IN (8, 9);

UPDATE `halls` SET `formats` = '2D+3D' WHERE `hall_id` IN (1, 7);

UPDATE `halls` SET `formats` = '2D'    WHERE `hall_id` NOT IN (1, 7);

CREATE TABLE IF NOT EXISTS `seat_classes` (
  `seat_class_id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`      varchar(30)   NOT NULL,
  `price`     decimal(6,2)  NOT NULL,
  `color_hex`     char(7)       NOT NULL DEFAULT '#0d6efd',
  PRIMARY KEY (`seat_class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `seat_classes` (`seat_class_id`, `name`, `price`, `color_hex`) VALUES
(1, 'Standard', 8.50,  '#0d6efd'),
(2, 'Komfort',  11.00, '#198754'),
(3, 'Loge',     15.00, '#fd7e14'),
(4, 'Lounge',   25.00, '#b8860b');

CREATE TABLE IF NOT EXISTS `specials` (
  `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         varchar(100) NOT NULL,
  `description` text         NULL,
  `category`    enum('special','deal','event') NOT NULL DEFAULT 'special',  
  `film_id`      bigint(20) UNSIGNED NULL,                        
  `is_active`        tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'specials'
     AND COLUMN_NAME = 'category' AND COLUMN_TYPE NOT LIKE '%event%') > 0,
  'ALTER TABLE `specials` MODIFY `category` enum(''special'',''deal'',''event'') NOT NULL DEFAULT ''special''',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'specials' AND COLUMN_NAME = 'film_id') = 0,
  'ALTER TABLE `specials` ADD COLUMN `film_id` bigint(20) UNSIGNED NULL AFTER `category`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'specials'
     AND CONSTRAINT_NAME = 'fk_special_film') = 0,
  'ALTER TABLE `specials` ADD CONSTRAINT `fk_special_film`
     FOREIGN KEY (`film_id`) REFERENCES `films` (`film_id`) ON DELETE SET NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=58UIDGaVZzs',
                  `trailer_en_url` = 'https://www.youtube.com/watch?v=2W4E6N_Ci0M'
 WHERE `film_id` = 7 AND (`trailer_url` IS NULL OR `trailer_url` = '');

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=73_1biulkYk'
 WHERE `film_id` = 8 AND (`trailer_url` IS NULL OR `trailer_url` = '');

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=LEjhY15eCx0'
 WHERE `film_id` = 9 AND (`trailer_url` IS NULL OR `trailer_url` = '');

UPDATE `films` SET `trailer_url` = 'https://www.youtube.com/watch?v=2JZXCoR3bPc',
                  `trailer_en_url` = 'https://www.youtube.com/watch?v=7p_CJxjzH88'
 WHERE `film_id` = 10 AND (`trailer_url` IS NULL OR `trailer_url` = '');

CREATE TABLE IF NOT EXISTS `members` (
  `member_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`       varchar(254) NULL,
  `name`        varchar(150) DEFAULT NULL,
  `password_hash`    varchar(255) NOT NULL,
  `role`       enum('kunde','mgmt','mitarbeiter') NOT NULL DEFAULT 'kunde',
  `is_active`       tinyint(1)   NOT NULL DEFAULT 1,
  `created_at`   datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `uq_member_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'email' AND IS_NULLABLE = 'NO') > 0,
  'ALTER TABLE `members` MODIFY `email` varchar(254) NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;
