<?php

/**
 * Page "admin_sim_containers_api" (Rev. 102, Slice 5): JSON API for the
 * Management Center "Simulation & Test Container" module.
 *
 * Dispatched before the layout by the front controller
 * (?seite=admin_sim_containers&api=logs|status). RBAC: containers.manage
 * (fail-closed 403 JSON). Container keys and actions are validated against
 * the strict server-side allowlist (includes/sim_container_control.php).
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// RBAC — admin/infrastructure permission required (mgmt short-circuits).
if (!hat_recht('containers.manage')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}

require_once __DIR__ . '/../includes/sim_container_control.php';

$apiAction = (string)($_GET['api'] ?? '');

if ($apiAction === 'logs') {
    $key = (string)($_GET['key'] ?? '');
    $lines = (int)($_GET['lines'] ?? 50);
    $res = sim_container_logs($key, $lines);
    http_response_code($res['ok'] ? 200 : 400);
    echo json_encode($res);
    exit;
}

if ($apiAction === 'status') {
    $out = [];
    foreach (array_keys(sim_container_allowlist()) as $key) {
        $st = sim_container_status($key);
        $out[$key] = [
            'state'  => (string)($st['state'] ?? 'unknown'),
            'badge'  => (string)($st['badge'] ?? 'stopped'),
            'uptime' => (string)($st['uptime'] ?? ''),
        ];
    }
    echo json_encode(['ok' => true, 'containers' => $out]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'unknown api action']);
