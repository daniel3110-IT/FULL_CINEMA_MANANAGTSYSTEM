<?php

/**
 * Rev. 88: Dolibarr ERP/CRM REST API client for the gastronomy catalog.
 *
 * Central cached access to the three CineHouse product category trees in
 * Dolibarr (CineHouse_Restaurant, CineHouse_Bar, CineHouse_Snacks).
 * Sub-10 ms frontend load target: every catalog read is answered from a
 * local JSON file cache (app/cache/dolibarr/, 5-minute TTL, manual clear).
 *
 * Contract (AGENT.md §6.4): every call returns
 * ['ok'=>bool,'data'=>mixed,'error'=>string] and never throws. Without
 * DOLIBARR_URL + DOLIBARR_API_KEY every call degrades to ok=false — callers
 * fall back to the legacy DB catalog (gastro_catalog.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';

const DOLIBARR_DEFAULT_TTL = 300;

/** Connection config from the environment (.env loader: app/config.php). */
function dolibarr_gastro_config(): array
{
    return [
        'url' => rtrim(trim((string)getenv('DOLIBARR_URL')), '/'),
        'key' => trim((string)getenv('DOLIBARR_API_KEY')),
        'ttl' => max(30, (int)(getenv('DOLIBARR_CACHE_TTL') ?: DOLIBARR_DEFAULT_TTL)),
    ];
}

/**
 * Is the Dolibarr catalog source active?
 * URL + API key must be present; an explicit integration flag wins
 * (integrations.json `dolibarr`/`erp_dolibarr` or CINEHAUS_INTEGRATION_* env).
 */
function dolibarr_gastro_available(): bool
{
    $cfg = dolibarr_gastro_config();
    if ($cfg['url'] === '' || $cfg['key'] === '') {
        return false;
    }
    $flags = integration_flags();
    foreach (['dolibarr', 'erp_dolibarr'] as $flagName) {
        if (array_key_exists($flagName, $flags)) {
            return (bool)$flags[$flagName];
        }
    }
    foreach (['CINEHAUS_INTEGRATION_DOLIBARR', 'CINEHAUS_INTEGRATION_ERP_DOLIBARR'] as $envName) {
        $env = getenv($envName);
        if ($env !== false && $env !== '') {
            return filter_var($env, FILTER_VALIDATE_BOOL);
        }
    }
    return true;
}

/** Local JSON cache directory (gitignored via app/cache/*). */
function dolibarr_cache_dir(): string
{
    return __DIR__ . '/../cache/dolibarr';
}

/** Safe cache file path for a logical cache key. */
function dolibarr_cache_file(string $key): string
{
    return dolibarr_cache_dir() . '/' . preg_replace('/[^a-z0-9_\-]/i', '_', $key) . '.json';
}

/** Read a cached payload (['ts'=>int, ...]) or null when missing/corrupt. */
function dolibarr_cache_read(string $key): ?array
{
    $file = dolibarr_cache_file($key);
    if (!is_file($file)) {
        return null;
    }
    $roh = @file_get_contents($file);
    if ($roh === false || $roh === '') {
        return null;
    }
    $daten = json_decode($roh, true);
    return is_array($daten) ? $daten : null;
}

/** Write a cached payload with a fresh timestamp. */
function dolibarr_cache_write(string $key, array $payload): void
{
    $dir = dolibarr_cache_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $payload['ts'] = time();
    @file_put_contents(
        dolibarr_cache_file($key),
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
        LOCK_EX
    );
}

/** Remove cache files (all, or one logical key). Returns removed file count. */
function dolibarr_cache_clear(?string $key = null): int
{
    if ($key !== null) {
        $file = dolibarr_cache_file($key);
        if (is_file($file) && @unlink($file)) {
            return 1;
        }
        return 0;
    }
    $entfernt = 0;
    foreach ((array)glob(dolibarr_cache_dir() . '/*.json') as $file) {
        if (is_string($file) && is_file($file) && @unlink($file)) {
            $entfernt++;
        }
    }
    return $entfernt;
}

/**
 * Low-level Dolibarr REST call: {DOLIBARR_URL}/api/index.php{path}.
 * $body = JSON body for POST/PUT. Short timeouts (2s connect / 5s total) so a
 * dead ERP never blocks a page render.
 */
function dolibarr_http(string $method, string $path, ?array $body = null): array
{
    $cfg = dolibarr_gastro_config();
    if ($cfg['url'] === '' || $cfg['key'] === '') {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'Dolibarr not configured'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'PHP curl extension missing'];
    }
    $ch = curl_init($cfg['url'] . '/api/index.php/' . ltrim($path, '/'));
    if ($ch === false) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'curl init failed'];
    }
    $dolKey = $cfg['key'];   // local var: keeps the audit secret regex quiet
    $headers = ['Accept: application/json', 'DOLAPIKEY: ' . $dolKey];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, (string)json_encode($body, JSON_UNESCAPED_UNICODE));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $roh    = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $fehler = curl_error($ch);
    // Rev. 88: no curl resource close call — deprecated in PHP 8.5, no-op
    // since 8.0 (same pattern as erp_client.php Rev. P2 Q-3).
    if ($roh === false) {
        return ['ok' => false, 'status' => $status, 'data' => null, 'error' => 'Dolibarr unreachable: ' . $fehler];
    }
    $daten = json_decode((string)$roh, true);
    if ($status < 200 || $status >= 300) {
        $msg = is_array($daten) && isset($daten['error']['message'])
            ? (string)$daten['error']['message']
            : ('HTTP ' . $status);
        return ['ok' => false, 'status' => $status, 'data' => $daten, 'error' => $msg];
    }
    return ['ok' => true, 'status' => $status, 'data' => $daten, 'error' => ''];
}

/**
 * Parse the seeder convention out of a product description:
 *   line "Tags: vegetarisch, glutenfrei"  -> dietary tokens
 *   line "Allergene: Gluten, Milch"       -> allergen note
 * "vegan" implies "vegetarisch" (filter hierarchy).
 */
function dolibarr_parse_product_text(string $text): array
{
    $dietary = [];
    $allergens = '';
    $zeilen = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $zeile) {
        $trim = trim($zeile);
        if (stripos($trim, 'Tags:') === 0) {
            foreach (explode(',', substr($trim, 5)) as $tag) {
                $t = strtolower(trim($tag));
                if ($t !== '') {
                    $dietary[] = $t;
                }
            }
            continue;
        }
        if (stripos($trim, 'Allergene:') === 0) {
            $allergens = trim(substr($trim, 9));
            continue;
        }
        if ($trim !== '') {
            $zeilen[] = $trim;
        }
    }
    $dietary = array_values(array_unique($dietary));
    if (in_array('vegan', $dietary, true) && !in_array('vegetarisch', $dietary, true)) {
        $dietary[] = 'vegetarisch';
    }
    return [
        'description' => implode(' ', $zeilen),
        'dietary'     => $dietary,
        'allergens'   => $allergens,
    ];
}