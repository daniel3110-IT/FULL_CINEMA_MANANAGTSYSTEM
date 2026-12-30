-- CINEHAUS master schema part (DDL + system lookups only).
-- Generated from app/sql/cinehausdb.sql by the wave
-- refactor_media_data_separation generator; do NOT edit by hand.
-- Demo/test rows live in dev_and_test/demo_data/sql/.
-- Run order: numeric. Orchestrator: database/master_db.sql

CREATE TABLE IF NOT EXISTS `invoices` (
  `id`      bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number`  varchar(30)  NOT NULL,
  `reservation_id`  bigint(20) UNSIGNED DEFAULT NULL,
  `customer_number`     varchar(20) DEFAULT NULL,
  `type`              enum('rechnung','buchungsbestaetigung') NOT NULL DEFAULT 'rechnung',
  `net_amount`      decimal(8,2) NOT NULL,
  `tax_amount`        decimal(8,2) NOT NULL,
  `gross_amount`     decimal(8,2) NOT NULL,
  `date`            date         NOT NULL,
  `status`           enum('offen','bezahlt','storniert') NOT NULL DEFAULT 'offen',
  `pdf_path`          varchar(255) DEFAULT NULL,
  `created_at`         datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice_number` (`invoice_number`),
  KEY `idx_invoice_reservation` (`reservation_id`),
  CONSTRAINT `fk_invoice_reservation` FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('firma_name',       'CINEHAUS Kino- und Veranstaltungs-GmbH', 'Absender/Rechungssteller: Firmenname (Admin → System)'),
  ('firma_strasse',    'Altenhöferallee',                        'Firmenstraße für Belege'),
  ('firma_ort',        '60438 Frankfurt-Nord-West',              'Firmen PLZ/Ort für Belege'),
  ('firma_land',       'DE',                                     'Ländercode Absender'),
  ('firma_steuernr',   '',                                       'Steuernummer (optional, wenn keine USt-IdNr.)'),
  ('firma_ust_id',     '',                                       'USt-IdNr. (leer = kein Ausweis der IdNr.)'),
  ('firma_konto_iban', '',                                       'IBAN für Zahlungshinweise auf Belegen (optional)'),
  ('rechnung_prefix',  'RE',                                     'Präfix Rechnungsnummer (Serie je Jahr: RE-JJJR-#####)'),
  ('buchung_prefix',   'B',                                      'Präfix Buchungsnummer (B-JJJR-#####)'),
  ('kunden_prefix',    'K',                                      'Präfix Kundennummer (K-######)'),
  ('ust_satz_prozent', '19',                                     'USt-Satz in % für Belege (Standard 19)'),
  ('zahlung_anbieter', 'keine',                                  'Aktiver Zahlungsanbieter: keine|paypal|stripe|kreditkarte'),
  ('zahlung_modus',    'simulation',                             'Zahlungsart: simulation (Docker-Simulatoren) oder live'),
  ('sim_paypal_url',   'http://localhost:8181',                  'Basis-URL PayPal-Simulator (Rev. 39: Host-Port 818x)'),
  ('sim_stripe_url',   'http://localhost:8182',                  'Basis-URL Stripe-Simulator (Rev. 39: Host-Port 818x)'),
  ('sim_kreditkarte_url', 'http://localhost:8183',               'Basis-URL Kreditkarten-Simulator (Rev. 39: Host-Port 818x)'),
  ('mail_modus',       'simulation',                             'E-Mail-Versand: php | smtp | simulation | queue'),
  ('mail_sim_url',     'http://localhost:8184',                  'Basis-URL Mail-Simulator (HTTP-API /api/send; Rev. 39: 8184)'),
  ('mail_smtp_host',   '',                                       'SMTP-Host (Modus smtp; z. B. eigener SMTP-Server)'),
  ('mail_smtp_port',   '587',                                    'SMTP-Port (587=STARTTLS, 465=SSL, 25=unverschlüsselt)'),
  ('mail_smtp_user',   '',                                       'SMTP-Benutzername'),
  ('mail_smtp_pass_env', '',                                     'Name der Env-Variable mit SMTP-Passwort (WERT NIEMALS hier)'),
  ('mail_absender',    'noreply@cinehaus.example',               'Absender-Adresse ausgehender Mails'),
  ('mail_absender_name', 'CINEHAUS Kinokasse',                   'Absender-Anzeigename'),
  ('beleg_mail_aktiv', '1',                                      'Nach Buchung: Bestätigungsmail (ggf. mit PDF) senden'),
  ('beleg_pdf_aktiv',  '1',                                      'PDF-Belege (Bestätigung + Rechnung) erzeugen');

SELECT s.hall_id, s.name, s.type,
       COUNT(p.seat_row) AS plaetze,
       COALESCE(SUM(p.seat_type = 'paar'), 0) AS paar_sitze,
       COUNT(DISTINCT p.pair_group) AS paar_gruppen
FROM halls s LEFT JOIN seats p ON p.hall_id = s.hall_id
GROUP BY s.hall_id, s.name, s.type
ORDER BY s.hall_id;

SELECT
  (SELECT COUNT(*) FROM films)          AS filme,
  (SELECT COUNT(*) FROM specials)       AS specials_deals,
  (SELECT COUNT(*) FROM snacks)         as snacks,
  (SELECT COUNT(*) FROM screenings WHERE date >= CURDATE()) AS vorstellungen_kommend,
  (SELECT COUNT(*) FROM configurations) AS konfiguration;

ALTER TABLE `snacks` MODIFY `category` enum(
    'getraenk','snack','essen','special','suesse','eis','menue',
    'bar_cocktail','bar_alkoholfrei','fingerfood'
) NOT NULL;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('standort_info_text',
   'CINEHAUS Frankfurt – Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).',
   'Standorthinweis für Footer + Belege');

UPDATE `configurations` SET `value` = 'Kinogasse 1'
 WHERE `key_name` = 'firma_strasse' AND `value` = 'Kinoweg 1';

UPDATE `configurations` SET `value` = '60311 Frankfurt am Main'
 WHERE `key_name` = 'firma_ort' AND `value` = '61194 Nidderau';

UPDATE `configurations`
   SET `value` = 'CINEHAUS Frankfurt – Kinogasse 1, 60311 Frankfurt am Main (Innenstadt). RMV S-/U-Bahn ≤ 3 Gehminuten, 8 ZOB-Busbuchten, Taxi & Kiss & Ride, Besucher-Parkhaus L1–L5 (680 Plätze) + Tiefgarage V-UG1/V-UG2 (240 Plätze).'
 WHERE `key_name` = 'standort_info_text'
   AND `value` = 'CINEHAUS Neubau im Gewerbegebiet zwischen Frankfurt am Main und Bad Homburg – nicht in der Innenstadt, dafür kostenloser Kundenparkplatz direkt vor dem Haus.';

UPDATE `configurations` SET `value` = 'Altenhöferallee'
 WHERE `key_name` = 'firma_strasse' AND `value` = 'Kinogasse 1';

UPDATE `configurations` SET `value` = '60438 Frankfurt-Nord-West'
 WHERE `key_name` = 'firma_ort' AND `value` = '60311 Frankfurt am Main';

UPDATE `configurations`
   SET `value` = 'CINEHAUS Frankfurt – Altenhöferallee, 60438 Frankfurt-Nord-West (Riedberg).'
 WHERE `key_name` = 'standort_info_text'
   AND `value` = 'CINEHAUS Frankfurt – Kinogasse 1, 60311 Frankfurt am Main (Innenstadt). RMV S-/U-Bahn ≤ 3 Gehminuten, 8 ZOB-Busbuchten, Taxi & Kiss & Ride, Besucher-Parkhaus L1–L5 (680 Plätze) + Tiefgarage V-UG1/V-UG2 (240 Plätze).';

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `membership_type` enum('keine','monat','jahr') NOT NULL DEFAULT 'keine';

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `member_since` date NULL;

ALTER TABLE `members` ADD COLUMN IF NOT EXISTS `member_until` date NULL;

CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id`        bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id`   bigint(20) UNSIGNED NOT NULL,
  `type`           enum('monat','jahr') NOT NULL,
  `status`        enum('aktiv','gekuendigt','abgelaufen') NOT NULL DEFAULT 'aktiv',
  `start_date`    date NOT NULL,
  `valid_until`    date NOT NULL,
  `price`         decimal(8,2) NOT NULL,
  `transaction_id` varchar(120) DEFAULT NULL,
  `created_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_subscription_member` (`member_id`),
  KEY `idx_subscription_status` (`status`, `valid_until`),
  CONSTRAINT `fk_subscription_member` FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('mitglied_aktiv', '1',       'Mitgliederprogramm global an/aus'),
  ('mitglied_preis_monat', '4.90',  'Monatsbeitrag in EUR (Opt-in, jederzeit kündbar)'),
  ('mitglied_preis_jahr',  '49.00', 'Jahresbeitrag in EUR'),
  ('mitglied_rabatt_prozent', '15', 'Mitgliederrabatt in % auf die Ticketsumme im Checkout'),
  ('mitglied_vorteile',
   '["15 % Rabatt auf alle regulären Kinotickets","Exklusive Mitglieder-Spezialangebote (Deals-Seite)","Vorverkaufs-Zugang zu Premiere-Events in den Luxury Lounges","Geburtagsüberraschung: ein Popcorn-Small beim Kinoabend","Jederzeit kündbar – keine Mindestlaufzeit, kein Vertragszwang"]',
   'Vorteile-Liste für die Mitglieder-Karte (JSON, eine pro Eintrag)'),
  ('mitglied_angebote',
   '[{"name":"Mitglieder-Nachtmatrix","beschreibung":"Zwei Tickets + Popcorn für Mitglieder zum Festpreis 14,00 € (Wochentage ab 22 Uhr).","preis_eur":14.0,"rabatt_prozent":0,"aktiv":true},{"name":"Lounge-Spritzer-Duo","beschreibung":"Zwei Bar-Spritzer/Cocktails + Fingerfood-Set zum Vorzugspreis.","preis_eur":12.5,"rabatt_prozent":0,"aktiv":true},{"name":"Premiere-Vorverkauf für Members","beschreibung":"48h frühzeitiger Ticket-Vorverkauf der Premiere-Complete-Events vor allen anderen.","preis_eur":0.0,"rabatt_prozent":20,"aktiv":true}]',
   'Mitglieder-Spezialangebote (JSON: name/beschreibung/preis_eur/rabatt_prozent/aktiv)');

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('security_headers_aktiv', '1', 'Security-Header-Suite (XFO/nosniff/Referrer/Permissions) aktiv'),
  ('security_hsts_aktiv',    '0', 'HSTS nur über HTTPS sinnvoll; Default AUS'),
  ('security_csp_aktiv',     '0', 'CSP Default AUS (Inline-JS/CSS-weit; Doku Rev. 29)');

DROP TABLE IF EXISTS `employees`;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('verwaltung_bereiche',
   '[{"id":"kasse","name":"Kasse & Verkauf vor Ort","icon":"ticket","rollen":["mgmt","mitarbeiter"]},{"id":"programm","name":"Filmprogramm & Kinoplan","icon":"film","rollen":["mgmt"]},{"id":"reservierungen","name":"Reservierungen & Besuchenden-Service","icon":"seat","rollen":["mgmt","mitarbeiter"]},{"id":"news","name":"News / Kommunikation","icon":"mail","rollen":["mgmt","mitarbeiter"]},{"id":"personal","name":"Personalverwaltung","icon":"users","rollen":["mgmt"]},{"id":"system","name":"System & Einstellungen","icon":"menu","rollen":["mgmt"]}]',
   'Rev. 30: Admin-Interface – geordnete Bereichsliste (JSON), erweiterbar'),
  ('kasse_aktiv', '1', 'Rev. 30: Vor-Ort-Kasse (Admin-Interface) an/aus'),
  ('kasse_zahlarten', '["bar","ec"]', 'Rev. 30: erlaubte Zahlungsarten vor Ort (bar=Bargeld, ec=Girocard/EC-Karte); erweiterbar'),
  ('kasse_provider', 'eigen', 'Rev. 30: Kassensystem/POS-Integration: eigen|sumup|zettle|stripe (Recherche: requirement_rev30)'),
  ('kasse_terminal_env', '', 'Rev. 30: Name der Env-Variable mit Terminal-API-Key (WERT NIEMALS hier)');

CREATE TABLE IF NOT EXISTS `roles` (
  `role_id`     tinyint UNSIGNED NOT NULL,
  `key_name`   varchar(40) NOT NULL,          
  `label`  varchar(80) NOT NULL,
  `sort_order`   tinyint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`role_id`), UNIQUE KEY `uk_key_name` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id`  tinyint UNSIGNED NOT NULL,
  `permission`     varchar(60) NOT NULL,             
  PRIMARY KEY (`role_id`, `permission`),
  CONSTRAINT `fk_rr_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`role_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member_roles` (
  `member_id` bigint(20) UNSIGNED NOT NULL,
  `role_id`    tinyint UNSIGNED NOT NULL,
  `source`      enum('lokal','ldap') NOT NULL DEFAULT 'lokal',
  `assigned_at`      datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`member_id`, `role_id`),
  CONSTRAINT `fk_mr_member`   FOREIGN KEY (`member_id`)
    REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mr_role` FOREIGN KEY (`role_id`)
    REFERENCES `roles` (`role_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'ldap_uid') = 0,
  'ALTER TABLE `members` ADD COLUMN `ldap_uid` varchar(64) NULL AFTER `role`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'auth_source') = 0,
  'ALTER TABLE `members` ADD COLUMN `auth_source` enum(''lokal'',''ldap'') NOT NULL DEFAULT ''lokal'' AFTER `ldap_uid`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND COLUMN_NAME = 'ldap_sync_pending') = 0,
  'ALTER TABLE `members` ADD COLUMN `ldap_sync_pending` tinyint(1) NOT NULL DEFAULT 0 AFTER `auth_source`',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'members'
     AND INDEX_NAME = 'uq_member_ldap_uid') = 0,
  'ALTER TABLE `members` ADD UNIQUE KEY `uq_member_ldap_uid` (`ldap_uid`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configurations` (`key_name`, `value`, `description`) VALUES
  ('nextcloud_aktiv',            '0',                  'Rev. 31: Nextcloud-Integration globally an/aus'),
  ('nextcloud_url',              'http://localhost:8080', 'Rev. 31: Nextcloud-Basis-URL (AIO-Stack)'),
  ('nextcloud_user_env',         '',                   'Rev. 31: Name der Env-Variable mit dem Nextcloud-Benutzer (WERT NIEMALS hier)'),
  ('nextcloud_app_password_env', '',                   'Rev. 31: Name der Env-Variable mit dem Nextcloud App-Passwort (WERT NIEMALS hier)'),
  ('nextcloud_sync_pfad',        '/remote.php/dav/files', 'Rev. 31: WebDAV-Pfad für die Dateisynchronisation');

CREATE TABLE IF NOT EXISTS `film_series` (
  `id`     bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`         varchar(110) NOT NULL,
  `description` text NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_filmreihe_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `is_classic`       tinyint(1) NOT NULL DEFAULT 0 AFTER `is_active`;

ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `series_id`        bigint(20) UNSIGNED NULL AFTER `is_classic`;

ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `series_order`     int(11) NULL AFTER `series_id`;

ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `release_year` smallint(6) NULL AFTER `series_order`;

ALTER TABLE `films` ADD COLUMN IF NOT EXISTS `director`        varchar(120) NULL AFTER `release_year`;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND COLUMN_NAME = 'genre' AND CHARACTER_MAXIMUM_LENGTH < 60) > 0,
  'ALTER TABLE `films` MODIFY `genre` varchar(60) NOT NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND INDEX_NAME = 'idx_film_classic') = 0,
  'ALTER TABLE `films` ADD KEY `idx_film_classic` (`is_classic`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND INDEX_NAME = 'idx_film_series') = 0,
  'ALTER TABLE `films` ADD KEY `idx_film_series` (`series_id`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND INDEX_NAME = 'idx_film_year') = 0,
  'ALTER TABLE `films` ADD KEY `idx_film_year` (`release_year`)',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'films'
      AND CONSTRAINT_NAME = 'fk_film_row') = 0,
  'ALTER TABLE `films` ADD CONSTRAINT `fk_film_row`
     FOREIGN KEY (`series_id`) REFERENCES `film_series` (`id`) ON DELETE SET NULL',
  'SELECT 1'));

PREPARE stmt FROM @sql;

EXECUTE stmt;

DEALLOCATE PREPARE stmt;

ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `film_id`     bigint(20) UNSIGNED NULL AFTER `text`;

ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `member_id` bigint(20) UNSIGNED NULL AFTER `film_id`;

ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `rating`   tinyint(3) UNSIGNED NULL AFTER `member_id`;

ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `created_at`    datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `rating`;

SET @sql = (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'reviews'
      AND INDEX_NAME = 'idx_reviews_film') = 0,
  'ALTER TABLE `reviews` ADD KEY `idx_reviews_film` (`film_id`)',
  'SELECT 1'));
