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
// Rev. 102 (Slice 5): secure allowlist executor (start|stop|restart|status|logs).
require_once __DIR__ . '/../includes/sim_container_control.php';

$simFehler = [];
$simOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');
    if ($aktion === 'sim_inspect') {
        audit('sim_inspect', 'sim_containers', 'matrix refreshed');
        $simOk = __t('Container-Status aktualisiert.', 'Container status refreshed.');
    }
    // Rev. 102 (Slice 5): lifecycle actions — strict allowlist (container key
    // from the simulator registry + action from the fixed start|stop|restart
    // set); docker runs via proc_open argument array (no shell).
    if ($aktion === 'container_action') {
        $key = (string)($_POST['container_key'] ?? '');
        $act = (string)($_POST['container_action'] ?? '');
        $res = sim_container_action($key, $act);
        if ($res['ok']) {
            audit('sim_container_' . $act, $key, 'container control');
            $simOk = __t('Aktion ausgeführt', 'Action executed') . ': ' . $act . ' → ' . $key;
        } else {
            $simFehler[] = __t('Container-Aktion fehlgeschlagen', 'Container action failed')
                . ': ' . $key . ' (' . $res['error'] . ')';
        }
    }
}

$simmatrix = cinema_control_sim_matrix();
$simAllowlist = sim_container_allowlist();
$simStatuses = [];
$simDockerOk = sim_container_states()['ok'];
foreach (array_keys($simAllowlist) as $simKey) {
    $simStatuses[$simKey] = sim_container_status($simKey);
}
$simAktiv = integration_enabled('sim_cinema_control')
    || integration_enabled('sim_chaos_engine');
// Rev. 112: event budget — max simulation events (functions) per cycle.
$simMaxEvents = sim_controller_max_events();

// Rev. 122: Container-Status (formerly the separate admin_containers page) is
// integrated here — read-only host Docker proxy snapshot, fail-safe when the
// proxy is not configured or unreachable.
require_once __DIR__ . '/../includes/docker_client.php';
$containerClient = new DockerProxyClient();
$containerProxyConfigured = $containerClient->isConfigured();
$containerReport = $containerProxyConfigured
    ? $containerClient->containers()
    : ['ok' => false, 'data' => [], 'error' => ''];
$containerProxyOk = (bool)($containerReport['ok'] ?? false);
$containerProxyError = (string)($containerReport['error'] ?? '');
$containerZiele = is_array($containerReport['data']['targets'] ?? null)
    ? $containerReport['data']['targets']
    : [];
$containerStatusLabel = [
    'running' => 'Running', 'stopped' => 'Stopped', 'unhealthy' => 'Unhealthy',
    'partial' => 'Partial', 'not_found' => 'Not found', 'unknown' => 'Unknown',
];

$renderView = true;
