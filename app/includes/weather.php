<?php

/**
 * Rev. 83 (S19, ADR-Rev83-06 D2): weather provider — SIMULATOR-FIRST.
 *
 * Deterministic simulated weather (date-seeded) is the only source until a
 * live provider is explicitly approved and enabled:
 *   CINEHAUS_WEATHER_LIVE=1 + CINEHAUS_WEATHER_URL=<json {condition,temp_c}>
 * No external call by default (§2c decision gate — D2 default = sim-first).
 * Contract: ['ok'=>bool, 'data'=>['condition'=>string,'temp_c'=>int,'source'=>'sim'|'live'], 'error'=>string]
 * NEVER throws; a failing live call falls back to the simulator.
 */

declare(strict_types=1);

/** Deterministic simulated weather for a day (8..26 °C, 4 conditions). */
function wetter_simuliert(?int $tagSuffix = null): array
{
    $seed = (int)date('Ymd') + ($tagSuffix ?? 0);
    $zustaende = ['sunny', 'partly_cloudy', 'cloudy', 'rain'];
    return [
        'condition' => $zustaende[$seed % count($zustaende)],
        'temp_c'    => 8 + ($seed % 19),
        'source'    => 'sim',
    ];
}

/** Current weather (sim by default; live only when explicitly enabled). */
function wetter_aktuell(): array
{
    $live = strtolower(trim((string)(getenv('CINEHAUS_WEATHER_LIVE') ?: ''))) === '1';
    $url = trim((string)(getenv('CINEHAUS_WEATHER_URL') ?: ''));
    if ($live && $url !== '' && function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT        => 3,
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            ]);
            $roh = curl_exec($ch);
            $json = is_string($roh) ? json_decode($roh, true) : null;
            if (is_array($json) && isset($json['condition'], $json['temp_c'])) {
                return ['ok' => true, 'data' => [
                    'condition' => (string)$json['condition'],
                    'temp_c'    => (int)$json['temp_c'],
                    'source'    => 'live',
                ], 'error' => ''];
            }
        }
    }
    return ['ok' => true, 'data' => wetter_simuliert(), 'error' => ''];
}
