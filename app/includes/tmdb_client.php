<?php

/**
 * TMDB metadata client (Rev. 46, M-7) — cached, rate-limited, never throws.
 *
 * Contract (AGENT.md §6 rule 4): ['ok'=>bool,'data'=>mixed,'error'=>string].
 * Key: env TMDB_API_KEY only (never in code/repo). Cache: JSON files in the
 * system temp dir (TTL 24 h); a stale cache entry is used as fallback when the
 * API is unreachable or answers 429/5xx (graceful degradation). Rate limit:
 * at least 300 ms between live requests.
 */

declare(strict_types=1);

const TMDB_BASIS_URL = 'https://api.themoviedb.org/3';
const TMDB_CACHE_TTL = 86400;
const TMDB_MIN_INTERVALL_MS = 300;

function tmdb_cache_dir(): string
{
    $dir = rtrim(sys_get_temp_dir(), '/\\') . '/cinehaus_tmdb_cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function tmdb_cache_datei(string $schluessel): string
{
    return tmdb_cache_dir() . '/' . hash('sha256', $schluessel) . '.json';
}

/** Rate limit: wait until at least TMDB_MIN_INTERVALL_MS since the last call. */
function tmdb_rate_limit(): void
{
    $marker = tmdb_cache_dir() . '/last_call';
    $letzte = is_file($marker) ? (int)file_get_contents($marker) : 0;
    $jetztMs = (int)(microtime(true) * 1000);
    $warten = TMDB_MIN_INTERVALL_MS - ($jetztMs - $letzte);
    if ($warten > 0) {
        usleep($warten * 1000);
    }
    @file_put_contents($marker, (string)(int)(microtime(true) * 1000));
}

/**
 * GET request against TMDB with cache (+ stale fallback) and rate limit.
 * @param array<string,scalar> $query
 * @return array{ok:bool,data:mixed,error:string}
 */
function tmdb_anfrage(string $pfad, array $query = []): array
{
    $key = trim((string)getenv('TMDB_API_KEY'));
    if ($key === '') {
        return ['ok' => false, 'data' => null, 'error' => 'TMDB_API_KEY ist nicht gesetzt.'];
    }
    $pfad = '/' . ltrim($pfad, '/');
    ksort($query);
    $cacheSchluessel = $pfad . '?' . http_build_query($query);
    $cacheDatei = tmdb_cache_datei($cacheSchluessel);
    if (is_file($cacheDatei) && (time() - (int)filemtime($cacheDatei)) < TMDB_CACHE_TTL) {
        $daten = json_decode((string)file_get_contents($cacheDatei), true);
        if (is_array($daten)) {
            return ['ok' => true, 'data' => $daten, 'error' => ''];
        }
    }
    $daten = null;
    $fehler = '';
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'data' => null, 'error' => 'PHP-Curl-Erweiterung fehlt.'];
    }
    tmdb_rate_limit();
    $url = TMDB_BASIS_URL . $pfad . '?' . http_build_query($query + ['api_key' => $key]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        // Rev. P2 (Q-7): Verbindungs-Timeout getrennt vom Gesamt-Timeout.
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $roh = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curlFehler = curl_error($ch);
    // Rev. P2 (Q-3): curl_close() entfernt (PHP 8.5 deprecated, seit 8.0 wirkungslos).
    if ($roh === false) {
        $fehler = 'TMDB nicht erreichbar: ' . $curlFehler;
    } elseif ($status < 200 || $status >= 300) {
        $fehler = 'TMDB HTTP ' . $status;
    } else {
        $dekodiert = json_decode((string)$roh, true);
        if (is_array($dekodiert)) {
            $daten = $dekodiert;
            @file_put_contents($cacheDatei, (string)$roh);
        } else {
            $fehler = 'TMDB-Antwort nicht lesbar.';
        }
    }
    if ($daten !== null) {
        return ['ok' => true, 'data' => $daten, 'error' => ''];
    }
    // Stale cache fallback (graceful degradation when the API is down).
    if (is_file($cacheDatei)) {
        $alt = json_decode((string)file_get_contents($cacheDatei), true);
        if (is_array($alt)) {
            return ['ok' => true, 'data' => $alt, 'error' => $fehler . ' (Cache-Fallback)'];
        }
    }
    return ['ok' => false, 'data' => null,
            'error' => $fehler !== '' ? $fehler : 'TMDB-Anfrage fehlgeschlagen.'];
}

/**
 * Film search by title (optional release year).
 * @return array{ok:bool,data:mixed,error:string}
 */
function tmdb_film_suche(string $titel, int $jahr = 0): array
{
    $query = ['query' => $titel];
    if ($jahr > 0) {
        $query['year'] = $jahr;
    }
    return tmdb_anfrage('/search/movie', $query);
}
