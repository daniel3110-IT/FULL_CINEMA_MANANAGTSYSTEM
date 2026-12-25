<?php

/**
 * Controller: kiosk (Rev. 97) — standalone customer self-service kiosk.
 * Data: today's screenings + snack catalogue (shared POS helpers).
 * Auth: RBAC via seiten_recht_map()['kiosk'] = 'pos.use' (route_guard()).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/pos_showtimes.php';
require_once __DIR__ . '/../includes/pos_snacks.php';

$datumFilter = pos_datum_normalisieren((string)($_GET['datum'] ?? 'heute'));
$showtimes = pos_showtimes_filme($datumFilter);
$filme = $showtimes['filme'];
$snacks = pos_snacks_laden();

$kioskFlow = (string)($_GET['flow'] ?? 'ticket');
if (!in_array($kioskFlow, ['ticket', 'pickup', 'order'], true)) {
    $kioskFlow = 'ticket';
}

$renderView = true;
