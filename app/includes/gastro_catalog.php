<?php

/**
 * Rev. 88/98: unified gastronomy catalog (restaurant | bar | snacks | shop) —
 * Dolibarr REST (dolibarr_gastro.php, 5-min cache) → stale cache → DB fallback.
 */

declare(strict_types=1);

require_once __DIR__ . '/dolibarr_gastro.php';
require_once __DIR__ . '/gastro_shop_catalog.php';   // Rev. 98: shop layer + beverage merge

/**
 * Scope definition: Dolibarr category labels per scope (order = display order).
 * First label = Dolibarr category name, second = EN display fallback.
 */
function gastro_catalog_scopes(): array
{
    return [
        'restaurant' => [
            'parent' => 'CineHouse_Restaurant',
            'categories' => [
                'vorspeisen'  => ['Vorspeisen', 'Starters'],
                'hauptgaenge' => ['Hauptgänge', 'Mains'],
                'desserts'    => ['Desserts', 'Desserts'],
                'vegan'       => ['Vegan / Plant-Based', 'Vegan / Plant-Based'],
                'kids'        => ['Kids', 'Kids'],
            ],
        ],
        'bar' => [
            'parent' => 'CineHouse_Bar',
            'categories' => [
                'signature'             => ['Signature Cocktails', 'Signature Cocktails'],
                'klassische_cocktails'  => ['Klassische Cocktails', 'Classic Cocktails'],
                'weine_champagner'      => ['Weine & Champagner', 'Wines & Champagne'],
                'alkoholfreie_drinks'   => ['Alkoholfreie Drinks', 'Alcohol-free Drinks'],
                'bar_snacks'            => ['Bar-Snacks', 'Bar Snacks'],
            ],
        ],
        'snacks' => [
            'parent' => 'CineHouse_Snacks',
            'categories' => [
                'popcorn_nachos'   => ['Popcorn & Nachos', 'Popcorn & Nachos'],
                'suesswaren_eis'   => ['Süßwaren & Eis', 'Sweets & Ice Cream'],
                'softdrinks_wasser' => ['Softdrinks & Wasser', 'Softdrinks & Water'],
                'bier_cider'       => ['Bier & Cider', 'Beer & Cider'],
                'kino_sparmenues'  => ['Kino-Sparmenüs', 'Cinema Value Menus'],
            ],
        ],
        'shop' => gastro_shop_scope_definition(),   // Rev. 98: cinema shop scope
    ];
}

/** Filter pills per scope: [key, DE label, EN label]; first entry = "all". */
function gastro_scope_pills(string $scope): array
{
    $all = ['all', 'Alle', 'All'];
    $pills = [
        'restaurant' => [
            $all,
            ['vegetarisch', 'Vegetarisch', 'Vegetarian'],
            ['vegan', 'Vegan', 'Vegan'],
            ['glutenfrei', 'Glutenfrei', 'Gluten-free'],
            // Rev. 98: shared Bar beverages are merged into the restaurant scope
            // (single source of truth) — their tags stay filterable here too.
            ['alkoholfrei', 'Alkoholfrei', 'Alcohol-free'],
            ['signature', 'Signature', 'Signature'],
        ],
        'bar' => [
            $all,
            ['signature', 'Signature', 'Signature'],
            ['alkoholfrei', 'Alkoholfrei', 'Alcohol-free'],
            ['suess', 'Süß', 'Sweet'],
            ['salzig', 'Salzig', 'Salty'],
        ],
        'snacks' => [
            $all,
            ['vegan', 'Vegan', 'Vegan'],
            ['glutenfrei', 'Glutenfrei', 'Gluten-free'],
            ['alkoholfrei', 'Alkoholfrei', 'Alcohol-free'],
            // Rev. 99: Bar & Lounge beverages are merged into the snacks scope.
            ['signature', 'Signature', 'Signature'],
            ['suess', 'Süß', 'Sweet'],
            ['salzig', 'Salzig', 'Salty'],
        ],
        // Rev. 98: shop filter pills (see gastro_shop_catalog.php).
        'shop' => gastro_shop_pills(),
    ];
    return $pills[$scope] ?? [$all];
}

/** Load the catalog for a scope (clears the Dolibarr cache on ?cache_clear=1 for mgmt). */
function gastro_catalog_load(string $scope): array
{
    if (isset($_GET['cache_clear']) && function_exists('hat_rolle') && hat_rolle('mgmt')) {
        dolibarr_cache_clear();
    }
    $erp = gastro_catalog_from_dolibarr($scope);
    if ($erp !== null) {
        // Rev. 98: Dolibarr shop items get local stock/specs/item_id merged in.
        return $scope === 'shop' ? gastro_shop_enrich_catalog($erp) : $erp;
    }
    return [
        'scope'      => $scope,
        'source'     => 'db',
        'categories' => gastro_catalog_fallback($scope),
    ];
}

/** Dolibarr catalog with 5-min JSON cache; null => no data (DB fallback). */
function gastro_catalog_from_dolibarr(string $scope): ?array
{
    $scopes = gastro_catalog_scopes();
    if (!isset($scopes[$scope])) {
        return null;
    }
    $cacheKey = 'catalog_' . $scope;
    $ttl      = dolibarr_gastro_config()['ttl'];
    $cached   = dolibarr_cache_read($cacheKey);
    if ($cached !== null && (time() - (int)($cached['ts'] ?? 0)) < $ttl) {
        return ['scope' => $scope, 'source' => 'cache', 'categories' => (array)($cached['categories'] ?? [])];
    }
    if (dolibarr_gastro_available()) {
        $frisch = gastro_catalog_fetch($scopes[$scope]);
        if ($frisch !== null) {
            dolibarr_cache_write($cacheKey, ['categories' => $frisch]);
            return ['scope' => $scope, 'source' => 'dolibarr', 'categories' => $frisch];
        }
    }
    if ($cached !== null) {   // stale cache beats the DB fallback
        return ['scope' => $scope, 'source' => 'cache', 'categories' => (array)($cached['categories'] ?? [])];
    }
    return null;
}

/** Fetch one scope from Dolibarr (categories + products per category). */
function gastro_catalog_fetch(array $definition): ?array
{
    $catsRes = dolibarr_http('GET', '/categories?type=0&limit=1000');
    if (!$catsRes['ok'] || !is_array($catsRes['data'])) {
        return null;
    }
    $byLabel = [];
    foreach ($catsRes['data'] as $cat) {
        if (is_array($cat) && isset($cat['label'], $cat['id'])) {
            $byLabel[mb_strtolower(trim((string)$cat['label']))] = (int)$cat['id'];
        }
    }
    $kategorien = [];
    $gesamt = 0;
    foreach ($definition['categories'] as $key => [$labelDe, $labelEn]) {
        $catId = $byLabel[mb_strtolower($labelDe)] ?? 0;
        if ($catId < 1) {
            continue;
        }
        $items = gastro_catalog_fetch_products($catId);
        if ($items === []) {
            continue;
        }
        $gesamt += count($items);
        $kategorien[] = [
            'key'   => $key,
            'label' => i18n_sprache() === 'en' ? $labelEn : $labelDe,
            'items' => $items,
        ];
    }
    return $gesamt > 0 ? $kategorien : null;
}

/** Paged product list of one Dolibarr category, normalized for the view. */
function gastro_catalog_fetch_products(int $catId): array
{
    $items = [];
    for ($page = 0; $page < 10; $page++) {   // safety cap: 10 × 500 products
        $res = dolibarr_http('GET', '/products?category=' . $catId . '&limit=500&page=' . $page);
        if (!$res['ok'] || !is_array($res['data'])) {
            break;
        }
        foreach ($res['data'] as $p) {
            if (!is_array($p) || !isset($p['id']) || (int)($p['type'] ?? 0) !== 0) {
                continue;
            }
            $items[] = gastro_catalog_normalize_product($p);
        }
        if (count($res['data']) < 500) {
            break;
        }
    }
    return $items;
}

/** Normalize one Dolibarr product into the view item shape (TTC price). */
function gastro_catalog_normalize_product(array $p): array
{
    $text = dolibarr_parse_product_text((string)($p['description'] ?? ''));
    $tva  = (float)($p['tva_tx'] ?? 19);
    if (isset($p['price_ttc']) && (float)$p['price_ttc'] > 0) {
        $brutto = (float)$p['price_ttc'];
    } elseif (isset($p['price'])) {
        $brutto = (float)$p['price'] * (1 + $tva / 100);
    } else {
        $brutto = 0.0;
    }
    return [
        'id'          => (int)$p['id'],
        'ref'         => (string)($p['ref'] ?? ''),
        'name'        => (string)($p['label'] ?? ($p['ref'] ?? '')),
        'description' => $text['description'],
        'dietary'     => $text['dietary'],
        'allergens'   => $text['allergens'],
        'price'       => round($brutto, 2),
        'vat'         => $tva,
        'combi'       => true,
    ];
}

/** Legacy DB catalog fallback (used when Dolibarr is off/unreachable). */
function gastro_catalog_fallback(string $scope): array
{
    return match ($scope) {
        'restaurant' => gastro_catalog_fallback_restaurant(),
        'bar'        => gastro_catalog_fallback_bar(),
        'snacks'     => gastro_catalog_fallback_snacks(),
        // Rev. 98: cinema merchandise shop (fanshop_items table).
        'shop'       => gastro_catalog_fallback_shop(),
        default      => [],
    };
}

/** Map legacy DB dietary tokens to the unified filter tokens. */
function gastro_catalog_db_tags(array $tags): array
{
    $map = [
        'vegetarian' => 'vegetarisch', 'vegetarisch' => 'vegetarisch', 'vegan' => 'vegan',
        'gluten_free' => 'glutenfrei', 'glutenfrei' => 'glutenfrei',
        'alcohol_free' => 'alkoholfrei', 'alkoholfrei' => 'alkoholfrei', 'signature' => 'signature',
        'sweet' => 'suess', 'suess' => 'suess', 'salzig' => 'salzig', 'salty' => 'salzig',
    ];
    $out = [];
    foreach ($tags as $t) {
        $k = strtolower(trim((string)$t));
        if (isset($map[$k])) {
            $out[] = $map[$k];
        }
    }
    $out = array_values(array_unique($out));
    if (in_array('vegan', $out, true) && !in_array('vegetarisch', $out, true)) {
        $out[] = 'vegetarisch';
    }
    return $out;
}

/** Legacy MenuItem fallback for the restaurant scope. */
function gastro_catalog_fallback_restaurant(): array
{
    require_once __DIR__ . '/gastronomy.php';
    $items = gastro_menu_items();
    $kategorien = [];
    foreach (gastro_kategorien() as $key => $info) {
        $eintraege = [];
        foreach (($items[$key] ?? []) as $row) {
            $eintraege[] = [
                'id'          => (int)$row['id'],
                'ref'         => 'db-' . $key . '-' . (int)$row['id'],
                'name'        => (string)$row['name'],
                'description' => (string)$row['description'],
                'dietary'     => gastro_catalog_db_tags((array)$row['dietary']),
                'allergens'   => (string)$row['allergens'],
                'price'       => round((float)$row['price'], 2),
                'vat'         => 19.0,
                'combi'       => true,
            ];
        }
        if ($eintraege !== []) {
            $kategorien[] = ['key' => (string)$key, 'label' => (string)$info[0], 'items' => $eintraege];
        }
    }
    return $kategorien;
}

/** Legacy BarDrink fallback for the bar scope. */
function gastro_catalog_fallback_bar(): array
{
    require_once __DIR__ . '/bar.php';
    $items = bar_drinks();
    $kategorien = [];
    foreach (bar_kategorien() as $key => $info) {
        $eintraege = [];
        foreach (($items[$key] ?? []) as $row) {
            $tags = [];
            if ($row['abv'] === null) {
                $tags[] = 'alkoholfrei';
            }
            if ($key === 'snack') {
                $tags[] = 'salzig';
            }
            if ($key === 'signature') {
                $tags[] = 'signature';
            }
            $eintraege[] = [
                'id'          => (int)$row['id'],
                'ref'         => 'db-' . $key . '-' . (int)$row['id'],
                'name'        => (string)$row['name'],
                'description' => (string)$row['notes'],
                'dietary'     => $tags,
                'allergens'   => '',
                'price'       => round((float)$row['price'], 2),
                'vat'         => 19.0,
                'combi'       => true,
            ];
        }
        if ($eintraege !== []) {
            $kategorien[] = ['key' => (string)$key, 'label' => (string)$info[0], 'items' => $eintraege];
        }
    }
    return $kategorien;
}

/** Legacy Snack table fallback for the snacks scope. */
function gastro_catalog_fallback_snacks(): array
{
    require_once __DIR__ . '/snacks.php';
    $gruppiert = snacks_aktive_gruppieren();
    $kategorien = [];
    foreach (snack_kategorien() as $key => $label) {
        $eintraege = [];
        foreach (($gruppiert[$key] ?? []) as $row) {
            $groesse = snack_groessen_text($row);
            $beschreibung = trim((string)($row['description'] ?? ''));
            if ($groesse !== '–') {
                $beschreibung = trim($beschreibung . ' · ' . $groesse);
            }
            $eintraege[] = [
                'id'          => (int)$row['id'],
                'ref'         => 'db-' . $key . '-' . (int)$row['id'],
                'name'        => snack_anzeige_name($row),
                'description' => $beschreibung,
                'dietary'     => gastro_catalog_db_tags(
                    (array)(json_decode((string)($row['dietary_json'] ?? ''), true) ?: [])
                ),
                'allergens'   => (string)($row['allergens'] ?? ''),
                'price'       => round((float)$row['price'], 2),
                'vat'         => 19.0,
                'combi'       => (int)($row['combinable'] ?? 0) === 1,
            ];
        }
        if ($eintraege !== []) {
            $kategorien[] = ['key' => (string)$key, 'label' => (string)$label, 'items' => $eintraege];
        }
    }
    return $kategorien;
}
