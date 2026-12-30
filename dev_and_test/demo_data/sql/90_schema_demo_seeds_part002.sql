-- CINEHAUS static demo/test seed part (Dev/Test ONLY - never production).
-- Extracted from app/sql/cinehausdb.sql (statements skipped by
-- dev_and_test/tes_seed/install_clean.php). Idempotent: INSERT IGNORE / guarded UPDATE.
-- Loader: dev_and_test/seed_cli.py seed --module=static

INSERT IGNORE INTO `cast_crew`
 (`person_id`,`name`,`name_en`,`role`,`role_en`,`description`,`description_en`,`birth_year`,`country`,`is_active`) VALUES
 (1,'George Lucas',NULL,'Regie & Produktion','Director & Producer','Erfinder von Star Wars und Mitgründer von Industrial Light & Magic – Ehrengast der Star-Wars-Launch-Events.','Creator of Star Wars and co-founder of Industrial Light & Magic – guest of honour at the Star Wars launch events.',1944,'USA',1),
 (2,'Harrison Ford',NULL,'Schauspieler','Actor','Darsteller von Han Solo (Star Wars) und Indiana Jones – sein Gesicht prägt die Blockbuster der 1980er.','Played Han Solo (Star Wars) and Indiana Jones – the face of the 1980s blockbusters.',1942,'USA',1),
 (3,'Tom Holland',NULL,'Schauspieler','Actor','Hauptdarsteller der Spider-Man-Reihe im Marvel Cinematic Universe – von Homecoming (2017) bis Brand New Day (2026).','Lead actor of the MCU Spider-Man series – from Homecoming (2017) to Brand New Day (2026).',1996,'Großbritannien',1),
 (4,'Johnny Depp',NULL,'Schauspieler','Actor','Verkörperte Captain Jack Sparrow in Pirates of the Caribbean – Stargast der Piraten-Reihe.','Played Captain Jack Sparrow in Pirates of the Caribbean – guest star of the franchise.',1963,'USA',1),
 (5,'Tom Hanks',NULL,'Schauspieler / Synchronstimme','Actor / Voice','Die Stimme von Woody in Toy Story und mehrfacher Oscar-Preisträger.','The voice of Woody in Toy Story and multiple Academy Award winner.',1956,'USA',1);

INSERT IGNORE INTO `film_cast_crew` (`film_id`,`person_id`,`sort_order`) VALUES
 (43,1,0),(125,1,0),(126,1,0),
 (43,2,0),(125,2,0),(126,2,0),
 (109,3,0),(61,3,0),(133,3,0),(134,3,0),
 (127,4,0),(128,4,0),
 (113,5,0),(129,5,0),(130,5,0);

INSERT IGNORE INTO `special_cast_crew` (`special_id`, `person_id`, `sort_order`)
SELECT sp.id, 1, 0 FROM `specials` sp WHERE sp.name LIKE 'Star Wars%' ORDER BY sp.id LIMIT 1;

INSERT IGNORE INTO `special_cast_crew` (`special_id`, `person_id`, `sort_order`)
SELECT sp.id, 2, 0 FROM `specials` sp WHERE sp.name LIKE 'Star Wars%' ORDER BY sp.id LIMIT 1;

INSERT INTO `pricing_rules` (`name`, `weekday`, `time_from`, `time_to`, `multiplier`, `discount_amount`, `is_active`)
SELECT 'Weekend surcharge Saturday (+20%)', 'sa', NULL, NULL, 1.20, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pricing_rules` WHERE `name` = 'Weekend surcharge Saturday (+20%)');

INSERT INTO `pricing_rules` (`name`, `weekday`, `time_from`, `time_to`, `multiplier`, `discount_amount`, `is_active`)
SELECT 'Weekend surcharge Sunday (+20%)', 'so', NULL, NULL, 1.20, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pricing_rules` WHERE `name` = 'Weekend surcharge Sunday (+20%)');

INSERT INTO `pricing_rules` (`name`, `weekday`, `time_from`, `time_to`, `multiplier`, `discount_amount`, `is_active`)
SELECT 'Late-night surcharge (22:00-23:59, +10%)', NULL, '22:00:00', '23:59:00', 1.10, NULL, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pricing_rules` WHERE `name` = 'Late-night surcharge (22:00-23:59, +10%)');

INSERT IGNORE INTO `external_links`
  (`id`, `name`, `description`, `url_template`, `icon`, `ldap_group`, `sort_order`, `is_active`)
VALUES
  (1, 'Nextcloud', 'Groupware & Dateien', '${NEXTCLOUD_URL}', 'key', NULL, 10, 1),
  (2, 'Externes Buchungssystem', 'Platzhalter – URL in .env setzen', '${EXT_BOOKING_URL}', 'ticket', NULL, 20, 0);

INSERT IGNORE INTO `tax_rates` (`country`, `rate_percent`, `label`) VALUES
  ('DE', 19.00, 'Deutschland – Regelsteuersatz'),
  ('AT', 20.00, 'Österreich – Normalsteuersatz'),
  ('CH',  8.10, 'Schweiz – Normalsatz');

INSERT IGNORE INTO `halls` (`hall_id`, `name`, `type`, `formats`) VALUES
  (10, 'Smaragd',           'gross',  '2D'),
  (11, 'Lounge Rubin',      'lounge', '2D'),
  (12, 'Lounge Saphir',     'lounge', '2D'),
  (13, 'Lounge Onyx',       'lounge', '2D'),
  (14, 'Lounge Champagner', 'lounge', '2D'),
  (15, 'Member Club',       'club',   '2D');

INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, 10,
       CASE WHEN r.seat_row <= 3 THEN 1 WHEN r.seat_row <= 6 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
       UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
       UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8
       UNION ALL SELECT 9 UNION ALL SELECT 10) sp;

INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id, 4, 'normal', NULL
FROM (SELECT 11 AS hall_id UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14
        UNION ALL SELECT 15) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5) sp;

INSERT IGNORE INTO `menu_items`
  (`id`, `category`, `name`, `name_en`, `description`, `description_en`,
   `dietary`, `allergens`, `price`, `in_seat`, `is_active`, `sort_order`) VALUES
(1, 'starters', 'Rinder-Carpaccio', 'Beef carpaccio',
 'Hauchdünn, mit Parmesan, Kapern und Zitronenöl', 'Paper-thin, with parmesan, capers and lemon oil',
 '["gluten_free"]', 'Milch', 14.50, 1, 1, 10),
(2, 'starters', 'Burrata mit Tomate', 'Burrata with tomato',
 'Cremige Burrata, San-Marzano-Tomate, Basilikumöl', 'Creamy burrata, San Marzano tomato, basil oil',
 '["vegetarian","gluten_free"]', 'Milch', 12.90, 1, 1, 20),
(3, 'starters', 'Kürbissuppe', 'Pumpkin soup',
 'Samtig, mit gerösteten Kernen und Ingwer', 'Velvety, with roasted seeds and ginger',
 '["vegetarian"]', 'Milch', 8.50, 0, 1, 30),
(4, 'mains', 'Rinderfilet mit Trüffeljus', 'Beef fillet with truffle jus',
 'Medaillon, Kartoffelpüree, Brokkoli, Trüffeljus', 'Medallion, mashed potatoes, broccoli, truffle jus',
 '["gluten_free"]', 'Milch', 36.50, 1, 1, 40),
(5, 'mains', 'Zander auf Blattspinat', 'Pike-perch on spinach',
 'Knusprige Haut, Beurre blanc, neue Kartoffeln', 'Crispy skin, beurre blanc, new potatoes',
 NULL, 'Fisch, Milch', 28.90, 1, 1, 50),
(6, 'mains', 'Pasta Truffle & Parmesan', 'Truffle parmesan pasta',
 'Tagliatelle, schwarzer Trüffel, Parmesan', 'Tagliatelle, black truffle, parmesan',
 '["vegetarian"]', 'Gluten, Milch, Ei', 21.50, 0, 1, 60),
(7, 'mains', 'Club Burger', 'Club burger',
 'Rindfleisch, Cheddar, Röstzwiebeln, Pommes', 'Beef, cheddar, fried onions, fries',
 NULL, 'Gluten, Milch, Ei', 19.90, 1, 1, 70),
(8, 'desserts', 'Crème Brûlée', 'Crème brûlée',
 'Vanille aus Madagaskar, karamellisierte Kruste', 'Madagascar vanilla, caramelised crust',
 '["vegetarian","gluten_free"]', 'Milch, Ei', 9.50, 1, 1, 80),
(9, 'desserts', 'Schokoladen-Tarte', 'Chocolate tart',
 '72 % Kakao, Meersalz, Himbeersorbet', '72 % cocoa, sea salt, raspberry sorbet',
 '["vegetarian"]', 'Gluten, Milch, Ei, Soja', 10.50, 0, 1, 90),
(10, 'vegan', 'Buddha Bowl', 'Buddha bowl',
 'Getreide, Ofengemüse, Tahini, Avocado', 'Grains, roasted vegetables, tahini, avocado',
 '["vegan","vegetarian","gluten_free"]', 'Sesam', 16.90, 0, 1, 100),
(11, 'vegan', 'Linsen-Curry', 'Lentil curry',
 'Belugalinsen, Kokosmilch, Koriander, Reis', 'Beluga lentils, coconut milk, coriander, rice',
 '["vegan","vegetarian","gluten_free"]', NULL, 17.50, 0, 1, 110),
(12, 'vegan', 'Vegane Schoko-Mousse', 'Vegan chocolate mousse',
 'Aquafaba, dunkle Schokolade, Beeren', 'Aquafaba, dark chocolate, berries',
 '["vegan","vegetarian","gluten_free"]', 'Soja', 8.90, 0, 1, 120),
(13, 'kids', 'Mini-Burger', 'Mini burger',
 'Rind oder pflanzlich, Pommes, Apfelschnitze', 'Beef or plant-based, fries, apple slices',
 NULL, 'Gluten, Milch, Ei, Sesam', 10.50, 0, 1, 130),
(14, 'kids', 'Pasta Napoli', 'Napoli pasta',
 'Tomate, Basilikum, Parmesan', 'Tomato, basil, parmesan',
 '["vegetarian"]', 'Gluten, Milch', 8.90, 0, 1, 140),
(15, 'kids', 'Popcorn-Dessert', 'Popcorn dessert',
 'Karamellisiertes Popcorn, Vanilleeis', 'Caramelised popcorn, vanilla ice cream',
 '["vegetarian","gluten_free"]', 'Milch', 6.50, 1, 1, 150);

INSERT IGNORE INTO `menu_plans`
  (`id`, `kind`, `title`, `title_en`, `description`, `description_en`,
   `film_id`, `valid_from`, `valid_to`, `courses`, `price`, `is_active`) VALUES
(1, 'dinner', 'Cinema-Dinner Classic (2 Gänge)', 'Cinema-Dinner Classic (2 courses)',
 'Vorspeise + Hauptgang, serviert vor der Vorstellung — kombinierbar mit jedem Kinoticket.',
 'Starter + main served before the show — bundle with any cinema ticket.',
 NULL, NULL, NULL, 2, 34.50, 1),
(2, 'dinner', 'Cinema-Dinner Excellence (3 Gänge)', 'Cinema-Dinner Excellence (3 courses)',
 'Vorspeise, Hauptgang, Dessert — mit Upgrade auf die Luxury Lounges 11–14 oder den Member Club (Hall 15).',
 'Starter, main, dessert — with upgrade to Luxury Lounges 11–14 or the Member Club (Hall 15).',
 NULL, NULL, NULL, 3, 44.50, 1),
(3, 'premiere', 'Premiere Menü „Goldene Nacht“', 'Premiere menu "Golden Night"',
 'Limitiertes Gang-Menü zu großen Premieren — nur an Premieren-Abenden verfügbar.',
 'Limited multi-course menu for major premieres — premiere nights only.',
 NULL, NULL, NULL, 4, 69.00, 1),
(4, 'seasonal', 'Saisonküche Winter', 'Seasonal kitchen winter',
 'Wechselndes Saisonmenü zu Festtagen und Jahreszeiten.',
 'Rotating seasonal menu for holidays and seasons.',
 NULL, NULL, NULL, 3, 39.50, 1);

INSERT IGNORE INTO `dining_tables` (`dining_table_id`, `label`, `area`, `seats`, `is_active`) VALUES
(1, 'R1', 'restaurant', 2, 1), (2, 'R2', 'restaurant', 2, 1), (3, 'R3', 'restaurant', 4, 1),
(4, 'R4', 'restaurant', 4, 1), (5, 'R5', 'restaurant', 6, 1),
(6, 'L1 (Velvet Booth)', 'lounge', 4, 1), (7, 'L2 (Velvet Booth)', 'lounge', 4, 1),
(8, 'B1 (Bar Side)', 'bar', 2, 1), (9, 'B2 (Bar Side)', 'bar', 2, 1),
(10, 'L3 (Window)', 'lounge', 6, 1);

INSERT IGNORE INTO `bar_drinks`
  (`id`, `category`, `name`, `name_en`, `tasting_notes`, `tasting_notes_en`,
   `glass_icon`, `film_pairing`, `abv`, `price`, `is_active`, `sort_order`) VALUES
(1, 'signature', 'Crimson Carpet Spritz', 'Crimson Carpet Spritz',
 'Bitter, spritzig, Hibiskus und Grapefruit', 'Bitter, sparkling, hibiscus and grapefruit',
 'cocktail', 'Rote-Teppich-Premieren', 9.0, 13.50, 1, 10),
(2, 'signature', 'Midnight Screening', 'Midnight Screening',
 'Rauchig, dunkle Schokolade, Bourbon, Orange', 'Smoky, dark chocolate, bourbon, orange',
 'cocktail', 'Spätvorstellungen & Thriller', 22.0, 14.90, 1, 20),
(3, 'signature', 'Gold Rush Fizz', 'Gold Rush Fizz',
 'Honig, Zitrone, Ingwer, Prosecco', 'Honey, lemon, ginger, prosecco',
 'sparkle', 'Gala-Abende & Previews', 10.0, 12.90, 1, 30),
(4, 'champagne', 'CineHouse Cuvée Brut', 'CineHouse Cuvée Brut',
 'Feinperlig, Brioche, Zitrusfrüchte', 'Fine bubbles, brioche, citrus',
 'gem', NULL, 12.0, 59.00, 1, 40),
(5, 'wine', 'Riesling Kabinett (0,2 l)', 'Riesling Kabinett (0.2 l)',
 'Fruchtig, mineralisch, Apfel', 'Fruity, mineral, apple',
 'drink', NULL, 10.0, 8.50, 1, 50),
(6, 'wine', 'Spätburgunder Reserva (0,2 l)', 'Pinot Noir Reserva (0.2 l)',
 'Samtig, Kirsche, dezente Eiche', 'Velvety, cherry, subtle oak',
 'drink', NULL, 13.0, 9.90, 1, 60),
(7, 'spirit', 'Single Malt 12 Jahre', 'Single Malt 12 years',
 'Malzig, Vanille, Trockenfrüchte', 'Malty, vanilla, dried fruit',
 'gem', NULL, 40.0, 12.50, 1, 70),
(8, 'spirit', 'Aged Rum Reserva', 'Aged Rum Reserva',
 'Karamell, Banane, Gewürze', 'Caramel, banana, spices',
 'gem', NULL, 38.0, 11.50, 1, 80),
(9, 'mocktail', 'Zero-Proof Noir', 'Zero-Proof Noir',
 'Schwarze Johannisbeere, Tonic, Limette', 'Blackcurrant, tonic, lime',
 'cocktail', NULL, NULL, 9.50, 1, 90),
(10, 'mocktail', 'Sunset Amber', 'Sunset Amber',
 'Blutorange, Ingwer, Soda', 'Blood orange, ginger, soda',
 'sparkle', NULL, NULL, 8.90, 1, 100),
(11, 'snack', 'Artisanal Bar Nuts', 'Artisanal Bar Nuts',
 'Geröstet, honig-glasiert, Meersalz', 'Roasted, honey-glazed, sea salt',
 'popcorn', NULL, NULL, 6.50, 1, 110),
(12, 'snack', 'Truffle Popcorn', 'Truffle Popcorn',
 'Trüffelöl, Parmesan, Schnittlauch', 'Truffle oil, parmesan, chives',
 'popcorn', NULL, NULL, 7.50, 1, 120);

INSERT IGNORE INTO `ops_zones` (`id`, `code`, `label`, `label_en`, `kind`, `sort_order`) VALUES
  (1, 'foyer',   'Foyer & Kasse',        'Foyer & box office',   'foyer',   10),
  (2, 'halls',   'Hauptsäle 1–10',       'Main halls 1–10',      'halls',   20),
  (3, 'lounges', 'Luxury Lounges 11–14', 'Luxury lounges 11–14', 'lounges', 30),
  (4, 'club',    'Member Club 15',       'Member club 15',       'club',    40),
  (5, 'kitchen', 'Küche',                'Kitchen',              'kitchen', 50),
  (6, 'bar',     'Bar',                  'Bar',                  'bar',     60);

INSERT INTO `departments` (`department_id`,`key_name`,`label_de`,`label_en`,`description_de`,`description_en`,`sort_order`) VALUES
(1,'dept_executive_admin_backoffice','Führung & Verwaltung','Executive & Back Office','Leitung, Verwaltung, Finanzen, IT','Management, administration, finance, IT',1),
(2,'dept_marketing_events_b2b','Marketing, Events & B2B','Marketing, Events & B2B','Marketing, Events, B2B & Schule','Marketing, events, B2B & school',2),
(3,'dept_front_of_house_service','Einlass & Gästeservice','Front of House & Guest Service','Kasse, Einlass, Gästeservice','Box office, ushers, guest service',3),
(4,'dept_gastronomy_hospitality','Gastronomie & Hospitality','Gastronomy & Hospitality','Restaurant, Bar, Küche, Theken','Restaurant, bar, kitchen, counters',4),
(5,'dept_entertainment_leisure','Entertainment & Freizeit','Entertainment & Leisure','Kinder, Arcade/VR, Foto-Souvenirs','Kids, arcade/VR, photo souvenirs',5),
(6,'dept_tech_facility_safety','Technik, Facility & Sicherheit','Tech, Facility & Safety','Projektion, Gebäude, Sicherheit','Projection, facility, safety',6)
ON DUPLICATE KEY UPDATE `key_name`=VALUES(`key_name`),`label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`),`description_de`=VALUES(`description_de`),`description_en`=VALUES(`description_en`),`sort_order`=VALUES(`sort_order`);

INSERT INTO `department_permissions` (`department_id`,`permission`) VALUES
(1,'management.view'),(1,'employees.view'),(2,'news.manage'),(2,'bookings.view'),(3,'bookings.view'),(3,'tickets.scan'),
(4,'restaurant.manage'),(4,'snacks.manage'),(5,'specials.manage'),(5,'fanshop.use'),(6,'hardware.manage'),(6,'floors.view')
ON DUPLICATE KEY UPDATE `permission`=VALUES(`permission`);

INSERT INTO `showtime_editions` (`edition_id`,`edition_key`,`label_de`,`label_en`,`description_de`,`description_en`,`requires_hall_tech`,`sort_order`) VALUES
(1,'2d_de','2D (Deutsch)','2D (German)',NULL,NULL,'2d',1),
(2,'ov','OV (Originalversion)','OV (Original Version)',NULL,NULL,NULL,2),
(3,'omu','OmU (Original mit Untertiteln)','OmU (Original with subtitles)',NULL,NULL,NULL,3),
(4,'omeu','OmeU (Original, engl. Untertitel)','OmeU (Original, English subs)',NULL,NULL,NULL,4),
(5,'hoerfilm','Hörfilm (Audiodeskription)','Audio Description','Audiodeskription für Sehbehinderte','Audio description for the visually impaired','audio_description',5),
(6,'cc','Untertitel (Closed Captions)','Closed Captions','Untertitel für Hörgeschädigte','Subtitles for the hearing impaired','closed_caption',6),
(7,'3d','3D','3D',NULL,NULL,'3d',7),
(8,'4d','4D Simulation','4D Simulation','Bewegungssitze & Effekte','Motion seats & effects','4d',8),
(9,'imax','IMAX','IMAX',NULL,NULL,'imax',9),
(10,'atmos','Dolby Atmos','Dolby Atmos','Dolby Atmos Raumklang','Dolby Atmos spatial sound','dolby_atmos',10)
ON DUPLICATE KEY UPDATE `label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`),`description_de`=VALUES(`description_de`),`description_en`=VALUES(`description_en`),`requires_hall_tech`=VALUES(`requires_hall_tech`),`sort_order`=VALUES(`sort_order`);

INSERT INTO `document_templates` (`template_key`,`kind`,`locale`,`name`,`subject`,`body_html`,`brand_color`,`placeholders_json`,`is_active`) VALUES
('booking_confirmation','booking','de','Buchungsbestätigung (DE)','Ihre Buchung {{bookingNumber}}','<h1>Buchungsbestätigung</h1><p>Hallo {{customerName}},</p><p>Vorstellung: {{showtime}} · Saal: {{hall}} · Sitze: {{seats}}</p><p>Gesamt: {{total}}</p>','#FF2A5F','["customerName","bookingNumber","showtime","hall","seats","total"]',1),
('booking_confirmation','booking','en','Booking Confirmation (EN)','Your booking {{bookingNumber}}','<h1>Booking Confirmation</h1><p>Hello {{customerName}},</p><p>Showtime: {{showtime}} · Hall: {{hall}} · Seats: {{seats}}</p><p>Total: {{total}}</p>','#FF2A5F','["customerName","bookingNumber","showtime","hall","seats","total"]',1),
('invoice_standard','invoice','de','Rechnung (DE)','Rechnung {{invoiceNumber}}','<h1>Rechnung {{invoiceNumber}}</h1><p>{{customerName}} / {{organizationName}}</p><p>{{vatBreakdown}}</p><p>Gesamt: {{total}}</p>','#FF2A5F','["customerName","organizationName","invoiceNumber","vatBreakdown","total"]',1),
('invoice_standard','invoice','en','Invoice (EN)','Invoice {{invoiceNumber}}','<h1>Invoice {{invoiceNumber}}</h1><p>{{customerName}} / {{organizationName}}</p><p>{{vatBreakdown}}</p><p>Total: {{total}}</p>','#FF2A5F','["customerName","organizationName","invoiceNumber","vatBreakdown","total"]',1),
('voucher_standard','voucher','de','Gutschein (DE)','Ihr Gutschein {{voucherCode}}','<h1>Gutschein</h1><p>Code: {{voucherCode}}</p><p>{{qrCode}}</p>','#FF8C00','["voucherCode","qrCode","customerName"]',1),
('voucher_standard','voucher','en','Voucher (EN)','Your voucher {{voucherCode}}','<h1>Voucher</h1><p>Code: {{voucherCode}}</p><p>{{qrCode}}</p>','#FF8C00','["voucherCode","qrCode","customerName"]',1),
('receipt_pos','receipt','de','Kassenbon (DE)','Kassenbon {{invoiceNumber}}','<h1>Kassenbon</h1><p>{{vatBreakdown}}</p><p>Gesamt: {{total}}</p>','#FF2A5F','["invoiceNumber","vatBreakdown","total"]',1),
('receipt_pos','receipt','en','POS Receipt (EN)','Receipt {{invoiceNumber}}','<h1>Receipt</h1><p>{{vatBreakdown}}</p><p>Total: {{total}}</p>','#FF2A5F','["invoiceNumber","vatBreakdown","total"]',1),
('email_generic','email','de','Allgemeine E-Mail (DE)','Nachricht von CineHouse','<p>Hallo {{customerName}},</p><p>{{showtime}}</p>','#FF2A5F','["customerName","showtime"]',1),
('email_generic','email','en','Generic E-Mail (EN)','Message from CineHouse','<p>Hello {{customerName}},</p><p>{{showtime}}</p>','#FF2A5F','["customerName","showtime"]',1)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`),`subject`=VALUES(`subject`),`body_html`=VALUES(`body_html`),`placeholders_json`=VALUES(`placeholders_json`),`is_active`=VALUES(`is_active`);

INSERT INTO `service_instances` (`service_type`,`instance_key`,`label_de`,`label_en`,`deployment`,`is_active`,`is_default`) VALUES
('nextcloud','nextcloud_local','Nextcloud (lokal)','Nextcloud (local)','local',1,1),
('dolibarr','dolibarr_local','Dolibarr ERP (lokal)','Dolibarr ERP (local)','local',1,1),
('invoiceninja','invoiceninja_local','Invoice Ninja (lokal)','Invoice Ninja (local)','local',1,1),
('mail','mail_local','Mailserver (lokal)','Mail server (local)','local',1,1),
('teamchat','teamchat_local','Team-Chat (lokal)','Team chat (local)','local',1,1),
('ldap','ldap_local','LDAP (lokal)','LDAP (local)','local',1,1),
('nextcloud','nextcloud_cloud','Nextcloud (Cloud)','Nextcloud (cloud)','cloud',0,0),
('dolibarr','dolibarr_cloud','Dolibarr ERP (Cloud)','Dolibarr ERP (cloud)','cloud',0,0),
('invoiceninja','invoiceninja_cloud','Invoice Ninja (Cloud)','Invoice Ninja (cloud)','cloud',0,0),
('mail','mail_cloud','Mailserver (Cloud)','Mail server (cloud)','cloud',0,0),
('teamchat','teamchat_cloud','Team-Chat (Cloud)','Team chat (cloud)','cloud',0,0),
('ldap','ldap_cloud','LDAP (Cloud)','LDAP (cloud)','cloud',0,0)
ON DUPLICATE KEY UPDATE `label_de`=VALUES(`label_de`),`label_en`=VALUES(`label_en`),`deployment`=VALUES(`deployment`),`is_active`=VALUES(`is_active`),`is_default`=VALUES(`is_default`);

INSERT IGNORE INTO `service_endpoints` (`instance_id`,`endpoint_key`,`base_url`,`auth_method`,`secret_env_var`,`timeout_ms`,`is_active`)
SELECT i.instance_id, e.endpoint_key, e.base_url, e.auth_method, e.secret_env_var, 3000, 1
FROM `service_instances` i
JOIN (SELECT 'nextcloud_local' AS ik,'ocs' AS endpoint_key,'http://nextcloud:80' AS base_url,'basic' AS auth_method,'NEXTCLOUD_ADMIN_PASS' AS secret_env_var
 UNION ALL SELECT 'dolibarr_local','api','http://dolibarr:80','api_key','DOLIBARR_API_KEY'
 UNION ALL SELECT 'invoiceninja_local','api','http://invoice-ninja:9000','api_key','INVOICE_NINJA_API_TOKEN'
 UNION ALL SELECT 'mail_local','api','http://stalwart-mail:8080','api_key','STALWART_ADMIN_TOKEN'
 UNION ALL SELECT 'teamchat_local','ocs','http://nextcloud:80','basic','NEXTCLOUD_ADMIN_PASS'
 UNION ALL SELECT 'ldap_local','bind','ldap://ldap:389','basic','LDAP_BIND_PASS') e ON e.ik = i.instance_key;

INSERT IGNORE INTO `department_permissions` (`department_id`,`permission`) VALUES
  (2,'marketing.manage'),(2,'events.market'),(2,'maps.view'),
  (6,'facility.manage'),(6,'maintenance.manage'),(6,'equipment.manage'),
  (6,'parking.manage'),(6,'maps.view');
