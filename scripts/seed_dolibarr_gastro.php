<?php

/**
 * Rev. 88: idempotent Dolibarr gastronomy seeder — 500 POS-ready test products.
 *
 * Creates the 3 category trees (CineHouse_Restaurant / _Bar / _Snacks with 15
 * subcategories) and 500 products configured for Dolibarr POS / TakePOS:
 * type=0 (physical), status=1 (on sale), status_buy=1, price_base_type=TTC,
 * VAT 19 %/7 %, dietary tags + allergen notes inside the description.
 *
 * Idempotent: existing categories match by label, existing products by ref
 * (CH-<SUB>-###) are skipped — a re-run never creates anything twice.
 *
 * CLI:  php scripts/seed_dolibarr_gastro.php [--dry-run] [--clear-cache]
 * Web:  /scripts/seed_dolibarr_gastro.php?run=1&token=<KINO_API_TOKEN>[&dry_run=1]
 * Needs DOLIBARR_URL + DOLIBARR_API_KEY in .env (docs:
 * 07_Cinema_Domain_and_Features/06_dolibarr_gastro_integration.md).
 */

declare(strict_types=1);

require_once __DIR__ . '/../app/includes/dolibarr_gastro.php';

$istCli = PHP_SAPI === 'cli';
$args   = $istCli ? array_slice($argv ?? [], 1) : [];
$dryRun = in_array('--dry-run', $args, true) || (($_GET['dry_run'] ?? '') === '1');
$cache  = in_array('--clear-cache', $args, true) || isset($_GET['clear_cache']);

if (!$istCli) {
    header('Content-Type: text/plain; charset=utf-8');
    $token    = (string)($_GET['token'] ?? '');
    $erwartet = trim((string)getenv('KINO_API_TOKEN'));
    if (!isset($_GET['run']) || $erwartet === '' || !hash_equals($erwartet, $token)) {
        http_response_code(403);
        echo "403 - web mode requires ?run=1&token=<KINO_API_TOKEN>\n";
        exit;
    }
}

function seeder_out(string $line): void
{
    echo $line . "\n";
}

/** Resolve or create one product category (type 0). Returns its id (0 = unknown). */
function seeder_ensure_category(
    array &$catIds,
    string $label,
    int $parentId,
    int &$created,
    bool $dryRun
): int {
    $key = mb_strtolower(trim($label));
    if (isset($catIds[$key])) {
        return (int)$catIds[$key];
    }
    if ($dryRun) {
        $created++;
        return 0;
    }
    $res = dolibarr_http('POST', '/categories', [
        'label'     => $label,
        'type'      => 0,
        'parent_id' => $parentId,
    ]);
    $id = is_array($res['data'] ?? null) ? (int)($res['data']['id'] ?? 0) : (int)($res['data'] ?? 0);
    if ($res['ok'] && $id > 0) {
        $catIds[$key] = $id;
        $created++;
        return $id;
    }
    seeder_out('WARN: category "' . $label . '" not created: ' . (string)$res['error']);
    return 0;
}

if ($cache) {
    seeder_out('cache cleared: ' . dolibarr_cache_clear() . ' file(s)');
}

if (!dolibarr_gastro_available()) {
    seeder_out('ERROR: Dolibarr not configured (DOLIBARR_URL / DOLIBARR_API_KEY missing or switched off).');
    exit(1);
}

$daten = require __DIR__ . '/seed_dolibarr_gastro_data.php';

// --- 1) Category trees (idempotent by label) --------------------------------
$catRes = dolibarr_http('GET', '/categories?type=0&limit=1000');
if (!$catRes['ok'] || !is_array($catRes['data'])) {
    seeder_out('ERROR: cannot list Dolibarr categories: ' . (string)$catRes['error']);
    exit(1);
}
$catIds = [];
foreach ($catRes['data'] as $cat) {
    if (is_array($cat) && isset($cat['label'], $cat['id'])) {
        $catIds[mb_strtolower(trim((string)$cat['label']))] = (int)$cat['id'];
    }
}

$createdCats = 0;
$catPlan = [];   // subcategory label => category id
foreach ($daten['scopes'] as $scopeDef) {
    $parentId = seeder_ensure_category($catIds, (string)$scopeDef['parent'], 0, $createdCats, $dryRun);
    foreach (array_keys($scopeDef['subs']) as $subLabel) {
        $catPlan[$subLabel] = seeder_ensure_category($catIds, (string)$subLabel, (int)$parentId, $createdCats, $dryRun);
    }
}
seeder_out(sprintf('categories: %d created / %d resolved (dry-run=%s)', $createdCats, count($catPlan), $dryRun ? 'yes' : 'no'));

// --- 2) Build the deterministic product plan (500 items) --------------------
$plan = [];
foreach ($daten['scopes'] as $scope => $scopeDef) {
    $allergens = $daten['allergens'][$scope] ?? [''];
    foreach ($scopeDef['subs'] as $subLabel => $sub) {
        $n = 0;
        foreach ($sub['variants'] as $variant) {
            foreach ($sub['names'] as $base) {
                if ($n >= (int)$sub['count']) {
                    break 2;
                }
                $n++;
                $name  = trim((string)$base . ($variant !== '' ? ' ' . $variant : ''));
                $frac  = (($n * 37) % 100) / 100;
                $raw   = (float)$sub['min'] + ((float)$sub['max'] - (float)$sub['min']) * $frac;
                $price = round($raw * 2) / 2;   // 0.50 steps
                $tags  = (array)$sub['tags'][($n - 1) % count($sub['tags'])];
                $allergen = (string)$allergens[($n - 1) % count($allergens)];
                $ref   = 'CH-' . $sub['prefix'] . '-' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
                $desc  = sprintf('%s – %s aus dem %s.', $name, $subLabel, $scopeDef['label']);
                if ($tags !== []) {
                    $desc .= "\nTags: " . implode(', ', $tags);
                }
                if ($allergen !== '') {
                    $desc .= "\nAllergene: " . $allergen;
                }
                $plan[] = [
                    'ref' => $ref,
                    'cat' => (int)($catPlan[$subLabel] ?? 0),
                    'body' => [
                        'ref'             => $ref,
                        'label'           => $name,
                        'description'     => $desc,
                        'type'            => 0,
                        'status'          => 1,
                        'status_buy'      => 1,
                        'price'           => $price,
                        'price_base_type' => 'TTC',
                        'tva_tx'          => (int)$sub['vat'],
                    ],
                ];
            }
        }
    }
}
seeder_out(sprintf('plan: %d products across %d subcategories', count($plan), count($catPlan)));

// --- 3) Scan existing product refs (idempotency) ----------------------------
$existing = [];
for ($page = 0; $page < 10; $page++) {
    $res = dolibarr_http('GET', '/products?limit=500&page=' . $page);
    if (!$res['ok'] || !is_array($res['data']) || $res['data'] === []) {
        break;
    }
    foreach ($res['data'] as $p) {
        if (is_array($p) && isset($p['ref'])) {
            $existing[(string)$p['ref']] = true;
        }
    }
    if (count($res['data']) < 500) {
        break;
    }
}
seeder_out('existing products scanned: ' . count($existing));

// --- 4) Create missing products + category links ----------------------------
$created = 0;
$skipped = 0;
$errors  = 0;
foreach ($plan as $prod) {
    if (isset($existing[$prod['ref']])) {
        $skipped++;
        continue;
    }
    if ($dryRun) {
        continue;
    }
    $res = dolibarr_http('POST', '/products', $prod['body']);
    $pid = is_array($res['data'] ?? null) ? (int)($res['data']['id'] ?? 0) : (int)($res['data'] ?? 0);
    if (!$res['ok'] || $pid < 1) {
        $errors++;
        seeder_out('ERROR ' . $prod['ref'] . ': ' . (string)$res['error']);
        continue;
    }
    if ($prod['cat'] > 0) {
        $link = dolibarr_http('POST', '/categories/' . $prod['cat'] . '/objects/product', ['id' => $pid]);
        if (!$link['ok']) {   // Dolibarr API version fallback field name
            dolibarr_http('POST', '/categories/' . $prod['cat'] . '/objects/product', ['object_id' => $pid]);
        }
    }
    $created++;
    if ($created % 25 === 0) {
        seeder_out('  ... created ' . $created);
    }
}

seeder_out(sprintf(
    'done: %d created / %d skipped (existing) / %d errors (dry-run=%s)',
    $created,
    $skipped,
    $errors,
    $dryRun ? 'yes' : 'no'
));
if (!$dryRun && $created > 0) {
    seeder_out('hint: refresh the frontend catalog cache via --clear-cache or ?cache_clear=1 (mgmt)');
}
exit($errors > 0 ? 1 : 0);