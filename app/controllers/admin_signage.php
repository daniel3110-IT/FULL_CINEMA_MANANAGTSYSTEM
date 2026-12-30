<?php

/**
 * Controller: admin_signage (Rev. 107) — Management Center → Kino-Display
 * (Signage). Loads screens, playlist, craft assets, snacks and auditorium
 * admission state. All mutations go through the JSON API
 * (pages/admin_signage_api.php + pages/admin_craft_api.php).
 *
 * RBAC: route guard enforced signage.manage; re-checked here.
 */

declare(strict_types=1);

requireRecht('signage.manage');

$signageScreens   = [];
$signageHalls     = [];
$signageAdmission = [];

try {
    $signageScreens = pdo()->query(
        'SELECT * FROM signage_screens ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $signageHalls = pdo()->query(
        'SELECT hall_id, name FROM halls ORDER BY hall_id'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach (pdo()->query(
        'SELECT auditorium_id, doors_open FROM signage_admission_state'
    )->fetchAll(PDO::FETCH_ASSOC) as $ad) {
        $signageAdmission[(int)$ad['auditorium_id']] = (int)$ad['doors_open'];
    }
} catch (Throwable) {
    // Pre-migration DB (signage tables missing) → empty lists; the view hints.
}

// Rev. 114 (follow-up): playlist, craft assets and snacks are no longer loaded
// here — "Playlist & Kampagnen" + "Design & Vorlagen" moved to the Display
// Configurator; the "Concession Ausverkauft" section was removed.

$signageCsrf = csrf_token();
$renderView = true;
