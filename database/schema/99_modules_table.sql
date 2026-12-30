-- CINEHAUS — modules registry table (wave refactor_media_data_separation, Slice S7).
-- Backs the pluggable extension-module runtime toggle
-- (Management -> System -> Modul-Konfiguration). Deactivating a module flips
-- is_active only — database records of the module stay untouched.

CREATE TABLE IF NOT EXISTS `modules` (
  `module_key`   varchar(64)  NOT NULL,
  `display_name` varchar(120) NOT NULL,
  `description`  text         NULL,
  `is_active`    tinyint(1)   NOT NULL DEFAULT 1,
  `version`      varchar(20)  NOT NULL DEFAULT '1.0.0',
  `requires`     json         NULL,
  `installed_at` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`module_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
