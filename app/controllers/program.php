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
    $stmt = pdo()->prepare('SELECT id, name, category FROM specials WHERE id = ? AND is_active = 1');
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
    $slotsByFilm[(int)$vo['film_id']][] = $vo;
}

// Build display list (with filter: only films with matching screenings)
$programm = [];
$heute = new DateTimeImmutable('today');
foreach ($filmeListe as $film) {
    $id = (int)$film['film_id'];
    $slots = $slotsByFilm[$id] ?? [];
    if ($specialId !== false && $slots === []) {
        continue;
    }
    $programm[] = ['film' => $film, 'slots' => $slots];
}

// Premiere logic: Film.Premiere in the future → own section with
// the (preview) screenings as directly clickable badges.
$premierungen = array_values(array_filter($programm, static function (array $e) use ($heute): bool {
    $p = $e['film']['premiere_date'];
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
        explode(',', (string)($eintrag['film']['genre'] ?? ''))
    ), static fn (string $g): bool => $g !== ''));
    $eintrag['genres'] = $genres;
    foreach ($genres as $g) {
        $genreOptionen[$g] = true;
    }
    $tage = [];
    foreach ($eintrag['slots'] as $slot) {
        $datum = (string)($slot['date'] ?? '');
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

// Rev. 101: collapsible programme — group the slots by day → film → hall so
// the view renders scannable accordions instead of one flat, cramped list.
$wochentageKurz = [1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So'];
$tageRoh = [];
foreach ($programm as $eintrag) {
    $film = $eintrag['film'];
    $filmId = (int)($film['film_id'] ?? 0);
    foreach ($eintrag['slots'] as $slot) {
        $datum = (string)($slot['date'] ?? '');
        if ($datum === '') {
            continue;
        }
        $saalName = trim((string)($slot['SaalName'] ?? '')) !== ''
            ? (string)$slot['SaalName'] : '–';
        if (!isset($tageRoh[$datum]['filme'][$filmId])) {
            $tageRoh[$datum]['filme'][$filmId] = [
                'film'   => $film,
                'genres' => implode('|', $eintrag['genres'] ?? []),
                'tage'   => implode(' ', $eintrag['tage'] ?? []),
                'slots'  => [],
                'erste'  => '99:99',
                'anzahl' => 0,
            ];
        }
        $tageRoh[$datum]['filme'][$filmId]['slots'][$saalName][] = $slot;
        $tageRoh[$datum]['filme'][$filmId]['erste'] = min(
            $tageRoh[$datum]['filme'][$filmId]['erste'],
            (string)($slot['screening_time'] ?? '99:99')
        );
        $tageRoh[$datum]['filme'][$filmId]['anzahl']++;
        $tageRoh[$datum]['anzahl'] = (int)($tageRoh[$datum]['anzahl'] ?? 0) + 1;
    }
}
ksort($tageRoh);
$tagesListe = [];
foreach ($tageRoh as $datum => $tag) {
    $filme = array_values($tag['filme']);
    usort(
        $filme,
        static fn(array $a, array $b): int => strcmp((string)$a['erste'], (string)$b['erste'])
    );
    $dow = (int)date('N', strtotime((string)$datum));
    $tagesListe[] = [
        'datum'      => (string)$datum,
        'label'      => ($wochentageKurz[$dow] ?? '') . ', ' . date('d.m.Y', strtotime((string)$datum)),
        'ist_heute'  => (string)$datum === $heuteIso,
        'ist_morgen' => (string)$datum === $morgenIso,
        'wochenende' => $dow >= 6,
        'anzahl'     => (int)($tag['anzahl'] ?? 0),
        'filme'      => $filme,
    ];
}

// Rev. 46 (M4): approved rating aggregate per film (server-side truth).
$bewertungenByFilm = [];
try {
    $aggRes = pdo()->query(
        "SELECT film_id, COUNT(*) AS anzahl, AVG(rating) AS durchschnitt
           FROM reviews
          WHERE status = 'approved' AND rating IS NOT NULL AND film_id IS NOT NULL
          GROUP BY film_id"
    );
    while ($r = $aggRes->fetch(PDO::FETCH_ASSOC)) {
        $bewertungenByFilm[(int)$r['film_id']] = $r;
    }
} catch (Throwable) {
    $bewertungenByFilm = [];
}

// Rev. 46 (M-5): personalities of the selected Special (launch-event surface).
$specialPersonen = [];
if ($special !== null) {
    require_once __DIR__ . '/../includes/personalities.php';
    $specialPersonen = special_persoenlichkeiten(
        (int)$special['id'],
        function_exists('i18n_sprache') && i18n_sprache() === 'en'
    );
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
