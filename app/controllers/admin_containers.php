<?php

/**
 * Controller: admin_containers (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_containers.php.
 * Admin-Interface: Container-Status – Rev. 41 / Rev. 48.3 (standard System & Integration page).
 *
 * Read-only status monitor for the eight dev/simulation targets. The web app
 * NEVER touches the Docker socket and offers NO start/stop/delete actions:
 * container control is CLI (`docker compose …`, `dev_and_test/simulations/simctl.sh`) or
 * the CINEHAUS Control Center only.
 *
 * Data source: GET /containers on the token-protected host proxy
 * (dev_and_test/tools_dev/docker_proxy.py → app/includes/docker_client.php).
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/docker_client.php';

$client = new DockerProxyClient();
$report = $client->containers();
$devMode = getenv('KINO_DEBUG') === '1';
$daten = is_array($report['data'] ?? null) ? $report['data'] : [];
$ziele = is_array($daten['targets'] ?? null) ? $daten['targets'] : [];

$statusLabel = [
    'running' => 'Running', 'stopped' => 'Stopped', 'unhealthy' => 'Unhealthy',
    'partial' => 'Partial', 'not_found' => 'Not found', 'unknown' => 'Unknown',
];

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
