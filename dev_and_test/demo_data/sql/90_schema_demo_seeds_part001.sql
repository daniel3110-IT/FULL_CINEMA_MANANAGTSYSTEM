-- CINEHAUS static demo/test seed part (Dev/Test ONLY - never production).
-- Extracted from app/sql/cinehausdb.sql (statements skipped by
-- dev_and_test/tes_seed/install_clean.php). Idempotent: INSERT IGNORE / guarded UPDATE.
-- Loader: dev_and_test/seed_cli.py seed --module=static

INSERT IGNORE INTO `films` (`film_id`, `title`, `genre`, `age_rating`, `duration`, `loge_price`, `price`) VALUES
(1, 'Die Schöne und das Biest', 'Fantasy, Abenteuer', 6,  '130 Minuten', 12, 9),
(2, 'Fast & Furious 8',         'Action, Krimi',      12, '136 Minuten', 12, 9),
(3, 'Ghost in the Shell',       'Thriller, Sci-Fi',   16, '107 Minuten', 12, 9),
(4, 'Life',                     'Sci-Fi, Thriller',   16, '105 Minuten', 12, 9),
(5, 'Kong: Skull Island',       'Abenteuer, Action',  12, '119 Minuten', 12, 9),
(6, 'The Boss Baby',            'Animation',           6,  '97 Minuten',  12, 9);

INSERT IGNORE INTO `films`
  (`film_id`, `title`, `genre`, `age_rating`, `duration`, `loge_price`, `price`, `is_active`, `description`, `format`, `language`, `premiere_date`) VALUES
(7, 'Alien: Romulus', 'Horror, Sci-Fi', 16, '119 Minuten', 12, 9, 1,
 'Back on the ship: Eine Gruppe junger Kolonisten muss sich an Bord einer verlassenen Raumstation gegen eine neue Bedrohung zur Wehr setzen.', '2D', 'OV', '2024-08-14'),
(8, 'Deadpool & Wolverine', 'Action, Komödie', 16, '128 Minuten', 12, 9, 1,
 'Zusammen mit dem widerwilligen Wolverine macht sich Deadpool auf die Suche nach einem neuen Weg – voller Überraschungen und Querverweise.', '2D', 'OV', '2024-07-24'),
(9, 'Inside Out 2', 'Animation, Familie', 6, '96 Minuten', 12, 9, 1,
 'Riley wird größer – und in ihrer Zentrale ziehen neue Emotionen ein. Fortsetzung für die ganze Familie.', '2D', 'DE', '2024-06-13'),
(10, 'Avatar: Fire and Ash', 'Sci-Fi, Abenteuer', 12, '195 Minuten', 12, 9, 1,
 'Der dritte Teil der Pandora-Saga: neue Clans, neue Welten und ein Kampf um die Zukunft von Pandora. Premiere am 17.12.2026 – Vorab-Vorstellungen ab 12.12.', '3D', 'OV', '2026-12-17');

INSERT IGNORE INTO `halls` (`hall_id`, `name`, `type`) VALUES
  (1, 'Rot', 'gross'),
  (2, 'Blau', 'gross'),
  (3, 'Grün', 'klein'),
  (4, 'Gelb', 'klein'),
  (5, 'Orange', 'klein'),
  (6, 'Türkis', 'klein'),
  (7, 'Violett', 'imax'),
  (8, 'Gold', 'lounge'),
  (9, 'Platin', 'lounge');

INSERT IGNORE INTO `specials` (`id`, `name`, `description`, `category`, `is_active`) VALUES
(1, 'Preview-Vorpremieren', 'Sehen Sie die neuen Highlights several Tage vor dem offiziellen Start – exklusiv bei uns im CINEHAUS.', 'special', 1),
(2, 'Kinderkino', 'Filmnachmittage für die ganze Familie: kindgerechte Filme, Popcorn und Saft im Ticketpreis enthalten.', 'special', 1),
(3, 'Seniorenkino', 'Mittwochs 14 Uhr: ruhiger Nachmittag, ermäßigter Eintritt, heiße Getränke im Preis enthalten.', 'special', 1),
(4, 'Mittwochs-Überraschung', 'Jeden Mittwoch ein Überraschungsfilm – 1× Popcorn und 1× Getränk für nur 5,60 €!', 'deal', 1),
(5, 'Studenten & Azubis', 'Mit gültigem Ausweis 20 % Rabatt auf alle Standard-Tickets – an der Kinokasse einlösbar.', 'deal', 1),
(6, 'Familien-Deal', 'An allen Spieltagen: 4 Kinotickets für den Preis von 3 – einfach an der Kasse zeigen.', 'deal', 1);

INSERT IGNORE INTO `specials` (`id`, `name`, `description`, `category`, `film_id`, `is_active`) VALUES
  (7, 'Community-Vorführung: Inside Out 2',
   'Gemeinsames Vorführ-Event mit anschließendem Gespräch – einmalig im kleinen Saal „Grün".',
   'event', 9, 1),
  (8, 'Premiere-Event: Avatar – Fire and Ash',
   'Offizielle Premiere- Vorführung im IMAX „Violett" (2D + 3D) – einmalig am Premierenabend.',
   'event', 10, 1),
  (9, 'Lounge-Gala: Avatar – Fire and Ash',
   'Exklusive Gala-Vorführung in der Luxus-Lounge „Gold" (Recliner + Service) – einmaliges Event.',
   'event', 10, 1);

INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`) VALUES
(1, '2017-04-18', '11:15:00', 1, 1),
(2, '2017-04-18', '11:15:00', 2, 6),
(3, '2017-04-18', '14:00:00', 1, 2),
(4, '2017-04-18', '23:00:00', 2, 4),
(5, '2017-04-18', '23:00:00', 1, 5);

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
(18, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '10:30:00', 4, 9, 2),   
(19, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '10:30:00', 4, 9, 2),   
(20, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '14:00:00', 5, 2, 3),   
(21, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '14:00:00', 5, 2, 3),   
(22, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '18:00:00', 6, 4, 4),   
(23, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '18:00:00', 6, 5, 4),   
(24, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '22:00:00', 2, 8, 5);

INSERT IGNORE INTO `screenings` (`screening_id`, `date`, `screening_time`, `hall_id`, `film_id`, `special_id`) VALUES
  (25, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '18:00:00', 3, 9,  7),   
  (26, '2026-12-17',                         '19:30:00', 7, 10, 8),   
  (27, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  '20:00:00', 8, 10, 9);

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

INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id,
       CASE WHEN r.seat_row <= 2 THEN 1 WHEN r.seat_row <= 4 THEN 2 ELSE 3 END,
       'normal', NULL
FROM (SELECT 3 AS hall_id UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5 UNION ALL SELECT 6) sp;

INSERT IGNORE INTO `seats` (`seat_row`, `seat_column`, `hall_id`, `seat_class_id`, `seat_type`, `pair_group`)
SELECT r.seat_row, sp.seat_column, s.hall_id, 4, 'normal', NULL
FROM (SELECT 8 AS hall_id UNION ALL SELECT 9) s
CROSS JOIN (SELECT 1 AS seat_row UNION ALL SELECT 2 UNION ALL SELECT 3
             UNION ALL SELECT 4 UNION ALL SELECT 5) r
CROSS JOIN (SELECT 1 AS seat_column UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
             UNION ALL SELECT 5) sp;

INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(1,  'getraenk', 'Cola',            NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(2,  'getraenk', 'Cola',            NULL, '0,5 l',  500, NULL, 3.50, NULL, 1),
(3,  'getraenk', 'Cola Zero',       NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(4,  'getraenk', 'Cola Zero',       NULL, '0,5 l',  500, NULL, 3.50, NULL, 1),
(5,  'getraenk', 'Fanta',           NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(6,  'getraenk', 'Sprite',          NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(7,  'getraenk', 'Mezzo Mix',       NULL, '0,4 l',  400, NULL, 2.90, NULL, 1),
(8,  'getraenk', 'Spezi',           NULL, '0,4 l',  400, NULL, 2.90, NULL, 1),
(9,  'getraenk', 'Eistee Pfirsich', NULL, '0,5 l',  500, NULL, 2.90, NULL, 1),
(10, 'getraenk', 'Apfelschorle',    NULL, '0,5 l',  500, NULL, 2.50, NULL, 1),
(11, 'getraenk', 'Mineralwasser classic', NULL, '0,25 l', 250, NULL, 1.80, NULL, 1),
(12, 'getraenk', 'Mineralwasser classic', NULL, '0,5 l',  500, NULL, 2.50, NULL, 1),
(13, 'getraenk', 'Mineralwasser naturell (spritzig)', NULL, '0,5 l', 500, NULL, 2.50, NULL, 1),
(14, 'getraenk', 'Tonic Water',     NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(15, 'getraenk', 'Bitter Lemon',    NULL, '0,25 l', 250, NULL, 2.60, NULL, 1),
(16, 'getraenk', 'Red Bull',        NULL, '0,25 l', 250, NULL, 3.50, 'Koffein, Taurin', 1),
(17, 'getraenk', 'Red Bull',        NULL, '0,355 l (Dose)', 355, NULL, 3.90, 'Koffein, Taurin', 1),
(18, 'getraenk', 'Pils',            NULL, '0,33 l', 330, NULL, 2.90, 'Gerste', 1),
(19, 'getraenk', 'Weizenbier',      NULL, '0,5 l',  500, NULL, 3.90, 'Gerste, Weizen', 1),
(20, 'getraenk', 'Radler',          NULL, '0,33 l', 330, NULL, 2.30, 'Gerste', 1),
(21, 'getraenk', 'Alkoholfreies Pils', NULL, '0,33 l', 330, NULL, 2.30, 'Gerste', 1),
(22, 'getraenk', 'Kaffee',          NULL, '0,2 l',  200, NULL, 1.80, NULL, 1),
(23, 'getraenk', 'Cappuccino',      NULL, '0,3 l',  300, NULL, 2.80, 'Milch', 1),
(24, 'getraenk', 'Tee (verschiedene Sorten)', NULL, '0,3 l', 300, NULL, 1.80, NULL, 1),
(25, 'getraenk', 'Kakao',           NULL, '0,3 l',  300, NULL, 2.50, 'Milch', 1);

INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(26, 'snack', 'Popcorn salzig',  NULL, 'klein',  NULL, 40,  2.50, NULL, 1),
(27, 'snack', 'Popcorn salzig',  NULL, 'mittel', NULL, 100, 4.50, NULL, 1),
(28, 'snack', 'Popcorn salzig',  NULL, 'groß',   NULL, 180, 5.90, NULL, 1),
(29, 'snack', 'Popcorn Karamell', NULL, 'mittel', NULL, 100, 4.90, NULL, 1),
(30, 'snack', 'Popcorn Karamell', NULL, 'groß',   NULL, 180, 6.50, NULL, 1),
(31, 'snack', 'Popcorn süß (Schoko)', NULL, 'mittel', NULL, 100, 4.90, 'Soja, Milch', 1),
(32, 'snack', 'Nachos mit Käse-Dip', NULL, 'klein', NULL, 80, 3.50, 'Milch', 1),
(33, 'snack', 'Nachos mit Käse-Dip und Salsa', NULL, 'mittel', NULL, 150, 5.50, 'Milch', 1),
(34, 'snack', 'Nachos mit 2 Dips', NULL, 'groß', NULL, 200, 7.50, 'Milch', 1),
(35, 'snack', 'Kesselchips',     NULL, 'Beutel', NULL, 100, 2.50, NULL, 1),
(36, 'snack', 'Chips (Paprika/Salz)', NULL, 'Tube', NULL, 150, 2.90, NULL, 1),
(37, 'snack', 'Pretzels',        NULL, 'Beutel', NULL, 100, 2.20, 'Weizen', 1),
(38, 'snack', 'Erdnüsse',        NULL, 'Beutel', NULL, 50,  1.80, 'Erdnüsse', 1),
(39, 'snack', 'Studentenfutter', NULL, 'Beutel', NULL, 100, 2.50, 'Nüsse, Soja', 1),
(40, 'snack', 'Mix-Nüsse',       NULL, 'Beutel', NULL, 150, 3.50, 'Nüsse, Erdnüsse', 1);

INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(41, 'suesse', 'M&M\'s',                 NULL, 'Beutel', NULL, 95,  2.90, 'Milch, Soja, Farbstoffe', 1),
(42, 'suesse', 'Kino-Süßwaren-Mix',      NULL, 'Beutel', NULL, 150, 2.50, 'Farbstoffe', 1),
(43, 'suesse', 'Schokoriegel',           NULL, 'Riegel', NULL, 50,  1.80, 'Milch, Soja, kann Nüsse enthalten', 1),
(44, 'suesse', 'Lakritz',                NULL, 'Beutel', NULL, 100, 2.20, 'Weizen', 1),
(45, 'suesse', 'Süßwaren-Beutel (Wechsel-Sortiment)', NULL, 'Beutel', NULL, 200, 3.50, NULL, 1);

INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(46, 'eis', 'Eisbecher Vanille',  NULL, 'Becher', 200, NULL, 3.50, 'Milch', 1),
(47, 'eis', 'Eisbecher Schoko',   NULL, 'Becher', 200, NULL, 3.50, 'Milch, Soja', 1),
(48, 'eis', 'Eiskugel-Magnum Classic', NULL, 'Kegel', 100, NULL, 3.90, 'Milch, kann Nüsse enthalten', 1),
(49, 'eis', 'Flutschi Zitrone',   NULL, 'Kegel', NULL, NULL, 1.50, NULL, 1),
(50, 'eis', 'Calippo Schoko',     NULL, 'Kegel', NULL, NULL, 1.50, 'Milch, Soja', 1);

INSERT IGNORE INTO `snacks`
  (`id`, `category`, `name`, `description`, `size_label`, `volume_ml`, `weight_grams`, `price`, `allergens`, `is_active`) VALUES
(51, 'menue', 'Kino-Menü Kinder', 'Kleines Popcorn + Fruchtsaft', 'feste Kombination', 250, NULL, 3.90, 'Farbstoffe', 1),
(52, 'menue', 'Kino-Menü Solo',   'Popcorn klein + Mineralwasser 0,25 l', 'feste Kombination', 250, NULL, 5.90, NULL, 1),
(53, 'menue', 'Kino-Menü Duo',    '2× Popcorn mittel + 2× Softdrink 0,5 l', 'feste Kombination', 1000, NULL, 12.90, NULL, 1),
(54, 'menue', 'Kino-Menü Family', '4× Popcorn groß + 4× Softdrink 0,5 l', 'feste Kombination', 2000, NULL, 20.90, NULL, 1);

INSERT IGNORE INTO `wiki_articles` (`wiki_id`, `title`, `category`, `content`) VALUES
(1, 'Öffnungszeiten & Kontakt', 'Allgemein',
'Öffnungszeiten: Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr.
Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab.
Die Kinokasse schließt jeweils 30 Minuten nach dem letzten Start.
Telefonische Anfragen sind montags bis samstags von 12:00 bis 18:00 Uhr möglich;
schriftlich erreicht uns das Team über das Gästebuch auf dieser Webseite.'),
(2, 'Tickets & Reservierung', 'Tickets',
'Kinotickets gibt es online über die Seite Reservierung oder an der Kinokasse.
Bei der Online-Reservierung werden zuerst die Vorstellung und dann die Sitze im
interaktiven Sitzplan gewählt; optional kommen Snacks und ein Gutschein über den
Kombi-Builder dazu. Preise nach Sitzklasse: Standard 8,50 Euro, Komfort 11,00 Euro,
Loge 15,00 Euro; pro Pärchensitz wird ein Zuschlag von 4,00 Euro fällig.
Eine Storno ist bis mindestens 30 Minuten vor Vorstellungsbeginn möglich.
Die Bezahlung erfolgt an der Kinokasse.'),
(3, 'Hausordnung', 'Allgemein',
'Bitte kommen Sie spätestens 10 Minuten vor Beginn zu Ihrer Vorstellung, damit der
Saal nicht gestört wird. Das Filmen und Tonaufnehmen ist im Saal nicht erlaubt.
Getränke und Snacks dürfen aus dem Foyer in den Saal mitgenommen werden.
Bitte Handys auf lautlos stellen. Kinder bitte nur in Begleitung eines
Erwachsenen. Nach der letzten Vorstellung wird der Saal geleert.'),
(4, 'Snacks, Getränke & Gutscheine', 'Snacks',
'An der Kinokasse gibt es Popcorn in mehreren Sorten und Größen, Nachos, Chips,
Süßwaren, Eis sowie Softdrinks, Biere und Heißgetränke. Über den Kombi-Builder
können zu jeder Reservierung Snacks und Menüs hinzugefügt werden. Gutscheine sind
als Betragsgutschein oder Prozentgutschein gültig und werden online im Kombi-Builder
oder an der Kinokasse eingelöst. Eingelöste Gutscheine sind nicht übertragbar.');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `season`, `target_group`)
SELECT 'Weihnachts-Kinoklassiker', 'Monatlich wechselnde Weihnachtsklassiker zur Winterzeit – gemütliche Vorstellung mit Punsch-Stube an der Kinoleiste.', 'special', NULL, 0, 'weihnachten', 'familie'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Weihnachts-Kinoklassiker');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `season`, `target_group`)
SELECT 'Oster-Kinofrühling', 'Familienprogramm rund um Ostern: Früh üben wir Kino – Kindermatinee mit Schminken und Bastel-Ecke.', 'special', NULL, 0, 'ostern', 'kinder'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Oster-Kinofrühling');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `season`, `target_group`)
SELECT 'Herbst-Horror Nights', 'Oktober/Halloween: Horrorspezial mit Gruselimbus, Kürbis-Popcorn und Laterne-Leuchtbuch-Aktion.', 'special', NULL, 0, 'halloween', 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Herbst-Horror Nights');

INSERT IGNORE INTO `snacks`
  (id, category, name, description, size_label, volume_ml, weight_grams, price, allergens, is_active, combinable) VALUES
  (9401,'bar_cocktail','Mojito','Weißrum, Minze, Limette, Rohrzucker, Sodawasser (auch als Virgin-Version)','0,3 l',300,NULL,7.90,'Sulfite; Alkohol ab 18 J.',1,1),
  (9402,'bar_cocktail','Cosmopolitan','Wodka, Triple Sec, Cranberry, Limette','0,2 l',200,NULL,8.50,'Alkohol ab 18 J.',1,1),
  (9403,'bar_cocktail','Margarita','Tequila, Triple Sec, Limettensaft, Salzmix','0,2 l',200,NULL,8.50,'Alkohol ab 18 J.',1,1),
  (9404,'bar_cocktail','Gin Tonic Classic','London Dry Gin, Tonic Water, Zitrus garnitur','0,4 l',400,NULL,8.20,'Alkohol ab 18 J.',1,1),
  (9405,'bar_cocktail','Aperol Spritz','Aperol, Prosecco, Soda, Orangen Scheibe','0,3 l',300,NULL,7.50,'Alkohol ab 18 J.; Farbstoffe',1,1),
  (9406,'bar_cocktail','Espresso Martini','Wodka, Kaffeelikör, Espresso, Shaker','0,15 l',150,NULL,8.90,'Koffein; Alkohol ab 18 J.',1,1),
  (9407,'bar_cocktail','Piña Colada','Rum, Kokoscreme, Ananassaft, crushed ice','0,3 l',300,NULL,8.50,'Kokos; Alkohol ab 18 J.',1,1),
  (9408,'bar_cocktail','Sex on the Beach','Wodka, Pfirsiklikör, Orangensaft, Cranberry','0,3 l',300,NULL,8.20,'Alkohol ab 18 J.',1,1),
  (9409,'bar_cocktail','Blue Lagoon','Blauer Curacao, Wodka, Zitronenlimo','0,3 l',300,NULL,7.90,'Farbstoffe; Alkohol ab 18 J.',1,1),
  (9410,'bar_cocktail','Moscow Mule','Wodka, Ingwerbier, Limette (Kupferbecher)','0,25 l',250,NULL,8.50,'Alkohol ab 18 J.',1,1),
  (9411,'bar_cocktail','Caipirinha','Cachaca, Limette, Rohrzucker','0,25 l',250,NULL,8.50,'Alkohol ab 18 J.',1,1),
  (9412,'bar_cocktail','Whiskey Sour','Bourbon, Zitrone, Zucker, Eiweiß-Schaum (optional)','0,2 l',200,NULL,8.90,'Eiweiß optional; Alkohol ab 18 J.',1,1);

INSERT IGNORE INTO `snacks`
  (id, category, name, description, size_label, volume_ml, weight_grams, price, allergens, is_active, combinable) VALUES
  (9421,'bar_alkoholfrei','Virgin Mojito','Minze, Limette, Rohrzucker, Sodawasser – ohne Alkohol','0,3 l',300,NULL,5.50,NULL,1,1),
  (9422,'bar_alkoholfrei','Virgin Cosmopolitan','Cranberry, Limette, Traubensaft-Kick – ohne Alkohol','0,2 l',200,NULL,5.50,NULL,1,1),
  (9423,'bar_alkoholfrei','Alkoholfreier Spritzer','Alkoholfreier Schaumwein mit Sodawasser & Zitrus','0,25 l',250,NULL,5.90,'Sulfite',1,1),
  (9424,'bar_alkoholfrei','Alkoholfreies Bier (0.0%)','Vom Fass, 0.0 % Vol.','0,33 l',330,NULL,4.50,'Gerste; Glutein',1,1),
  (9425,'bar_alkoholfrei','Haus-Limonade','Hausmarke: frische Minze-Zitrus-Mischung','0,4 l',400,NULL,3.90,NULL,1,1),
  (9426,'bar_alkoholfrei','Apfelschorle','Trüber Apfelsaft mit Sprudel','0,4 l',400,NULL,3.50,NULL,1,1),
  (9427,'bar_alkoholfrei','Cola / Mixgetranke','Cola, Sprite oder Fanta aus dem Kühlung','0,33 l',330,NULL,3.50,NULL,1,1);

INSERT IGNORE INTO `snacks`
  (id, category, name, description, size_label, volume_ml, weight_grams, price, allergens, is_active, combinable) VALUES
  (9441,'fingerfood','Bruschetta-Mix','Geröstetes Brot mit Tomaten-Basilikum, Pilz-Paste & Käse (3 Stück)','Portion',NULL,180,5.90,'Glutein; Käse (Laktose)',1,1),
  (9442,'fingerfood','Tramezzini-Mix','Dreieck-Sandwich vom feinen Toast: Thunfisch, Schinken, Vegetarisch (3 Stück)','Portion',NULL,190,5.90,'Glutein; Ei; Fisch; Milch',1,1),
  (9443,'fingerfood','Mini-Sliders','Miniburger Rind & Vegan-Variante (2 Stück)','Portion',NULL,160,6.90,'Glutein; Sesam',1,1),
  (9444,'fingerfood','Flammkuchen-Sticks','Ofen-frisch mit Zwiebel-Sahne (Dip beiliegend)','Portion',NULL,150,5.50,'Glutein; Milch',1,1),
  (9445,'fingerfood','Nachos mit Cheese-Dip','Maischips, Käse-Dip, Salsa','Portion',NULL,200,5.90,'Käse (Laktose); Senf',1,1),
  (9446,'fingerfood','Chicken Nuggets','Knusprig paniert, Dip der Wahl (6 Stück)','Portion',NULL,180,5.90,'Glutein; Ei',1,1),
  (9447,'fingerfood','Käse-Kroketten','Goldbraun frittiert, Kräuterdip (4 Stück)','Portion',NULL,160,5.50,'Glutein; Käse; Ei',1,1),
  (9448,'fingerfood','Mini-Wraps','Hähnchen-Curry oder Kichererbsen-Hummus (2 Rollen)','Portion',NULL,210,6.50,'Glutein; Senf',1,1),
  (9449,'fingerfood','Ofen-Pommes mit Dip','Kräuter-Ofenkartoffeln, Knoblauch- oder Kräuter dip','Portion',NULL,220,4.90,'Senf',1,1),
  (9450,'fingerfood','Brezel-Sticks mit Obazda','Laugen-Brezelstangen, bayerischer Aufstrich','Portion',NULL,170,5.50,'Glutein; Käse (Laktose)',1,1),
  (9451,'fingerfood','Cheese-Croquettes','Käse-Kroketten à la française (3 Stück)','Portion',NULL,150,5.90,'Glutein; Käse; Ei',1,1),
  (9452,'fingerfood','Saison-Small-Plates','Staffelung nach Spielplan/Saison (Wahl vor Ort)','Portion',NULL,250,7.90,'variabel – siehe Aushang',1,1);

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `target_group`)
SELECT 'Lounge Signature', 'Luxury-Lounge-Paket: Platz in einer Luxury Lounge + Auswahl unserer Bar-Spritzer/Cocktails plus Fingerfood-Platte. Buchbar zu Pärchensitz-Loge in Saal Gold/Platin.', 'special', NULL, 1, 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Lounge Signature');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `target_group`)
SELECT 'Premiere Complete', 'Komplettpaket für Premiere-Events in der Luxury Lounge: reservierter Lounge-Sitz, Small Plates & Fingerfood à Wahl, Softdrinks oder Alkoholfrei-Alternative aus der Bar — rundum-sorglos beim Filmpremieren-Abend.', 'event', NULL, 1, 'erwachsene'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Premiere Complete');

INSERT INTO `specials` (`name`, `description`, `category`, `film_id`, `is_active`, `target_group`)
SELECT 'Fingerfood-&-Spritzer-Abend', 'Entspannter Bar-Abend: 2 Fingerfood-Sets aus der Bar + 2 Spritzer/Cocktails nach Wahl. Auch als Add-on zu Lounge-Buchungen kombinierbar.', 'special', NULL, 1, 'alle'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `specials` WHERE `name` = 'Fingerfood-&-Spritzer-Abend');

INSERT IGNORE INTO `news` (`id`, `category`, `title_de`, `text_de`, `title_en`, `text_en`, `published_at`, `valid_until`, `is_active`) VALUES
(6001, 'Premiere', 'Premiere: „Avatar – Fire and Ash“',
 'Am 17.12.2026 startet die neue Avatar-Generation bei uns in allen Sälen – inkl. IMAX-Loge und Vorab-Vorpremieren-Showtimes. Ticket-Vorverkauf läuft!',
 'Premiere: "Avatar – Fire and Ash"',
 'The new Avatar generation starts 17 Dec 2026 in all our halls – including IMAX and preview screenings. Pre-sale is running now!',
 NOW() - INTERVAL 3 DAY, NULL, 1),
(6002, 'Programm', 'Neue Filme im Programm: RRR & Perfect Days',
 'Zwei Highlights unserer internationalen Reihe sind jetzt im Programm: das indische Epopee-Duo „RRR“ (OV) und Wim Wenders’ “Perfect Days” (OV, Japan). Beide Filme laufen mit deutschen und englischen Trailern.',
 'New in our program: RRR & Perfect Days',
 'Two highlights of our international series are now showing: the Indian epic duo "RRR" (OV) and Wim Wenders'' "Perfect Days" (OV, Japanese). Both with German and English trailers.',
 NOW() - INTERVAL 14 DAY, NULL, 1),
(6003, 'Special', 'Winter-Specials: Preview-Vorpremieren',
 'Sehen Sie die neuen Highlights einige Tage vor dem offiziellen Start – exklusive Preview-Vorpremieren in der Violett-Lounge und im IMAX. Kombi-Tickets mit Popcorn & Getränk verfügbar.',
 'Winter specials: preview screenings',
 'See the new highlights several days before the official release – exclusive preview screenings in the Violet lounge and IMAX. Combo tickets with popcorn & drink available.',
 NOW() - INTERVAL 30 DAY, NULL, 1),
(6004, 'Programm', 'Mittwochs-Überraschung erweitert',
 'Ab sofort gibt es jeden Mittwoch einen Überraschungsfilm – 1× Popcorn und 1× Getränk für nur 5,60 €. Die Filmbekanntgabe erfolgt kurz vor Showtime am Einlass (keep it surprising!).',
 'Wednesday surprise expanded',
 'From now on, every Wednesday features a surprise film – 1× popcorn and 1× drink for only €5.60. The title is revealed shortly before showtime at the door (keep it surprising!).',
 NOW() - INTERVAL 120 DAY, NULL, 1),
(6005, 'Haus', 'Logen-Sanierung abgeschlossen',
 'Die Logen (Gold & Platin) wurden komplett saniert: neue Polster, besseres Klimakonzept und eigene Eingangszone. Buchungen sind wie gewohnt möglich – Logen-Preise inklusive Pärchensitzen.',
 'Lounge renovation completed',
 'The lounges (Gold & Platinum) have been fully renovated: new upholstery, a better climate concept and a private entrance zone. Bookings as usual – lounge prices include couple seats.',
 NOW() - INTERVAL 240 DAY, NULL, 1),
(6006, 'Haus', 'CINEHAUS nach Umbau wieder geöffnet',
 'Vor zwei Jahren haben wir nach dem großen Umbau wieder geöffnet: 9 Säle (inkl. IMAX & 2 Lounge), neues Designsystem und barrierefreier Ausbau. Danke an alle Gäste für die Unterstützung!',
 'CINEHAUS reopened after renovation',
 'Two years ago we reopened after the major renovation: 9 halls (incl. IMAX & 2 lounges), a new design system and accessibility upgrades. Thank you to all our guests for the support!',
 NOW() - INTERVAL 730 DAY, NULL, 1),
(6007, 'Special', 'Halloween-Special Night (abgelaufen)',
 'Diese Special Night war auf den 31.10. begrenzt und ist öffentlich nicht mehr sichtbar – im Admin-Interface→News-Bereich bleibt der Eintrag mit Status „abgelaufen“ erhalten (Archiv-Funktion).',
 'Halloween special night (expired)',
 'This special night was limited to 31 Oct and is no longer visible publicly – in the admin area the entry remains with status "expired" (archive function).',
 NOW() - INTERVAL 330 DAY, CURRENT_DATE - INTERVAL 30 DAY, 1);

INSERT IGNORE INTO `reviews` (`id`, `name`, `mail`, `text`, `status`) VALUES
(7001, 'Anna Beispiel', 'anna.beispiel@example.org',
 'Tolles Saalbild und bequeme Pärchensitze – kommen gerne wieder!', 'approved'),
(7002, 'Bernd Müller', 'bernd.mueller@example.org',
 'Die Preview-Vorpremiere war der Hit; Popcorn ist im Kino nun einmal etwas teuer.', 'approved'),
(7003, 'Carla Schmidt', 'carla.schmidt@example.org',
 'Kombi-Paket super einfach gebaut, der Gutschein flutscht im Checkout weg.', 'approved');

INSERT IGNORE INTO `film_series` (`id`, `name`, `description`) VALUES
  (1, 'The Godfather', 'Francis Ford Coppolas Mafia-Epos um die Familie Corleone (1972–1990).'),
  (2, 'The Dark Knight Trilogy', 'Christopher Nolans Batman-Trilogie (2005–2012).'),
  (3, 'Back to the Future', 'Robert Zemeckis'' Zeitreise-Trilogie mit Marty McFly & Doc Brown (1985–1990).'),
  (4, 'The Matrix', 'Die Wachowski-Science-Fiction-Saga um Neo und die Simulation (1999–2021).'),
  (5, 'Jurassic Park', 'Die Dinosaurier-Saga von Jurassic Park bis Jurassic World (1993–2022).'),
  (6, 'Star Wars', 'Die Weltraum-Saga von George Lucas – von der Originaltrilogie bis zu den neuen Serien (1977–).'),
  (7, 'Pirates of the Caribbean', 'Disneys Piraten-Franchise um Captain Jack Sparrow (2003–2017).'),
  (8, 'Toy Story', 'Pixars Animationsreihe um Woody, Buzz Lightyear und die Spielzeuge (1995–).'),
  (9, 'The Hunger Games', 'Die dystopische Saga um Panem und die Hungerspiele nach Suzanne Collins (2012–).'),
  (10, 'Spider-Man', 'Die Spider-Man-Filme des Marvel Cinematic Universe mit Tom Holland (2017–).');
