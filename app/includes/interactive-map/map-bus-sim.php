<?php

/**
 * Rev. 111: Bus & shuttle simulation bridge — ONLY via the sim-* container fleet.
 *
 * The map never simulates on its own: the state machine lives in the dedicated
 * container `sim-map-transit` (dev_and_test/services/sim_map_transit, profile
 * `sim`, registered in stack_registry.json + container_registry.json and
 * docker-compose.sim.yml, 127.0.0.1:9034). This helper
 *   - resolves the container EXCLUSIVELY from the simulator registry
 *     (cinema_control_sim_matrix(), the same source as the Control GUI),
 *   - gates everything behind the integration flag `sim_map_transit`,
 *   - proxies only the fixed action allowlist dispatch | doors | depart | reset
 *     through the hardware bridge (hw_bridge_get / hw_bridge_post).
 *
 * Fail-safe: unregistered / flag off / container unreachable → enabled = false;
 * the map panel stays disabled and there is NO local fallback simulation.
 * Architecture: docs/interactive_map/06_bus_sim_container_architecture.md
 */

declare(strict_types=1);

require_once __DIR__ . '/../integrations.php';
require_once __DIR__ . '/../cinema_hw_bridge.php';
require_once __DIR__ . '/../cinema_control_lib.php';

const IMAP_BUS_SIM_ID     = 'sim-map-transit';
const IMAP_BUS_SIM_PORT   = 9034;
const IMAP_BUS_SIM_EVENTS = ['dispatch', 'doors', 'depart', 'reset'];
/** Rev. 112: public transport lines (bus · shuttle · taxi · S-Bahn · U-Bahn). */
const IMAP_BUS_SIM_LINES  = ['bus', 'shuttle', 'taxi', 'sbahn', 'ubahn'];

/** Registry row of the transit simulator container (null when not registered). */
function imap_bus_sim_container(): ?array
{
    if (!function_exists('cinema_control_sim_matrix')) {
        return null;
    }
    foreach (cinema_control_sim_matrix() as $row) {
        if ((string)($row['id'] ?? '') === IMAP_BUS_SIM_ID) {
            return $row;
        }
    }
    return null;
}

/** Is the simulation usable? Container registered AND integration flag ON. */
function imap_bus_sim_enabled(): bool
{
    if (imap_bus_sim_container() === null) {
        return false;
    }
    return integration_enabled('sim_map_transit');
}

/** Internal base URL of the simulator container (docker network, never user input). */
function imap_bus_sim_base_url(): string
{
    $row = imap_bus_sim_container();
    if ($row === null) {
        return '';
    }
    $host = trim((string)($row['name'] ?? '')) !== '' ? (string)$row['name'] : IMAP_BUS_SIM_ID;
    $port = trim((string)($row['port'] ?? '')) !== '' ? (string)$row['port'] : (string)IMAP_BUS_SIM_PORT;
    return 'http://' . $host . ':' . $port;
}

/**
 * Read the container state snapshot (GET /state).
 *
 * @return array{ok:bool,state:?array,error:string}
 */
function imap_bus_sim_state(): array
{
    if (!imap_bus_sim_enabled()) {
        return ['ok' => false, 'state' => null, 'error' => 'sim container disabled'];
    }
    $res = hw_bridge_get(imap_bus_sim_base_url() . '/state');
    $data = is_array($res['data'] ?? null) ? $res['data'] : null;
    if (!$res['ok'] || $data === null) {
        return ['ok' => false, 'state' => null, 'error' => $res['error'] ?: 'invalid response'];
    }
    if ((string)($data['simulator'] ?? '') !== IMAP_BUS_SIM_ID) {
        return ['ok' => false, 'state' => null, 'error' => 'unexpected simulator'];
    }
    return ['ok' => true, 'state' => $data, 'error' => ''];
}

/**
 * Send one allowlisted event for one transport line to the container (POST /event).
 *
 * @return array{ok:bool,state:?array,error:string}
 */
function imap_bus_sim_event(string $event, string $line = 'bus'): array
{
    if (!in_array($event, IMAP_BUS_SIM_EVENTS, true)) {
        return ['ok' => false, 'state' => null, 'error' => 'unknown event'];
    }
    $line = trim($line) !== '' ? strtolower(trim($line)) : 'bus';
    if (!in_array($line, IMAP_BUS_SIM_LINES, true)) {
        return ['ok' => false, 'state' => null, 'error' => 'unknown line'];
    }
    if (!imap_bus_sim_enabled()) {
        return ['ok' => false, 'state' => null, 'error' => 'sim container disabled'];
    }
    $res = hw_bridge_post(imap_bus_sim_base_url() . '/event', ['event' => $event, 'line' => $line]);
    $data = is_array($res['data'] ?? null) ? $res['data'] : null;
    if (!$res['ok'] || $data === null) {
        return ['ok' => false, 'state' => null, 'error' => $res['error'] ?: 'invalid response'];
    }
    return ['ok' => true, 'state' => $data, 'error' => ''];
}

/**
 * Payload block for the map JSON (`imap_render()` → `$data['sim']`).
 *
 * @return array<string,mixed>
 */
function imap_bus_sim_payload(): array
{
    $row = imap_bus_sim_container();
    return [
        'enabled'   => imap_bus_sim_enabled(),
        'container' => $row !== null ? (string)($row['name'] ?? IMAP_BUS_SIM_ID) : IMAP_BUS_SIM_ID,
        'endpoint'  => 'api/map_bus.php',
        'events'    => IMAP_BUS_SIM_EVENTS,
        'lines'     => IMAP_BUS_SIM_LINES,
    ];
}
