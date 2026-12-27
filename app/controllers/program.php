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

// Rev. 104: date window for the programme (7 | 14 | 30 days, default 14).
// The seed calendar spans a full year — without the window the page rendered
// 1,818 day accordions / 34 MB HTML (see screenshot audit 2026-12-27).
$tageOptionen = [7, 14, 30];
$tage = (int)($_GET['tage'] ?? 14);
if (!in_array($tage, $tageOptionen, true)) {
    $tage = 14;
}

$filmeAntwort = catalog_filme();
$filmeListe = $filmeAntwort['ok'] && is_array($filmeAntwort['data']) ? $filmeAntwort['data'] : [];

// Upcoming screenings (optionally filtered to a special, limited to the date window)
$voAntwort = catalog_programm_vorstellungen($specialId !== false ? (int)$specialId : null, $tage);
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
    // Rev. 105: renamed from $tage → $tageFlags — the Rev. 48.3 block used to
    // clobber the date-window int $tage (Zeitraum chips lost their active state).
    $tageFlags = [];
    foreach ($eintrag['slots'] as $slot) {
        $datum = (string)($slot['date'] ?? '');
        if ($datum === '') {
            continue;
        }
        if ($datum === $heuteIso) {
            $tageFlags['heute'] = true;
        }
        if ($datum === $morgenIso) {
            $tageFlags['morgen'] = true;
        }
        $dow = (int)date('N', strtotime($datum));
        if ($dow === 6 || $dow === 7) {
            $tageFlags['wochenende'] = true;
        }
    }
    $eintrag['tage'] = array_keys($tageFlags);
}
unset($eintrag);
ksort($genreOptionen);
$genreOptionen = array_keys($genreOptionen);

// Rev. 105: movie-card programme model — every film chronologically grouped by
// date with a compact preview (max 6 pills) + a collapsed <details> drawer.
// Replaces the Rev. 101 day → film → hall accordion (flat showtime wall).
$wochentageKurz = [1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So'];

// Best-effort seat hints (capacity from `seats`, occupancy from
// `reservation_seats`). Missing data → null (pill renders without the hint).
$saalKapazitaet = [];
$belegtByScreening = [];
try {
    $kapRes = pdo()->query(
        'SELECT h.name, COUNT(p.hall_id) AS kap
           FROM halls h LEFT JOIN seats p ON p.hall_id = h.hall_id
          GROUP BY h.hall_id, h.name'
    );
    while ($k = $kapRes->fetch(PDO::FETCH_ASSOC)) {
        $saalKapazitaet[(string)$k['name']] = (int)$k['kap'];
    }
    $belegtRes = pdo()->query(
        'SELECT rs.screening_id, COUNT(*) AS belegt
           FROM reservation_seats rs
           JOIN screenings a ON a.screening_id = rs.screening_id
          WHERE a.date >= CURDATE()
          GROUP BY rs.screening_id'
    );
    while ($b = $belegtRes->fetch(PDO::FETCH_ASSOC)) {
        $belegtByScreening[(int)$b['screening_id']] = (int)$b['belegt'];
    }
} catch (Throwable) {
    // optional hints only — never break the programme page
}

// Time-of-day buckets: Nachmittag (< 17:00) · Abend (17:00–21:30) · Spät (> 21:30).
$zeitFlag = static function (string $zeit): string {
    $teile = explode(':', substr($zeit, 0, 5));
    $minuten = ((int)($teile[0] ?? 0)) * 60 + (int)($teile[1] ?? 0);
    if ($minuten < 17 * 60) {
        return 'nachmittag';
    }
    return $minuten <= 21 * 60 + 30 ? 'abend' : 'spaet';
};

$filmKarten = [];
$filterTage = [];
$filterSaelle = [];
$filterFormate = [];
$filterSprachen = [];
$filterFsk = [];

foreach ($programm as $eintrag) {
    $film = $eintrag['film'];
    $filmId = (int)($film['film_id'] ?? 0);
    $slots = $eintrag['slots'] ?? [];

    $byDate = [];
    $zeitenFlags = [];
    $saalFlags = [];
    $slotCount = 0;
    foreach ($slots as $slot) {
        $datum = (string)($slot['date'] ?? '');
        if ($datum === '') {
            continue;
        }
        $kap = $saalKapazitaet[(string)($slot['SaalName'] ?? '')] ?? 0;
        $slot['frei'] = $kap > 0
            ? max(0, $kap - ($belegtByScreening[(int)$slot['screening_id']] ?? 0))
            : null;
        $byDate[$datum][] = $slot;
        $slotCount++;
        $zeitenFlags[$zeitFlag((string)($slot['screening_time'] ?? '00:00'))] = true;
        $saalName = trim((string)($slot['SaalName'] ?? ''));
        if ($saalName !== '') {
            $saalFlags[$saalName] = true;
            $filterSaelle[$saalName] = true;
        }
    }
    ksort($byDate);

    $dateGroups = [];
    foreach ($byDate as $datum => $daySlots) {
        usort($daySlots, static fn(array $a, array $b): int => strcmp(
            (string)($a['screening_time'] ?? ''),
            (string)($b['screening_time'] ?? '')
        ));
        $dow = (int)date('N', strtotime((string)$datum));
        $subLabel = ($wochentageKurz[$dow] ?? '') . ', ' . date('d.m.', strtotime((string)$datum));
        if ((string)$datum === $heuteIso) {
            $dateLabel = __t('Heute', 'Today');
        } elseif ((string)$datum === $morgenIso) {
            $dateLabel = __t('Morgen', 'Tomorrow');
        } else {
            $dateLabel = $subLabel;
        }
        $dateGroups[] = [
            'date'       => (string)$datum,
            'label'      => $dateLabel,
            'subLabel'   => $subLabel,
            'isHeute'    => (string)$datum === $heuteIso,
            'isMorgen'   => (string)$datum === $morgenIso,
            'wochenende' => $dow >= 6,
            'slots'      => $daySlots,
        ];
        $filterTage[(string)$datum] = [
            'label'      => $dateLabel,
            'isHeute'    => (string)$datum === $heuteIso,
            'isMorgen'   => (string)$datum === $morgenIso,
            'wochenende' => $dow >= 6,
        ];
    }

    // Default preview: today's group when available, else the first date group.
    $previewIndex = 0;
    foreach ($dateGroups as $i => $g) {
        if ($g['isHeute']) {
            $previewIndex = $i;
            break;
        }
    }

    $filmKarten[] = [
        'film'         => $film,
        'filmId'       => $filmId,
        'genres'       => $eintrag['genres'] ?? [],
        'tage'         => $eintrag['tage'] ?? [],
        'dateGroups'   => $dateGroups,
        'previewIndex' => $previewIndex,
        'slotCount'    => $slotCount,
        'zeitFlags'    => implode(' ', array_keys($zeitenFlags)),
        'hallFlags'    => implode(' ', array_keys($saalFlags)),
    ];

    $filterFormate[trim((string)($film['format'] ?? ''))] = true;
    $filterSprachen[trim((string)($film['language'] ?? ''))] = true;
    $filterFsk[(int)($film['age_rating'] ?? 0)] = true;
}
ksort($filterTage);
ksort($filterSaelle);
ksort($filterFormate);
ksort($filterSprachen);
ksort($filterFsk);
unset($filterFormate[''], $filterSprachen['']);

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
