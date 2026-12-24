<?php

/**
 * Controller: specials (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/specials.php.
 * Specials-Seite (Rev. 8, Phase 2.2): alle aktiven Sonderformate
 * (category 'special') incl. dynamic counter of the linked,
 * upcoming screenings. Data basis: table Special (shared with deals).
 */

require_once __DIR__ . '/../includes/specials.php';
require_once __DIR__ . '/../includes/season.php';   // Rev. 25: Saison-/Zielgruppen-Badges

$specials = specials_aktive_mit_anzahl('special');
// Rev. 21 (R1): one-off special screenings ("event") with a film link.
$events = specials_aktive_mit_anzahl('event');

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
