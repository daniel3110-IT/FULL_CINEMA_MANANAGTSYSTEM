<?php

/**
 * CLI: one-shot CINEHAUS ↔ ERP push (Rev. 71 S10; Rev. 83 S17 real client).
 *
 * Usage:
 *   php dev_and_test/tes_seed/erp_sync.php --provider=dolibarr [--dry-run] [--limit=100]
 *
 * Providers: dolibarr (`erp_dolibarr`), invoiceninja (`erp_invoiceninja`).
 * Pushes the film + snack catalogue as products with stable CINEHAUS refs
 * (FILM-<id>, SNACK-<id>) to the real provider REST API:
 *   Dolibarr: POST /api/index.php/products (auth: DOLAPIKEY header).
 * Duplicate refs are answered by Dolibarr with error 315 → counted as "exists".
 * No-op when the provider flag is OFF; fail-closed when the API key is missing.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/tes_seed/erp_sync.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/../../app/includes/erp_client.php';

$provider = 'dolibarr';
$dryRun = false;
$limit = 100;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--provider=')) {
        $provider = (string)substr($arg, 11);
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (str_starts_with($arg, '--limit=')) {
        $limit = max(1, (int)substr($arg, 8));
    }
}

if (erp_provider_base($provider) === '') {
    echo "[erp_sync] provider '$provider' flag is OFF — no-op\n";
    exit(0);
}
if (erp_provider_auth_headers($provider) === null) {
    fwrite(STDERR, "[erp_sync] API key for '{$provider}' is missing "
        . "(DOLIBARR_API_KEY / INVOICE_NINJA_API_TOKEN in .env)\n");
    exit(1);
}

$filme = [];
$snacks = [];
try {
    $filme = pdo()->query(
        'SELECT film_id, title, price FROM films WHERE is_active = 1 ORDER BY film_id LIMIT ' . (int)$limit
    )->fetchAll(PDO::FETCH_ASSOC);
    $snacks = pdo()->query(
        'SELECT id, name, price FROM snacks ORDER BY id LIMIT ' . (int)$limit
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    fwrite(STDERR, '[erp_sync] query failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$produkte = [];
foreach ($filme as $f) {
    $produkte[] = [
        'ref'        => 'FILM-' . (int)$f['film_id'],
        'label'      => (string)$f['title'],
        'type'       => '1',   // Dolibarr: 1 = service (ticket)
        'price'      => (string)$f['price'],
        'status'     => '1',
        'status_buy' => '1',
    ];
}
foreach ($snacks as $s) {
    $produkte[] = [
        'ref'        => 'SNACK-' . (int)$s['id'],
        'label'      => (string)$s['name'],
        'type'       => '0',   // Dolibarr: 0 = product (concession)
        'price'      => (string)$s['price'],
        'status'     => '1',
        'status_buy' => '1',
    ];
}

echo '[erp_sync] provider=' . $provider . ' products=' . count($produkte)
    . ' dry-run=' . ($dryRun ? 'yes' : 'no') . "\n";
if ($dryRun) {
    foreach (array_slice($produkte, 0, 3) as $p) {
        echo '  ' . json_encode($p, JSON_UNESCAPED_UNICODE) . "\n";
    }
    echo "[erp_sync] dry-run — no requests sent\n";
    exit(0);
}

$ok = 0;
$exists = 0;
$fehler = 0;
foreach ($produkte as $p) {
    $res = erp_client_request($provider, 'POST', '/api/index.php/products', $p);
    if ($res['ok']) {
        $ok++;
        continue;
    }
    if (str_contains($res['error'], '315')
        || str_contains(strtolower($res['error']), 'already exists')) {
        $exists++;
        continue;
    }
    $fehler++;
    fwrite(STDERR, '[erp_sync] ' . $p['ref'] . ': ' . $res['error'] . "\n");
}
echo "[erp_sync] created=$ok exists=$exists failed=$fehler\n";
exit($fehler === 0 ? 0 : 1);

