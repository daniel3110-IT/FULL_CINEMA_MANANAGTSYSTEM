-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 46 (M-5): FILM CATALOG EXPANSION SEED
--
-- Real, verified catalog data (research: Wikipedia "List of American films of
-- 2026"/"of 2027" + film infoboxes, 17.12.2026):
--   * 9 currently running films (IDs 109–117, is_active=1, US releases Mar–Nov 2026)
--   * 7 upcoming films (IDs 118–124, is_active=1, future Premieres Mar–Jun 2027)
--   * 5 franchise rows (film_series IDs 6–10): Star Wars, Pirates of the Caribbean,
--     Toy Story, The Hunger Games, Spider-Man
--   * 10 franchise completions as archive entries (IDs 125–134, is_active=0)
--   * 18 screenings for the new running films (IDs 300–317, next 18 days)
--   * 5 cast_crew personalities (IDs 1–5, DE + EN, EN falls back to original)
--
-- Idempotent: explicit IDs + INSERT IGNORE / guarded UPDATEs.
-- Import after 09_castcrew_migration.sql:
--   sudo mariadb -u root < database/seeds/dev_test/sql/10_seed_film_expansion.sql
-- note: age_rating/price/loge_price are cinema-side defaults (not from the sources).
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `cinemagsys`;

-- 1) 5 franchises (film_series IDs 6–10) -----------------------------------------
INSERT IGNORE INTO `film_series` (`id`, `name`, `description`) VALUES
  (6,  'Star Wars', 'Die Weltraum-Saga von George Lucas – von der Originaltrilogie bis zu den neuen Serien (1977–).'),
  (7,  'Pirates of the Caribbean', 'Disneys Piraten-Franchise um Captain Jack Sparrow (2003–2017).'),
  (8,  'Toy Story', 'Pixars Animationsreihe um Woody, Buzz Lightyear und die Spielzeuge (1995–).'),
  (9,  'The Hunger Games', 'Die dystopische Saga um Panem und die Hungerspiele nach Suzanne Collins (2012–).'),
  (10, 'Spider-Man', 'Die Spider-Man-Filme des Marvel Cinematic Universe mit Tom Holland (2017–).');

-- 2) Currently running new films (IDs 109–117, is_active=1) ------------------------
INSERT IGNORE INTO `films`
 (`film_id`,`title`,`genre`,`age_rating`,`duration`,`loge_price`,`price`,`is_active`,`description`,`format`,`language`,`premiere_date`,`poster_url`,`title_en`,`description_en`,`is_classic`,`series_id`,`series_order`,`release_year`,`director`) VALUES
 (109,'Spider-Man: Brand New Day','Action, Sci-Fi',12,'145 Minuten',16,12,1,'Nach dem Multiversum-Abenteuer beginnt für Peter Parker ein neuer Alltag in New York – bis eine alte Bedrohung die Stadt erschüttert.','2D','OV','2026-07-31',NULL,'Spider-Man: Brand New Day','After the multiverse adventure, Peter Parker starts fresh in New York – until an old threat shakes the city.',0,10,4,2026,'Destin Daniel Cretton'),
 (110,'The Odyssey','Abenteuer, Historie',12,'173 Minuten',16,12,1,'Christopher Nolans Verfilmung von Homers Epos: Odysseus kämpft sich nach dem Trojanischen Krieg zurück in die Heimat.','2D','OV','2026-07-17',NULL,'The Odyssey','Christopher Nolan''s adaptation of Homer''s epic: Odysseus fights his way home after the Trojan War.',0,NULL,NULL,2026,'Christopher Nolan'),
 (111,'Project Hail Mary','Sci-Fi, Abenteuer',12,'156 Minuten',15,11,1,'Ein einsamer Astronaut erwacht auf einem Raumschiff fern der Erde – und soll die Menschheit retten. Nach dem Roman von Andy Weir.','2D','OV','2026-03-20',NULL,'Project Hail Mary','A lone astronaut wakes on a spaceship far from Earth – tasked with saving humanity. Based on Andy Weir''s novel.',0,NULL,NULL,2026,'Phil Lord, Christopher Miller'),
 (112,'The Hunger Games: Sunrise on the Reaping','Sci-Fi, Action',12,'158 Minuten',15,11,1,'Die Vorgeschichte der Hungerspiele: Der junge Haymitch Abernathy kämpft im 50. Hungerspiel ums Überleben.','2D','OV','2026-11-20',NULL,'The Hunger Games: Sunrise on the Reaping','The prequel to The Hunger Games: young Haymitch Abernathy fights for survival in the 50th Games.',0,9,6,2026,'Francis Lawrence'),
 (113,'Toy Story 5','Animation, Familie',0,'102 Minuten',13,9,1,'Woody, Buzz Lightyear und die Spielzeuge kehren für ein neues Abenteuer zurück – Pixar ist wieder in der Spielzeugwelt.','2D','DE','2026-06-19',NULL,'Toy Story 5','Woody, Buzz Lightyear and the toys return for a new adventure – Pixar is back in the toy box.',0,8,5,2026,'Andrew Stanton'),
 (114,'Michael','Drama, Musik',6,'127 Minuten',14,10,1,'Antoine Fuquas Filmbiografie über Michael Jackson – mit Jaafar Jackson in der Hauptrolle.','2D','OV','2026-04-24',NULL,'Michael','Antoine Fuqua''s biographical film about Michael Jackson – starring Jaafar Jackson in the title role.',0,NULL,NULL,2026,'Antoine Fuqua'),
 (115,'The Devil Wears Prada 2','Komödie, Drama',6,'119 Minuten',14,10,1,'Miranda Priestly, Andy Sachs und Emily Charlton kehren an die Runway zurück – die Fortsetzung der Kult-Komödie von 2006.','2D','OV','2026-05-01',NULL,'The Devil Wears Prada 2','Miranda Priestly, Andy Sachs and Emily Charlton return to Runway – the sequel to the 2006 hit comedy.',0,NULL,NULL,2026,'David Frankel'),
 (116,'Verity','Thriller, Drama',16,'117 Minuten',15,11,1,'Thriller nach Colleen Hoovers Bestseller: Eine Ghostwriterin entdeckt das dunkle Geheimnis einer scheinbar perfekten Familie.','2D','OV','2026-10-02',NULL,'Verity','Thriller based on Colleen Hoover''s bestseller: a ghostwriter uncovers the dark secret of a seemingly perfect family.',0,NULL,NULL,2026,'Michael Showalter'),
 (117,'Digger','Drama, Satire',16,'129 Minuten',15,11,1,'Alejandro G. Iñárritus Satire mit Tom Cruise als rücksichtslosem Öl-Tycoon auf dem Weg nach oben.','2D','OV','2026-10-02',NULL,'Digger','Alejandro G. Iñárritu''s satire starring Tom Cruise as a ruthless oil tycoon on his way to the top.',0,NULL,NULL,2026,'Alejandro G. Iñárritu');

-- 3) Upcoming new films (IDs 118–124, is_active=1, future premiere_date in 2027) --------
-- Runtime is not published for unreleased titles → 'k. A.' (truthful, no guess).
INSERT IGNORE INTO `films`
 (`film_id`,`title`,`genre`,`age_rating`,`duration`,`loge_price`,`price`,`is_active`,`description`,`format`,`language`,`premiere_date`,`poster_url`,`title_en`,`description_en`,`is_classic`,`series_id`,`series_order`,`release_year`,`director`) VALUES
 (118,'The Surgeon','Thriller',16,'92 Minuten',15,11,1,'Thriller von Roshan Sethi mit Michelle Yeoh – Premiere beim Toronto International Film Festival 2026.','2D','OV','2027-04-02',NULL,'The Surgeon','Thriller by Roshan Sethi starring Michelle Yeoh – premiered at the 2026 Toronto International Film Festival.',0,NULL,NULL,2027,'Roshan Sethi'),
 (119,'Romy and Michele 2','Komödie',6,'k. A.',13,9,1,'Die Fortsetzung der Kult-Komödie von 1997 – mit Mira Sorvino und Lisa Kudrow zurück an der High-School-Reunion.','2D','OV','2027-04-08',NULL,'Romy and Michele 2','The sequel to the 1997 cult comedy – Mira Sorvino and Lisa Kudrow return for another reunion.',0,NULL,NULL,2027,'Tim Federle'),
 (120,'Panic Carefully','Thriller',16,'k. A.',15,11,1,'Sam Esmails Thriller mit Julia Roberts und Eddie Redmayne: Ein maskierter Cyber-Terrorist versetzt die Welt in Angst.','2D','OV','2027-04-09',NULL,'Panic Carefully','Sam Esmail''s thriller with Julia Roberts and Eddie Redmayne: a masked cyber-terrorist holds the world in fear.',0,NULL,NULL,2027,'Sam Esmail'),
 (121,'Not Alone','Animation, Familie',0,'k. A.',13,9,1,'Illuminations animierte Sci-Fi-Komödie: Zwei Erfinder bauen die erste pflanzenbetriebene Rakete – und treffen drei gestrandete Aliens.','2D','DE','2027-04-16',NULL,'Not Alone','Illumination''s animated sci-fi comedy: two inventors build the first plant-powered rocket – and meet three stranded aliens.',0,NULL,NULL,2027,'Eric Guillon, Claire Dodgson, Jonathan del Val'),
 (122,'The Hole','Thriller',16,'k. A.',15,11,1,'Psychothriller von Kim Jee-woon nach dem Roman von Pyun Hye-young – mit Theo James und Hoyeon.','2D','OV','2027-06-25',NULL,'The Hole','Psychological thriller by Kim Jee-woon based on Pyun Hye-young''s novel – starring Theo James and Hoyeon.',0,NULL,NULL,2027,'Kim Jee-woon'),
 (123,'The Summer I Turned Pretty: The Movie','Romanze, Drama',6,'k. A.',13,9,1,'Jenny Hans Kinofilm zur erfolgreichen Serie – mit Lola Tung, Christopher Briney und Gavin Casalegno.','2D','OV','2027-06-30',NULL,'The Summer I Turned Pretty: The Movie','Jenny Han''s feature film based on the hit series – starring Lola Tung, Christopher Briney and Gavin Casalegno.',0,NULL,NULL,2027,'Jenny Han'),
 (124,'Godzilla x Kong: Supernova','Action, Sci-Fi',12,'k. A.',16,12,1,'MonsterVerse-Fortsetzung: Godzilla und Kong kehren für das nächste Kapitel zurück – mit Kaitlyn Dever und Dan Stevens.','2D','OV','2027-03-26',NULL,'Godzilla x Kong: Supernova','MonsterVerse sequel: Godzilla and Kong return for their next chapter – starring Kaitlyn Dever and Dan Stevens.',0,NULL,NULL,2027,'Grant Sputore');

-- 4) Franchise completions as archive entries (IDs 125–134, is_active=0) -----------
INSERT IGNORE INTO `films`
 (`film_id`,`title`,`genre`,`age_rating`,`duration`,`loge_price`,`price`,`is_active`,`description`,`format`,`language`,`premiere_date`,`poster_url`,`title_en`,`description_en`,`is_classic`,`series_id`,`series_order`,`release_year`,`director`) VALUES
 (125,'Star Wars: Episode V – The Empire Strikes Back','Sci-Fi, Abenteuer',12,'124 Minuten',13,10,0,'Das Imperium schlägt zurück: Luke sucht Yoda, während Darth Vader die Rebellen auf Hoth stellt.','2D','DE','1980-05-21',NULL,'Star Wars: Episode V – The Empire Strikes Back',NULL,1,6,2,1980,'Irvin Kershner'),
 (126,'Star Wars: Episode VI – Return of the Jedi','Sci-Fi, Abenteuer',12,'131 Minuten',13,10,0,'Die Rebellen wagen den entscheidenden Schlag gegen das Imperium – und Luke stellt sich dem Imperator.','2D','DE','1983-05-25',NULL,'Star Wars: Episode VI – Return of the Jedi',NULL,1,6,3,1983,'Richard Marquand'),
 (127,'Pirates of the Caribbean: The Curse of the Black Pearl','Abenteuer, Fantasy',12,'143 Minuten',14,10,0,'Captain Jack Sparrow jagt sein gestohlenes Schiff – der Auftakt der Piraten-Saga.','2D','DE','2003-07-09',NULL,'Pirates of the Caribbean: The Curse of the Black Pearl',NULL,0,7,1,2003,'Gore Verbinski'),
 (128,'Pirates of the Caribbean: Dead Man''s Chest','Abenteuer, Fantasy',12,'151 Minuten',14,10,0,'Jack Sparrow schuldet Davy Jones eine Seele – die Fortsetzung führt in die Tiefe der Meere.','2D','DE','2006-07-07',NULL,'Pirates of the Caribbean: Dead Man''s Chest',NULL,0,7,2,2006,'Gore Verbinski'),
 (129,'Toy Story','Animation, Familie',0,'81 Minuten',12,9,0,'Der erste abendfüllende Pixar-Film: Woody und Buzz Lightyear werden Freunde wider Willen.','2D','DE','1995-11-22',NULL,'Toy Story',NULL,1,8,1,1995,'John Lasseter'),
 (130,'Toy Story 3','Animation, Familie',0,'103 Minuten',13,9,0,'Andy zieht ins College – die Spielzeuge landen im Kinderheim, bevor sie heimkehren dürfen.','2D','DE','2010-06-18',NULL,'Toy Story 3',NULL,0,8,3,2010,'Lee Unkrich'),
 (131,'The Hunger Games','Sci-Fi, Action',12,'142 Minuten',14,10,0,'Katniss Everdeen meldet sich freiwillig für die Hungerspiele – der Auftakt der Saga.','2D','DE','2012-03-23',NULL,'The Hunger Games',NULL,0,9,1,2012,'Gary Ross'),
 (132,'The Hunger Games: Catching Fire','Sci-Fi, Action',12,'146 Minuten',14,10,0,'Die Sieger-Tour führt Katniss zurück in die Arena – das 75. Hungerspiel beginnt.','2D','DE','2013-11-22',NULL,'The Hunger Games: Catching Fire',NULL,0,9,2,2013,'Francis Lawrence'),
 (133,'Spider-Man: Homecoming','Action, Sci-Fi',12,'133 Minuten',14,10,0,'Der junge Peter Parker lernt, was es heißt, ein Held zu sein – Auftakt der MCU-Reihe.','2D','DE','2017-07-07',NULL,'Spider-Man: Homecoming',NULL,0,10,1,2017,'Jon Watts'),
 (134,'Spider-Man: Far From Home','Action, Sci-Fi',12,'129 Minuten',14,10,0,'Peters Klassenfahrt nach Europa wird zum Kampf gegen Mysterio.','2D','DE','2019-07-02',NULL,'Spider-Man: Far From Home',NULL,0,10,2,2019,'Jon Watts');

-- 5) Link existing classics to their new franchises (guarded, only when unset) -
UPDATE `films` SET `series_id` = 6,  `series_order` = 1 WHERE `film_id` = 43 AND `series_id` IS NULL;
UPDATE `films` SET `series_id` = 10, `series_order` = 3 WHERE `film_id` = 61 AND `series_id` IS NULL;

-- 6) Bookable screenings for the new running films (IDs 300–317) --------------
INSERT IGNORE INTO `screenings` (`screening_id`,`date`,`screening_time`,`hall_id`,`film_id`,`special_id`) VALUES
 (300, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', 1, 109, NULL),
 (301, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '21:15:00', 6, 109, NULL),
 (302, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '19:30:00', 2, 110, NULL),
 (303, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '22:00:00', 7, 110, NULL),
 (304, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '17:00:00', 3, 111, NULL),
 (305, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '20:00:00', 8, 111, NULL),
 (306, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '20:45:00', 1, 112, NULL),
 (307, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '18:15:00', 5, 112, NULL),
 (308, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:30:00', 4, 113, NULL),
 (309, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '16:45:00', 9, 113, NULL),
 (310, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '19:00:00', 2, 114, NULL),
 (311, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '21:30:00', 6, 114, NULL),
 (312, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '17:30:00', 3, 115, NULL),
 (313, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '20:00:00', 7, 115, NULL),
 (314, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '21:45:00', 5, 116, NULL),
 (315, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '22:15:00', 8, 116, NULL),
 (316, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '19:45:00', 4, 117, NULL),
 (317, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '21:00:00', 9, 117, NULL);

-- 7) 5 Cast/Crew personalities (IDs 1–5, DE + EN, name_en NULL = fallback) ------
INSERT IGNORE INTO `cast_crew`
 (`person_id`,`name`,`name_en`,`role`,`role_en`,`description`,`description_en`,`birth_year`,`country`,`is_active`) VALUES
 (1,'George Lucas',NULL,'Regie & Produktion','Director & Producer','Erfinder von Star Wars und Mitgründer von Industrial Light & Magic – Ehrengast der Star-Wars-Launch-Events.','Creator of Star Wars and co-founder of Industrial Light & Magic – guest of honour at the Star Wars launch events.',1944,'USA',1),
 (2,'Harrison Ford',NULL,'Schauspieler','Actor','Darsteller von Han Solo (Star Wars) und Indiana Jones – sein Gesicht prägt die Blockbuster der 1980er.','Played Han Solo (Star Wars) and Indiana Jones – the face of the 1980s blockbusters.',1942,'USA',1),
 (3,'Tom Holland',NULL,'Schauspieler','Actor','Hauptdarsteller der Spider-Man-Reihe im Marvel Cinematic Universe – von Homecoming (2017) bis Brand New Day (2026).','Lead actor of the MCU Spider-Man series – from Homecoming (2017) to Brand New Day (2026).',1996,'Großbritannien',1),
 (4,'Johnny Depp',NULL,'Schauspieler','Actor','Verkörperte Captain Jack Sparrow in Pirates of the Caribbean – Stargast der Piraten-Reihe.','Played Captain Jack Sparrow in Pirates of the Caribbean – guest star of the franchise.',1963,'USA',1),
 (5,'Tom Hanks',NULL,'Schauspieler / Synchronstimme','Actor / Voice','Die Stimme von Woody in Toy Story und mehrfacher Oscar-Preisträger.','The voice of Woody in Toy Story and multiple Academy Award winner.',1956,'USA',1);

-- 8) films links (film_id, person_id, ordering) ---------------------------------
INSERT IGNORE INTO `film_cast_crew` (`film_id`,`person_id`,`sort_order`) VALUES
 (43,1,0),(125,1,0),(126,1,0),
 (43,2,0),(125,2,0),(126,2,0),
 (109,3,0),(61,3,0),(133,3,0),(134,3,0),
 (127,4,0),(128,4,0),
 (113,5,0),(129,5,0),(130,5,0);

-- 9) event links (only when a Star Wars specials exists; 0 rows otherwise) ------
INSERT IGNORE INTO `special_cast_crew` (`special_id`, `person_id`, `sort_order`)
SELECT sp.id, 1, 0 FROM `specials` sp WHERE sp.name LIKE 'Star Wars%' ORDER BY sp.id LIMIT 1;
INSERT IGNORE INTO `special_cast_crew` (`special_id`, `person_id`, `sort_order`)
SELECT sp.id, 2, 0 FROM `specials` sp WHERE sp.name LIKE 'Star Wars%' ORDER BY sp.id LIMIT 1;

-- 10) Verification SELECTs (expected: 16 / 5 / 5 / 15 / 18) --------------------
SELECT COUNT(*) AS films_109_124 FROM `films` WHERE `film_id` BETWEEN 109 AND 124;               -- expect 16
SELECT COUNT(*) AS new_franchises FROM `film_series` WHERE `id` BETWEEN 6 AND 10;           -- expect 5
SELECT COUNT(*) AS personalities FROM `cast_crew` WHERE `person_id` BETWEEN 1 AND 5;             -- expect 5
SELECT COUNT(*) AS film_links FROM `film_cast_crew` WHERE `person_id` BETWEEN 1 AND 5;            -- expect 15
SELECT COUNT(*) AS screenings_300_317 FROM `screenings`
 WHERE `screening_id` BETWEEN 300 AND 317;                                                    -- expect 18
SELECT '10_seed_film_expansion OK' AS ergebnis;
