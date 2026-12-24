-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 44: ARCHIVE SEED 04 – FILM SERIES + EXPANDED CATALOG
-- Idempotent: explicit IDs + INSERT IGNORE (re-run = 0 duplicates, 0 errors).
-- Ranges: running 11–15 · upcoming 16–20 · classics 31–50 · past 51–80 ·
--         franchise completions 81–93 · screenings 100–120.
-- Import after 03_archive_migration.sql.
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `cinodamenDB`;

-- 1) Film series / franchises -------------------------------------------------
INSERT IGNORE INTO `FilmReihe` (`ID_Reihe`, `Name`, `Beschreibung`) VALUES
  (1, 'The Godfather', 'Francis Ford Coppolas Mafia-Epos um die Familie Corleone (1972–1990).'),
  (2, 'The Dark Knight Trilogy', 'Christopher Nolans Batman-Trilogie (2005–2012).'),
  (3, 'Back to the Future', 'Robert Zemeckis'' Zeitreise-Trilogie mit Marty McFly & Doc Brown (1985–1990).'),
  (4, 'The Matrix', 'Die Wachowski-Science-Fiction-Saga um Neo und die Simulation (1999–2021).'),
  (5, 'Jurassic Park', 'Die Dinosaurier-Saga von Jurassic Park bis Jurassic World (1993–2022).');

-- 2) Currently running (Aktiv=1) – real recent releases ---------------------
INSERT IGNORE INTO `Film`
 (`ID_Film`,`Titel`,`Genre`,`FSK`,`Laenge`,`LogenPreis`,`Preis`,`Aktiv`,`Beschreibung`,`Format`,`Sprache`,`Premiere`,`PosterUrl`,`TitelEn`,`BeschreibungEn`,`is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`) VALUES
 (11,'Wicked: Part Two','Fantasy, Musical',6,'137 Minuten',14,10,1,'Die Fortsetzung des Musical-Epos: Elphaba und Glinda ringen um Freundschaft und die Zukunft von Oz.','2D','DE','2025-11-21',NULL,'Wicked: Part Two',NULL,0,NULL,NULL,2025,'Jon M. Chu'),
 (12,'Gladiator II','Action, Drama',16,'148 Minuten',15,11,1,'Lucius betritt die Arena Roms – ein neues Kapitel im Schatten des großen Maximus.','2D','DE','2024-11-14',NULL,'Gladiator II',NULL,0,NULL,NULL,2024,'Ridley Scott'),
 (13,'Moana 2','Animation, Abenteuer',6,'100 Minuten',13,9,1,'Moana segelt erneut über den Ozean und begegnet neuen Inseln und alten Legenden.','2D','DE','2024-11-28',NULL,'Moana 2',NULL,0,NULL,NULL,2024,'David Derrick Jr.'),
 (14,'Beetlejuice Beetlejuice','Komödie, Fantasy',12,'105 Minuten',13,9.5,1,'Der Poltergeist kehrt zurück – skurriler Spaß mit der Familie Deetz.','2D','DE','2024-09-05',NULL,'Beetlejuice Beetlejuice',NULL,0,NULL,NULL,2024,'Tim Burton'),
 (15,'Zootopia 2','Animation, Komödie',6,'108 Minuten',13,9,1,'Judy Hopps und Nick Wilde ermitteln erneut im multikulturellen Zootopia.','2D','DE','2025-11-26',NULL,'Zootopia 2',NULL,0,NULL,NULL,2025,'Jared Bush');

-- 3) Upcoming (Aktiv=1, premiere in the future) ------------------------------
INSERT IGNORE INTO `Film`
 (`ID_Film`,`Titel`,`Genre`,`FSK`,`Laenge`,`LogenPreis`,`Preis`,`Aktiv`,`Beschreibung`,`Format`,`Sprache`,`Premiere`,`PosterUrl`,`TitelEn`,`BeschreibungEn`,`is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`) VALUES
 (16,'The Batman – Part II','Action, Krimi',16,'130 Minuten',15,11,1,'Bruce Wayne kehrt als Dunkler Ritter zurück – Matt Reeves setzt sein Gotham fort.','2D','OV','2027-10-01',NULL,'The Batman – Part II',NULL,0,NULL,NULL,2027,'Matt Reeves'),
 (17,'Avengers: Secret Wars','Action, Sci-Fi',12,'160 Minuten',16,12,1,'Das Multiversum kollidiert – das nächste Avengers-Großereignis.','2D','OV','2027-05-07',NULL,'Avengers: Secret Wars',NULL,0,NULL,NULL,2027,'Destin Daniel Cretton'),
 (18,'Spider-Man: Beyond the Spider-Verse','Animation, Action',12,'140 Minuten',15,11,1,'Miles Morales'' animiertes Multiversum-Abenteuer findet sein Finale.','2D','OV','2027-06-04',NULL,'Spider-Man: Beyond the Spider-Verse',NULL,0,NULL,NULL,2027,'Joaquim dos Santos'),
 (19,'The Super Mario Galaxy Movie','Animation, Abenteuer',6,'105 Minuten',13,9,1,'Mario und Luigi brechen zu einer galaktischen Reise auf.','2D','DE','2027-04-02',NULL,'The Super Mario Galaxy Movie',NULL,0,NULL,NULL,2027,'Aaron Horvath'),
 (20,'Shrek 5','Animation, Komödie',6,'110 Minuten',13,9,1,'Das Märchen-Universum kehrt zurück – Shrek, Esel und Fiona in neuen Abenteuern.','2D','DE','2027-07-09',NULL,'Shrek 5',NULL,0,NULL,NULL,2027,'Walt Dohrn');

-- 4a) Classics 31–40 (Aktiv=0, is_classic=1) ---------------------------------
INSERT IGNORE INTO `Film`
 (`ID_Film`,`Titel`,`Genre`,`FSK`,`Laenge`,`LogenPreis`,`Preis`,`Aktiv`,`Beschreibung`,`Format`,`Sprache`,`Premiere`,`PosterUrl`,`TitelEn`,`BeschreibungEn`,`is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`) VALUES
 (31,'Citizen Kane','Drama',12,'119 Minuten',12,9,0,'Orson Welles'' Meisterwerk um Aufstieg und Fall des Medienmoguls Charles Foster Kane.','2D','DE','1941-05-01',NULL,'Citizen Kane',NULL,1,NULL,NULL,1941,'Orson Welles'),
 (32,'Casablanca','Drama, Romanze',12,'102 Minuten',12,9,0,'Klassische Liebesgeschichte im Marokko des Zweiten Weltkriegs.','2D','DE','1942-11-26',NULL,'Casablanca',NULL,1,NULL,NULL,1942,'Michael Curtiz'),
 (33,'The Godfather','Drama, Krimi',16,'175 Minuten',12,9,0,'Der Mafia-Klassiker um Don Vito Corleone und den Aufstieg seines Sohnes Michael.','2D','DE','1972-03-24',NULL,'The Godfather',NULL,1,NULL,NULL,1972,'Francis Ford Coppola'),
 (34,'The Godfather Part II','Drama, Krimi',16,'200 Minuten',12,9,0,'Fortsetzung als Parallelmontage aus Michaels Herrschaft und Vitos Jugend.','2D','DE','1974-12-20',NULL,'The Godfather Part II',NULL,1,NULL,NULL,1974,'Francis Ford Coppola'),
 (35,'Schindler''s List','Drama, Historie',12,'195 Minuten',12,9,0,'Steven Spielbergs ergreifende Geschichte um Oskar Schindler und den Holocaust.','2D','DE','1993-12-15',NULL,'Schindler''s List',NULL,1,NULL,NULL,1993,'Steven Spielberg'),
 (36,'Pulp Fiction','Krimi, Drama',16,'154 Minuten',12,9,0,'Quentin Tarantinos verschachtelte Kult-Geschichten aus Los Angeles.','2D','DE','1994-10-14',NULL,'Pulp Fiction',NULL,1,NULL,NULL,1994,'Quentin Tarantino'),
 (37,'The Shawshank Redemption','Drama',12,'142 Minuten',12,9,0,'Hoffnung und Freundschaft hinter den Mauern von Shawshank.','2D','DE','1994-10-14',NULL,'The Shawshank Redemption',NULL,1,NULL,NULL,1994,'Frank Darabont'),
 (38,'Forrest Gump','Drama, Komödie',12,'142 Minuten',12,9,0,'Tom Hanks als Forrest Gump – eine Reise durch die amerikanische Geschichte.','2D','DE','1994-07-06',NULL,'Forrest Gump',NULL,1,NULL,NULL,1994,'Robert Zemeckis'),
 (39,'Psycho','Horror, Thriller',16,'109 Minuten',12,9,0,'Alfred Hitchcocks legendärer Thriller um das Bates Motel.','2D','DE','1960-09-08',NULL,'Psycho',NULL,1,NULL,NULL,1960,'Alfred Hitchcock'),
 (40,'2001: A Space Odyssey','Sci-Fi',12,'149 Minuten',12,9,0,'Stanley Kubricks visionäres Weltraum-Epos über Menschheit und Künstliche Intelligenz.','2D','DE','1968-04-03',NULL,'2001: A Space Odyssey',NULL,1,NULL,NULL,1968,'Stanley Kubrick');

-- 4b) Classics 41–50 (Aktiv=0, is_classic=1) ---------------------------------
INSERT IGNORE INTO `Film`
 (`ID_Film`,`Titel`,`Genre`,`FSK`,`Laenge`,`LogenPreis`,`Preis`,`Aktiv`,`Beschreibung`,`Format`,`Sprache`,`Premiere`,`PosterUrl`,`TitelEn`,`BeschreibungEn`,`is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`) VALUES
 (41,'The Wizard of Oz','Fantasy, Musical',0,'102 Minuten',12,9,0,'Dorothy und ihr Hund Toto auf dem gelben Ziegelsteinweg nach Oz.','2D','DE','1939-08-25',NULL,'The Wizard of Oz',NULL,1,NULL,NULL,1939,'Victor Fleming'),
 (42,'Gone with the Wind','Drama, Romanze',12,'238 Minuten',12,9,0,'Das Südstaaten-Epos um Scarlett O''Hara und Rhett Butler.','2D','DE','1939-12-15',NULL,'Gone with the Wind',NULL,1,NULL,NULL,1939,'Victor Fleming'),
 (43,'Star Wars: Episode IV – A New Hope','Sci-Fi, Abenteuer',12,'121 Minuten',12,9,0,'Der Beginn der Star-Wars-Saga: Luke Skywalker gegen das Imperium.','2D','DE','1977-05-25',NULL,'Star Wars: Episode IV – A New Hope',NULL,1,NULL,NULL,1977,'George Lucas'),
 (44,'Raiders of the Lost Ark','Abenteuer, Action',12,'115 Minuten',12,9,0,'Indiana Jones auf der Jagd nach der Bundeslade.','2D','DE','1981-06-12',NULL,'Raiders of the Lost Ark',NULL,1,NULL,NULL,1981,'Steven Spielberg'),
 (45,'E.T. the Extra-Terrestrial','Sci-Fi, Familie',6,'115 Minuten',12,9,0,'Ein Junge freundet sich mit einem gestrandeten Alien an – E.T. phone home.','2D','DE','1982-06-11',NULL,'E.T. the Extra-Terrestrial',NULL,1,NULL,NULL,1982,'Steven Spielberg'),
 (46,'Back to the Future','Sci-Fi, Komödie',12,'116 Minuten',12,9,0,'Marty McFly reist mit Doc Browns DeLorean in die Vergangenheit.','2D','DE','1985-07-03',NULL,'Back to the Future',NULL,1,NULL,NULL,1985,'Robert Zemeckis'),
 (47,'Jurassic Park','Sci-Fi, Abenteuer',12,'127 Minuten',12,9,0,'Steven Spielbergs Dinosaurier-Abenteuer auf Isla Nublar.','2D','DE','1993-06-11',NULL,'Jurassic Park',NULL,1,NULL,NULL,1993,'Steven Spielberg'),
 (48,'The Matrix','Sci-Fi, Action',16,'136 Minuten',12,9,0,'Neo entdeckt die Wahrheit hinter der Simulation – der Sci-Fi-Klassiker.','2D','DE','1999-03-31',NULL,'The Matrix',NULL,1,NULL,NULL,1999,'Lana Wachowski'),
 (49,'Fight Club','Drama, Thriller',16,'139 Minuten',12,9,0,'David Finchers Kultfilm über Konsum, Identität und den ersten Club.','2D','DE','1999-10-15',NULL,'Fight Club',NULL,1,NULL,NULL,1999,'David Fincher'),
 (50,'Goodfellas','Drama, Krimi',16,'146 Minuten',12,9,0,'Martin Scorseses Mafia-Epos um Henry Hill und die Welt der Gangster.','2D','DE','1990-09-19',NULL,'Goodfellas',NULL,1,NULL,NULL,1990,'Martin Scorsese');

-- 4c) Past / Archive 51–65 (Aktiv=0, is_classic=0) ---------------------------
INSERT IGNORE INTO `Film`
 (`ID_Film`,`Titel`,`Genre`,`FSK`,`Laenge`,`LogenPreis`,`Preis`,`Aktiv`,`Beschreibung`,`Format`,`Sprache`,`Premiere`,`PosterUrl`,`TitelEn`,`BeschreibungEn`,`is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`) VALUES
 (51,'Oppenheimer','Drama, Historie',12,'180 Minuten',13,10,0,'Christopher Nolans Biopic um den Physiker J. Robert Oppenheimer und die Atombombe.','2D','DE','2023-07-20',NULL,NULL,NULL,0,NULL,NULL,2023,'Christopher Nolan'),
 (52,'Barbie','Komödie, Fantasy',6,'114 Minuten',13,9.5,0,'Greta Gerwigs pinke Fantasy-Komödie um Barbie und Ken in der realen Welt.','2D','DE','2023-07-20',NULL,NULL,NULL,0,NULL,NULL,2023,'Greta Gerwig'),
 (53,'Everything Everywhere All at Once','Sci-Fi, Komödie',16,'139 Minuten',13,10,0,'Multiversum-Chaos um eine Waschsalon-Besitzerin – Oscar-Abräumer 2023.','2D','DE','2022-03-25',NULL,NULL,NULL,0,NULL,NULL,2022,'Daniel Kwan'),
 (54,'Top Gun: Maverick','Action, Drama',12,'130 Minuten',14,10.5,0,'Maverick kehrt als Ausbilder zurück – actiongeladenes Flieger-Drama.','2D','DE','2022-05-27',NULL,NULL,NULL,0,NULL,NULL,2022,'Joseph Kosinski'),
 (55,'The Batman','Action, Krimi',16,'176 Minuten',14,10.5,0,'Robert Pattinson als düsterer Detektiv-Batman in Matt Reeves'' Gotham.','2D','DE','2022-03-04',NULL,NULL,NULL,0,NULL,NULL,2022,'Matt Reeves'),
 (56,'No Time to Die','Action, Thriller',12,'163 Minuten',14,10.5,0,'Daniel Craigs letzter Auftritt als James Bond.','2D','DE','2021-10-08',NULL,NULL,NULL,0,NULL,NULL,2021,'Cary J. Fukunaga'),
 (57,'Dune: Part Two','Sci-Fi, Abenteuer',12,'166 Minuten',14,11,0,'Paul Atreides verbündet sich mit den Fremen – Denis Villeneuves Wüsten-Epos.','2D','DE','2024-03-01',NULL,NULL,NULL,0,NULL,NULL,2024,'Denis Villeneuve'),
 (58,'Poor Things','Fantasy, Drama',16,'141 Minuten',13,10,0,'Yorgos Lanthimos'' skurrile Emanzipationsgeschichte um Bella Baxter.','2D','DE','2023-12-08',NULL,NULL,NULL,0,NULL,NULL,2023,'Yorgos Lanthimos'),
 (59,'The Holdovers','Drama, Komödie',12,'133 Minuten',13,9.5,0,'Alexander Paynes warmherziger Winterfilm über einen grantigen Lehrer.','2D','DE','2023-11-10',NULL,NULL,NULL,0,NULL,NULL,2023,'Alexander Payne'),
 (60,'Killers of the Flower Moon','Drama, Krimi',16,'206 Minuten',14,10,0,'Scorsese erzählt von Mord und Betrug im Osage-Reservat.','2D','DE','2023-10-20',NULL,NULL,NULL,0,NULL,NULL,2023,'Martin Scorsese'),
 (61,'Spider-Man: No Way Home','Action, Fantasy',12,'148 Minuten',14,10.5,0,'Das Multiversum öffnet sich – Spider-Man trifft frühere Gegner.','2D','DE','2021-12-16',NULL,NULL,NULL,0,NULL,NULL,2021,'Jon Watts'),
 (62,'The Whale','Drama',16,'117 Minuten',13,9.5,0,'Darren Aronofskys intimes Drama um einen Mann und seine Tochter.','2D','DE','2022-12-09',NULL,NULL,NULL,0,NULL,NULL,2022,'Darren Aronofsky'),
 (63,'The Fabelmans','Drama',6,'151 Minuten',13,9.5,0,'Steven Spielbergs autobiografische Geschichte über die Liebe zum Kino.','2D','DE','2022-11-11',NULL,NULL,NULL,0,NULL,NULL,2022,'Steven Spielberg'),
 (64,'John Wick: Chapter 4','Action, Thriller',18,'169 Minuten',14,11,0,'Keanu Reeves kehrt für das bislang größte Kapitel der John-Wick-Saga zurück.','2D','DE','2023-03-24',NULL,NULL,NULL,0,NULL,NULL,2023,'Chad Stahelski'),
 (65,'Avatar: The Way of Water','Sci-Fi, Abenteuer',12,'192 Minuten',14,11,0,'James Camerons Rückkehr nach Pandora – die Familie Sully im Wasserreich.','2D','DE','2022-12-16',NULL,NULL,NULL,0,NULL,NULL,2022,'James Cameron');

-- 4d) Past / Archive 66–80 (Aktiv=0, is_classic=0) ---------------------------
INSERT IGNORE INTO `Film`
 (`ID_Film`,`Titel`,`Genre`,`FSK`,`Laenge`,`LogenPreis`,`Preis`,`Aktiv`,`Beschreibung`,`Format`,`Sprache`,`Premiere`,`PosterUrl`,`TitelEn`,`BeschreibungEn`,`is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`) VALUES
 (66,'Parasite','Drama, Thriller',16,'132 Minuten',13,10,0,'Bong Joon-hos Oscar-Gewinner über Klassenunterschiede in Seoul.','2D','DE','2019-05-30',NULL,NULL,NULL,0,NULL,NULL,2019,'Bong Joon-ho'),
 (67,'1917','Krieg, Drama',12,'119 Minuten',13,10,0,'Sam Mendes'' packendes Epos in einer scheinbar endlosen Einstellung.','2D','DE','2019-12-25',NULL,NULL,NULL,0,NULL,NULL,2019,'Sam Mendes'),
 (68,'Joker','Drama, Thriller',16,'122 Minuten',13,10,0,'Joaquin Phoenix als Arthur Fleck – die Ursprungsgeschichte des Jokers.','2D','DE','2019-10-04',NULL,NULL,NULL,0,NULL,NULL,2019,'Todd Phillips'),
 (69,'Knives Out','Krimi, Komödie',12,'130 Minuten',13,10,0,'Rian Johnsons cleverer Whodunit um Detektiv Benoit Blanc.','2D','DE','2019-11-27',NULL,NULL,NULL,0,NULL,NULL,2019,'Rian Johnson'),
 (70,'Arrival','Sci-Fi, Drama',12,'116 Minuten',13,9.5,0,'Denis Villeneuves Science-Fiction-Drama über Sprache und Zeit.','2D','DE','2016-11-11',NULL,NULL,NULL,0,NULL,NULL,2016,'Denis Villeneuve'),
 (71,'Interstellar','Sci-Fi, Abenteuer',12,'169 Minuten',14,11,0,'Christopher Nolans Reise durch Raum und Zeit auf der Suche nach einer neuen Heimat.','2D','DE','2014-11-07',NULL,NULL,NULL,0,NULL,NULL,2014,'Christopher Nolan'),
 (72,'Mad Max: Fury Road','Action, Sci-Fi',16,'120 Minuten',14,10.5,0,'George Millers furiose Wüstenjagd – ein moderner Action-Klassiker.','2D','DE','2015-05-15',NULL,NULL,NULL,0,NULL,NULL,2015,'George Miller'),
 (73,'Blade Runner 2049','Sci-Fi, Drama',16,'164 Minuten',14,10.5,0,'Denis Villeneuves Neon-Noir über Replikanten und Identität.','2D','DE','2017-10-06',NULL,NULL,NULL,0,NULL,NULL,2017,'Denis Villeneuve'),
 (74,'La La Land','Musical, Drama',0,'128 Minuten',13,9.5,0,'Damien Chazelles Liebeserklärung an Hollywood, Jazz und die Liebe.','2D','DE','2016-12-09',NULL,NULL,NULL,0,NULL,NULL,2016,'Damien Chazelle'),
 (75,'Whiplash','Drama, Musik',12,'107 Minuten',13,9.5,0,'Ein junger Schlagzeuger und sein gnadenloser Lehrer – kompromisslose Musik.','2D','DE','2014-10-10',NULL,NULL,NULL,0,NULL,NULL,2014,'Damien Chazelle'),
 (76,'The Grand Budapest Hotel','Komödie, Abenteuer',12,'100 Minuten',13,9.5,0,'Wes Andersons verspieltes Märchen um Concierge Gustave H.','2D','DE','2014-03-28',NULL,NULL,NULL,0,NULL,NULL,2014,'Wes Anderson'),
 (77,'Inception','Sci-Fi, Thriller',12,'148 Minuten',14,10.5,0,'Traumdiebe, verschachtelte Ebenen und ein Kreisel – Nolan-Klassiker.','2D','DE','2010-07-16',NULL,NULL,NULL,0,NULL,NULL,2010,'Christopher Nolan'),
 (78,'Tenet','Sci-Fi, Thriller',12,'150 Minuten',14,10.5,0,'Christopher Nolans Zeit-invertierendes Agenten-Puzzle.','2D','DE','2020-08-27',NULL,NULL,NULL,0,NULL,NULL,2020,'Christopher Nolan'),
 (79,'Dunkirk','Krieg, Drama',12,'106 Minuten',13,10,0,'Nolans intensive Rekonstruktion der Evakuierung von Dünkirchen.','2D','DE','2017-07-21',NULL,NULL,NULL,0,NULL,NULL,2017,'Christopher Nolan'),
 (80,'The Dark Knight','Action, Krimi',16,'152 Minuten',14,11,0,'Christian Bale als Batman gegen Heath Ledgers Joker – Nolans Meisterwerk.','2D','DE','2008-07-18',NULL,NULL,NULL,0,NULL,NULL,2008,'Christopher Nolan');

-- 5) Franchise completions (Aktiv=0) ----------------------------------------
INSERT IGNORE INTO `Film`
 (`ID_Film`,`Titel`,`Genre`,`FSK`,`Laenge`,`LogenPreis`,`Preis`,`Aktiv`,`Beschreibung`,`Format`,`Sprache`,`Premiere`,`PosterUrl`,`TitelEn`,`BeschreibungEn`,`is_classic`,`series_id`,`series_order`,`Erscheinungsjahr`,`Regisseur`) VALUES
 (81,'The Godfather Part III','Drama, Krimi',16,'162 Minuten',12,9,0,'Der Abschluss der Corleone-Saga – Michael sucht Vergebung.','2D','DE','1990-12-25',NULL,NULL,NULL,0,1,3,1990,'Francis Ford Coppola'),
 (82,'Batman Begins','Action, Krimi',12,'140 Minuten',13,10,0,'Christopher Nolans Neustart: Bruce Waynes Weg zum Batman.','2D','DE','2005-06-15',NULL,NULL,NULL,0,2,1,2005,'Christopher Nolan'),
 (83,'The Dark Knight Rises','Action, Krimi',12,'165 Minuten',13,10,0,'Batman stellt sich Bane – das Finale der Nolan-Trilogie.','2D','DE','2012-07-20',NULL,NULL,NULL,0,2,3,2012,'Christopher Nolan'),
 (84,'Back to the Future Part II','Sci-Fi, Komödie',12,'108 Minuten',12,9,0,'Marty reist in die Zukunft – und muss die Gegenwart retten.','2D','DE','1989-11-22',NULL,NULL,NULL,0,3,2,1989,'Robert Zemeckis'),
 (85,'Back to the Future Part III','Sci-Fi, Komödie',12,'118 Minuten',12,9,0,'Der Western-Abschluss: Marty und Doc im Wilden Westen.','2D','DE','1990-05-25',NULL,NULL,NULL,0,3,3,1990,'Robert Zemeckis'),
 (86,'The Matrix Reloaded','Sci-Fi, Action',16,'138 Minuten',13,10,0,'Neo kämpft weiter gegen die Maschinen – Zion in Gefahr.','2D','DE','2003-05-15',NULL,NULL,NULL,0,4,2,2003,'Lana Wachowski'),
 (87,'The Matrix Revolutions','Sci-Fi, Action',16,'129 Minuten',13,10,0,'Das Finale der ursprünglichen Matrix-Trilogie.','2D','DE','2003-11-05',NULL,NULL,NULL,0,4,3,2003,'Lana Wachowski'),
 (88,'The Matrix Resurrections','Sci-Fi, Action',16,'148 Minuten',13,10,0,'Neo und Trinity kehren in die Simulation zurück.','2D','DE','2021-12-22',NULL,NULL,NULL,0,4,4,2021,'Lana Wachowski'),
 (89,'The Lost World: Jurassic Park','Sci-Fi, Abenteuer',12,'129 Minuten',13,10,0,'Spielbergs Rückkehr auf die Dinosaurier-Insel.','2D','DE','1997-05-23',NULL,NULL,NULL,0,5,2,1997,'Steven Spielberg'),
 (90,'Jurassic Park III','Sci-Fi, Abenteuer',12,'92 Minuten',13,9.5,0,'Eine Rettungsmission gerät außer Kontrolle – Inselabenteuer mit Spinosaurus.','2D','DE','2001-07-18',NULL,NULL,NULL,0,5,3,2001,'Joe Johnston'),
 (91,'Jurassic World','Sci-Fi, Abenteuer',12,'124 Minuten',14,11,0,'Der Neustart der Saga: der gezüchtete Indominus Rex bricht aus.','2D','DE','2015-06-12',NULL,NULL,NULL,0,5,4,2015,'Colin Trevorrow'),
 (92,'Jurassic World: Fallen Kingdom','Sci-Fi, Abenteuer',12,'128 Minuten',14,11,0,'Die Dinosaurier müssen evakuiert werden – und entkommen.','2D','DE','2018-06-22',NULL,NULL,NULL,0,5,5,2018,'J. A. Bayona'),
 (93,'Jurassic World: Dominion','Sci-Fi, Abenteuer',12,'147 Minuten',14,11,0,'Menschen und Dinosaurier teilen die Welt – das Finale der Saga.','2D','DE','2022-06-10',NULL,NULL,NULL,0,5,6,2022,'Colin Trevorrow');

-- 6) Assign existing classics/past entries to their franchise ----------------
UPDATE `Film` SET `series_id` = 1, `series_order` = 1 WHERE `ID_Film` = 33;  -- The Godfather
UPDATE `Film` SET `series_id` = 1, `series_order` = 2 WHERE `ID_Film` = 34;  -- The Godfather Part II
UPDATE `Film` SET `series_id` = 3, `series_order` = 1 WHERE `ID_Film` = 46;  -- Back to the Future
UPDATE `Film` SET `series_id` = 5, `series_order` = 1 WHERE `ID_Film` = 47;  -- Jurassic Park
UPDATE `Film` SET `series_id` = 4, `series_order` = 1 WHERE `ID_Film` = 48;  -- The Matrix
UPDATE `Film` SET `series_id` = 2, `series_order` = 2 WHERE `ID_Film` = 80;  -- The Dark Knight

-- 7) Screenings for currently running films (IDs 100–114, bookable) ---------
INSERT IGNORE INTO `Auffuehrung` (`ID_Auffuehrung`,`Datum`,`Uhrzeit`,`ID_Saal`,`ID_Film`,`ID_Special`) VALUES
 (100, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '18:00:00', 1, 11, NULL),
 (101, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '20:30:00', 2, 11, NULL),
 (102, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  '19:30:00', 1, 12, NULL),
 (103, DATE_ADD(CURDATE(), INTERVAL 4 DAY),  '21:00:00', 2, 12, NULL),
 (104, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '15:00:00', 3, 13, NULL),
 (105, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  '16:30:00', 3, 13, NULL),
 (106, DATE_ADD(CURDATE(), INTERVAL 2 DAY),  '20:00:00', 4, 14, NULL),
 (107, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '18:30:00', 4, 14, NULL),
 (108, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  '14:30:00', 5, 15, NULL),
 (109, DATE_ADD(CURDATE(), INTERVAL 7 DAY),  '17:00:00', 5, 15, NULL),
 (110, DATE_ADD(CURDATE(), INTERVAL 7 DAY),  '19:00:00', 7, 11, NULL),
 (111, DATE_ADD(CURDATE(), INTERVAL 6 DAY),  '22:00:00', 6, 12, NULL),
 (112, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  '11:00:00', 3, 13, NULL),
 (113, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  '21:30:00', 2, 14, NULL),
 (114, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '16:00:00', 4, 15, NULL);

-- 8) Verification -----------------------------------------------------------
SELECT
  (SELECT COUNT(*) FROM `Film` WHERE `ID_Film` BETWEEN 11 AND 93)        AS filme_11_93,
  (SELECT COUNT(*) FROM `Film` WHERE `is_classic` = 1)                   AS klassiker,
  (SELECT COUNT(*) FROM `Film` WHERE `Aktiv` = 1 AND `ID_Film` > 10)     AS aktiv_neu,
  (SELECT COUNT(*) FROM `FilmReihe`)                                     AS filmreihen;

SELECT fr.`Name`, COUNT(f.`ID_Film`) AS teile
FROM `FilmReihe` fr JOIN `Film` f ON f.`series_id` = fr.`ID_Reihe`
GROUP BY fr.`ID_Reihe`, fr.`Name`
ORDER BY fr.`ID_Reihe`;

SELECT '04_archive_seed_films OK' AS ergebnis;





