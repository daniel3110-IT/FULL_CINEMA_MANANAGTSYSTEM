-- ---------------------------------------------------------------------------
-- CINEHAUS – SEED 01: ALLE TEST-KONTEN (statischer SQL-Weg, ohne PHP-CLI)
--
-- Erzeugt von: app/tools/generate_sql_seeds.py (argon2id-Hashes,
-- identisch zu den PHP-Defaults; von password_verify() kompatibel).
-- IDEMPOTENT: eigene ID-Bereiche (110–199) werden zuerst geleert.
-- Das bestehende Admin-Konto admin@cinehaus.local (z. B. ID 1) wird NICHT
-- gelöscht, sondern auf den Demo-Stand gebracht (Passwort Admin#2026!,
-- role mgmt, is_active) – der Login mit den dokumentierten Zugangsdaten
-- funktioniert danach.
--
-- Import:  sudo mariadb -u root < database/seeds/dev_test/sql/01_seed_accounts.sql
-- (zuvor: 00_setup_db_and_users.sql + cinehausdb.sql)
-- Logindaten: test_credentials.md (Abschnitt 1)
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `cinemagsys`
  DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;
USE `cinemagsys`;

-- 0) Cleanup der EIGENEN id-Bereiche (FK-sichere Reihenfolge) -----------
DELETE FROM login_attempts WHERE email IN ('test1@example.org', 'test2@example.org', 'test3@example.org', 'test4@example.org', 'test5@example.org', 'test6@example.org', 'test7@example.org', 'test8@example.org', 'kasse@cinehaus.local', 'service@cinehaus.local', 'admin@cinehaus.local', 'admin.haupt@cinehaus.local', 'lbergmann@cinehaus.local', 'trauber@cinehaus.local', 'mschulz@cinehaus.local', 'rkuhn@cinehaus.local', 'esommer@cinehaus.local', 'dkrause@cinehaus.local', 'mitglied01@example.org', 'mitglied02@example.org', 'mitglied03@example.org', 'mitglied04@example.org', 'mitglied05@example.org', 'mitglied06@example.org', 'mitglied07@example.org', 'mitglied08@example.org', 'mitglied09@example.org', 'mitglied10@example.org', 'mitglied11@example.org', 'mitglied12@example.org', 'mitglied13@example.org', 'mitglied14@example.org', 'mitglied15@example.org', 'mitglied16@example.org', 'mitglied17@example.org', 'mitglied18@example.org', 'mitglied19@example.org', 'mitglied20@example.org', 'mitglied@example.org', 'mitglied.monat@example.org');
DELETE FROM audit_log WHERE member_id BETWEEN 110 AND 199;
DELETE FROM subscriptions  WHERE member_id BETWEEN 110 AND 199;
DELETE FROM employees  WHERE member_id BETWEEN 110 AND 199;
DELETE FROM members     WHERE member_id BETWEEN 110 AND 199;

-- 1) 8 Testkunden (IDs 110–117, Passwort Kunde#2026x) ---------------------
-- Rev. 94: name = Benutzername (test1 … test8) — username OR email login.
INSERT INTO `members` (`member_id`, `email`, `name`, `password_hash`, `role`, `is_active`) VALUES
  (110, 'test1@example.org', 'test1', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (111, 'test2@example.org', 'test2', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (112, 'test3@example.org', 'test3', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (113, 'test4@example.org', 'test4', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (114, 'test5@example.org', 'test5', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (115, 'test6@example.org', 'test6', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (116, 'test7@example.org', 'test7', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (117, 'test8@example.org', 'test8', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1);

-- 2) 4 employees-Konten (IDs 120–123, gemeinsames Passwort Personal#26)
--    zwei ohne E-mail → Demo des Username-Only-Logins für Personal
INSERT INTO `members` (`member_id`, `email`, `name`, `password_hash`, `role`, `is_active`) VALUES
  (120, 'kasse@cinehaus.local', 'kasse', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1),
  (121, NULL, 'einlass', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1),
  (122, 'service@cinehaus.local', 'service', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1),
  (123, NULL, 'buchhaltung', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1);
INSERT IGNORE INTO `employees` (`member_id`, `employee_number`, `role`, `department`, `created_by_member_id`) VALUES
  (120, 'P-000101', 'mitarbeiter', 'Kasse', (SELECT `member_id` FROM `members` WHERE `email` = 'admin@cinehaus.local')),
  (121, 'P-000102', 'mitarbeiter', 'Einlass', (SELECT `member_id` FROM `members` WHERE `email` = 'admin@cinehaus.local')),
  (122, 'P-000103', 'mitarbeiter', 'Service', (SELECT `member_id` FROM `members` WHERE `email` = 'admin@cinehaus.local')),
  (123, 'P-000104', 'mitarbeiter', 'Buchhaltung', (SELECT `member_id` FROM `members` WHERE `email` = 'admin@cinehaus.local'));

-- 3) Admin-Demo-Konto admin@cinehaus.local (Passwort Admin#2026!) ----------
--    Existiert das Konto schon (z. B. ID 1), überspringt INSERT IGNORE die
--    Zeile (UNIQUE auf email) und das BESTEHENDE Konto wird auf den Demo-
--    Stand gebracht → Login mit dokumentierten Zugangsdaten funktioniert.
INSERT IGNORE INTO `members` (`member_id`, `email`, `name`, `password_hash`, `role`, `is_active`) VALUES
  (130, 'admin@cinehaus.local', 'Admin', '$argon2id$v=19$m=65536,t=4,p=1$TB0FZ2ZyQhBKaVn4EEvOLA$yhEorQ8lnybVH2/2PI7+vFmmlqQxY8FY7A2hbn1/0f4', 'mgmt', 1);
UPDATE `members` SET `password_hash` = '$argon2id$v=19$m=65536,t=4,p=1$TB0FZ2ZyQhBKaVn4EEvOLA$yhEorQ8lnybVH2/2PI7+vFmmlqQxY8FY7A2hbn1/0f4', `role` = 'mgmt', `is_active` = 1
 WHERE `email` = 'admin@cinehaus.local';
INSERT IGNORE INTO `employees` (`member_id`, `employee_number`, `role`, `created_by_member_id`)
 SELECT `member_id`, 'P-000001', 'admin', NULL FROM `members`
 WHERE `email` = 'admin@cinehaus.local';

-- 4) 2 Mitglieder-Konten (IDs 140–141, Passwort Kunde#2026x) ---------------
-- Rev. 94: name = Benutzername (mitglied · mitglied.monat) — username OR email login.
INSERT INTO `members` (`member_id`, `email`, `name`, `password_hash`, `role`, `is_active`) VALUES
  (140, 'mitglied@example.org', 'mitglied', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (141, 'mitglied.monat@example.org', 'mitglied.monat', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1);
UPDATE `members` SET `membership_type` = 'jahr',
  `member_since` = DATE_SUB(CURDATE(), INTERVAL 365 DAY),
  `member_until`  = DATE_ADD(CURDATE(), INTERVAL 365 DAY) WHERE `member_id` = 140;
UPDATE `members` SET `membership_type` = 'monat',
  `member_since` = DATE_SUB(CURDATE(), INTERVAL 15 DAY),
  `member_until`  = DATE_ADD(CURDATE(), INTERVAL 15 DAY)  WHERE `member_id` = 141;
INSERT INTO `subscriptions` (`member_id`, `type`, `status`, `start_date`, `valid_until`, `price`, `transaction_id`) VALUES
  (140, 'jahr', 'aktiv', DATE_SUB(CURDATE(), INTERVAL 365 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY), 49.00, 'SEED-PERSONAL-140'),
  (141, 'monat', 'aktiv', DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 4.90, 'SEED-PERSONAL-141');

-- 5) Admin Haupt (ID 160, zweiter mgmt-Account, Passwort AdminHaupt#2026!) -------
INSERT INTO `members` (`member_id`, `email`, `name`, `password_hash`, `role`, `is_active`) VALUES
  (160, 'admin.haupt@cinehaus.local', 'Admin Haupt', '$argon2id$v=19$m=65536,t=4,p=1$DczfOe/wvwQaOBm7AydAWg$eNVepDJ/wLx8DhAflv7zAaG6vommKoad9I2GBPYBUEA', 'mgmt', 1);
INSERT IGNORE INTO `employees` (`member_id`, `employee_number`, `role`, `created_by_member_id`)
 VALUES (160, 'P-000002', 'admin', (SELECT `member_id` FROM (SELECT `member_id` FROM `members` WHERE `email` = 'admin@cinehaus.local') t));

-- 6) 6 employees mit Namen (IDs 170–175, gemeinsames Passwort Personal#26)
--    members.name = Website-Login (flastname); E-mail = flastname@cinehaus.local.
INSERT INTO `members` (`member_id`, `email`, `name`, `password_hash`, `role`, `is_active`) VALUES
  (170, 'lbergmann@cinehaus.local', 'lbergmann', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1),
  (171, 'trauber@cinehaus.local', 'trauber', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1),
  (172, 'mschulz@cinehaus.local', 'mschulz', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1),
  (173, 'rkuhn@cinehaus.local', 'rkuhn', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1),
  (174, 'esommer@cinehaus.local', 'esommer', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1),
  (175, 'dkrause@cinehaus.local', 'dkrause', '$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A', 'mitarbeiter', 1);
INSERT IGNORE INTO `employees` (`member_id`, `employee_number`, `role`, `department`, `created_by_member_id`) VALUES
  (170, 'P-000301', 'mitarbeiter', 'Kasse', 160),
  (171, 'P-000302', 'mitarbeiter', 'Einlass', 160),
  (172, 'P-000303', 'mitarbeiter', 'Service', 160),
  (173, 'P-000304', 'mitarbeiter', 'Buchhaltung', 160),
  (174, 'P-000305', 'mitarbeiter', 'Einlass', 160),
  (175, 'P-000306', 'mitarbeiter', 'Betrieb', 160);

-- 7) 20 Mitglieder (IDs 180–199, Passwort Kunde#2026x) ----------------------
--    gültig ab dem nächsten Montag bis 31.12.2050 (Kundenauftrag)
-- Rev. 94: name = Benutzername (mitglied01 … mitglied20) — login accepts the
-- username OR the email address (controllers/login.php: WHERE email = ? OR name = ?).
INSERT INTO `members` (`member_id`, `email`, `name`, `password_hash`, `role`, `is_active`) VALUES
  (180, 'mitglied01@example.org', 'mitglied01', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (181, 'mitglied02@example.org', 'mitglied02', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (182, 'mitglied03@example.org', 'mitglied03', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (183, 'mitglied04@example.org', 'mitglied04', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (184, 'mitglied05@example.org', 'mitglied05', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (185, 'mitglied06@example.org', 'mitglied06', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (186, 'mitglied07@example.org', 'mitglied07', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (187, 'mitglied08@example.org', 'mitglied08', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (188, 'mitglied09@example.org', 'mitglied09', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (189, 'mitglied10@example.org', 'mitglied10', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (190, 'mitglied11@example.org', 'mitglied11', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (191, 'mitglied12@example.org', 'mitglied12', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (192, 'mitglied13@example.org', 'mitglied13', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (193, 'mitglied14@example.org', 'mitglied14', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (194, 'mitglied15@example.org', 'mitglied15', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (195, 'mitglied16@example.org', 'mitglied16', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (196, 'mitglied17@example.org', 'mitglied17', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (197, 'mitglied18@example.org', 'mitglied18', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (198, 'mitglied19@example.org', 'mitglied19', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1),
  (199, 'mitglied20@example.org', 'mitglied20', '$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs', 'kunde', 1);
-- membership_type: nächster Montag (0 Tage wenn heute Montag) bis 2050-12-31
UPDATE `members` SET
  `membership_type` = IF(MOD(`member_id`, 2) = 0, 'monat', 'jahr'),
  `member_since` = DATE_ADD(CURDATE(), INTERVAL MOD(9 - DAYOFWEEK(CURDATE()), 7) DAY),
  `member_until`  = '2050-12-31'
 WHERE `member_id` BETWEEN 180 AND 199;
INSERT INTO `subscriptions` (`member_id`, `type`, `status`, `start_date`, `valid_until`, `price`, `transaction_id`)
 SELECT `member_id`, IF(MOD(`member_id`, 2) = 0, 'monat', 'jahr'), 'aktiv',
        DATE_ADD(CURDATE(), INTERVAL MOD(9 - DAYOFWEEK(CURDATE()), 7) DAY),
        '2050-12-31', IF(MOD(`member_id`, 2) = 0, 4.90, 49.00),
        CONCAT('SEED-BULK-', `member_id`)
 FROM `members` WHERE `member_id` BETWEEN 180 AND 199;

-- 8) Verifikation -----------------------------------------------------------
SELECT
  (SELECT COUNT(*) FROM `members` WHERE `member_id` BETWEEN 110 AND 199) AS konten_110_199,
  (SELECT COUNT(*) FROM `employees`) AS mitarbeiter_verzeichnis,
  (SELECT COUNT(*) FROM `subscriptions` WHERE `valid_until` = '2050-12-31') AS mitglieder_bis_2050;

SELECT '01_seed_accounts OK' AS ergebnis;
