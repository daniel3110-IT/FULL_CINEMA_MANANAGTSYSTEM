<?php

/**
 * Controller: admin_sim_containers (Rev. 89) — Management Center subpage
 * "Simulation & Test Containers".
 *
 * Lists all simulation/test containers from the shared simulator matrix
 * (cinema_control_sim_matrix — same source as the CinemaControlSystem Center
 * Sim Deck) and lets authorised admins inspect them. The container
 * start/stop lifecycle runs through the CinemaControlSystem Center / the
 * ContainerControl GUI (the Docker proxy on purpose exposes no direct
 * start/stop endpoints — AGENT.md §4); this page surfaces status and deeplinks.
 *
 * RBAC: route gate admin_sim_containers => containers.manage (fail-closed:
 * mgmt short-circuit; no employee role holds the permission by default).
 */

declare(strict_types=1);

requireRecht('containers.manage');

require_once __DIR__ . '/../includes/cinema_control_lib.php';
require_once __DIR__ . '/../includes/integrations.php';

$simFehler = [];
$simOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'sim_inspect') {
        audit('sim_inspect', 'sim_containers', 'matrix refreshed');
        $simOk = __t('Container-Status aktualisiert.', 'Container status refreshed.');
    }
}

$simmatrix = cinema_control_sim_matrix();
$simAktiv = integration_enabled('sim_cinema_control')
    || integration_enabled('sim_chaos_engine');

$renderView = true;
