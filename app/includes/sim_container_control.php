<?php

/**
 * Rev. 102 (Slice 5): Simulation & Test Container control — secure allowlist
 * executor for the Management Center "Simulation & Test Container" module.
 *
 * Security model:
 *  - Container identifiers come EXCLUSIVELY from the simulator registry
 *    (dev_and_test/tools_dev/stack_registry.json sim-* ids — the same source
 *    as cinema_control_sim_matrix(); the ids ARE the compose container names).
 *  - Actions are a fixed allowlist: start | stop | restart | status | logs.
 *  - Docker runs through proc_open() with an ARGUMENT ARRAY (no shell string),
 *    so no user input can ever reach a shell interpreter.
 *  - Every call requires an explicit allowlisted container key; unknown keys
 *    are rejected before any process is spawned.
 *
 * RBAC: the calling page/API enforces requireRecht('containers.manage').
 */

declare(strict_types=1);

require_once __DIR__ . '/cinema_control_lib.php';

/** Fixed action allowlist (never extend from user input). */
const SIM_CONTAINER_ACTION_START = 'start';
const SIM_CONTAINER_ACTION_STOP = 'stop';
const SIM_CONTAINER_ACTION_RESTART = 'restart';

/**
 * Allowlisted simulation/test containers: key (= docker container name) => meta.
 *
 * Rev. 106d: the ContainerControl registry v2 supplies the keys — sim-*
 * containers and the POS payment simulator (cinemagsys-pos-simulator).
 * Rev. 106e (client order): Matrix/Talk chat containers are NOT part of the
 * allowlist — only simulation & test targets. The keys still come EXCLUSIVELY
 * from the registry file (never from user input); the name guard allows
 * docker container name characters.
 *
 * @return array<string,array{name:string,label:string,group:string,port:string,url:string}>
 */
function sim_container_allowlist(): array
{
    $out = [];
    foreach (cinema_control_sim_matrix() as $row) {
        $name = (string)($row['name'] ?? '');
        if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,62}$/', $name) !== 1) {
            continue;
        }
        $label = trim((string)($row['label'] ?? ''));
        if ($label === '') {
            $label = ucwords(str_replace('-', ' ', (string)preg_replace('/^sim-/', '', $name)));
        }
        $out[$name] = [
            'name'  => $name,
            'label' => $label,
            'group' => (string)($row['group'] ?? 'tools'),
            'port'  => (string)($row['port'] ?? ''),
            'url'   => (string)($row['url'] ?? ''),
            // Rev. 112: functions hosted by this bundle container.
            'functions' => is_array($row['functions'] ?? null) ? $row['functions'] : [],
        ];
    }
    return $out;
}

/** Resolve a container key against the allowlist (null = rejected). */
function sim_container_resolve(string $key): ?array
{
    $allow = sim_container_allowlist();
    return $allow[$key] ?? null;
}

/**
 * Run a command WITHOUT a shell (proc_open argument array).
 *
 * @param list<string> $args
 * @return array{rc:int,out:string}
 */
function sim_container_run(array $args, int $timeout = 25): array
{
    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = @proc_open($args, $descriptors, $pipes);
    if (!is_resource($proc)) {
        return ['rc' => 127, 'out' => 'docker CLI not available'];
    }
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $rc = proc_close($proc);
    return ['rc' => $rc, 'out' => trim($out . ($err !== '' ? "\n" . $err : ''))];
}

/**
 * Live container states via one `docker ps -a` call (cached per request).
 *
 * @return array{ok:bool,containers:array<string,array{state:string,running_for:string,ports:string}>,error:string}
 */
function sim_container_states(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $res = sim_container_run(['docker', 'ps', '-a', '--format', '{{json .}}'], 15);
    $map = [];
    if ($res['rc'] === 0) {
        foreach (explode("\n", $res['out']) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] !== '{') {
                continue;
            }
            $j = json_decode($line, true);
            if (!is_array($j)) {
                continue;
            }
            $name = (string)($j['Names'] ?? '');
            if ($name === '') {
                continue;
            }
            $map[$name] = [
                'state'       => (string)($j['State'] ?? 'unknown'),
                'running_for' => (string)($j['RunningFor'] ?? ''),
                'ports'       => (string)($j['Ports'] ?? ''),
            ];
        }
    }
    $cache = [
        'ok'         => $res['rc'] === 0,
        'containers' => $map,
        'error'      => $res['rc'] === 0 ? '' : mb_substr($res['out'], 0, 200),
    ];
    return $cache;
}

/**
 * Status of one allowlisted container (badge: running|stopped|starting|error).
 *
 * @return array<string,mixed>
 */
function sim_container_status(string $key): array
{
    $meta = sim_container_resolve($key);
    if ($meta === null) {
        return ['ok' => false, 'error' => 'unknown container'];
    }
    $states = sim_container_states();
    $info = $states['containers'][$key] ?? null;
    $state = $info !== null ? $info['state'] : ($states['ok'] ? 'not_found' : 'unknown');
    $badge = 'stopped';
    if ($state === 'running') {
        $badge = 'running';
    } elseif (in_array($state, ['restarting', 'created', 'paused'], true)) {
        $badge = 'starting';
    } elseif ($state === 'dead') {
        $badge = 'error';
    }
    return [
        'ok'        => true,
        'meta'      => $meta,
        'state'     => $state,
        'badge'     => $badge,
        'uptime'    => (string)($info['running_for'] ?? ''),
        'ports'     => (string)($info['ports'] ?? ''),
        'docker_ok' => $states['ok'],
    ];
}

/**
 * Recent container log lines (0 = "Alle", capped at 5000).
 *
 * @return array{ok:bool,logs:string,error:string}
 */
function sim_container_logs(string $key, int $lines = 50): array
{
    if (sim_container_resolve($key) === null) {
        return ['ok' => false, 'logs' => '', 'error' => 'unknown container'];
    }
    if ($lines <= 0) {
        $lines = 5000;
    }
    $lines = max(1, min(5000, $lines));
    $res = sim_container_run(['docker', 'logs', '--no-color', '--tail', (string)$lines, $key], 20);
    return [
        'ok'    => $res['rc'] === 0,
        'logs'  => $res['out'],
        'error' => $res['rc'] === 0 ? '' : mb_substr($res['out'], 0, 200),
    ];
}

/** Path to the shared simulation state file (sim_state.json, Rev. 112). */
function sim_state_file(): string
{
    return __DIR__ . '/../../dev_and_test/simulations/sim_state.json';
}

/** Load sim_state.json as an array (empty array on missing/corrupt file). */
function sim_state_load(): array
{
    $file = sim_state_file();
    if (!is_file($file)) {
        return [];
    }
    $raw = @file_get_contents($file);
    $data = $raw !== false ? json_decode($raw, true) : null;
    return is_array($data) ? $data : [];
}

/**
 * Rev. 112 event budget: max simulation events (functions) per cycle.
 * The budget applies to FUNCTIONS, not containers — one container may host
 * several functions of a group event simultaneously.
 */
function sim_controller_max_events(): int
{
    $state = sim_state_load();
    return max(1, (int)($state['controller']['max_events_per_cycle'] ?? 10));
}

/**
 * Execute an allowlisted lifecycle action (start|stop|restart).
 *
 * @return array{ok:bool,output:string,error:string}
 */
function sim_container_action(string $key, string $action): array
{
    if (!in_array($action, [
        SIM_CONTAINER_ACTION_START, SIM_CONTAINER_ACTION_STOP, SIM_CONTAINER_ACTION_RESTART,
    ], true)) {
        return ['ok' => false, 'output' => '', 'error' => 'action not allowed'];
    }
    if (sim_container_resolve($key) === null) {
        return ['ok' => false, 'output' => '', 'error' => 'unknown container'];
    }
    $res = sim_container_run(['docker', $action, $key], 45);
    return [
        'ok'     => $res['rc'] === 0,
        'output' => mb_substr($res['out'], 0, 400),
        'error'  => $res['rc'] === 0 ? '' : mb_substr($res['out'], 0, 400),
    ];
}
