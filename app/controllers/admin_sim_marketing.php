<?php

/**
 * Rev. 108: Controller admin_sim_marketing — standalone simulation dashboard.
 * RBAC: marketing.manage. Pure simulation (no real sends). Output: views/admin_sim_marketing.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_simulation.php';

$overrideDate = isset($_GET['date']) ? (string)$_GET['date'] : null;
$locationId = isset($_GET['location_id']) ? (int)$_GET['location_id'] : null;
$sim = new MarketingSimulation($overrideDate, $locationId);

$data = [
    'lobby' => $sim->simulateLobbyPlayback(),
    'web' => $sim->simulateWebSlots('desktop'),
    'context' => $sim->getContext(),
];
$renderView = true;
