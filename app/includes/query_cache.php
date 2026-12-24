<?php

/**
 * Rev. 58: lightweight file-based query/response cache (no external services).
 *
 * Usage:
 *   $rows = query_cache_holen('schedule:list:<hash>', 60, static fn (): array => ...);
 *   query_cache_invalidieren('schedule');   // on every schedule write
 *
 * The key prefix before the first `:` is the tag; invalidation removes every
 * cache file of that tag, so editing in the Kinoplan immediately refreshes the
 * merged Zeitplan (both use the tag `schedule`). TTL in seconds.
 * Cache dir: app/cache/query (created on demand, JSON files).
 */

declare(strict_types=1);

/** Cache directory (created on demand). */
function query_cache_dir(): string
{
    return __DIR__ . '/../cache/query';
}

/** Cache file path for a key (tag prefix preserved for tag invalidation). */
function query_cache_pfad(string $key): string
{
    $teile = explode(':', $key, 2);
    $tag = (string)(preg_replace('/[^a-z0-9_-]/i', '', $teile[0]) ?: 'all');
    return query_cache_dir() . '/' . $tag . '__' . md5($key) . '.json';
}

/**
 * Return the cached value for $key or compute + store it via $erzeuger.
 *
 * @template T
 * @param callable():T $erzeuger
 * @return T
 */
function query_cache_holen(string $key, int $ttl, callable $erzeuger)
{
    $pfad = query_cache_pfad($key);
    if (is_file($pfad)) {
        $roh = @file_get_contents($pfad);
        $daten = $roh !== false ? json_decode($roh, true) : null;
        if (
            is_array($daten) && isset($daten['at'], $daten['wert'])
            && (time() - (int)$daten['at']) < $ttl
        ) {
            return $daten['wert'];
        }
    }
    $wert = $erzeuger();
    $dir = query_cache_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents($pfad, json_encode(['at' => time(), 'wert' => $wert], JSON_UNESCAPED_UNICODE));
    return $wert;
}

/** Invalidate all cache files of a tag (e.g. `schedule`) — call on every write. */
function query_cache_invalidieren(string $tag): void
{
    $tag = (string)preg_replace('/[^a-z0-9_-]/i', '', $tag);
    if ($tag === '') {
        return;
    }
    foreach (glob(query_cache_dir() . '/' . $tag . '__*.json') ?: [] as $datei) {
        @unlink($datei);
    }
}
