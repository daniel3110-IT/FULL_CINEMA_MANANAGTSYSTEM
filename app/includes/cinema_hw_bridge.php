<?php

/**
 * Cinema hardware bridge client (Rev. 71, Slice S5).
 *
 * Contract: hw_send($idSaal, $device, $command) → ['ok'=>bool,'data'=>mixed,
 * 'error'=>string] — never throws (AGENT.md §6.4, integrations contract).
 * When the cinema-control simulator is active (`sim_cinema_control`) the
 * bridge POSTs to sim-cinema-control:9000; otherwise it degrades to an
 * audited no-op (the controller writes the audit row).
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';

/** Hardware command whitelist — fail-closed for unknown devices/commands. */
const HW_COMMANDS = [
    'lighting' => ['preset', 'dimmed', 'feature', 'clean', 'full'],
    'curtain'  => ['open', 'stop', 'close'],
    'masking'  => ['mask_1_85', 'mask_2_39', 'mask_1_33', 'mask_auto'],
    'av'       => ['dcp', 'hdmi1', 'hdmi2', 'wireless_mic', 'off'],
    'vip'      => ['heat_on', 'heat_off', 'recliner_reset'],
];

/** Is the device/command pair allowed by the whitelist? */
function hw_command_valid(string $device, string $command): bool
{
    return in_array($command, HW_COMMANDS[$device] ?? [], true);
}

/**
 * POST a JSON event to a simulator; returns the standard client envelope.
 *
 * @param array<string,mixed> $payload
 * @return array{ok:bool,data:mixed,error:string}
 */
function hw_bridge_post(string $url, array $payload): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'data' => null, 'error' => 'curl unavailable'];
    }
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'data' => null, 'error' => 'curl init failed'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => (string)json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_TIMEOUT        => 1,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($body === false) {
        $err = (string)curl_error($ch);
        return ['ok' => false, 'data' => null, 'error' => $err];
    }
    return [
        'ok'    => $code >= 200 && $code < 300,
        'data'  => json_decode((string)$body, true),
        'error' => $code >= 200 && $code < 300 ? '' : ('HTTP ' . $code),
    ];
}

/**
 * GET a JSON snapshot from a simulator (Rev. 111: sim-map-transit /state).
 *
 * @return array{ok:bool,data:mixed,error:string}
 */
function hw_bridge_get(string $url): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'data' => null, 'error' => 'curl unavailable'];
    }
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'data' => null, 'error' => 'curl init failed'];
    }
    curl_setopt_array($ch, [
        CURLOPT_HTTPGET        => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_TIMEOUT        => 1,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($body === false) {
        return ['ok' => false, 'data' => null, 'error' => (string)curl_error($ch)];
    }
    return [
        'ok'    => $code >= 200 && $code < 300,
        'data'  => json_decode((string)$body, true),
        'error' => $code >= 200 && $code < 300 ? '' : ('HTTP ' . $code),
    ];
}

/**
 * Send one hardware command for a hall through the simulator bridge.
 *
 * @return array{ok:bool,data:mixed,error:string}
 */
function hw_send(int $idSaal, string $device, string $command): array
{
    if (!hw_command_valid($device, $command)) {
        return ['ok' => false, 'data' => null, 'error' => 'unknown hardware command'];
    }
    if (!integration_enabled('sim_cinema_control')) {
        return ['ok' => true, 'data' => ['simulated' => 'noop'], 'error' => ''];
    }
    return hw_bridge_post('http://sim-cinema-control:9000/event', [
        'event' => 'hw',
        'extra' => ['hall' => $idSaal, 'device' => $device, 'command' => $command],
    ]);
}

/**
 * Inject one chaos scenario through the chaos engine (Sim Deck, S6).
 *
 * @param array<string,mixed> $extra
 * @return array{ok:bool,data:mixed,error:string}
 */
function chaos_inject(string $event, array $extra = []): array
{
    if (!integration_enabled('sim_chaos_engine')) {
        return ['ok' => true, 'data' => ['simulated' => 'noop'], 'error' => ''];
    }
    return hw_bridge_post('http://sim-chaos-engine:9025/event', [
        'event' => $event,
        'extra' => $extra,
    ]);
}
