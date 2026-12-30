<?php

/**
 * CLI: Filmangebot erweitern (Rev. 14, Kundenwunsch).
 *
 * Aufruf:  php dev_and_test/tes_seed/seed_films.php
 *
 * Idempotently (title check) adds new films:
 *   - Upcoming/Premieren (Zukunftsstarts, VORABVERKAUF)
 *   - International/Foreign-Language-Filme (OV, fremdsprachig)
 * and schedules screenings for each new film (hall rotation without
 * double bookings), additionally:
 *   - a preview screening (Special 1) BEFORE the premiere
 *   - Wednesday surprise screenings (Special 4) with foreign-language films
 *
 * Poster/Trailer NICHT hier – danach aufrufen:
 *   php app/tools/fetch_posters.php
 *
 * New code deliberately uses native PDO (pdo()) already – model for
 * replacing the former compatibility shim (now pdo()).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_films.php\n");
}

require __DIR__ . '/../../app/db.php';

$pdo = pdo();

/**
 * Neue Filme: [Titel, Genre, FSK, Laenge, Preis, LogenPreis, Format, Sprache,
 *              premiere (null = already running), description]
 */
$neueFilme = [
    // --- Upcoming / Premieren (Zukunft) -----------------------------------
    ['Dune: Part Three', 'Sci-Fi', 12, '166 Minuten', 11.50, 14.50, '2D', 'OV', '2026-12-18',
     'Das finale Kapitel der Dune-Saga: Paul Atreides stellt sich seinem Schicksal'
     . ' und verbündet sich mit den Fremen gegen das Kaiserhaus. (Premiere 18.12.2026 – Vorverkauf läuft)'],
    ['Avengers: Doomsday', 'Action', 12, '145 Minuten', 11.00, 14.00, '3D', 'OV', '2026-12-24',
     'Neues Team, neue Bedrohung: Die verbliebenen Helden stellen sich einer Macht,'
     . ' die selbst Thanos fürchten ließ. (Premiere 24.12.2026)'],
    ['Star Wars: Starfighter', 'Action', 12, '130 Minuten', 10.50, 13.50, '2D', 'OV', '2027-05-28',
     'Ein mutiger Pilot und eine mysteriöse Kraft-Fähigkeit ziehen ihn in ein neues'
     . ' Galaxie-Abenteuer. (Premiere Mai 2027)'],

    // --- International / fremdsprachig (OV) --------------------------------
    ['All Quiet on the Western Front', 'Kriegsdrama', 16, '147 Minuten', 9.50, 12.00, '2D', 'OV', null,
     'Der oskarprämierte Antikriegsfilm nach Erich Maria Remarques Roman –'
     . ' die Generation im Schützengraben (OV mit Untertiteln).'],
    ['Anatomy of a Fall', 'Drama', 12, '152 Minuten', 9.50, 12.00, '2D', 'OV', null,
     'Goldener Löwe in Cannes: Gerichtsdrama über Wahrheit und Sprache –'
     . ' zärtlich, kühl, brillant (französisch, OV).'],
    ['Parasite', 'Thriller', 15, '133 Minuten', 9.00, 11.50, '2D', 'OV', null,
     'Oscar-Bester Film: Eine Familie schleicht sich in das Haus reicher Neureicher –'
     . ' grenzenlose Klassengesellschaft (koreanisch, OV).'],
    ['RRR', 'Action', 16, '182 Minuten', 9.00, 11.50, '2D', 'OV', null,
     'Das indische Epopee-Doppelporträt zweier Revolutionäre – epische Kampfszenen,'
     . ' Tanz und Phantasie (Telugu, OV).'],
    ['Perfect Days', 'Drama', 0, '124 Minuten', 8.50, 11.00, '2D', 'OV', null,
     'Wim Wenders’ Ode an die Schönheit im Alltag: ein Reinigungsbeamter in Tokio'
     . ' und seine kleinen Rituale (japanisch, OV).'],
];
// Spieltermine: [PlusTage ab Basis, Uhrzeit] + Saal-Rotation (ohne Lounge).
$termineTemplate = [[1, '15:30'], [1, '18:00'], [3, '20:30'], [5, '16:00'], [8, '19:00'], [10, '17:30'], [12, '20:00']];
$saalRotation    = [1, 2, 4, 3, 5, 6, 7, 2, 1, 4];

$findeFilm     = $pdo->prepare('SELECT film_id FROM films WHERE title = ?');
$insertFilm    = $pdo->prepare(
    'INSERT INTO films (title, genre, age_rating, duration, price, loge_price, is_active, description,
                       format, language, premiere_date)
     VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)'
);
$pruefeSlot   = $pdo->prepare('SELECT COUNT(*) FROM screenings WHERE hall_id = ? AND date = ? AND screening_time = ?');
$insertVo     = $pdo->prepare('INSERT INTO screenings (date, screening_time, hall_id, film_id, special_id) VALUES (?, ?, ?, ?, ?)');
$hatVorstellungen = $pdo->prepare('SELECT COUNT(*) FROM screenings WHERE film_id = ?');

/** Slot free? then insert. @return bool whether inserted. */
$legeVo = static function (string $datum, string $uhrzeit, int $saal, int $film, ?int $special) use ($pruefeSlot, $insertVo): bool {
    $pruefeSlot->execute([$saal, $datum, $uhrzeit]);
    if ((int)$pruefeSlot->fetchColumn() > 0) {
        return false;   // Saal schon belegt → überspringen
    }
    $insertVo->execute([$datum, $uhrzeit . ':00', $saal, $film, $special]);
    return true;
};

$eingefuegt = 0;
$uebersprungen = 0;

foreach ($neueFilme as $idx => [$titel, $genre, $fsk, $laenge, $preis, $logen, $format, $sprache, $premiere, $beschreibung]) {
    $findeFilm->execute([$titel]);
    $zeile = $findeFilm->fetch();
    if ($zeile !== false) {
        $idFilm = (int)$zeile['film_id'];
        $uebersprungen++;
        printf("Film „%s“ existiert bereits (#%d).\n", $titel, $idFilm);
    } else {
        $insertFilm->execute([$titel, $genre, $fsk, $laenge, $preis, $logen, $beschreibung, $format, $sprache, $premiere]);
        $idFilm = (int)$pdo->lastInsertId();
        $eingefuegt++;
        printf("Film „%s“ angelegt (#%d%s).", $titel, $idFilm, $premiere !== null ? ' Premiere ' . $premiere : '');
    }

    // Only schedule screenings when none exist for the film yet.
    $hatVorstellungen->execute([$idFilm]);
    if ((int)$hatVorstellungen->fetchColumn() === 0) {
        // For a future premiere: schedule only from the premiere day.
        $basis = new DateTimeImmutable('today');
        if ($premiere !== null) {
            $pDate = new DateTimeImmutable($premiere);
            if ($pDate > $basis) {
                $basis = $pDate;
            }
        }
        $saalIdx = $idx % count($saalRotation);
        foreach ($termineTemplate as [$plusTage, $uhrzeit]) {
            $datum = $basis->modify('+' . $plusTage . ' days')->format('Y-m-d');
            $saal  = $saalRotation[($saalIdx + $plusTage) % count($saalRotation)];
            $legeVo($datum, $uhrzeit, $saal, $idFilm, null);
        }
        echo " Vorstellungen geplant.\n";
    }

    // Preview screening (Special 1) for premiere films BEFORE the start.
    if ($premiere !== null) {
        $preview = (new DateTimeImmutable($premiere))->modify('-2 days');
        if (
            $preview > new DateTimeImmutable('today')
            && $legeVo($preview->format('Y-m-d'), '19:30', 7, $idFilm, 1)
        ) {
            printf("  + Preview-Vorpremieren-Showtime am %s (Saal Violett).\n", $preview->format('d.m.Y'));
        }
    }
}

// Wednesday surprise screenings (Special 4) with foreign-language films.
$ueerraschungsFilme = ['Parasite', 'RRR', 'Perfect Days'];
$mitwoche = new DateTimeImmutable('next wednesday');
foreach ($ueerraschungsFilme as $i => $ut) {
    $findeFilm->execute([$ut]);
    $zeile = $findeFilm->fetch();
    if ($zeile === false) {
        continue;
    }
    $datum = $mitwoche->modify('+' . (7 * $i) . ' days')->format('Y-m-d');
    if ($legeVo($datum, '20:00', 6, (int)$zeile['film_id'], 4)) {
        printf("Mittwochs-Überraschung: „%s“ am %s (Saal Türkis).\n", $ut, $datum);
    }
}

printf(
    "\nFertig: %d neue Filme eingefügt, %d existierten bereits.\n"
     . "Jetzt Poster/Trailer nachladen:  php app/tools/fetch_posters.php\n",
    $eingefuegt,
    $uebersprungen
);
