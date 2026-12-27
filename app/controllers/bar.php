<?php

/**
 * Controller: bar (Rev. 84 S3b) — public luxury bar & lounge page.
 *
 * Standalone walk-in destination (no ticket required): occupancy meter,
 * signature drinks + cellar, lounge booking (TableReservation area=lounge)
 * and queue-free drink pre-orders for ticket holders (server-side totals).
 * All writes: CSRF + server-recomputed slot/total + audit.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gastronomy.php';
require_once __DIR__ . '/../includes/bar.php';

$barFehler = [];
$barOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'vorbestellung') {
        $drinkIds = array_map('intval', (array)($_POST['drinks'] ?? []));
        $ergebnis = bar_preorder_create([
            'name'         => $_POST['name'] ?? '',
            'email'        => $_POST['email'] ?? '',
            'pickup_slot'  => $_POST['pickup_slot'] ?? 'preshow',
            'screening_id' => $_POST['vorstellung'] ?? 0,
        ], $drinkIds);
        if ($ergebnis['ok']) {
            umleitung(seite('bar') . '&vorbestellt=1#bar-vorbestellung');
        }
        $barFehler[] = (string)$ergebnis['error'];
    }

    if ($aktion === 'lounge_reservieren') {
        // Server-side truth: match the posted slot key against bar_lounge_slots().
        $slotKey = (string)($_POST['slot'] ?? '');
        $slot = null;
        foreach (bar_lounge_slots() as $kandidat) {
            if ($kandidat['key'] === $slotKey) {
                $slot = $kandidat;
                break;
            }
        }
        if ($slot === null) {
            $barFehler[] = __t(
                'Bitte ein gültiges Zeitfenster wählen.',
                'Please choose a valid time slot.'
            );
        } else {
            $ergebnis = gastro_reservation_create([
                'name'         => $_POST['name'] ?? '',
                'email'        => $_POST['email'] ?? '',
                'phone'        => '',
                'party'        => $_POST['party'] ?? 0,
                'area'         => 'lounge',
                'kind'         => 'walkin',
                'slot_start'   => $slot['start'],
                'slot_end'     => $slot['end'],
                'screening_id' => 0,
                'note'         => $_POST['note'] ?? '',
            ]);
            if ($ergebnis['ok']) {
                umleitung(seite('bar') . '&reserviert=1#bar-lounge');
            }
            $barFehler[] = (string)$ergebnis['error'];
        }
    }
}

if (isset($_GET['vorbestellt'])) {
    $barOk = __t(
        'Vorbestellung eingegangen — abholbereit zum gewählten Slot, ohne Anstehen.',
        'Pre-order received — ready at your chosen slot, no queuing.'
    );
}
if (isset($_GET['reserviert'])) {
    $barOk = __t('Lounge-Reservierung eingegangen.', 'Lounge reservation received.');
}

$barKategorien  = bar_kategorien();
$barGetraenke   = bar_drinks();
$barAuslastung  = bar_occupancy();
$barVip         = bar_vip_banner();
$barLoungeSlots = bar_lounge_slots();
$barScreenings  = gastro_screenings(12);
$barVorbestellDrinks = [];
foreach ($barGetraenke as $barItems) {
    foreach ($barItems as $barDrink) {
        if ($barDrink['category'] !== 'snack') {
            $barVorbestellDrinks[] = $barDrink;
        }
    }
}

// Rev. 88: unified catalog — Dolibarr REST (cached) first, legacy DB fallback.
require_once __DIR__ . '/../includes/gastro_catalog.php';
$gastroKatalog = gastro_catalog_load('bar');
// Rev. 100: the complete "Snacks & Getränke" catalog (snacks scope) is merged
// into the Bar & Lounge menu so food and snacks are orderable at the bar too.
$gastroKatalog = gastro_catalog_merge_snacks($gastroKatalog);
$gastroPills   = gastro_scope_pills('bar');

$renderView = true;
