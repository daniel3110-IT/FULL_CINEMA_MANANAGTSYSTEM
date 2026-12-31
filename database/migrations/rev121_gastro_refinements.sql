-- ============================================================================
-- Rev. 121 (F-036) — Gastronomie Management refinements (additive).
-- Module: restaurant (app/modules/restaurant/) — guarded ALTERs + indexes only,
-- no new tables. Safe to re-run (information_schema guards, idempotent).
--
-- Contents:
--   * table_reservations.split_count — split/merge bill preparation for the
--     POS :8099 handover (default 1 = single bill)
--   * IDX_gastro_orders_status_priority — KDS queue ordering performance
--   * IDX_table_res_slot_status — floor overview query performance
--
-- Root import only (the cinehaus_app DB user is DML-only):
--   quick-dev stack: docker exec -i cinemagsys-quick-db mariadb -uroot -p"$KINO_DB_ROOT_PASS" \
--                      cinemagsys < database/migrations/rev121_gastro_refinements.sql
--   Or paste into phpMyAdmin (:8082, profile tools) → SQL tab.
-- The same block is appended to the consolidated schema app/sql/cinehausdb.sql.
-- ============================================================================

USE `cinemagsys`;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'table_reservations' AND COLUMN_NAME = 'split_count') = 0,
  'ALTER TABLE `table_reservations` ADD COLUMN `split_count` tinyint(3) UNSIGNED NOT NULL DEFAULT 1 AFTER `table_state`',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'gastro_orders'
     AND INDEX_NAME = 'idx_gastro_orders_status_priority') = 0,
  'ALTER TABLE `gastro_orders` ADD INDEX `idx_gastro_orders_status_priority` (`status`, `priority`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'table_reservations'
     AND INDEX_NAME = 'idx_table_res_slot_status') = 0,
  'ALTER TABLE `table_reservations` ADD INDEX `idx_table_res_slot_status` (`slot_start`, `status`)',
  'SELECT 1'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SELECT 'rev121_gastro_refinements.sql OK' AS status;
