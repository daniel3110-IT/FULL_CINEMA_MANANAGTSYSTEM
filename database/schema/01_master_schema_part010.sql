-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='invoices' AND COLUMN_NAME='template_key')=0, 'ALTER TABLE `invoices` ADD COLUMN `template_key` varchar(60) NULL, ADD COLUMN `locale` enum(''de'',''en'') NOT NULL DEFAULT ''de''', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='reservations' AND COLUMN_NAME='template_key')=0, 'ALTER TABLE `reservations` ADD COLUMN `template_key` varchar(60) NULL', 'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

DELETE FROM `role_permissions` WHERE `role_id` BETWEEN 1 AND 60;

DELETE FROM `roles` WHERE `role_id` BETWEEN 19 AND 60;

DELETE FROM `roles` WHERE `key_name` IN ('theater_management','program_planning','box_office',
  'admission','concessions_bar','projectionists','marketing_events','accounting');

DELETE FROM `roles` WHERE `key_name` = 'cinema_management' AND `role_id` <> 1;

INSERT INTO `roles` (`role_id`,`key_name`,`label`,`sort_order`,`department_id`,`label_de`,`label_en`) VALUES
(1,'cinema_management','Cinema Management',1,1,'Kinoleitung','Cinema Management'),
(2,'program_booking','Program & Booking',2,1,'Programm & Buchung','Program & Booking'),
(3,'finance_controlling','Finance & Controlling',3,1,'Finanzen & Controlling','Finance & Controlling'),
(4,'admin_it_compliance','Administration, IT & Compliance',4,1,'Verwaltung, IT & Compliance','Administration, IT & Compliance'),
(5,'marketing_crm_pr','Marketing, CRM & PR',5,2,'Marketing, CRM & PR','Marketing, CRM & PR'),
(6,'events_b2b_vip','Events, B2B & VIP',6,2,'Events, B2B & VIP','Events, B2B & VIP'),
(7,'customer_support','Customer Support',7,2,'Kundenservice','Customer Support'),
(8,'boxoffice_sales','Box Office & Sales',8,3,'Kasse & Verkauf','Box Office & Sales'),
(9,'usher_guest_service','Usher & Guest Service',9,3,'Einlass & Gästeservice','Usher & Guest Service'),
(10,'concessions_bar','Concessions & Bar',10,4,'Theke & Bar','Concessions & Bar'),
(11,'restaurant_catering','Restaurant & Catering',11,4,'Restaurant & Catering','Restaurant & Catering'),
(12,'kitchen_stewarding','Kitchen & Stewarding',12,4,'Küche & Stewarding','Kitchen & Stewarding'),
(13,'entertainment_host','Entertainment Host',13,5,'Entertainment & Animation','Entertainment Host'),
(14,'projection_media_tech','Projection & Media Tech',14,6,'Vorführung & Medientechnik','Projection & Media Tech'),
(15,'facility_logistics','Facility & Logistics',15,6,'Facility & Logistik','Facility & Logistics'),
(16,'safety_security_haccp','Safety, Security & HACCP',16,6,'Sicherheit, HSE & HACCP','Safety, Security & HACCP'),
(17,'grounds_landscaping','Grounds & Landscaping',17,6,'Gärtner & Geländepflege','Grounds & Landscaping'),
(18,'warehouse_logistics','Warehouse & Logistics',18,6,'Lager & Logistik','Warehouse & Logistics')
ON DUPLICATE KEY UPDATE `key_name`=VALUES(`key_name`),`label`=VALUES(`label`),`sort_order`=VALUES(`sort_order`),`department_id`=VALUES(`department_id`),`label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`);

INSERT INTO `role_permissions` (`role_id`,`permission`) VALUES

(1,'ai.use'),(1,'bar.manage'),(1,'bookings.cancel'),(1,'bookings.create'),(1,'bookings.view'),
(1,'concessions.use'),(1,'dashboard.view'),(1,'emergency.trigger'),(1,'employees.view'),(1,'films.manage'),
(1,'floors.manage'),(1,'floors.view'),(1,'halls.view'),(1,'hardware.manage'),(1,'links.use'),
(1,'management.view'),(1,'planner.gantt'),(1,'pos.manage'),(1,'pos.use'),(1,'restaurant.manage'),
(1,'screenings.manage'),(1,'screenings.view'),(1,'shift.handover'),(1,'stats.view'),(1,'talk.use'),
(1,'timetracking.manage'),(1,'timetracking.view'),(1,'vouchers.redeem'),

(2,'ai.use'),(2,'b2b.manage'),(2,'chaos.inject'),(2,'emergency.trigger'),(2,'events.manage'),
(2,'films.manage'),(2,'floors.view'),(2,'guestbook.moderate'),(2,'halls.status'),(2,'hardware.manage'),
(2,'links.use'),(2,'news.manage'),(2,'planner.gantt'),(2,'rss.manage'),(2,'screenings.manage'),
(2,'screenings.view'),(2,'sops.view'),(2,'specials.manage'),(2,'stats.view'),(2,'talk.use'),
(2,'timetracking.view'),

(3,'accounting.export'),(3,'accounting.manage'),(3,'accounting.view'),(3,'auditor.readonly'),
(3,'erp.manage'),(3,'exports.csv'),(3,'invoices.view'),(3,'links.use'),(3,'members.view'),
(3,'payments.view'),(3,'pos.manage'),(3,'receipts.preview'),(3,'services.manage'),(3,'snacks.manage'),
(3,'stats.view'),(3,'timetracking.manage'),(3,'timetracking.view'),

(4,'api.manage'),(4,'auditor.readonly'),(4,'bar.manage'),(4,'bar.preorders'),(4,'bookings.checkin'),
(4,'bookings.view'),(4,'concessions.use'),(4,'employees.manage'),(4,'employees.view'),(4,'floors.view'),
(4,'iam.manage'),(4,'knowledge.manage'),(4,'links.use'),(4,'lounge.packages'),(4,'restaurant.manage'),
(4,'services.manage'),(4,'snacks.manage'),(4,'system.manage'),(4,'talk.use'),(4,'tickets.scan'),
(4,'timetracking.view'),

(5,'bookings.view'),(5,'gallery.manage'),(5,'links.use'),(5,'loyalty.manage'),(5,'news.manage'),
(5,'specials.manage'),(5,'stats.view'),

(6,'b2b.manage'),(6,'bookings.checkin'),(6,'bookings.view'),(6,'links.use'),(6,'organization.manage'),
(6,'screenings.manage'),(6,'specials.manage'),(6,'tickets.scan'),

(7,'bookings.view'),(7,'guestbook.moderate'),(7,'links.use'),

(8,'bookings.view'),(8,'fanshop.manage'),(8,'fanshop.use'),(8,'links.use'),(8,'pos.use'),
(8,'vouchers.redeem'),

(9,'auditor.readonly'),(9,'bar.preorders'),(9,'bookings.checkin'),(9,'bookings.view'),(9,'links.use'),
(9,'restaurant.manage'),(9,'tickets.scan'),

(10,'bar.manage'),(10,'concessions.use'),(10,'links.use'),(10,'pos.use'),(10,'snacks.manage'),

(11,'b2b.manage'),(11,'links.use'),(11,'pos.use'),(11,'restaurant.manage'),

(12,'links.use'),(12,'restaurant.manage'),(12,'snacks.manage'),

(13,'bookings.view'),(13,'fanshop.use'),(13,'gallery.manage'),(13,'links.use'),(13,'pos.use'),
(13,'specials.manage'),

(14,'cinema_control'),(14,'films.manage'),(14,'gallery.manage'),(14,'halltech.manage'),
(14,'hardware.manage'),(14,'links.use'),(14,'specials.manage'),

(15,'bar.manage'),(15,'erp.manage'),(15,'floors.manage'),(15,'floors.view'),(15,'hardware.manage'),
(15,'links.use'),(15,'snacks.manage'),

(16,'auditor.readonly'),(16,'emergency.trigger'),(16,'floors.manage'),(16,'links.use'),
(16,'restaurant.manage'),(16,'tickets.scan'),

(17,'facility.manage'),(17,'maintenance.manage'),(17,'maps.view'),(17,'floors.view'),(17,'links.use'),

(18,'facility.manage'),(18,'maintenance.manage'),(18,'equipment.manage'),(18,'maps.view'),(18,'floors.view'),(18,'links.use');

CREATE TABLE IF NOT EXISTS `leave_requests` (
  `id`   bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` bigint(20) UNSIGNED NOT NULL,
  `type`         enum('urlaub','krank') NOT NULL DEFAULT 'urlaub',
  `date_from`         date NOT NULL,
  `date_to`         date NOT NULL,
  `note`       varchar(255) DEFAULT NULL,
  `status`      enum('beantragt','genehmigt','abgelehnt','storniert') NOT NULL DEFAULT 'beantragt',
  `record_mode`  enum('prod','dev','sim') NOT NULL DEFAULT 'prod',
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_leave_request_member` (`member_id`),
  CONSTRAINT `fk_leave_request_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('urlaub_tage_jahr', '30', 'Rev. 89: annual vacation entitlement (days) for Mein Konto');

SELECT 'cinehausdb.sql OK (Rev. 89 self-service)' AS status;

CREATE TABLE IF NOT EXISTS `employees` (
  `id`                   bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`            bigint(20) UNSIGNED NOT NULL,
  `employee_number`      varchar(20)     NOT NULL,
  `department_id`        tinyint UNSIGNED NOT NULL,
  `position_de`          varchar(80)     NOT NULL,
  `position_en`          varchar(80)     NOT NULL,
  `employment_type`      enum('full_time','part_time','mini_job','trainee','freelance') NOT NULL DEFAULT 'full_time',
  `hire_date`            date            NOT NULL,
  `termination_date`     date            NULL,
  `salary_band`          varchar(30)     NULL,
  `weekly_hours`         decimal(4,1)    NOT NULL DEFAULT 40.0,
  `tax_id`               varchar(30)     NULL,
  `payroll_id`           varchar(30)     NULL,
  `social_security_nr`   varchar(30)     NULL,
  `supervisor_member_id` bigint(20) UNSIGNED NULL,
  `notes`                text            NULL,
  `created_at`           datetime        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_member` (`member_id`),
  UNIQUE KEY `uq_employee_number` (`employee_number`),
  KEY `idx_emp_department` (`department_id`),
  KEY `idx_emp_dept_hire` (`department_id`,`hire_date`),
  CONSTRAINT `fk_employee_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_employee_department` FOREIGN KEY (`department_id`)
    REFERENCES `departments` (`department_id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_employee_supervisor` FOREIGN KEY (`supervisor_member_id`)
    REFERENCES `members` (`member_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_availability` (
  `id`              bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`       bigint(20) UNSIGNED NOT NULL,
  `day_of_week`     tinyint UNSIGNED NOT NULL COMMENT '1=Monday .. 7=Sunday',
  `available_from`  time NOT NULL,
  `available_until` time NOT NULL,
  `preference`      enum('preferred','neutral','unavailable') NOT NULL DEFAULT 'neutral',
  `note`            varchar(200) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_avail_member` (`member_id`),
  KEY `idx_avail_day` (`day_of_week`),
  CONSTRAINT `fk_avail_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `emergency_contacts` (
  `id`           bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`    bigint(20) UNSIGNED NOT NULL,
  `full_name`    varchar(150) NOT NULL,
  `relationship` varchar(60)  NOT NULL,
  `phone`        varchar(30)  NOT NULL,
  `email`        varchar(254) NULL,
  `is_primary`   tinyint(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_emerg_member` (`member_id`),
  CONSTRAINT `fk_emerg_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='wiki_articles'
     AND INDEX_NAME='ft_wiki_search') = 0,
  'ALTER TABLE `wiki_articles` ADD FULLTEXT INDEX `ft_wiki_search` (`title`,`title_en`,`content`,`content_en`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='wiki_articles'
     AND INDEX_NAME='idx_wiki_cat_active') = 0,
  'ALTER TABLE `wiki_articles` ADD KEY `idx_wiki_cat_active` (`category`,`is_active`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='news'
     AND INDEX_NAME='ft_news_search') = 0,
  'ALTER TABLE `news` ADD FULLTEXT INDEX `ft_news_search` (`title_de`,`title_en`,`text_de`,`text_en`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='news'
     AND INDEX_NAME='idx_news_cat_active_date') = 0,
  'ALTER TABLE `news` ADD KEY `idx_news_cat_active_date` (`category`,`is_active`,`published_at`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA='cinemagsys' AND TABLE_NAME='members'
     AND INDEX_NAME='idx_member_name_email') = 0,
  'ALTER TABLE `members` ADD KEY `idx_member_name_email` (`name`,`email`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SELECT 'cinehausdb.sql OK (Rev. 108 employees + search indexes)' AS status;

CREATE TABLE IF NOT EXISTS `marketing_campaigns` (
  `campaign_id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         varchar(120) NOT NULL,
  `description`  text DEFAULT NULL,
  `status`       enum('draft','active','paused','completed') NOT NULL DEFAULT 'draft',
  `start_date`   date DEFAULT NULL,
  `end_date`     date DEFAULT NULL,
  `priority`     int NOT NULL DEFAULT 0,
  `target_channel`  text DEFAULT NULL COMMENT 'JSON:["web","lobby","preshow","social","email","whatsapp","print"]',
  `target_audience` text DEFAULT NULL COMMENT 'JSON:{"genre","event_type","time_slots"}',
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`campaign_id`),
  KEY `idx_campaign_status_dates` (`status`,`start_date`,`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `marketing_ads` (
  `ad_id`        bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id`  bigint(20) UNSIGNED DEFAULT NULL,
  `title`        varchar(120) NOT NULL,
  `type`         enum('poster','banner','commercial','social','email_template','print_template') NOT NULL,
  `media_path`   varchar(255) NOT NULL,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  `assign_channel`  text DEFAULT NULL COMMENT 'JSON array of channels',
  `assign_location_ids` text DEFAULT NULL COMMENT 'JSON array of location/screen ids',
  `start_date`   date DEFAULT NULL,
  `end_date`     date DEFAULT NULL,
  `enabled`      tinyint(1) NOT NULL DEFAULT 1,
  `priority`     int NOT NULL DEFAULT 0,
  `slot_weight`  int NOT NULL DEFAULT 1,
  `impression_count` int NOT NULL DEFAULT 0,
  `click_count`  int NOT NULL DEFAULT 0,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ad_id`),
  KEY `idx_ad_enabled_dates` (`enabled`,`start_date`,`end_date`),
  KEY `idx_ad_campaign` (`campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `promo_codes` (
  `promo_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`         varchar(32) NOT NULL,
  `campaign_id`  bigint(20) UNSIGNED DEFAULT NULL,
  `type`         enum('discount_pct','discount_fixed','combo_deal','free_item','event_pass') NOT NULL,
  `value`        decimal(10,2) DEFAULT NULL,
  `combo_items`  text DEFAULT NULL COMMENT 'JSON for combo deals',
  `usage_limit`  int DEFAULT NULL,
  `usage_count`  int NOT NULL DEFAULT 0,
  `valid_from`   date DEFAULT NULL,
  `valid_until`  date DEFAULT NULL,
  `target_genre` varchar(50) DEFAULT NULL,
  `target_event_type` varchar(50) DEFAULT NULL,
  `active`       tinyint(1) NOT NULL DEFAULT 1,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`promo_id`),
  UNIQUE KEY `uq_promo_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `campaign_analytics` (
  `analytics_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id`        bigint(20) UNSIGNED NOT NULL,
  `channel`      varchar(32) NOT NULL,
  `date`         date NOT NULL,
  `impressions`  int NOT NULL DEFAULT 0,
  `clicks`       int NOT NULL DEFAULT 0,
  `conversions`  int NOT NULL DEFAULT 0,
  `reach_estimate` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`analytics_id`),
  UNIQUE KEY `uq_ad_channel_date` (`ad_id`,`channel`,`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
