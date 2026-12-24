<?php

/**
 * Film programme (Rev. 8, Phase 2.1): structured display per film with
 * - clickable time slots (direct jump to seat selection), hall assignment
 * - format badges (2D/3D) and language badges (DE/OV)
 * - premiere section (Film.Premiere in the future + preview screenings)
 * - optionalem Special-Filter (?special=<ID>, verlinkt von Specials/Deals)
 * Nur aktive Filme (Aktiv=1), prepared statements + Escaping bleiben.
 * Rev. 12: echte Poster (Film.PosterUrl / lokale Datei) als Karten-Bild –
 * central resolution in includes/poster.php.
 */

require_once __DIR__ . '/../includes/poster.php';

$specialId = filter_var(
    $_GET['special'] ?? 0,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$special = null;
if ($specialId !== false) {
    $stmt = pdo()->prepare('SELECT ID, Name, Kategorie FROM Special WHERE ID = ? AND Aktiv = 1');
    $stmt->execute([$specialId]);
    $special = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
    if ($special === null) {
        $specialId = false;   // unbekanntes/inaktives Special → ungefilterte Ansicht
    }
}

// Rev. 83 (S12): catalogue + programme slots via the catalog gateway
// (direct SQL in dev, core-api internal REST in CINEHAUS_DATA_MODE=service).
require_once __DIR__ . '/../includes/catalog_gateway.php';
$filmeAntwort = catalog_filme();
$filmeListe = $filmeAntwort['ok'] && is_array($filmeAntwort['data']) ? $filmeAntwort['data'] : [];

// Upcoming screenings (optionally filtered to a special)
$voAntwort = catalog_programm_vorstellungen($specialId !== false ? (int)$specialId : null);
$slotsByFilm = [];
foreach (($voAntwort['ok'] && is_array($voAntwort['data']) ? $voAntwort['data'] : []) as $vo) {
    $slotsByFilm[(int)$vo['ID_Film']][] = $vo;
}

// Build display list (with filter: only films with matching screenings)
$programm = [];
$heute = new DateTimeImmutable('today');
foreach ($filmeListe as $film) {
    $id = (int)$film['ID_Film'];
    $slots = $slotsByFilm[$id] ?? [];
    if ($specialId !== false && $slots === []) {
        continue;
    }
    $programm[] = ['film' => $film, 'slots' => $slots];
}

// Premiere logic: Film.Premiere in the future → own section with
// the (preview) screenings as directly clickable badges.
$premierungen = array_values(array_filter($programm, static function (array $e) use ($heute): bool {
    $p = $e['film']['Premiere'];
    return $p !== null && (new DateTimeImmutable((string)$p)) > $heute;
}));

// Rev. 48.3 (master prompt §3.4): quick-filter metadata for the "Im Kino" grid —
// per-film day flags (Heute / Morgen / Wochenende) + normalized genre list.
$heuteIso = $heute->format('Y-m-d');
$morgenIso = $heute->modify('+1 day')->format('Y-m-d');
$genreOptionen = [];
foreach ($programm as &$eintrag) {
    $genres = array_values(array_filter(array_map(
        static fn (string $g): string => trim($g),
        explode(',', (string)($eintrag['film']['Genre'] ?? ''))
    ), static fn (string $g): bool => $g !== ''));
    $eintrag['genres'] = $genres;
    foreach ($genres as $g) {
        $genreOptionen[$g] = true;
    }
    $tage = [];
    foreach ($eintrag['slots'] as $slot) {
        $datum = (string)($slot['Datum'] ?? '');
        if ($datum === '') {
            continue;
        }
        if ($datum === $heuteIso) {
            $tage['heute'] = true;
        }
        if ($datum === $morgenIso) {
            $tage['morgen'] = true;
        }
        $dow = (int)date('N', strtotime($datum));
        if ($dow === 6 || $dow === 7) {
            $tage['wochenende'] = true;
        }
    }
    $eintrag['tage'] = array_keys($tage);
}
unset($eintrag);
ksort($genreOptionen);
$genreOptionen = array_keys($genreOptionen);

// Rev. 46 (M4): approved rating aggregate per film (server-side truth).
$bewertungenByFilm = [];
try {
    $aggRes = pdo()->query(
        "SELECT ID_Film, COUNT(*) AS anzahl, AVG(Bewertung) AS durchschnitt
           FROM gaestebuch
          WHERE Status = 'approved' AND Bewertung IS NOT NULL AND ID_Film IS NOT NULL
          GROUP BY ID_Film"
    );
    while ($r = $aggRes->fetch(PDO::FETCH_ASSOC)) {
        $bewertungenByFilm[(int)$r['ID_Film']] = $r;
    }
} catch (Throwable) {
    $bewertungenByFilm = [];
}

// Rev. 46 (M-5): personalities of the selected Special (launch-event surface).
$specialPersonen = [];
if ($special !== null) {
    require_once __DIR__ . '/../includes/personalities.php';
    $specialPersonen = special_persoenlichkeiten(
        (int)$special['ID'],
        function_exists('i18n_sprache') && i18n_sprache() === 'en'
    );
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
