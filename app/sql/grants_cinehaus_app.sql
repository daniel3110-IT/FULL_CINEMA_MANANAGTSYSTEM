-- ---------------------------------------------------------------------------
-- CINEHAUS – App-Rechte für den neuen DB-Namen `cinemagsys` (Rev. 8)
--
-- Einführen NACH cinehausdb.sql, als root (enthält GRANT/REVOKE = DDL-artig):
--   sudo mariadb -u root < app/sql/grants_cinehaus_app.sql
--
-- Hintergrund: Die alten Rechte von `cinehaus_app` pointeden auf die
-- inzwischen gelöschte Datenbank `kino` – sie werden hier auf `cinemagsys`
-- umgehängt und aufgeräumt. Nur DML (kein DDL) – bewusstes Sicherheits-
-- design siehe GUIDE_Test_Environment.md Abschnitt 2.
-- ---------------------------------------------------------------------------

GRANT SELECT, INSERT, UPDATE, DELETE ON `cinemagsys`.* TO 'cinehaus_app'@'localhost';

-- Altlasten aufräumen (Rechte auf die gelöschte DB `kino`):
REVOKE SELECT, INSERT, UPDATE, DELETE ON `kino`.* FROM 'cinehaus_app'@'localhost';

FLUSH PRIVILEGES;

-- Prüfausgabe (erwartet: eine Zeile mit GRANT auf cinemagsys):
SHOW GRANTS FOR 'cinehaus_app'@'localhost';