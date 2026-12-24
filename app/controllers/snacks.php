<?php

/**
 * Controller: snacks (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/snacks.php.
 * Public menu "Snacks & Drinks" (Rev. 8, Phase 2.4).
 *
 * - Display by category (order from snack_kategorien()).
 * - Size/volume/weight via snack_groessen_text() – no hardcoded
 *   prices in the frontend, everything comes from the Snack table.
 * - Allergens optional (column may be NULL → "–").
 */

require_once __DIR__ . '/../includes/snacks.php';

$gruppiert  = snacks_aktive_gruppieren();
$kategorien = snack_kategorien();
$irgendwas  = false;
foreach ($kategorien as $schluessel => $label) {
    if (!empty($gruppiert[$schluessel])) {
        $irgendwas = true;
        break;
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
