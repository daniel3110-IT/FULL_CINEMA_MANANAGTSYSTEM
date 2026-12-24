<?php

/**
 * Rev. 83 (S11, ADR-Rev83-01): data gateway foundation — the strangler
 * boundary between the UI containers and the Core API.
 *
 * Modes (CINEHAUS_DATA_MODE):
 *   direct  (default) — dev / monolith: call sites keep using pdo() directly.
 *   service           — container mode: modules read/write data EXCLUSIVELY
 *                       via core-api internal REST (gateway_request()).
 *
 * Contract: docs/05_openapi/cinehaus-internal-api-v1.yaml
 * Contract rule: gateway_request() NEVER throws; every call returns
 * ['ok'=>bool, 'data'=>mixed, 'error'=>string, 'code'=>int] (AGENT.md §6.4).
 * No silent fallback to the DB in service mode — callers handle ok=false.
 */

declare(strict_types=1);

/** Gateway mode of this container: "direct" (default) or "service". */
function gateway_modus(): string
{
    $m = strtolower(trim((string)(getenv('CINEHAUS_DATA_MODE') ?: 'direct')));
    return $m === 'service' ? 'service' : 'direct';
}

/** Are gateway calls active in this container? (service + URL + token present) */
function gateway_aktiv(): bool
{
    if (gateway_modus() !== 'service') {
        return false;
    }
    $url = trim((string)(getenv('CINEHAUS_CORE_API_URL') ?: ''));
    $tok = trim((string)(getenv('CINEHAUS_SERVICE_TOKEN') ?: ''));
    return $url !== '' && $tok !== '';
}

/** Configured core-api base URL (without trailing slash). */
function gateway_base_url(): string
{
    return rtrim(trim((string)(getenv('CINEHAUS_CORE_API_URL') ?: '')), '/');
}

/**
 * One Core-API call over the internal service API (never throws).
 *
 * @param string               $method  HTTP verb (GET/POST/PUT/DELETE)
 * @param string               $path    contract path, e.g. "internal/v1/health"
 * @param array<string,mixed>  $payload JSON body for non-GET calls
 * @return array{ok:bool,data:mixed,error:string,code:int}
 */
function gateway_request(string $method, string $path, array $payload = []): array
{
    $fehler = static function (string $msg, int $code = 0): array {
        return ['ok' => false, 'data' => null, 'error' => $msg, 'code' => $code];
    };
    if (!gateway_aktiv()) {
        return $fehler('gateway inactive (CINEHAUS_DATA_MODE/CORE_API_URL/SERVICE_TOKEN)', 0);
    }
    if (!function_exists('curl_init')) {
        return $fehler('curl extension missing', 0);
    }
    // Path may carry query parameters ("internal/v1/catalog/screenings?film=5"):
    // they are forwarded as regular query parameters next to the router `pfad`.
    $teile = explode('?', ltrim($path, '/'), 2);
    $url = gateway_base_url() . '/api/internal.php?pfad=' . $teile[0]
        . (isset($teile[1]) && $teile[1] !== '' ? '&' . $teile[1] : '');
    $ch = curl_init($url);
    if ($ch === false) {
        return $fehler('curl init failed', 0);
    }
    $methode = strtoupper($method);
    $headers = [
        'Accept: application/json',
        'X-Service-Token: ' . trim((string)getenv('CINEHAUS_SERVICE_TOKEN')),
        'X-Service-Name: ' . (trim((string)(getenv('CINEHAUS_SERVICE_NAME') ?: 'app'))),
    ];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 3,
        CURLOPT_CUSTOMREQUEST  => $methode,
    ];
    if ($methode !== 'GET') {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_POSTFIELDS] = (string)json_encode($payload);
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $roh = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    // PHP 8.5: curl_close() is deprecated — the handle is freed automatically.
    if ($roh === false) {
        return $fehler('core-api unreachable: ' . (string)curl_error($ch), $code);
    }
    $json = json_decode((string)$roh, true);
    if (!is_array($json)) {
        return $fehler('invalid JSON from core-api', $code);
    }
    if ($code < 200 || $code >= 300) {
        $msg = (string)($json['error']['message'] ?? ('HTTP ' . $code));
        return ['ok' => false, 'data' => $json, 'error' => $msg, 'code' => $code];
    }
    return ['ok' => true, 'data' => $json['data'] ?? $json, 'error' => '', 'code' => $code];
}
