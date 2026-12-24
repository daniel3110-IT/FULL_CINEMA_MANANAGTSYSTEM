-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 44: ARCHIVE SEED 05 – 6 NEW TEST USERS (IDs 501–506)
-- 1 Admin · 2 Staff · 2 Members (2025-12-31 -> expired) · 1 without membership
--   501 Peter Parkplatz  (mitarbeiter)  · 502 Sabine Service (mitarbeiter)
--   503 Max Mitglied     (kunde, jahr, 2025-12-31 -> EXPIRED)
--   504 Lisa Langzeit    (kunde, jahr, 2025-12-31 -> EXPIRED)
--   505 Karl Kostenlos   (kunde, keine Mitgliedschaft)
--   506 Archive Admin    (mgmt – new admin account)
-- Idempotent: UPSERT on Benutzer (PK), membership/employee rows replaced.
-- Passwords: Personal#26 / Kunde#2026x / Admin#2026! (argon2id, verify ok).
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `cinodamenDB`;

-- 1) Benutzer (UPSERT: update on re-run, never duplicate) --------------------
INSERT INTO `Benutzer`
 (`ID_Benutzer`,`Email`,`Name`,`PassHash`,`Rolle`,`Aktiv`,`KundenNummer`,`Mitgliedschaft`,`MitgliedSeit`,`MitgliedBis`,`AuthQuelle`) VALUES
 (501,'peter.parkplatz@cinehaus.local','Peter Parkplatz','$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A','mitarbeiter',1,'K-000501','keine',NULL,NULL,'lokal'),
 (502,'sabine.service@cinehaus.local','Sabine Service','$argon2id$v=19$m=65536,t=4,p=1$Kk5eFj+z7GQYHh7pJ0uCNw$Jythmuf7mPYmp+4OLCVuhjS/VLRVIRu6wC/eIS5pL1A','mitarbeiter',1,'K-000502','keine',NULL,NULL,'lokal'),
 (503,'max.mitglied@example.org','Max Mitglied','$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs','kunde',1,'K-000503','jahr','2025-01-01','2025-12-31','lokal'),
 (504,'lisa.langzeit@example.org','Lisa Langzeit','$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs','kunde',1,'K-000504','jahr','2025-01-01','2025-12-31','lokal'),
 (505,'karl.kostenlos@example.org','Karl Kostenlos','$argon2id$v=19$m=65536,t=4,p=1$FyPEDA9kcsZgIl1o/ElsQg$r69735rCeIwkgK9skM8/wxPu9BaTa5o0eIqdu1pfLQs','kunde',1,'K-000505','keine',NULL,NULL,'lokal'),
 (506,'admin.archive@cinehaus.local','Archive Admin','$argon2id$v=19$m=65536,t=4,p=1$TB0FZ2ZyQhBKaVn4EEvOLA$yhEorQ8lnybVH2/2PI7+vFmmlqQxY8FY7A2hbn1/0f4','mgmt',1,'K-000506','keine',NULL,NULL,'lokal')
ON DUPLICATE KEY UPDATE
 `Email`=VALUES(`Email`), `Name`=VALUES(`Name`), `PassHash`=VALUES(`PassHash`),
 `Rolle`=VALUES(`Rolle`), `Aktiv`=VALUES(`Aktiv`), `KundenNummer`=VALUES(`KundenNummer`),
 `Mitgliedschaft`=VALUES(`Mitgliedschaft`), `MitgliedSeit`=VALUES(`MitgliedSeit`),
 `MitgliedBis`=VALUES(`MitgliedBis`), `AuthQuelle`=VALUES(`AuthQuelle`);

-- 2) Employee directory entries (2 staff + the new admin – admins are employees)
DELETE FROM `Mitarbeiter` WHERE `ID_Benutzer` BETWEEN 501 AND 506;
INSERT IGNORE INTO `Mitarbeiter`
 (`ID_Benutzer`,`PersonalNummer`,`Rolle`,`Abteilung`,`ID_ErstelltVon`) VALUES
 (501,'P-000501','mitarbeiter','Kinobetrieb',   (SELECT `ID_Benutzer` FROM (SELECT `ID_Benutzer` FROM `Benutzer` WHERE `ID_Benutzer`=506) t)),
 (502,'P-000502','mitarbeiter','Kundenservice',  (SELECT `ID_Benutzer` FROM (SELECT `ID_Benutzer` FROM `Benutzer` WHERE `ID_Benutzer`=506) t)),
 (506,'P-000506','admin','Management', NULL);

-- 3) Membership history: 503/504 EXPIRED (2025-12-31), 505 none -------------
DELETE FROM `MitgliedAbo` WHERE `ID_Benutzer` BETWEEN 501 AND 506;
INSERT INTO `MitgliedAbo`
 (`ID_Benutzer`,`Typ`,`Status`,`StartDatum`,`GueltigBis`,`Preis`,`TransaktionId`) VALUES
 (503,'jahr','abgelaufen','2025-01-01','2025-12-31',49.00,'SEED-ARCHIVE-503'),
 (504,'jahr','abgelaufen','2025-01-01','2025-12-31',49.00,'SEED-ARCHIVE-504');

-- 4) Verification -----------------------------------------------------------
SELECT
  (SELECT COUNT(*) FROM `Benutzer` WHERE `ID_Benutzer` BETWEEN 501 AND 506)            AS test_user,
  (SELECT COUNT(*) FROM `MitgliedAbo` WHERE `Status`='abgelaufen' AND `ID_Benutzer` IN (503,504)) AS abgelaufen,
  (SELECT COUNT(*) FROM `Benutzer` WHERE `ID_Benutzer`=505 AND `Mitgliedschaft`='keine') AS ohne_mitgliedschaft,
  (SELECT COUNT(*) FROM `Benutzer` WHERE `ID_Benutzer`=506 AND `Rolle`='mgmt')           AS admin_konto;

SELECT '05_archive_seed_users OK' AS ergebnis;
