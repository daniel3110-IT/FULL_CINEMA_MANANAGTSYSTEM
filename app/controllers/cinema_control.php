<?php

/**
 * Controller: cinema_control (Rev. 71) — standalone admin cinema operations room.
 *
 * Access: requireRecht('cinema_control') — mgmt-only (global-admin short-circuit
 * in hat_recht(); no employee role holds the permission). Server-side truth:
 * the guard runs before any output; the standalone shell never renders the
 * public customer navigation/footer.
 *
 * Rev. 71 Slice S5: live data via includes/cinema_control_lib.php (hall states,
 * KDM traffic lights, HVAC, handover logbook, simulator matrix). JSON polling
 * and POST actions are served by controllers/cinema_control_api.php (`?api=`).
 *
 * Output: app/views/cinema_control.php (via pages/cinema_control.php).
 */

declare(strict_types=1);

requireRecht('cinema_control');

// JSON API branch: ?seite=cinema_control&api=state|simmatrix (GET) or POST actions.
if (isset($_GET['api'])) {
    require __DIR__ . '/cinema_control_api.php';
    exit;
}

require_once __DIR__ . '/../includes/cinema_control_lib.php';
require_once __DIR__ . '/../includes/integrations.php';

// Live Operations data (server-side truth — the UI only renders it).
$hallen   = cinema_control_halls();
$kdm      = cinema_control_kdm();
$hvac     = cinema_control_hvac();
$handover = cinema_control_handover();

// Sim Deck data: container health matrix rows from stack_registry.json.
$simmatrix = cinema_control_sim_matrix();
$simAktiv  = integration_enabled('sim_cinema_control')
    || integration_enabled('sim_chaos_engine');

// Two integrated tabs: Live Operations + Simulation & Dev-Lab Control Deck.
// Rev. 94: + Playlist & Automation Cue Timeline + DCP content & KDM tracker.
$tabs = [
    'operations' => __t('Live-Betrieb', 'Live Operations'),
    'timeline'   => __t('Cue-Timeline', 'Cue timeline'),
    'dcpkdm'     => __t('DCP & KDM', 'DCP & KDM'),
    'simdeck'    => __t('Simulation & Dev-Lab', 'Simulation & Dev-Lab'),
];
$aktiverTab = (string)($_GET['tab'] ?? 'operations');
if (!isset($tabs[$aktiverTab])) {
    $aktiverTab = 'operations';
}

// Rev. 94: RBAC — technik / super_admin get the full control set; a read-only
// manager (auditor.readonly / no write right) sees the cards with disabled
// hardware buttons. Server-side truth stays in controllers/cinema_control_api.php.
$ccReadOnly = !darf_schreiben();

$renderView = true;
