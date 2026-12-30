-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

CREATE TABLE IF NOT EXISTS `social_posts` (
  `post_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id`  bigint(20) UNSIGNED DEFAULT NULL,
  `platform`     enum('instagram_feed','instagram_story','instagram_reels','facebook_post','facebook_event','tiktok','youtube_shorts') NOT NULL,
  `caption`      text DEFAULT NULL,
  `hashtags`     varchar(500) DEFAULT NULL,
  `media_path`   varchar(255) DEFAULT NULL,
  `aspect_ratio` varchar(10) DEFAULT NULL COMMENT '9:16,1:1,4:5,16:9',
  `scheduled_at` datetime DEFAULT NULL,
  `status`       enum('draft','scheduled','published','failed') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`post_id`),
  KEY `idx_social_platform_status` (`platform`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_campaigns` (
  `email_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          varchar(120) NOT NULL,
  `subject_line`  varchar(200) DEFAULT NULL,
  `body_template` text DEFAULT NULL COMMENT 'HTML with {{placeholders}}',
  `recipient_filter` text DEFAULT NULL COMMENT 'JSON',
  `scheduled_at`  datetime DEFAULT NULL,
  `status`        enum('draft','scheduled','sent','failed') NOT NULL DEFAULT 'draft',
  `sent_count`    int NOT NULL DEFAULT 0,
  `open_count`    int NOT NULL DEFAULT 0,
  `click_count`   int NOT NULL DEFAULT 0,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`email_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messenger_broadcasts` (
  `broadcast_id`  bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_text`  varchar(1000) NOT NULL,
  `media_path`    varchar(255) DEFAULT NULL,
  `deep_link`     varchar(255) DEFAULT NULL,
  `target_audience` text DEFAULT NULL COMMENT 'JSON',
  `scheduled_at`  datetime DEFAULT NULL,
  `status`        enum('draft','scheduled','sent','failed') NOT NULL DEFAULT 'draft',
  `sent_count`    int NOT NULL DEFAULT 0,
  `opt_in_required` tinyint(1) NOT NULL DEFAULT 1,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`broadcast_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `text_overlays` (
  `overlay_id`    bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `base_template_path` varchar(255) NOT NULL,
  `label`         varchar(80) NOT NULL,
  `text_fields`   text NOT NULL COMMENT 'JSON:[{id,x,y,width,font_family,font_size,color,align,text}]',
  `output_format` enum('svg','png','jpg','pdf') NOT NULL DEFAULT 'png',
  `last_rendered_at` datetime DEFAULT NULL,
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`overlay_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_marketing_links` (
  `link_id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_name`    varchar(120) NOT NULL,
  `event_type`    enum('horror_night','halloween','classic','sneak_preview','cult_marathon','kids_matinee','premiere','special') NOT NULL,
  `film_id`       bigint(20) UNSIGNED DEFAULT NULL,
  `screening_date` date DEFAULT NULL,
  `campaign_id`   bigint(20) UNSIGNED DEFAULT NULL,
  `nextcloud_event_data` text DEFAULT NULL COMMENT 'JSON',
  `nextcloud_folder_path` varchar(255) DEFAULT NULL,
  `poster_path`   varchar(255) DEFAULT NULL,
  `social_posts_json` text DEFAULT NULL COMMENT 'JSON array of post ids',
  `email_sent`    tinyint(1) NOT NULL DEFAULT 0,
  `whatsapp_sent` tinyint(1) NOT NULL DEFAULT 0,
  `print_materials_json` text DEFAULT NULL COMMENT 'JSON',
  `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`link_id`),
  KEY `idx_event_type_date` (`event_type`,`screening_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `facility_rooms` (
  `room_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_number`  varchar(20) NOT NULL,
  `name`         varchar(120) NOT NULL,
  `name_en`      varchar(120) DEFAULT NULL,
  `room_type`    enum('auditorium','lobby','concession','restroom_male','restroom_female','restroom_accessible','projection','server_room','storage','office_mgmt','office_admin','staff_break','meeting','electrical','hvac','janitor','emergency_exit','corridor','entrance','ticket_counter','bar','restaurant','vip_lounge','arcade','merchandise','parking_indoor','parking_outdoor','landscape','drop_off') NOT NULL,
  `floor_level`  int NOT NULL DEFAULT 0 COMMENT '0=ground,-1=basement,1+=upper',
  `building_section` varchar(30) DEFAULT NULL COMMENT 'north|south|east|west|central|parking|garden',
  `area_sqm`     decimal(8,2) DEFAULT NULL,
  `capacity`     int NOT NULL DEFAULT 0,
  `has_hall`     tinyint(1) NOT NULL DEFAULT 0,
  `hall_id`      int DEFAULT NULL,
  `coordinates_json` text DEFAULT NULL COMMENT 'JSON:{"x","y","width","height"}',
  `equipment_notes` text DEFAULT NULL,
  `access_level` enum('public','staff','mgmt','technical') NOT NULL DEFAULT 'public',
  `is_active`    tinyint(1) NOT NULL DEFAULT 1,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `uq_room_number` (`room_number`),
  KEY `idx_room_type_floor` (`room_type`,`floor_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `maintenance_tasks` (
  `task_id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id`      bigint(20) UNSIGNED DEFAULT NULL,
  `category`     enum('cleaning','hvac','electrical','plumbing','projector','it_network','fire_safety','elevator','escalator','parking_equipment','landscape','general') NOT NULL,
  `title`        varchar(120) NOT NULL,
  `description`  text DEFAULT NULL,
  `priority`     enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `frequency`    enum('once','daily','weekly','monthly','quarterly','yearly','on_demand') NOT NULL DEFAULT 'on_demand',
  `assigned_to`  bigint(20) UNSIGNED DEFAULT NULL,
  `status`       enum('open','in_progress','completed','cancelled','overdue') NOT NULL DEFAULT 'open',
  `scheduled_date` date DEFAULT NULL,
  `completed_date` datetime DEFAULT NULL,
  `notes`        text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`task_id`),
  KEY `idx_mtask_status_priority` (`status`,`priority`),
  KEY `idx_mtask_room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `facility_equipment` (
  `equip_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id`      bigint(20) UNSIGNED DEFAULT NULL,
  `name`         varchar(120) NOT NULL,
  `category`     enum('projector','sound_system','seating','hvac_unit','electrical_panel','fire_extinguisher','cctv_camera','elevator','escalator','vending_machine','pos_terminal','ticket_printer','network_switch','server','backup_generator') NOT NULL,
  `manufacturer` varchar(80) DEFAULT NULL,
  `model`        varchar(80) DEFAULT NULL,
  `serial_number` varchar(60) DEFAULT NULL,
  `install_date` date DEFAULT NULL,
  `warranty_until` date DEFAULT NULL,
  `last_inspection` date DEFAULT NULL,
  `next_inspection` date DEFAULT NULL,
  `status`       enum('operational','maintenance_needed','out_of_order','decommissioned') NOT NULL DEFAULT 'operational',
  `notes`        text DEFAULT NULL,
  PRIMARY KEY (`equip_id`),
  KEY `idx_equip_status_category` (`status`,`category`),
  KEY `idx_equip_room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `parking_spaces` (
  `space_id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `zone`         varchar(20) NOT NULL,
  `space_number` varchar(10) NOT NULL,
  `level`        int NOT NULL DEFAULT 0 COMMENT '0=outdoor,1+=indoor',
  `space_type`   enum('standard','disabled','ev_charging','vip','motorcycle','compact') NOT NULL DEFAULT 'standard',
  `is_occupied`  tinyint(1) NOT NULL DEFAULT 0,
  `reservation_member_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reserved_until` datetime DEFAULT NULL,
  `hourly_rate`  decimal(6,2) NOT NULL DEFAULT 0,
  `is_active`    tinyint(1) NOT NULL DEFAULT 1,
  `map_coordinates_json` text DEFAULT NULL COMMENT 'JSON:{"x","y"}',
  PRIMARY KEY (`space_id`),
  UNIQUE KEY `uq_parking_zone_number` (`zone`,`space_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`,`value`,`description`) VALUES
  ('marketing_default_cinema_name','CINEHAUS','Rev. 108: default cinema name for marketing materials'),
  ('marketing_brand_gradient_start','#ff2a5f','Rev. 108: brand gradient start color'),
  ('marketing_brand_gradient_end','#ff8c00','Rev. 108: brand gradient end color'),
  ('marketing_brand_gold','#d4af37','Rev. 108: brand gold/champagne accent color'),
  ('marketing_mascot_style','owl_director','Rev. 108: active mascot concept (CineOwl Professor Reel)'),
  ('marketing_nextcloud_auto_sync','0','Rev. 108: auto-sync templates to Nextcloud on generation');

INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
  (5,'marketing.manage'),(5,'events.market'),(5,'maps.view'),
  (6,'marketing.manage'),(6,'events.market'),
  (15,'facility.manage'),(15,'maintenance.manage'),(15,'equipment.manage'),
  (15,'parking.manage'),(15,'maps.view'),
  (16,'facility.manage'),(16,'maintenance.manage'),
  (1,'marketing.manage'),(1,'facility.manage'),(1,'maintenance.manage'),
  (1,'equipment.manage'),(1,'parking.manage'),(1,'maps.view'),(1,'events.market');

SELECT 'cinehausdb.sql Rev. 108 marketing + facility schema OK' AS status;
