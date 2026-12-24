-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 44: ARCHIVE SEED 07 – 275 TRANSACTIONS
-- Reservierung IDs 30000–30274 (275), linked to test users (501–505) and
-- screenings (100–114 -> running films 11–15). Payment + invoice rows follow.
-- State mix: 120 reserviert (pending) · 120 abgeholt (booked/completed) ·
--            35 storniert (of which 25 refunded -> Zahlung 'erstattet').
-- Idempotent: deterministic cleanup of own ID range before (re-)insert.
-- Import after 04 (screenings) and 05 (users).
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `cinodamenDB`;

-- 0) FK-safe cleanup of our own range (children first) ----------------------
DELETE FROM `Zahlung`         WHERE `ID_Reservierung` BETWEEN 30000 AND 30274;
DELETE FROM `Rechnung`        WHERE `ID_Reservierung` BETWEEN 30000 AND 30274;
DELETE FROM `Res_beinh_Platz` WHERE `ID_Reservierung` BETWEEN 30000 AND 30274;
DELETE FROM `Res_position`    WHERE `ID_Reservierung` BETWEEN 30000 AND 30274;
DELETE FROM `Reservierung`    WHERE `ID_Reservierung` BETWEEN 30000 AND 30274;

-- 1) 275 Reservierungen (procedurally generated, 0..274) -------------------
INSERT INTO `Reservierung`
 (`ID_Reservierung`,`ID_Auffuehrung`,`ID_Benutzer`,`Name`,`Mail`,`BuchungsNummer`,`Anzahl`,`Status`,`GesamtPreis`,`GeaendertAm`)
SELECT
  30000 + s.n,
  ELT(1 + MOD(s.n,15),100,101,102,103,104,105,106,107,108,109,110,111,112,113,114),
  ELT(1 + MOD(s.n,5),501,502,503,504,505),
  ELT(1 + MOD(s.n,5),'Peter Parkplatz','Sabine Service','Max Mitglied','Lisa Langzeit','Karl Kostenlos'),
  ELT(1 + MOD(s.n,5),'peter.parkplatz@cinehaus.local','sabine.service@cinehaus.local','max.mitglied@example.org','lisa.langzeit@example.org','karl.kostenlos@example.org'),
  CONCAT('B-2026-', LPAD(30000 + s.n, 5, '0')),
  1 + MOD(s.n,4),
  CASE WHEN s.n <  120 THEN 'reserviert'
       WHEN s.n <  240 THEN 'abgeholt'
       ELSE 'storniert' END,
  ROUND((1 + MOD(s.n,4)) * (9 + MOD(s.n,5)*0.5) + MOD(s.n,7)*1.5, 2),
  DATE_SUB(NOW(), INTERVAL MOD(s.n,364) DAY)
FROM (
  SELECT a.n + b.n*10 + c.n*100 AS n
  FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
  CROSS JOIN (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) b
  CROSS JOIN (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2) c
) s
WHERE s.n < 275;

-- 2) Zahlung rows: pending=ausstehend · booked=bestätigt ·
--    cancelled=failed/refunded (25 refunds) ----------------------------------
INSERT INTO `Zahlung`
 (`ID_Reservierung`,`Anbieter`,`Modus`,`TransaktionId`,`Betrag`,`Waehrung`,`Status`,`Grund`,`Zeit`)
SELECT
  r.`ID_Reservierung`,
  ELT(1 + MOD(r.`ID_Reservierung`,4),'paypal','stripe','kreditkarte','offline'),
  'simulation',
  CONCAT('SIM-ARCH-', r.`ID_Reservierung`),
  r.`GesamtPreis`, 'EUR',
  CASE WHEN r.`Status` = 'reserviert' THEN 'ausstehend'
       WHEN r.`Status` = 'abgeholt'  THEN 'bestätigt'
       WHEN r.`ID_Reservierung` <= 30264 THEN 'erstattet'
       ELSE 'fehlgeschlagen' END,
  CASE WHEN r.`Status` = 'storniert' AND r.`ID_Reservierung` <= 30264
       THEN 'Kund:innenwunsch – Storno mit Rückerstattung' ELSE NULL END,
  r.`GeaendertAm`
FROM `Reservierung` r
WHERE r.`ID_Reservierung` BETWEEN 30000 AND 30274;

-- 3) Rechnungen for the 120 completed bookings (30120–30239) ----------------
INSERT INTO `Rechnung`
 (`RechnungsNummer`,`ID_Reservierung`,`KundenNummer`,`Typ`,`BetragNetto`,`BetragUst`,`BetragBrutto`,`Datum`,`Status`)
SELECT
  CONCAT('RE-2026-', LPAD(r.`ID_Reservierung`,5,'0')),
  r.`ID_Reservierung`,
  b.`KundenNummer`,
  'rechnung',
  ROUND(r.`GesamtPreis` / 1.19, 2),
  ROUND(r.`GesamtPreis` - ROUND(r.`GesamtPreis` / 1.19, 2), 2),
  r.`GesamtPreis`,
  DATE(r.`GeaendertAm`),
  'bezahlt'
FROM `Reservierung` r
JOIN `Benutzer` b ON b.`ID_Benutzer` = r.`ID_Benutzer`
WHERE r.`ID_Reservierung` BETWEEN 30120 AND 30239;

-- 4) Verification -----------------------------------------------------------
SELECT
  (SELECT COUNT(*) FROM `Reservierung` WHERE `ID_Reservierung` BETWEEN 30000 AND 30274) AS reservierungen,
  (SELECT COUNT(*) FROM `Reservierung` WHERE `ID_Reservierung` BETWEEN 30000 AND 30274 AND `Status`='reserviert') AS pending_reserviert,
  (SELECT COUNT(*) FROM `Reservierung` WHERE `ID_Reservierung` BETWEEN 30000 AND 30274 AND `Status`='abgeholt')  AS completed_abgeholt,
  (SELECT COUNT(*) FROM `Reservierung` WHERE `ID_Reservierung` BETWEEN 30000 AND 30274 AND `Status`='storniert')  AS cancelled_storniert,
  (SELECT COUNT(*) FROM `Zahlung` WHERE `ID_Reservierung` BETWEEN 30000 AND 30274 AND `Status`='erstattet')       AS refunded,
  (SELECT COUNT(*) FROM `Zahlung` WHERE `ID_Reservierung` BETWEEN 30000 AND 30274)                                AS zahlungen,
  (SELECT COUNT(*) FROM `Rechnung` WHERE `ID_Reservierung` BETWEEN 30000 AND 30274)                               AS rechnungen;

SELECT '07_archive_seed_transactions OK' AS ergebnis;
