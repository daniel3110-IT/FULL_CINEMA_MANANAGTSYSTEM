<?php

/**
 * CLI: Movie archive, classics & curated collections seed (Rev. 63, Pillar D).
 *
 * Call:  php dev_and_test/tes_seed/seed_archive_collections.php
 *
 * Adds (idempotent, title/name checks — no fixed IDs required to resolve):
 *   20 classics   (is_classic = 1, Aktiv = 1)  — IDs 501–520
 *   10 archive    (is_classic = 0, Aktiv = 0)  — IDs 521–530
 *   8 curated collections (FilmKollektion 1–8) + KollektionFilm links
 *   (theme weeks, genre series, Oscar winners, 4K restorations, family matinee).
 *
 * Collection links resolve film titles against the live Film table, so the
 * script is safe to run standalone; links to missing titles (e.g. films from
 * seed_movies_2026.php) are skipped gracefully.
 * Requires the Rev. 52 archive columns + the Rev. 63 FilmKollektion tables.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_archive_collections.php\n");
}

require __DIR__ . '/../../app/db.php';

$pdo = pdo();
try {
    $pdo->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB-Verbindung fehlgeschlagen: ' . $t->getMessage() . "\n");
    exit(1);
}

// [ID, Titel, Jahr, Regisseur, Genre, FSK, Laenge, Sprache, isClassic, Aktiv]
$filme = [
    // --- 20 CLASSICS (is_classic = 1, Aktiv = 1) -----------------------------
    [501, 'Psycho', 1960, 'Alfred Hitchcock', 'Horror, Thriller', 16, '109 Minuten', 'OV', 1, 1],
    [502, '2001: A Space Odyssey', 1968, 'Stanley Kubrick', 'Sci-Fi', 12, '149 Minuten', 'OV', 1, 1],
    [503, 'The Godfather Part II', 1974, 'Francis Ford Coppola', 'Drama, Krimi', 16, '202 Minuten', 'OV', 1, 1],
    [504, 'Jaws', 1975, 'Steven Spielberg', 'Thriller', 16, '124 Minuten', 'OV', 1, 1],
    [505, 'Taxi Driver', 1976, 'Martin Scorsese', 'Drama', 16, '114 Minuten', 'OV', 1, 1],
    [506, 'Star Wars: Episode IV – A New Hope', 1977, 'George Lucas',
        'Sci-Fi, Abenteuer', 6, '121 Minuten', 'OV', 1, 1],
    [507, 'Alien', 1979, 'Ridley Scott', 'Horror, Sci-Fi', 16, '117 Minuten', 'OV', 1, 1],
    [508, 'Blade Runner', 1982, 'Ridley Scott', 'Sci-Fi', 16, '117 Minuten', 'OV', 1, 1],
    [509, 'E.T.', 1982, 'Steven Spielberg', 'Familie, Sci-Fi', 6, '115 Minuten', 'OV', 1, 1],
    [510, 'Scarface', 1983, 'Brian De Palma', 'Krimi, Drama', 18, '170 Minuten', 'OV', 1, 1],
    [511, 'Back to the Future', 1985, 'Robert Zemeckis', 'Sci-Fi, Komödie', 6, '116 Minuten', 'OV', 1, 1],
    [512, 'Die Hard', 1988, 'John McTiernan', 'Action', 16, '132 Minuten', 'OV', 1, 1],
    [513, 'Goodfellas', 1990, 'Martin Scorsese', 'Krimi, Drama', 16, '146 Minuten', 'OV', 1, 1],
    [514, 'Jurassic Park', 1993, 'Steven Spielberg', 'Abenteuer, Sci-Fi', 12, '127 Minuten', 'OV', 1, 1],
    [515, 'Pulp Fiction', 1994, 'Quentin Tarantino', 'Krimi, Drama', 16, '154 Minuten', 'OV', 1, 1],
    [516, 'The Shawshank Redemption', 1994, 'Frank Darabont', 'Drama', 12, '142 Minuten', 'OV', 1, 1],
    [517, 'Braveheart', 1995, 'Mel Gibson', 'Historie, Drama', 16, '178 Minuten', 'OV', 1, 1],
    [518, 'Titanic', 1997, 'James Cameron', 'Drama, Romance', 12, '194 Minuten', 'OV', 1, 1],
    [519, 'Fight Club', 1999, 'David Fincher', 'Drama, Thriller', 16, '139 Minuten', 'OV', 1, 1],
    [520, 'Gladiator', 2000, 'Ridley Scott', 'Historie, Action', 16, '155 Minuten', 'OV', 1, 1],
    // --- 10 ARCHIVE (is_classic = 0, Aktiv = 0 — not in daily rotation) ------
    [521, 'The Italian Job', 1969, 'Peter Collinson', 'Krimi, Komödie', 12, '99 Minuten', 'OV', 0, 0],
    [522, 'Close Encounters of the Third Kind', 1977, 'Steven Spielberg', 'Sci-Fi', 12, '135 Minuten', 'OV', 0, 0],
    [523, 'The Blues Brothers', 1980, 'John Landis', 'Komödie, Musik', 12, '133 Minuten', 'OV', 0, 0],
    [524, 'Das Boot', 1981, 'Wolfgang Petersen', 'Kriegsdrama', 16, '149 Minuten', 'DE', 0, 0],
    [525, 'The Karate Kid', 1984, 'John G. Avildsen', 'Drama, Sport', 6, '126 Minuten', 'OV', 0, 0],
    [526, 'Stand by Me', 1986, 'Rob Reiner', 'Abenteuer, Drama', 12, '89 Minuten', 'OV', 0, 0],
    [527, 'Home Alone', 1990, 'Chris Columbus', 'Komödie, Familie', 6, '103 Minuten', 'OV', 0, 0],
    [528, "Schindler's List", 1993, 'Steven Spielberg', 'Drama, Historie', 12, '195 Minuten', 'OV', 0, 0],
    [529, 'Forrest Gump', 1994, 'Robert Zemeckis', 'Drama', 12, '142 Minuten', 'OV', 0, 0],
    [530, 'Der bewegte Mann', 1994, 'Sönke Wortmann', 'Komödie', 12, '93 Minuten', 'DE', 0, 0],
];

// --- Film inserts (title-guarded) --------------------------------------------
$findeFilm = $pdo->prepare('SELECT film_id FROM films WHERE title = ?');
$insFilm = $pdo->prepare(
    'INSERT INTO films (film_id, title, genre, age_rating, duration, price, loge_price, is_active,
                       description, format, language, premiere_date, director,
                       release_year, is_classic)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'2D\', ?, ?, ?, ?, ?)'
);

$neu = 0;
$vorhanden = 0;
try {
    foreach ($filme as [$id, $titel, $jahr, $regie, $genre, $fsk, $laenge, $sprache,
        $isClassic, $aktiv]) {
        $findeFilm->execute([$titel]);
        if ($findeFilm->fetchColumn() !== false) {
            $vorhanden++;
            continue;
        }
        $beschreibung = $isClassic
            ? sprintf('Restaurierter Klassiker von %s (%d) – exklusiv in der CineHAUS-Klassiker-Reihe.', $regie, $jahr)
            : sprintf('Archivfilm von %s (%d) – nicht mehr im laufenden Programm.', $regie, $jahr);
        $insFilm->execute([
            $id, $titel, $genre, $fsk, $laenge,
            $isClassic ? 9.50 : 9.00, $isClassic ? 12.50 : 12.00,
            $aktiv, $beschreibung, $sprache,
            sprintf('%d-01-01', $jahr), $regie, $jahr, $isClassic,
        ]);
        $neu++;
    }
} catch (PDOException $e) {
    fwrite(STDERR, 'seed_archive_collections: ' . $e->getMessage() . "\n"
        . "Hinweis: Rev.-52/63-Schema fehlt? -> sudo mariadb -u root < app/sql/cinehausdb.sql\n");
    exit(1);
}
printf("Archiv/Klassiker: %d neu, %d bereits vorhanden.\n", $neu, $vorhanden);

// --- 8 curated collections + film links ---------------------------------------
// [ID, Name, NameEn, Typ, Beschreibung, BeschreibungEn, [Filmtitel …]]
$kollektionen = [
    [1, '70er Kult-Klassiker', '70s Cult Classics', 'theme_week',
        'Die prägendsten Filme der Siebziger – von Psychothriller bis Weltraum-Epos.',
        'The most influential films of the 1970s – from psychological thriller to space epic.',
        ['Psycho', '2001: A Space Odyssey', 'The Godfather Part II', 'Jaws', 'Taxi Driver',
            'Star Wars: Episode IV – A New Hope', 'Alien', 'Close Encounters of the Third Kind']],
    [2, '80er Blockbuster', '80s Blockbusters', 'genre_series',
        'Action, Sci-Fi und Kultkomödien der Achtziger in einer Reihe.',
        'Action, sci-fi and cult comedies of the 1980s in one series.',
        ['Blade Runner', 'E.T.', 'Scarface', 'Back to the Future', 'Die Hard',
            'The Blues Brothers', 'Das Boot', 'The Karate Kid']],
    [3, '90er Meisterwerke', '90s Masterpieces', 'genre_series',
        'Großes Kino der Neunziger – preisgekrönt und unvergessen.',
        'Great cinema of the nineties – award-winning and unforgettable.',
        ['Goodfellas', 'Pulp Fiction', 'The Shawshank Redemption', 'Braveheart', 'Fight Club',
            'Forrest Gump', "Schindler's List", 'Der bewegte Mann']],
    [4, 'Oscar-Gewinner', 'Academy Award Winners', 'oscar_winners',
        'Die besten Filme des Jahres – ausgezeichnet mit dem Oscar.',
        'The best films of their year – honoured with the Academy Award.',
        ['The Godfather Part II', 'The Shawshank Redemption', 'Titanic', 'Gladiator',
            'Forrest Gump', 'Braveheart', "Schindler's List"]],
    [5, '4K-Restaurierungen', '4K Restorations', 'restored_4k',
        'Klassiker in neuem Glanz – aufwendig restaurierte Fassungen.',
        'Classics in new splendour – meticulously restored versions.',
        ['2001: A Space Odyssey', 'Blade Runner', 'Alien', 'Jaws', 'Back to the Future',
            'Jurassic Park', 'Pulp Fiction']],
    [6, 'Sci-Fi Saga Marathon', 'Sci-Fi Saga Marathon', 'genre_series',
        'Von Kubrick bis Spielberg – die große Science-Fiction-Reihe.',
        'From Kubrick to Spielberg – the grand science fiction series.',
        ['2001: A Space Odyssey', 'Star Wars: Episode IV – A New Hope', 'Alien', 'Blade Runner',
            'E.T.', 'Jurassic Park', 'Close Encounters of the Third Kind']],
    [7, 'Horror Night', 'Horror Night', 'theme_week',
        'Gänsehaut garantiert – die Horror-Reihe für lange Kinonächte.',
        'Guaranteed goosebumps – the horror series for long cinema nights.',
        ['Psycho', 'Alien', 'Jaws', 'Das Haus am Moor']],
    [8, 'Familien-Matinee', 'Family Matinee', 'special_event',
        'Der Filmnachmittag für die ganze Familie – altersgerecht und unterhaltsam.',
        'The film afternoon for the whole family – age-appropriate and entertaining.',
        ['E.T.', 'Jurassic Park', 'Home Alone', 'The Karate Kid', 'Flüsternde Wälder',
            'Komet im Winter', 'Professor Pinguin 2']],
];

$findeKoll = $pdo->prepare('SELECT collection_id FROM film_collections WHERE name = ?');
$insKoll = $pdo->prepare(
    'INSERT INTO film_collections (collection_id, name, name_en, description,
                                 description_en, type, is_active)
     VALUES (?, ?, ?, ?, ?, ?, 1)'
);
$insLink = $pdo->prepare(
    'INSERT IGNORE INTO collection_films (collection_id, film_id, sort_order) VALUES (?, ?, ?)'
);
$kollNeu = 0;
$linksGesamt = 0;
try {
    foreach ($kollektionen as [$id, $name, $nameEn, $typ, $besch, $beschEn, $titelListe]) {
        $findeKoll->execute([$name]);
        $kollId = $findeKoll->fetchColumn();
        if ($kollId === false) {
            $insKoll->execute([$id, $name, $nameEn, $besch, $beschEn, $typ]);
            $kollId = $id;
            $kollNeu++;
        }
        $kollId = (int)$kollId;
        foreach ($titelListe as $pos => $titel) {
            $findeFilm->execute([$titel]);
            $filmId = $findeFilm->fetchColumn();
            if ($filmId === false) {
                continue;                             // Titel nicht im Katalog → überspringen
            }
            $insLink->execute([$kollId, (int)$filmId, $pos]);
            $linksGesamt += $insLink->rowCount();
        }
    }
} catch (PDOException $e) {
    fwrite(STDERR, 'seed_archive_collections (Kollektionen): ' . $e->getMessage() . "\n");
    exit(1);
}

// --- Zusammenfassung ----------------------------------------------------------
printf("\n--- seed_archive_collections abgeschlossen ---\n");
printf("Kollektionen neu: %d · KollektionFilm-Links gesetzt: %d\n", $kollNeu, $linksGesamt);
$zaehler = [
    'Klassiker (is_classic)' => $pdo->query('SELECT COUNT(*) FROM films WHERE is_classic = 1')->fetchColumn(),
    'Archiv (Aktiv = 0)'     => $pdo->query('SELECT COUNT(*) FROM films WHERE is_active = 0')->fetchColumn(),
    'Kollektionen aktiv'     => $pdo->query('SELECT COUNT(*) FROM film_collections WHERE is_active = 1')->fetchColumn(),
    'collection_films'         => $pdo->query('SELECT COUNT(*) FROM collection_films')->fetchColumn(),
];
foreach ($zaehler as $name => $n) {
    printf("%-24s %4d\n", $name, (int)$n);
}

