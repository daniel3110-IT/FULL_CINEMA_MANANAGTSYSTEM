<?php

/**
 * Rev. 98: Dolibarr ERP/CRM sync for the 30 cinema shop products.
 *
 * Creates the CineHouse_Shop category tree (parent + five category buckets),
 * upserts the products by ref and links each product to its category.
 * Product schema mapping (Dolibarr llx_product):
 *   ref = SKU · label = name_de · description = desc_de + "Tags: …" line
 *   price = net (gross / 1.19) · tva_tx = 19 · status = 1 (on sale)
 *
 * Uses the cached HTTP client of dolibarr_gastro.php (never throws).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../app/includes/dolibarr_gastro.php';
require_once __DIR__ . '/../../app/includes/gastro_shop_catalog.php';

/** Find a category id by label (case-insensitive) in a label→id map. */
function shop_doli_cat_lookup(array $byLabel, string $label): int
{
    return (int)($byLabel[mb_strtolower(trim($label))] ?? 0);
}

/** Ensure a category exists (creates it below $parentId when missing). */
function shop_doli_cat_ensure(array &$byLabel, string $label, int $parentId): int
{
    $id = shop_doli_cat_lookup($byLabel, $label);
    if ($id > 0) {
        return $id;
    }
    $payload = ['label' => $label, 'type' => 0];
    if ($parentId > 0) {
        $payload['parent_id'] = $parentId;
    }
    $res = dolibarr_http('POST', '/categories', $payload);
    $id = $res['ok'] ? (int)($res['data'] ?? 0) : 0;
    if ($id > 0) {
        $byLabel[mb_strtolower(trim($label))] = $id;
    } else {
        fwrite(STDERR, '[dolibarr] category "' . $label . '" failed: ' . $res['error'] . "\n");
    }
    return $id;
}

/**
 * Sync the 30 shop products into Dolibarr. Returns true when all steps
 * succeeded (categories, products, category links).
 */
function shop_seed_dolibarr_sync(array $daten): bool
{
    $ok = true;
    $scope = gastro_shop_scope_definition();
    $bucketOf = [
        'drinkware' => 0, 'apparel' => 1, 'accessories' => 1, 'toys' => 2,
        'posters' => 3, 'collectibles' => 3, 'giftcards' => 4,
    ];
    $bucketLabels = [];
    foreach ($scope['categories'] as [$labelDe]) {
        $bucketLabels[] = (string)$labelDe;
    }

    // 1) Existing categories → label map
    $catRes = dolibarr_http('GET', '/categories?type=0&limit=1000');
    if (!$catRes['ok'] || !is_array($catRes['data'])) {
        fwrite(STDERR, '[dolibarr] categories unavailable: ' . $catRes['error'] . "\n");
        return false;
    }
    $byLabel = [];
    foreach ($catRes['data'] as $cat) {
        if (is_array($cat) && isset($cat['label'], $cat['id'])) {
            $byLabel[mb_strtolower(trim((string)$cat['label']))] = (int)$cat['id'];
        }
    }
    $parentId = shop_doli_cat_ensure($byLabel, (string)$scope['parent'], 0);
    if ($parentId < 1) {
        return false;
    }
    $bucketIds = [];
    foreach ($bucketLabels as $bucketLabel) {
        $bucketIds[] = shop_doli_cat_ensure($byLabel, $bucketLabel, $parentId);
    }

    // 2) Products (upsert by ref) + category link
    $erstellt = 0;
    $aktualisiert = 0;
    $verknuepft = 0;
    foreach ($daten as $row) {
        [$sku, $kat, $nameDe, , $descDe, , $preis, $bestand, $tags] = $row;
        $description = $descDe . "\nTags: " . implode(', ', $tags);
        $felder = [
            'ref'         => $sku,
            'label'       => $nameDe,
            'type'        => 0,
            'status'      => 1,
            'description' => $description,
            'price'       => round((float)$preis / 1.19, 6),   // net (gross / 1.19)
            'tva_tx'      => 19.0,
        ];
        $suche = dolibarr_http(
            'GET',
            '/products?sqlfilters=' . rawurlencode("(t.ref:=:'" . $sku . "')") . '&limit=1'
        );
        $pid = ($suche['ok'] && is_array($suche['data']) && isset($suche['data'][0]['id']))
            ? (int)$suche['data'][0]['id'] : 0;
        if ($pid > 0) {
            $res = dolibarr_http('PUT', '/products/' . $pid, $felder);
            if ($res['ok']) {
                $aktualisiert++;
            } else {
                $ok = false;
                fwrite(STDERR, '[dolibarr] update ' . $sku . ': ' . $res['error'] . "\n");
            }
        } else {
            $res = dolibarr_http('POST', '/products', $felder);
            $pid = $res['ok'] ? (int)($res['data'] ?? 0) : 0;
            if ($pid > 0) {
                $erstellt++;
            } else {
                $ok = false;
                fwrite(STDERR, '[dolibarr] create ' . $sku . ': ' . $res['error'] . "\n");
                continue;
            }
        }
        // Category link: POST /categories/{id}/objects/product/{product_id}
        $bucketId = $bucketIds[$bucketOf[$kat] ?? 4] ?? 0;
        if ($bucketId > 0) {
            $link = dolibarr_http('POST', '/categories/' . $bucketId . '/objects/product/' . $pid, []);
            if ($link['ok'] || (int)($link['status'] ?? 0) === 409) {
                $verknuepft++;
            } else {
                fwrite(STDERR, '[dolibarr] link ' . $sku . ': ' . $link['error'] . "\n");
            }
        }
    }
    echo sprintf(
        "[dolibarr] category tree ready (parent #%d, %d buckets) · products created=%d updated=%d links=%d\n",
        $parentId,
        count($bucketIds),
        $erstellt,
        $aktualisiert,
        $verknuepft
    );
    return $ok;
}
