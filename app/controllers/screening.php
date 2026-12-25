<?php

/**
 * Controller: screening (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/screening.php.
 * Vorstellungen eines Films: ?film=<ID>
 * Change vs. original: prepared statement (SQL injection was here!),
 * FK join on Saal for the hall name, escaping of the output.
 * Rev. 4: inactive films (Aktiv=0) are no longer advertised.
 */

$filmId = filter_var($_GET['film'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($filmId === false) {
    http_response_code(400);
    echo '<h1 class="ch-title">Ungültige Filmauswahl.</h1>'
       . '<p><a href="' . e(seite('reservation')) . '">Zur Filmübersicht</a></p>';
    return;
}

// Rev. 83 (S13): screening list + film row via the gateway providers
// (direct SQL in dev, core-api internal REST in CINEHAUS_DATA_MODE=service).
require_once __DIR__ . '/../includes/booking_gateway.php';
require_once __DIR__ . '/../includes/catalog_gateway.php';
$voAntwort = booking_film_vorstellungen((int)$filmId);
$ergebnisse = $voAntwort['ok'] && is_array($voAntwort['data']) ? $voAntwort['data'] : [];

$filmAntwort = catalog_film((int)$filmId);
$filmZeile = $filmAntwort['ok'] && is_array($filmAntwort['data']) ? $filmAntwort['data'] : null;
$filmtitel = $filmZeile['title'] ?? 'Unbekannter Film';
$filmAktiv = (int)($filmZeile['is_active'] ?? 1);

// Rev. 4: soft-deleted films are no longer publicly selectable.
if ($filmZeile === null || $filmAktiv === 0) {
    http_response_code(404);
    echo '<h1 class="ch-title">Film nicht verfügbar.</h1>'
       . '<p>Dieser Film läuft aktuell nicht im Programm.</p>'
       . '<p><a href="' . e(seite('reservation')) . '">Zur Filmübersicht</a></p>';
    return;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
