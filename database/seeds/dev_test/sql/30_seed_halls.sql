-- ===========================================================================
-- Dev/Test HALL + SEATS + SCREENINGS demo seeds (Rev. F069, two-mode-init Mode B)
-- ---------------------------------------------------------------------------
-- Dev/Test ONLY — NEVER import into production.
-- Moved here from app/sql/cinehausdb.sql (Rev. F069): the production clean
-- install has ZERO hardcoded halls. This bundle restores the Rev. 20 demo
-- dataset (9 colour halls, deterministic seat maps, demo screenings).
-- ID band: halls hall_id 1–9 (dev/test band only).
-- Idempotent: INSERT IGNORE / deterministic rebuild — re-running changes
-- nothing beyond the documented seat rebuild.
-- Prerequisite: app/sql/cinehausdb.sql imported (schema only, empty halls).
-- ===========================================================================

-- 9 demo halls (colour names, Rev. 20) incl. F-069 dynamic venue columns.
INSERT IGNORE INTO `halls`
  (`hall_id`, `name`, `code`, `type`, `venue_type`, `seating_mode`, `total_capacity`,
   `formats`, `capabilities`, `default_cleaning_buffer_minutes`, `status`, `sort_order`, `notes`)
VALUES
(1, 'Rot',     'hall-1-rot',     'gross',  'auditorium', 'assigned_seats',    80, '2D+3D',
 JSON_ARRAY('2D','3D'), 15, 'active', 10, 'Large auditorium (demo)'),
(2, 'Blau',    'hall-2-blau',    'gross',  'auditorium', 'assigned_seats',    80, '2D',
 JSON_ARRAY('2D'), 15, 'active', 20, 'Large auditorium (demo)'),
(3, 'Grün',    'hall-3-gruen',   'klein',  'auditorium', 'assigned_seats',    30, '2D',
 JSON_ARRAY('2D'), 15, 'active', 30, 'Small screening room (demo)'),
(4, 'Gelb',    'hall-4-gelb',    'klein',  'auditorium', 'assigned_seats',    30, '2D',
 JSON_ARRAY('2D'), 15, 'active', 40, 'Small screening room (demo)'),
(5, 'Orange',  'hall-5-orange',  'klein',  'auditorium', 'assigned_seats',    30, '2D',
 JSON_ARRAY('2D'), 15, 'active', 50, 'Small screening room (demo)'),
(6, 'Türkis',  'hall-6-tuerkis', 'klein',  'auditorium', 'assigned_seats',    30, '2D',
 JSON_ARRAY('2D'), 15, 'active', 60, 'Small screening room (demo)'),
(7, 'Violett', 'hall-7-violett', 'imax',   'auditorium', 'assigned_seats',    80, '2D+3D',
 JSON_ARRAY('2D','3D','IMAX'), 20, 'active', 70, 'IMAX premium auditorium (demo)'),
(8, 'Gold',    'hall-8-gold',    'lounge', 'lounge',     'general_admission', 25, '2D',
 JSON_ARRAY('2D','OV'), 10, 'active', 80, 'Luxury lounge events (demo)'),
(9, 'Platin',  'hall-9-platin',  'lounge', 'lounge',     'general_admission', 25, '2D',
 JSON_ARRAY('2D'), 10, 'active', 90, 'Premium VIP lounge (demo)');

-- Demo screenings (Rev. 1/8/21 seeds) — hall IDs 1–9 above.
INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`) VALUES
(1, '2017-04-18', '11:15:00', 1, 1),
(2, '2017-04-18', '11:15:00', 2, 6),
(3, '2017-04-18', '14:00:00', 1, 2),
(4, '2017-04-18', '23:00:00', 2, 4),
(5, '2017-04-18', '23:00:00', 1, 5);
UPDATE `screenings`
   SET `date` = DATE_ADD(CURDATE(), INTERVAL ((`screening_id` - 1) % 7) DAY)
 WHERE `date` = '2017-04-18';

INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
(6,  DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '18:30:00', 1, 7,  NULL),
(7,  DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '20:15:00', 2, 7,  NULL),
(8,  DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '16:45:00', 1, 7,  NULL),
(9,  DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '19:00:00', 2, 8,  NULL),
(10, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '21:30:00', 1, 8,  NULL),
(11, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '17:15:00', 3, 8,  NULL),
(12, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '11:00:00', 3, 9,  NULL),
(13, DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '15:30:00', 4, 9,  NULL),
(14, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '19:45:00', 3, 9,  NULL);

INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
(15, '2026-12-12', '19:00:00', 1, 10, 1),
(16, '2026-12-14', '20:00:00', 2, 10, 1),
(17, '2026-12-16', '18:00:00', 1, 10, 1);

INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
(18, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '10:30:00', 4, 9, 2),   -- Kinderkino
(19, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '10:30:00', 4, 9, 2),   -- Kinderkino
(20, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '14:00:00', 5, 2, 3),   -- Seniorenkino
(21, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '14:00:00', 5, 2, 3),   -- Seniorenkino
(22, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '18:00:00', 6, 4, 4),   -- Mittwochs-Überraschung
(23, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '18:00:00', 6, 5, 4),   -- Mittwochs-Überraschung
(24, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '22:00:00', 2, 8, 5);   -- Studenten & Azubis

INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
  (25, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '18:00:00', 3, 9,  7),   -- community screening (small hall)
  (26, '2026-12-17',                         '19:30:00', 7, 10, 8),   -- premiere event (IMAX, premiere night)
  (27, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  '20:00:00', 8, 10, 9);   -- lounge gala (Gold)

-- ---------------------------------------------------------------------------
-- Deterministic seat maps (Rev. 11/A3 demo rebuild) — demo hall IDs 1–9:
--   Large halls (1, 2, 7=IMAX): 8 rows × 10 seats = 80 (rows 1–3 standard,
--     4–6 comfort, 7–8 balcony; couple seats: 2× balcony row 8 + 2× comfort row 5)
--   Small halls (3–6): 5 rows × 6 seats = 30 (one couple seat: row 5 cols 3-4)
--   Lounge halls (8, 9): 5 rows × 5 seats = 25 — seat class 4 „Lounge“
-- ---------------------------------------------------------------------------
DELETE FROM `seats`;

-- Large halls (incl. IMAX hall 7): 8 × 10 = 80
INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id,
       CASE WHEN r.seat_row <= 3 THEN 1 WHEN r.seat_row <= 6 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 1 AS hall_id UNION ALL SELECT 2 UNION ALL SELECT 7) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
             UNION ALL SELECT 7 UNION ALL SELECT 8) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
             UNION ALL SELECT 9 UNION ALL SELECT 10) sp;

-- Small halls: 5 × 6 = 30
INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id,
       CASE WHEN r.seat_row <= 2 THEN 1 WHEN r.seat_row <= 4 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 3 AS hall_id UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5 UNION ALL SELECT 6) sp;

-- Luxury lounge halls: 5 × 5 = 25, seat class 4 („Lounge“, recliner)
INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id, 4, 'normal', NULL
FROM (SELECT 8 AS hall_id UNION ALL SELECT 9) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5) sp;

-- Couple seats large halls (A3): 2× balcony (back row 8) + 2× comfort (row 5)
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 1 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 8 AND `seat_column` IN (1,2);
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 2 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 8 AND `seat_column` IN (9,10);
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 3 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 5 AND `seat_column` IN (1,2);
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 4 WHERE `hall_id` IN (1,2,7) AND `seat_row` = 5 AND `seat_column` IN (9,10);

-- Couple seat small halls (A3): EXACTLY ONE per hall – last row, center
UPDATE `seats` SET `seat_type` = 'paar', `pair_group` = 1 WHERE `hall_id` IN (3,4,5,6) AND `seat_row` = 5 AND `seat_column` IN (3,4);
