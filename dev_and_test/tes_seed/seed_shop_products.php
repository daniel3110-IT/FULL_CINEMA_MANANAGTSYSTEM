<?php

/**
 * CLI: cinema shop test products (Rev. 98) — 30 diverse products across the
 * five shop categories (drinkware & popcorn buckets · apparel & accessories ·
 * home cinema & tech gadgets · posters, prints & collectibles · gift cards &
 * fan bundles).
 *
 * Call:  php dev_and_test/tes_seed/seed_shop_products.php
 *
 * Idempotent: fixed ID band 7801–7830 in fanshop_items, upserted in ONE
 * transaction via INSERT … ON DUPLICATE KEY UPDATE. When DOLIBARR_URL +
 * DOLIBARR_API_KEY are configured, the same 30 products are also synced into
 * the Dolibarr ERP/CRM (CineHouse_Shop category tree, product schema fields
 * ref/label/description/price/tva_tx/stock) — see seed_shop_products_dolibarr.php.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_shop_products.php\n");
}

require __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/includes/dolibarr_gastro.php';

$daten = require __DIR__ . '/seed_shop_products_data.php';

// --- 1) local database (fanshop_items, fixed band 7801–7830) ---------------
try {
    pdo()->beginTransaction();
    $stmt = pdo()->prepare(
        'INSERT INTO fanshop_items (item_id, sku, category, name_de, name_en, description_de,
                                    description_en, price, stock, dietary_json, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE sku = VALUES(sku), category = VALUES(category),
           name_de = VALUES(name_de), name_en = VALUES(name_en),
           description_de = VALUES(description_de), description_en = VALUES(description_en),
           price = VALUES(price), stock = VALUES(stock),
           dietary_json = VALUES(dietary_json), is_active = 1'
    );
    foreach ($daten as $id => $row) {
        [$sku, $kat, $nameDe, $nameEn, $descDe, $descEn, $preis, $bestand, $tags, $specs] = $row;
        $meta = json_encode(
            ['tags' => $tags, 'specs' => $specs],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        $stmt->execute([
            (int)$id, $sku, $kat, $nameDe, $nameEn, $descDe, $descEn,
            number_format((float)$preis, 2, '.', ''), (int)$bestand, $meta,
        ]);
    }
    pdo()->commit();
    echo sprintf("[shop] fanshop_items upserted: %d products (band 7801-7830)\n", count($daten));
} catch (Throwable $e) {
    if (pdo()->inTransaction()) {
        pdo()->rollBack();
    }
    fwrite(STDERR, 'Shop seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}

// --- 2) Dolibarr ERP/CRM sync (only when configured) ------------------------
if (!dolibarr_gastro_available()) {
    echo "[shop] Dolibarr sync skipped — set DOLIBARR_URL + DOLIBARR_API_KEY"
        . " (+ erp_dolibarr integration flag) to enable.\n";
    exit(0);
}

require_once __DIR__ . '/seed_shop_products_dolibarr.php';
exit(shop_seed_dolibarr_sync($daten) ? 0 : 1);
