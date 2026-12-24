-- ---------------------------------------------------------------------------
-- CINEHAUS – Rev. 44: ARCHIVE SEED 06 – 15 REVIEWS/COMMENTS
-- Linked to valid Film + Benutzer (FKs from 03), with rating and timestamp.
-- Idempotent: UPSERT on PK id 10001–10015.
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `cinodamenDB`;

-- Rev. 46 (M4): seeded demo reviews are explicitly approved (Status column).
INSERT INTO `gaestebuch`
 (`id`,`name`,`mail`,`text`,`ID_Film`,`ID_Benutzer`,`Bewertung`,`Erstellt`,`Status`) VALUES
 (10001,'Max Mitglied','max.mitglied@example.org','Oppenheimer ist ein intensives, dreistündiges Kinoerlebnis – die IMAX-Vorstellung war atemberaubend. Klare Empfehlung!',51,503,5,DATE_SUB(NOW(), INTERVAL 3 DAY),'approved'),
 (10002,'Lisa Langzeit','lisa.langzeit@example.org','Der Pate bleibt für mich der ultimative Mafiafilm. Die restaurierte Fassung auf der großen Leinwand war ein Fest.',33,504,5,DATE_SUB(NOW(), INTERVAL 5 DAY),'approved'),
 (10003,'Karl Kostenlos','karl.kostenlos@example.org','Barbie war witzig und bunt, aber für meinen Geschmack etwas zu lang. Trotzdem ein netter Abend.',52,505,3,DATE_SUB(NOW(), INTERVAL 8 DAY),'approved'),
 (10004,'Peter Parkplatz','peter.parkplatz@cinehaus.local','Gladiator II liefert spektakuläre Arenakämpfe. Ton und Bild im Saal Rot waren erstklassig.',12,501,4,DATE_SUB(NOW(), INTERVAL 10 DAY),'approved'),
 (10005,'Sabine Service','sabine.service@cinehaus.local','Moana 2 hat die Kinder begeistert – schöne Musik und liebevolle Animation. Familienkino, wie es sein soll.',13,502,4,DATE_SUB(NOW(), INTERVAL 12 DAY),'approved'),
 (10006,'Max Mitglied','max.mitglied@example.org','The Matrix auf großer Leinwand: die grüne Code-Welt wirkt heute noch genauso visionär. Ein Muss!',48,503,5,DATE_SUB(NOW(), INTERVAL 14 DAY),'approved'),
 (10007,'Lisa Langzeit','lisa.langzeit@example.org','Citizen Kane als Klassiker im Archiv-Programm – die Tiefenschärfe und Erzählweise sind bis heute beeindruckend.',31,504,4,DATE_SUB(NOW(), INTERVAL 16 DAY),'approved'),
 (10008,'Karl Kostenlos','karl.kostenlos@example.org','Dune: Part Two ist optisch überwältigend. Die Wüstenszenen und der Soundtrack bleiben lange im Kopf.',57,505,4,DATE_SUB(NOW(), INTERVAL 18 DAY),'approved'),
 (10009,'Peter Parkplatz','peter.parkplatz@cinehaus.local','Jurassic Park zurück im Kino – die Dinosaurier haben nichts von ihrem Schrecken verloren. Nostalgie pur.',47,501,5,DATE_SUB(NOW(), INTERVAL 20 DAY),'approved'),
 (10010,'Sabine Service','sabine.service@cinehaus.local','Zootopia 2 ist charmant und klug – die Gesellschaftskritik funktioniert für Groß und Klein.',15,502,4,DATE_SUB(NOW(), INTERVAL 22 DAY),'approved'),
 (10011,'Max Mitglied','max.mitglied@example.org','Back to the Future im Doppelpack: Teil 1 bleibt zeitlos. Der DeLorean auf der Leinwand – Gänsehaut.',46,503,5,DATE_SUB(NOW(), INTERVAL 25 DAY),'approved'),
 (10012,'Lisa Langzeit','lisa.langzeit@example.org','The Dark Knight ist für mich der beste Batman-Film. Heath Ledger als Joker ist unvergesslich.',80,504,5,DATE_SUB(NOW(), INTERVAL 28 DAY),'approved'),
 (10013,'Karl Kostenlos','karl.kostenlos@example.org','Joker ist düster und intensiv. Joaquin Phoenix spielt großartig, aber der Film ist nichts für schwache Nerven.',68,505,4,DATE_SUB(NOW(), INTERVAL 30 DAY),'approved'),
 (10014,'Archive Admin','admin.archive@cinehaus.local','Parasite ist ein meisterhaftes Gesellschaftsdrama – die Wendung hat das ganze Publikum überrascht. Klassiker-Status verdient.',66,506,5,DATE_SUB(NOW(), INTERVAL 32 DAY),'approved'),
 (10015,'Peter Parkplatz','peter.parkplatz@cinehaus.local','Poor Things ist wild, surreal und wunderschön ausgestattet. Ein außergewöhnlicher Kinobesuch!',58,501,4,DATE_SUB(NOW(), INTERVAL 34 DAY),'approved')
ON DUPLICATE KEY UPDATE
 `name`=VALUES(`name`), `mail`=VALUES(`mail`), `text`=VALUES(`text`),
 `ID_Film`=VALUES(`ID_Film`), `ID_Benutzer`=VALUES(`ID_Benutzer`),
 `Bewertung`=VALUES(`Bewertung`), `Erstellt`=VALUES(`Erstellt`), `Status`=VALUES(`Status`);

SELECT
  (SELECT COUNT(*) FROM `gaestebuch` WHERE `id` BETWEEN 10001 AND 10015)        AS reviews,
  (SELECT ROUND(AVG(`Bewertung`),2) FROM `gaestebuch` WHERE `id` BETWEEN 10001 AND 10015) AS avg_rating;

SELECT '06_archive_seed_reviews OK' AS ergebnis;
