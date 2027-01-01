<?php

/**
 * Controller: admin_erp_cache (Rev. 122, F-118) — ERP cache health:
 * app/cache/dolibarr TTL inspector + force invalidate button.
 */

declare(strict_types=1);

$cacheDir = realpath(__DIR__ . '/../cache/dolibarr');
$cacheDir = $cacheDir !== false ? $cacheDir : (__DIR__ . '/../cache/dolibarr');
$cacheTtlSeconds = 86400;   // 24h default TTL window
$cacheMeldung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'invalidate') {
        $removed = 0;
        foreach (glob($cacheDir . '/*') ?: [] as $datei) {
            if (is_file($datei) && @unlink($datei)) {
                $removed++;
            }
        }
        audit('erp_cache_invalidated', 'app/cache/dolibarr', 'removed=' . $removed);
        $cacheMeldung = 'Cache invalidiert — ' . $removed . ' Datei(en) entfernt.';
    }
}

$cacheDateien = [];
$cacheGesamtBytes = 0;
foreach (is_dir($cacheDir) ? (glob($cacheDir . '/*') ?: []) : [] as $datei) {
    if (!is_file($datei)) {
        continue;
    }
    $size  = (int)@filesize($datei);
    $mtime = (int)@filemtime($datei);
    $age   = max(0, time() - $mtime);
    $cacheDateien[] = [
        'name'     => basename($datei),
        'size'     => $size,
        'age'      => $age,
        'stale'    => $age > $cacheTtlSeconds,
    ];
    $cacheGesamtBytes += $size;
}
usort($cacheDateien, static fn(array $a, array $b): int => $b['age'] <=> $a['age']);
$renderView = true;
