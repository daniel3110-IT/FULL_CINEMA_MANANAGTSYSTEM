<?php

/**
 * Controller: gastronomie (Rev. 84 S2b) — public gastronomy & restaurant page.
 *
 * Reads the Rev. 84 domain via includes/gastronomy.php (menu by category,
 * dinner/premiere plans, kitchen status, showtime-synced slots) and handles
 * the table reservation POST (CSRF + server-recomputed slot + audit).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gastronomy.php';

$gastroFehler = [];
$gastroOk = '';

// --- POST: showtime-synced table reservation --------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');
    if ($aktion === 'tisch_reservieren') {
        $schid   = (int)($_POST['vorstellung'] ?? 0);
        $slotKey = (string)($_POST['slot'] ?? '');
        // Server-side truth: recompute the slots for the chosen screening and
        // match the posted key — client timestamps are never trusted.
        $slots = gastro_time_slots_for($schid);
        $slot  = null;
        foreach ($slots as $kandidat) {
            if ($kandidat['key'] === $slotKey) {
                $slot = $kandidat;
                break;
            }
        }
        if ($slot === null) {
            $gastroFehler[] = __t(
                'Bitte eine gültige Vorstellung und ein Zeitfenster wählen.',
                'Please choose a valid screening and time slot.'
            );
        } else {
            $ergebnis = gastro_reservation_create([
                'name'         => $_POST['name'] ?? '',
                'email'        => $_POST['email'] ?? '',
                'phone'        => $_POST['phone'] ?? '',
                'party'        => $_POST['party'] ?? 0,
                'area'         => $_POST['area'] ?? 'restaurant',
                'kind'         => $slot['kind'],
                'slot_start'   => $slot['start'],
                'slot_end'     => $slot['end'],
                'screening_id' => $schid,
                'note'         => $_POST['note'] ?? '',
            ]);
            if ($ergebnis['ok']) {
                umleitung(seite('gastronomie') . '&reserviert=1');
            }
            $gastroFehler[] = (string)$ergebnis['error'];
        }
    }
}

if (isset($_GET['reserviert'])) {
    $gastroOk = __t(
        'Ihre Tischreservierung ist eingegangen — wir bestätigen per E-Mail.',
        'Your table reservation was received — we will confirm by email.'
    );
}

// --- GET data ----------------------------------------------------------------
$gastroKategorien = gastro_kategorien();
$gastroMenue      = gastro_menu_items();
$gastroDinner     = gastro_menu_plans('dinner');
$gastroPremiere   = gastro_menu_plans('premiere');
$gastroSeasonal   = gastro_menu_plans('seasonal');
$gastroKueche     = gastro_kitchen_status();
$gastroUpgrade    = gastro_lounge_upgrade();
$gastroScreenings = gastro_screenings(12);
$gastroGewaehlt   = (int)($_GET['vorstellung'] ?? 0);
if ($gastroGewaehlt < 1 && $gastroScreenings !== []) {
    $gastroGewaehlt = (int)$gastroScreenings[0]['screening_id'];
}
$gastroSlots = gastro_time_slots_for($gastroGewaehlt);

// Rev. 88: unified catalog — Dolibarr REST (cached) first, legacy DB fallback.
require_once __DIR__ . '/../includes/gastro_catalog.php';
$gastroKatalog = gastro_catalog_load('restaurant');
// Rev. 98: shared beverage catalog (single source of truth) — the restaurant
// page merges the Bar & Lounge beverage groups so food AND shared bar drinks
// can be browsed/ordered here (the bar page itself stays drinks-only).
$gastroKatalog = gastro_catalog_merge_beverages($gastroKatalog);
// Rev. 100: the complete "Snacks & Getränke" catalog (snacks scope) is merged
// into the restaurant menu too — all snacks & drinks are orderable here.
// Rev. 116: popcorn/nachos, sweets & ice cream and value menus stay on the
// snacks page — the restaurant page only inherits the drinks.
$gastroKatalog = gastro_catalog_merge_snacks(
    $gastroKatalog,
    ['popcorn_nachos', 'suesswaren_eis', 'kino_sparmenues']
);
$gastroPills   = gastro_scope_pills('restaurant');

// Rev. 98: In-Seat Dining (Halls 11–15) — in-seat dishes + shared bar drinks.
$gastroInSeat = [];
foreach ($gastroMenue as $katItems) {
    foreach ($katItems as $item) {
        if (!empty($item['in_seat'])) {
            $gastroInSeat[] = $item;
        }
    }
}
$gastroInSeatDrinks = [];
foreach ((array)($gastroKatalog['categories'] ?? []) as $gruppe) {
    if (!empty($gruppe['shared'])) {
        foreach ((array)($gruppe['items'] ?? []) as $item) {
            $gastroInSeatDrinks[] = $item;
        }
    }
}

$renderView = true;
