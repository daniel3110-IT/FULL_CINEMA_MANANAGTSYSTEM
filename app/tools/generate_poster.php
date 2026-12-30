<?php

/**
 * Poster-Generator (Rev. 14): erzeugt pro Film OHNE Original-Poster einen
 * Placeholder as SVG with deterministic gradient (from the film ID).
 *
 * Aufruf:  php tools/generate_poster.php
 * Ausgabe: media/movies/placeholderposter/<film-slug>_placeholder.svg (idempotent,
 *          Rev. 113: placeholder posters live in placeholderposter/) –
 *          films with <slug>_original.<ext> are SKIPPED (real Poster hat Vorrang).
 *
 * Die SVG-Erzeugung liegt zentral in includes/poster.php::platzhalter_svg()
 * (shared with tools/fetch_posters.php and the admin area).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php tools/generate_poster.php\n");
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/poster.php';

$originalVerzeichnis = __DIR__ . '/../media/movies/poster';
$verzeichnis = __DIR__ . '/../media/movies/placeholderposter';
if (!is_dir($verzeichnis) && !mkdir($verzeichnis, 0775, true) && !is_dir($verzeichnis)) {
    fwrite(STDERR, "Verzeichnis konnte nicht angelegt werden: $verzeichnis\n");
    exit(1);
}

$res    = pdo()->query('SELECT film_id, title, genre FROM films ORDER BY film_id');
$anzahl = 0;
$uebersprungen = 0;

while ($film = $res->fetch(PDO::FETCH_ASSOC)) {
    $id    = (int)$film['film_id'];
    $titel = (string)$film['title'];
    $genre = (string)$film['genre'];
    $slug  = film_slug($titel);

    // Original poster present? → do not generate a placeholder (real takes precedence).
    $hatOriginal = false;
    foreach (POSTER_FORMATE as $ext) {
        if (is_file($originalVerzeichnis . '/' . $slug . '_original.' . $ext)) {
            $hatOriginal = true;
            break;
        }
    }
    if ($hatOriginal) {
        $uebersprungen++;
        continue;
    }

    $datei = $verzeichnis . '/' . $slug . '_placeholder.svg';
    file_put_contents($datei, platzhalter_svg($titel, $genre, $id));
    $anzahl++;
}

printf(
    "%d Platzhalter nach media/movies/placeholderposter/ geschrieben (%d Filme haben ein Original-Poster, übersprungen).\n",
    $anzahl,
    $uebersprungen
);
