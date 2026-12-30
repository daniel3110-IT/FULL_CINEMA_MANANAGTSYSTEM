<?php

/**
 * CLI: Movie catalog expansion (Rev. 63, Pillar C).
 *
 * Call:  php dev_and_test/tes_seed/seed_movies_2026.php
 *
 * Adds 22 fictional demo films (IDs 401–422) — 12 Now Showing + 10 Upcoming —
 * with complete metadata (DE+EN title/description, genre, FSK, runtime, prices,
 * format, language, premiere date, director, year) and schedules bookable
 * showtimes for every Now Showing title (3 slots each, slot-conflict guarded).
 *
 * Idempotent: title existence check → no duplicates on re-run.
 * Poster/trailer columns stay NULL (poster generator SVG fallback applies).
 * Requires the Rev. 52+ archive columns (Regisseur, Erscheinungsjahr, is_classic).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_movies_2026.php\n");
}

require __DIR__ . '/../../app/db.php';

$pdo = pdo();
try {
    $pdo->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB-Verbindung fehlgeschlagen: ' . $t->getMessage() . "\n");
    exit(1);
}

// [ID, Titel, TitelEn, Genre, FSK, Laenge, Preis, LogenPreis, Format, Sprache,
//  Premiere, Regisseur, Jahr, Beschreibung DE, Beschreibung EN]
$filme = [
    // --- NOW SHOWING (12) — bookable showtimes -------------------------------
    [401, 'Nordlicht', 'Northern Light', 'Drama, Thriller', 12, '118 Minuten', 10.50, 13.50,
        '2D', 'DE', '2026-11-12', 'Marlene Voss', 2026,
        'Eine Kommissarin ermittelt in einem abgelegenen Küstendorf, in dem nach der Polarnacht niemand mehr schweigt.',
        'A detective investigates a remote coastal village where nobody stays silent after the polar night.'],
    [402, 'Quantum Horizon', 'Quantum Horizon', 'Sci-Fi, Abenteuer', 12, '142 Minuten', 11.50, 14.50,
        '3D', 'OV', '2026-11-20', 'Jonas Feld', 2026,
        'Ein Physiker-Team öffnet ein Tor zu einer parallelen Erde – und die andere Seite schaut zurück.',
        'A physics team opens a gate to a parallel Earth — and the other side looks back.'],
    [403, 'Die letzte Fähre', 'The Last Ferry', 'Thriller, Drama', 16, '106 Minuten', 10.00, 13.00,
        '2D', 'DE', '2026-11-27', 'Katrin Albers', 2026,
        'Auf der letzten Überfahrt einer Inselfähre verschwindet ein Passagier spurlos.',
        'On the final crossing of an island ferry, a passenger vanishes without a trace.'],
    [404, 'Schattenjäger', 'Shadow Hunters', 'Action, Fantasy', 16, '134 Minuten', 11.00, 14.00,
        '2D', 'DE', '2026-12-03', 'Deniz Yilmaz', 2026,
        'Eine uralte Gilde jagt Nachtkreaturen – bis eines ihrer Mitglieder selbst zur Gejagten wird.',
        'An ancient guild hunts night creatures — until one of its own becomes the hunted.'],
    [405, 'Planet der Stille', 'Planet of Silence', 'Sci-Fi, Mystery', 12, '121 Minuten', 10.50, 13.50,
        '2D', 'OV', '2026-12-04', 'Clara Svensson', 2026,
        'Eine Forschungsmission landet auf einem Planeten, auf dem jeder Ton verschluckt wird.',
        'A research mission lands on a planet where every sound is swallowed.'],
    [406, 'Der Uhrmacher von Prag', 'The Clockmaker of Prague', 'Drama, Historie', 6, '112 Minuten', 9.50, 12.50,
        '2D', 'DE', '2026-12-05', 'Petra Novak', 2026,
        'Prag 1912: Ein alter Uhrmacher entdeckt, dass eine seiner Uhren die Zeit anhält – für genau eine Stunde.',
        'Prague 1912: an old clockmaker discovers one of his clocks can stop time — for exactly one hour.'],
    [407, 'Neon City Blues', 'Neon City Blues', 'Krimi, Thriller', 16, '108 Minuten', 10.00, 13.00,
        '2D', 'OV', '2026-12-10', 'Marcus Chen', 2026,
        'Ein resignierter Detective folgt einer Spur durch das nächtliche Neon-Labyrinth der Großstadt.',
        'A jaded detective follows a trail through the neon labyrinth of the city at night.'],
    [408, 'Komet im Winter', 'Comet in Winter', 'Familie, Abenteuer', 6, '98 Minuten', 9.00, 12.00,
        '2D', 'DE', '2026-12-11', 'Anja Berg', 2026,
        'Drei Geschwister entdecken über den Winterferien einen Kometen – und ein Geheimnis im Schnee.',
        'Three siblings discover a comet during winter holidays — and a secret hidden in the snow.'],
    [409, 'Flüsternde Wälder', 'Whispering Woods', 'Animation, Familie', 0, '92 Minuten', 8.50, 11.50,
        '3D', 'DE', '2026-12-12', 'Lukas Brandt', 2026,
        'Ein junges Reh sucht im Zauberwald nach dem Baum, der die Sprache der Tiere träumt.',
        'A young deer searches the enchanted forest for the tree that dreams the language of animals.'],
    [410, 'Der letzte Kurier', 'The Last Courier', 'Action, Thriller', 16, '117 Minuten', 10.50, 13.50,
        '2D', 'DE', '2026-12-15', 'Sofia Marchetti', 2026,
        'Ein Kurier soll ein Paket durch die halbe Stadt bringen – verfolgt von drei Organisationen.',
        'A courier must deliver a parcel across town — pursued by three organisations.'],
    [411, 'Sternenstaub', 'Stardust', 'Drama, Romance', 6, '104 Minuten', 9.50, 12.50,
        '2D', 'DE', '2026-12-16', 'Elena Roth', 2026,
        'Zwei Sternenbeobachter begegnen sich alljährlich auf derselben Sternwarte – und diesmal ändert sich alles.',
        'Two stargazers meet at the same observatory every year — and this time everything changes.'],
    [412, 'Küstenwache: Sturmflut', 'Coast Guard: Storm Surge', 'Action, Drama', 12, '110 Minuten', 10.00, 13.00,
        '2D', 'DE', '2026-12-18', 'Hendrik Ohlsen', 2026,
        'Bei einer Jahrhundert-Sturmflut kämpft ein Küstenwachen-Team um die letzte Rettungsfahrt.',
        'During a once-in-a-century storm surge, a coast guard team fights for one last rescue.'],
    // --- UPCOMING / COMING SOON (10) — future premiere dates ------------------
    [413, 'Drachenchronik', 'Dragon Chronicles', 'Fantasy, Abenteuer', 12, '138 Minuten', 11.50, 14.50,
        '3D', 'OV', '2027-01-14', 'Rebecca Shaw', 2027,
        'Ein Waisenmädchen findet ein Drachenei – und gerät zwischen zwei verfeindete Königreiche.',
        'An orphan girl finds a dragon egg — and lands between two warring kingdoms.'],
    [414, 'Die zweite Erde', 'Second Earth', 'Sci-Fi', 12, '149 Minuten', 11.50, 14.50,
        '2D', 'OV', '2027-02-04', 'Tom Akerlund', 2027,
        'Die Menschheit kolonisiert einen neuen Planeten – bis die ersten Siedler'
        . ' eine Botschaft der Vorbesitzer finden.',
        'Humanity colonises a new planet — until the first settlers find a message from its former owners.'],
    [415, 'Mitternachtszug nach Marseille', 'Midnight Train to Marseille',
        'Thriller, Drama', 16, '123 Minuten', 10.00, 13.00,
        '2D', 'DE', '2027-02-18', 'Claire Dubois', 2027,
        'Zwei Fremde im Nachtzug werden Zeugen eines Verbrechens, das offiziell nie passiert ist.',
        'Two strangers on the night train witness a crime that officially never happened.'],
    [416, 'Professor Pinguin 2', 'Professor Penguin 2', 'Animation, Familie', 0, '88 Minuten', 8.50, 11.50,
        '3D', 'DE', '2027-03-04', 'Mia Hartwig', 2027,
        'Der berühmteste Pinguin-Professor der Antarktis kehrt zurück – mit einer Erfindung für die ganze Welt.',
        'The Antarctic’s most famous penguin professor returns — with an invention for the whole world.'],
    [417, 'Stahl und Asche', 'Steel and Ash', 'Kriegsdrama', 16, '136 Minuten', 10.00, 13.00,
        '2D', 'DE', '2027-03-25', 'Anton Kessler', 2027,
        'Ein Sanitäter und eine Schmiedin versuchen 1944, zwischen den Fronten ein Dorf zu retten.',
        'In 1944, a medic and a blacksmith try to save a village between the fronts.'],
    [418, 'Das Haus am Moor', 'The House on the Moor', 'Horror, Mystery', 16, '101 Minuten', 10.00, 13.00,
        '2D', 'DE', '2027-04-08', 'Ines Falk', 2027,
        'Eine Familie erbt ein Haus am Moor – und mit ihm ein Zimmer, das auf keiner Bauzeichnung steht.',
        'A family inherits a house on the moor — and a room that appears on no floor plan.'],
    [419, 'Rhythmus der Straße', 'Rhythm of the Street', 'Musik, Drama', 6, '115 Minuten', 9.50, 12.50,
        '2D', 'DE', '2027-04-22', 'Jamal Okafor', 2027,
        'Eine junge Musikerin bespielt die U-Bahnhöfe der Stadt und wird von einem Produzenten entdeckt.',
        'A young musician performs in the city’s subway stations and is discovered by a producer.'],
    [420, 'Zeitdiebe', 'Time Thieves', 'Komödie, Sci-Fi', 6, '107 Minuten', 9.50, 12.50,
        '2D', 'DE', '2027-05-06', 'Felix Kramer', 2027,
        'Drei chaotische Kleinganoven stehlen versehentlich eine Zeitmaschine –'
        . ' und stehen jetzt vor Ihrem sechsten Montag.',
        'Three chaotic small-time crooks accidentally steal a time machine — and now face their sixth Monday.'],
    [421, 'Im Auge des Orkans', 'Eye of the Storm', 'Abenteuer, Thriller', 12, '126 Minuten', 10.50, 13.50,
        '2D', 'OV', '2027-05-20', 'Nora Lindqvist', 2027,
        'Ein Segler sticht mitten in einen Hurrikan, um seine Crew zu retten – das Auge wird zur Falle.',
        'A sailor heads into a hurricane to save his crew — the eye becomes a trap.'],
    [422, 'Der Garten der Erinnerung', 'The Garden of Memory', 'Drama', 0, '109 Minuten', 9.50, 12.50,
        '2D', 'DE', '2027-06-10', 'Yuki Tanaka', 2027,
        'Eine Botanikerin pflegt den Garten ihrer Großmutter – und jede Pflanze wächst mit einer Erinnerung.',
        'A botanist tends her grandmother’s garden — and every plant grows with a memory.'],
];

// --- Insert + showtime scheduling ---------------------------------------------
$findeFilm = $pdo->prepare('SELECT film_id FROM films WHERE title = ?');
$insFilm = $pdo->prepare(
    'INSERT INTO films (film_id, title, title_en, genre, age_rating, duration, price, loge_price, is_active,
                       description, description_en, format, language, premiere_date, director,
                       release_year, is_classic)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, 0)'
);
$pruefeSlot = $pdo->prepare(
    'SELECT COUNT(*) FROM screenings WHERE hall_id = ? AND date = ? AND screening_time = ?'
);
$insVo = $pdo->prepare(
    'INSERT INTO screenings (date, screening_time, hall_id, film_id) VALUES (?, ?, ?, ?)'
);
$hatVo = $pdo->prepare('SELECT COUNT(*) FROM screenings WHERE film_id = ?');

$heute = new DateTimeImmutable('today');
$termine = [[1, '17:00'], [3, '20:15'], [6, '18:30']];
$saalRotation = [1, 2, 7, 1, 2, 4, 3, 5, 6, 2, 1, 7];

$neu = 0;
$vorhanden = 0;
$vorstellungen = 0;
try {
    foreach ($filme as $i => $f) {
        [$id, $titel, $titelEn, $genre, $fsk, $laenge, $preis, $logen, $format, $sprache,
            $premiere, $regie, $jahr, $beschreibung, $beschreibungEn] = $f;
        $findeFilm->execute([$titel]);
        $existiert = $findeFilm->fetchColumn();
        if ($existiert !== false) {
            $filmId = (int)$existiert;
            $vorhanden++;
            printf("Film „%s“ existiert bereits (#%d).\n", $titel, $filmId);
        } else {
            $insFilm->execute([
                $id, $titel, $titelEn, $genre, $fsk, $laenge, $preis, $logen,
                $beschreibung, $beschreibungEn, $format, $sprache, $premiere, $regie, $jahr,
            ]);
            $filmId = $id;
            $neu++;
            printf("Film „%s“ angelegt (#%d).\n", $titel, $filmId);
        }
        // Showtimes for Now Showing only (premiere <= today) when none exist yet.
        if ((new DateTimeImmutable($premiere)) > $heute) {
            continue;
        }
        $hatVo->execute([$filmId]);
        if ((int)$hatVo->fetchColumn() > 0) {
            continue;
        }
        foreach ($termine as $j => [$plusTage, $uhrzeit]) {
            $datum = $heute->modify('+' . $plusTage . ' days')->format('Y-m-d');
            $saal = $saalRotation[($i + $j) % count($saalRotation)];
            $pruefeSlot->execute([$saal, $datum, $uhrzeit . ':00']);
            if ((int)$pruefeSlot->fetchColumn() > 0) {
                continue;                             // Saal belegt → überspringen
            }
            $insVo->execute([$datum, $uhrzeit . ':00', $saal, $filmId]);
            $vorstellungen++;
        }
    }
} catch (PDOException $e) {
    fwrite(STDERR, 'seed_movies_2026: ' . $e->getMessage() . "\n"
        . "Hinweis: Rev.-52/63-Schema fehlt? -> sudo mariadb -u root < app/sql/cinehausdb.sql\n");
    exit(1);
}

// --- Zusammenfassung ----------------------------------------------------------
printf("\n--- seed_movies_2026 abgeschlossen ---\n");
printf("Neu: %d · vorhanden: %d · neue Vorstellungen: %d\n", $neu, $vorhanden, $vorstellungen);
$katalog = (int)$pdo->query(
    'SELECT COUNT(*) FROM films WHERE film_id BETWEEN 401 AND 422 AND is_active = 1'
)->fetchColumn();
$kommend = (int)$pdo->query(
    'SELECT COUNT(*) FROM films WHERE film_id BETWEEN 401 AND 422 AND premiere_date > CURDATE()'
)->fetchColumn();
printf(
    "Katalog 401–422: %d aktiv (%d kommend / %d jetzt im Programm).\n",
    $katalog,
    $kommend,
    $katalog - $kommend
);
echo "Poster: Platzhalter-SVG-Fallback (PosterUrl leer) – optional: php app/tools/fetch_posters.php\n";

