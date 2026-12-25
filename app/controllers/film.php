<?php

/**
 * Filmdetailseite (Rev. 8, Phase 3.3): ?film=<film_id>
 *
 * - Poster (Rev. 12): real posters via Film.PosterUrl (TMDB link/upload) or
 *   lokale Datei media/movies/poster/film_<ID>.<ext>; Fallback = Generator-SVG
 *   (tools/generate_poster.php). Central resolution: includes/poster.php
 * - Plot, genre, format/language badges, FSK, length, premiere date
 *   (Rev. 24: EN title/description with DE fallback via Film.TitelEn/BeschreibungEn;
 *    YouTube-Trailer entfernt – Kundenauftrag Rev. 24)
 * - upcoming screenings as direct badges (→ seat selection), Luxor principle:
 *   „Details" = diese Seite, „Zeit-Kachel" = direkter Buchungsfluss.
 */

declare(strict_types=1);

$filmId = filter_var($_GET['film'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($filmId === false) {
    http_response_code(400);
    echo '<h1 class="ch-title">Ungültige Filmauswahl.</h1>'
       . '<p><a href="' . e(seite('program')) . '">Zum Programm</a></p>';
    return;
}

// Rev. 83 (S12): film data via the catalog gateway (direct SQL in dev,
// core-api internal REST in CINEHAUS_DATA_MODE=service).
require_once __DIR__ . '/../includes/catalog_gateway.php';
$filmAntwort = catalog_film((int)$filmId);
$film = $filmAntwort['ok'] && is_array($filmAntwort['data']) ? $filmAntwort['data'] : null;

if ($film === null) {
    http_response_code(404);
    echo '<h1 class="ch-title">Film nicht verfügbar.</h1>'
       . '<p>Dieser Film läuft aktuell nicht im Programm.</p>'
       . '<p><a href="' . e(seite('program')) . '">Zum Programm</a></p>';
    return;
}

// Rev. 45 (G7-03): cross-link archive ↔ film detail – also archive films (Aktiv=0)
// are readable here and link back to the archive.
$istArchivFilm = (int)$film['is_active'] === 0;
$filmReiheId   = (int)($film['series_id'] ?? 0);

// Upcoming screenings (with hall + special).
// Rev. 11.1 (A3): list lounge halls only with a Special reference (events).
$voAntwort = catalog_vorstellungen((int)$filmId);
$vorstellungen = $voAntwort['ok'] && is_array($voAntwort['data']) ? $voAntwort['data'] : [];

// Rev. 24 (client request): YouTube trailer feature completely removed.
// Die DB-Spalten Film.Trailer/TrailerEnUrl bleiben als Alt-Daten bestehen,
// but are no longer read or written anywhere.

// Rev. 12: central poster resolution (PosterUrl → local file svg/jpg/png/… → null).
require_once __DIR__ . '/../includes/poster.php';
$poster = poster_pfad($film);
$premiereZukunft = $film['premiere_date'] !== null
    && new DateTimeImmutable((string)$film['premiere_date']) > new DateTimeImmutable('today');

// Rev. 24 (i18n): English display with DE fallback if maintained (TitelEn/BeschreibungEn).
$istEnglisch   = i18n_sprache() === 'en';
$anzeigeTitel  = $istEnglisch && trim((string)($film['title_en'] ?? '')) !== ''
    ? (string)$film['title_en'] : (string)$film['title'];
$anzeigeBeschr = $istEnglisch && trim((string)($film['description_en'] ?? '')) !== ''
    ? (string)$film['description_en'] : (string)($film['description'] ?? '');

// Rev. 45 (G7-04): film reviews from the guestbook (gaestebuch.film_id).
// Rev. 46 (M4): only approved ratings (Status='approved') + server-side
// Aggregat (Ø + Anzahl). Auf alten DBs ohne Spalten bleibt alles leer (kein Fehler).
$rezensionen = [];
$bewertung = ['anzahl' => 0, 'durchschnitt' => null];
try {
    $rezStmt = pdo()->prepare(
        "SELECT id, name, text, rating, created_at
           FROM reviews
          WHERE film_id = ? AND status = 'approved'
            AND text IS NOT NULL AND TRIM(text) <> ''
          ORDER BY id DESC
          LIMIT 10"
    );
    $rezStmt->execute([$filmId]);
    $rezensionen = $rezStmt->fetchAll(PDO::FETCH_ASSOC);

    $aggStmt = pdo()->prepare(
        "SELECT COUNT(*) AS anzahl, AVG(rating) AS durchschnitt
           FROM reviews
          WHERE film_id = ? AND status = 'approved' AND rating IS NOT NULL"
    );
    $aggStmt->execute([$filmId]);
    $agg = $aggStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($agg !== null && (int)$agg['anzahl'] > 0) {
        $bewertung = [
            'anzahl'       => (int)$agg['anzahl'],
            'durchschnitt' => round((float)$agg['durchschnitt'], 2),
        ];
    }
} catch (Throwable) {
    $rezensionen = [];
    $bewertung = ['anzahl' => 0, 'durchschnitt' => null];
}

// Rev. 46 (M-5): Cast/Crew personalities (read-only, DE/EN fallback via i18n).
require_once __DIR__ . '/../includes/personalities.php';
$persoenlichkeiten = film_persoenlichkeiten($filmId, $istEnglisch);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
