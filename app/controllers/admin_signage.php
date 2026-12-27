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
$signagePlaylist  = [];
$signageAssets    = [];
$signageSnacks    = [];
$signageHalls     = [];
$signageAdmission = [];

try {
    $signageScreens = pdo()->query(
        'SELECT * FROM signage_screens ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $signagePlaylist = pdo()->query(
        'SELECT * FROM signage_playlist_items ORDER BY sort_order, id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $signageAssets = pdo()->query(
        'SELECT id, name, engine, target_channel, style_preset, asset_url, is_active_default
           FROM brand_craft_assets ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $signageSnacks = pdo()->query(
        'SELECT id, name, category, is_sold_out FROM snacks WHERE is_active = 1 ORDER BY category, name'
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

$signageCsrf = csrf_token();
$renderView = true;
