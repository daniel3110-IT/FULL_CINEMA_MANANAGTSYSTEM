-- ============================================================================
-- Rev. 120 (F-035) — Gastronomie Management Control Center schema extension
-- Module: restaurant (app/modules/restaurant/) — integrated sub-application.
--
-- Contents (all guarded / idempotent, safe to re-run):
--   * gastro_orders   – KDS-lite order queue (new -> preparing -> ready -> bumped/recalled)
--   * gastro_recipes  – recipe & portion costing lines per menu item (F-023)
--   * gastro_stock    – stock levels with low-stock / critical thresholds (F-018/F-013)
--   * ALTERs          – table_reservations.table_state (F-021), bar_preorders.pickup_code (F-020),
--                       menu_items.cost_price / margin_pct
--   * RBAC seeds      – gastro.manage (ops) + gastro.admin (master data / costing)
--
-- Root import only (the cinehaus_app DB user is DML-only):
--   quick-dev stack: docker exec -i cinemagsys-quick-db mariadb -uroot -p"$KINO_DB_ROOT_PASS" \
--                      cinemagsys < database/migrations/rev120_gastro_control.sql
--   full dev stack:  docker exec -i cinemagsys-db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" cinemagsys' \
--                      < database/migrations/rev120_gastro_control.sql
-- The same block is appended to the consolidated schema app/sql/cinehausdb.sql.
-- ============================================================================

USE `cinemagsys`;

CREATE TABLE IF NOT EXISTS `gastro_orders` (
  `order_id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `table_id`       bigint(20) UNSIGNED NULL DEFAULT NULL,
  `reservation_id` bigint(20) UNSIGNED NULL DEFAULT NULL,
  `order_type`     enum('dine_in','takeaway','seat_service') NOT NULL DEFAULT 'dine_in',
  `status`         enum('new','preparing','ready','bumped','recalled') NOT NULL DEFAULT 'new',
  `priority`       tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `items_json`     json NOT NULL,
  `total_netto`    decimal(8,2) NOT NULL DEFAULT 0.00,
  `created_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `bumped_at`      datetime NULL DEFAULT NULL,
  `created_by`     bigint(20) UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`order_id`),
  KEY `idx_gastro_orders_status` (`status`),
  KEY `idx_gastro_orders_table` (`table_id`),
  KEY `idx_gastro_orders_reservation` (`reservation_id`),
  KEY `idx_gastro_orders_created` (`created_at`),
  CONSTRAINT `fk_gastro_order_table` FOREIGN KEY (`table_id`)
    REFERENCES `dining_tables` (`dining_table_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gastro_order_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `table_reservations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gastro_recipes` (
  `recipe_id`       bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `menu_item_id`    bigint(20) UNSIGNED NOT NULL,
  `ingredient_name` varchar(120) NOT NULL,
  `quantity`        decimal(10,3) NOT NULL,
  `unit`            varchar(20) NOT NULL DEFAULT 'g',
  `cost_per_unit`   decimal(8,4) NOT NULL DEFAULT 0.0000,
  `portion_yield`   decimal(5,2) NOT NULL DEFAULT 1.00,
  PRIMARY KEY (`recipe_id`),
  KEY `idx_gastro_recipe_item` (`menu_item_id`),
  CONSTRAINT `fk_gastro_recipe_item` FOREIGN KEY (`menu_item_id`)
    REFERENCES `menu_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gastro_stock` (
  `stock_id`            bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ingredient_name`     varchar(120) NOT NULL,
  `current_qty`         decimal(10,3) NOT NULL DEFAULT 0.000,
  `unit`                varchar(20) NOT NULL DEFAULT 'g',
  `threshold_low`       decimal(10,3) NOT NULL DEFAULT 0.000,
  `threshold_critical`  decimal(10,3) NOT NULL DEFAULT 0.000,
  `last_restock_at`     datetime NULL DEFAULT NULL,
  `last_restock_qty`    decimal(10,3) NULL DEFAULT NULL,
  `updated_at`          datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`stock_id`),
  UNIQUE KEY `uq_gastro_stock_ingredient` (`ingredient_name`),
  KEY `idx_gastro_stock_threshold` (`threshold_low`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Guarded ALTERs (legacy databases; fresh installs already have the columns).
SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'menu_items' AND COLUMN_NAME = 'cost_price') = 0,
  'ALTER TABLE `menu_items` ADD COLUMN `cost_price` decimal(8,2) NULL DEFAULT NULL AFTER `price`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'menu_items' AND COLUMN_NAME = 'margin_pct') = 0,
  'ALTER TABLE `menu_items` ADD COLUMN `margin_pct` decimal(5,2) NULL DEFAULT NULL AFTER `cost_price`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'table_reservations' AND COLUMN_NAME = 'table_state') = 0,
  'ALTER TABLE `table_reservations` ADD COLUMN `table_state` enum(''free'',''reserved'',''occupied'',''billing'') NOT NULL DEFAULT ''free'' AFTER `status`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'bar_preorders' AND COLUMN_NAME = 'pickup_code') = 0,
  'ALTER TABLE `bar_preorders` ADD COLUMN `pickup_code` varchar(8) NULL DEFAULT NULL AFTER `status`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- RBAC permission seeds (idempotent): gastro.manage mirrors the
-- restaurant.manage role set (1, 4, 9, 11, 12, 16); gastro.admin is seeded to
-- the management/lead roles 1 + 4 (master data & costing).
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission`) VALUES
  (1,'gastro.manage'),(1,'gastro.admin'),
  (4,'gastro.manage'),(4,'gastro.admin'),
  (9,'gastro.manage'),(11,'gastro.manage'),(12,'gastro.manage'),(16,'gastro.manage');

SELECT 'rev120_gastro_control.sql OK' AS status;

