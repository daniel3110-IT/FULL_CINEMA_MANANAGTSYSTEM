<?php

/**
 * Home page (Rev. 8, Phase 3.2): vertical page structure following the
 * Luxor model (structure orientation only – no adoption of third-party
 * Markenrechte/Betreiberdaten):
 *   (1 = header/navigation via includes/header.php, with skip link)
 *   2. Hero stage: highlight film with genre tags, short description,
 *      warning and ONE primary button (instead of a 2×3 YouTube embed wall)
 *   3. "In the cinema": horizontal poster gallery + direct button to the overview
 *   4. Specials tiles: with dynamic screening counter + direct filter
 *   5. Premieren-Bereich: Startdatum + klickbare Vorstellungs-Badges
 *      + link to "Film details & trailer"
 *   6. Service-Teaser („Schon gewusst?"): Snacks/Kombi, Gutscheine, Saalplan
 *   (7 = Footer als Sicherheitsnetz via includes/footer.php)
 * YouTube trailers are on the film detail pages (film.php, Phase 3.3);
 * Posters (Rev. 12): real posters primarily via Film.PosterUrl (TMDB link or
 * local upload) or stored locally in media/movies/poster/ – only then the
 * generated SVG placeholder applies (tools/generate_poster.php).
 */

require_once __DIR__ . '/../includes/specials.php';
require_once __DIR__ . '/../includes/poster.php';

$heute = new DateTimeImmutable('today');

$filmeRes = pdo()->query(
    'SELECT ID_Film, Titel, Genre, FSK, Laenge, Preis, Format, Sprache, Premiere, Beschreibung, PosterUrl
     FROM Film WHERE Aktiv = 1 ORDER BY Titel'
);
$voRes = pdo()->query(
    'SELECT a.ID_Auffuehrung, a.ID_Film, a.Datum, a.Uhrzeit, s.Name AS SaalName
     FROM Auffuehrung a
     LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
     WHERE a.Datum >= CURDATE()
     ORDER BY a.Datum, a.Uhrzeit'
);
$slotsByFilm = [];
while ($vo = $voRes->fetch(PDO::FETCH_ASSOC)) {
    $slotsByFilm[(int)$vo['ID_Film']][] = $vo;
}

$filme = [];
while ($f = $filmeRes->fetch(PDO::FETCH_ASSOC)) {
    $id = (int)$f['ID_Film'];
    $filme[] = ['film' => $f, 'slots' => $slotsByFilm[$id] ?? []];
}

// Hero stage: next upcoming premiere, otherwise the film-richest film.
$kommendePremieren = array_values(array_filter(
    $filme,
    static fn (array $e): bool => $e['film']['Premiere'] !== null
        && new DateTimeImmutable((string)$e['film']['Premiere']) > $heute
));
$hero = $kommendePremieren[0] ?? null;
if ($hero === null && $filme !== []) {
    $kandidaten = $filme;
    usort($kandidaten, static fn (array $a, array $b): int => count($b['slots']) <=> count($a['slots']));
    $hero = $kandidaten[0];
}

$specials = specials_aktive_mit_anzahl('special');
$deals    = specials_aktive_mit_anzahl('deal');

// Poster resolution central in includes/poster.php (PosterUrl → local file → null).

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
