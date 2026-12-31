<?php

/**
 * Rev. 111/112: JSON proxy for the public transport simulation container
 * (`sim-map-transit`: bus · shuttle · taxi · S-Bahn · U-Bahn). The interactive
 * map NEVER simulates locally — it only reads state and posts allowlisted
 * events through this endpoint.
 *
 *   GET  api/map_bus.php?action=state   → {ok, state:{...container snapshot}}
 *   POST api/map_bus.php?action=event   body {"event":"dispatch|doors|depart|reset",
 *                                             "line":"bus|shuttle|taxi|sbahn|ubahn"}
 *
 * Guard chain (fail closed):
 *   1. container must be registered in the simulator registry
 *      (container_registry.json → cinema_control_sim_matrix())
 *   2. integration flag `sim_map_transit` must be ON (integrations.json / env)
 *   3. fixed event + line allowlists — unknown → 400
 *   4. container host/port come from the registry only (never request input)
 * Disabled → 503, unreachable → 502; the map panel stays disabled.
 * Architecture: docs/interactive_map/06_bus_sim_container_architecture.md
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../includes/interactive-map/map-bus-sim.php';

/** JSON output + end the request. */
function map_bus_out(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$action = (string)($_GET['action'] ?? 'state');

if ($action === 'state') {
    if (!imap_bus_sim_enabled()) {
        map_bus_out(503, ['ok' => false, 'error' => 'sim container disabled', 'container' => IMAP_BUS_SIM_ID]);
    }
    $res = imap_bus_sim_state();
    if (!$res['ok']) {
        map_bus_out(502, ['ok' => false, 'error' => $res['error'], 'container' => IMAP_BUS_SIM_ID]);
    }
    map_bus_out(200, ['ok' => true, 'state' => $res['state']]);
}

if ($action === 'event') {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        map_bus_out(405, ['ok' => false, 'error' => 'POST required']);
    }
    $raw = (string)file_get_contents('php://input');
    $body = json_decode($raw, true);
    $event = is_array($body) ? (string)($body['event'] ?? '') : (string)($_POST['event'] ?? '');
    $line = is_array($body) ? (string)($body['line'] ?? '') : (string)($_POST['line'] ?? '');
    $line = strtolower(trim($line)) !== '' ? strtolower(trim($line)) : 'bus';
    if (!in_array($event, IMAP_BUS_SIM_EVENTS, true)) {
        map_bus_out(400, ['ok' => false, 'error' => 'unknown event', 'allowed' => IMAP_BUS_SIM_EVENTS]);
    }
    if (!in_array($line, IMAP_BUS_SIM_LINES, true)) {
        map_bus_out(400, ['ok' => false, 'error' => 'unknown line', 'allowed' => IMAP_BUS_SIM_LINES]);
    }
    if (!imap_bus_sim_enabled()) {
        map_bus_out(503, ['ok' => false, 'error' => 'sim container disabled', 'container' => IMAP_BUS_SIM_ID]);
    }
    $res = imap_bus_sim_event($event, $line);
    if (!$res['ok']) {
        map_bus_out(502, ['ok' => false, 'error' => $res['error'], 'container' => IMAP_BUS_SIM_ID]);
    }
    map_bus_out(200, ['ok' => true, 'state' => $res['state']]);
}

map_bus_out(400, ['ok' => false, 'error' => 'unknown action']);
