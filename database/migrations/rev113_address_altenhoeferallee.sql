-- ============================================================================
-- Rev. 113 (2026-12-29) — one-shot data migration: cinema address relocation
-- to Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).
--
-- Why needed: the configurations rows were seeded on the FIRST database init
-- (INSERT IGNORE never overwrites them, Docker initdb only runs on an empty
-- volume). Existing databases still hold the legacy values
-- ("Kinoweg 1" / "61194 Nidderau" + old standort text) — this script sets the
-- new values unconditionally by key_name (idempotent, safe to re-run).
--
-- Run (quick-dev stack, db container cinemagsys-quick-db):
--   docker exec -i cinemagsys-quick-db mariadb -uroot -p"$KINO_DB_ROOT_PASS" \
--     cinemagsys < database/migrations/rev113_address_altenhoeferallee.sql
-- Run (full dev stack, db container cinemagsys-db):
--   docker exec -i cinemagsys-db sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" cinemagsys' \
--     < database/migrations/rev113_address_altenhoeferallee.sql
-- Or paste into phpMyAdmin (:8082, profile tools) → SQL tab.
-- ============================================================================

USE `cinemagsys`;

UPDATE `configurations` SET `value` = 'Altenhöferallee'
 WHERE `key_name` = 'firma_strasse';
UPDATE `configurations` SET `value` = '60438 Frankfurt-Nord-West'
 WHERE `key_name` = 'firma_ort';
UPDATE `configurations`
   SET `value` = 'CINEHAUS Frankfurt – Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).'
 WHERE `key_name` = 'standort_info_text';

-- Very old databases may lack the rows entirely — add them (idempotent):
INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('firma_strasse', 'Altenhöferallee', 'Firmenstraße für Belege'),
  ('firma_ort', '60438 Frankfurt-Nord-West', 'Firmen PLZ/Ort für Belege'),
  ('standort_info_text', 'CINEHAUS Frankfurt – Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).', 'Standorthinweis für Footer + Belege');

-- Report the result of this run:
SELECT `key_name`, `value` FROM `configurations`
 WHERE `key_name` IN ('firma_strasse', 'firma_ort', 'standort_info_text');
