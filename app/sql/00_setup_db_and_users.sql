-- ---------------------------------------------------------------------------
-- CINEHAUS – SETUP 00: DATENBANK + DB-BENUTZER (vollständige Zuweisung)
--
-- Aufruf (als root – das Skript enthält CREATE USER/GRANT):
--   sudo mariadb -u root < app/sql/00_setup_db_und_benutzer.sql
--
-- WICHTIG – Passwort ZUERST setzen (Zeile 12 unten):
--   @db_pass muss dem Wert KINO_DB_PASS aus deiner lokalen .env entsprechen
--   (die .env steht in .gitignore – ECHTE Secrets gehören dorthin, NIEMALS
--   in diese committete Datei; der Platzhalter bleibt im Git!).
--
-- Bequem OHNE Datei zu ändern und OHNE ". ./.env" (holt den Wert direkt
-- aus der .env und leitet ihn pipewise an mariadb):
--   sed "s/BITTE_AENDERN/$(grep '^KINO_DB_PASS=' .env | cut -d= -f2-)/" \
--     app/sql/00_setup_db_und_benutzer.sql | sudo mariadb -u root
--
-- Was dieses Skript macht:
--   1) Datenbank `cinodamenDB` anlegen (falls nicht vorhanden, utf8mb4)
--   2) Benutzer 'cinehaus_app'@'localhost' UND 'cinehaus_app'@'127.0.0.1'
--      anlegen (beide Host-Varianten, damit .env mit KINO_DB_HOST=127.0.0.1
--      bzw. localhost zuverlässig funktioniert)
--   3) Passwort beider Konten auf @db_pass angleichen (ALTER USER – auch
--      wenn der Benutzer schon mit einem anderen Passwort existierte)
--   4) VOLLE Rechte auf `cinodamenDB`.* für beide Benutzer (Kundenauftrag:
--      "vollständig zugewiesen" – lokal üblich; produktiv greift das
--      DML-only-Grant aus GUIDE Abschnitt 2)
--   5) FLUSH PRIVILEGES + Verifikation
--
-- Danach: cinehausdb.sql (Schema + statische Daten), dann
--   01_seed_konten.sql (alle Konten) und 02_seed_bulk.sql (Bulk-Daten).
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;

-- ============================ HIER PASSWORT EINTRAGEN =======================
SET @db_user = 'cinehaus_app';
SET @db_pass = 'BITTE_AENDERN';   -- << Wert aus .env (KINO_DB_PASS) eintragen
-- =============================================================================

-- 1) Datenbank -------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `cinodamenDB`
  DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2)+3) Benutzer anlegen und Passwort angleichen (prepared statements, damit
--       der Wert aus @db_pass kommt – CREATE USER/ALTER USER akzeptieren
--       keine direkte Variable)
SET @s = CONCAT('CREATE USER IF NOT EXISTS ''', @db_user, '''@''localhost'' IDENTIFIED BY ''', @db_pass, '''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = CONCAT('CREATE USER IF NOT EXISTS ''', @db_user, '''@''127.0.0.1'' IDENTIFIED BY ''', @db_pass, '''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = CONCAT('ALTER USER ''', @db_user, '''@''localhost'' IDENTIFIED BY ''', @db_pass, '''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = CONCAT('ALTER USER ''', @db_user, '''@''127.0.0.1'' IDENTIFIED BY ''', @db_pass, '''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 4) Vollständige Rechte auf die CINEHAUS-Datenbank (beide Host-Varianten)
GRANT ALL PRIVILEGES ON `cinodamenDB`.* TO 'cinehaus_app'@'localhost';
GRANT ALL PRIVILEGES ON `cinodamenDB`.* TO 'cinehaus_app'@'127.0.0.1';

-- 5) Aktivieren + Verifikation
FLUSH PRIVILEGES;

SELECT User, Host FROM mysql.user WHERE User = @db_user ORDER BY Host;

SELECT '00_setup OK – Benutzer cinehaus_app hat volle Rechte auf cinodamenDB' AS ergebnis;