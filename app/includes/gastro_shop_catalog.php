<?php

/**
 * Rev. 98: cinema merchandise shop catalog layer (seite=shop).
 *
 * Extends the unified gastronomy catalog (gastro_catalog.php) with the 'shop'
 * scope: Dolibarr category tree "CineHouse_Shop" + five category buckets and
 * a DB fallback on the fanshop_items table (Rev. 85 schema). Also hosts the
 * shared-beverage merge used by the restaurant page (single source of truth).
 */

declare(strict_types=1);

/** Shop scope definition: Dolibarr category labels == display labels. */
function gastro_shop_scope_definition(): array
{
    return [
        'parent' => 'CineHouse_Shop',
        'categories' => [
            'drinkware' => ['Drinkware & Popcorn Buckets', 'Drinkware & Popcorn Buckets'],
            'apparel'   => ['Apparel & Accessories', 'Apparel & Accessories'],
            'tech'      => ['Home Cinema & Tech Gadgets', 'Home Cinema & Tech Gadgets'],
            'prints'    => ['Posters, Prints & Collectibles', 'Posters, Prints & Collectibles'],
            'bundles'   => ['Gift Cards & Fan Bundles', 'Gift Cards & Fan Bundles'],
        ],
    ];
}

/** Shop category icon keys (sprite names, see tools/icon_generator.php). */
function gastro_shop_category_icons(): array
{
    return [
        'drinkware' => 'drink',
        'apparel'   => 'shirt',
        'tech'      => 'chip',
        'prints'    => 'image',
        'bundles'   => 'gift',
    ];
}

/** Category icon key (sprite) per scope/category for the accordion headers. */
function gastro_category_icon(string $scope, string $key): string
{
    $map = [
        'restaurant' => [
            'vorspeisen' => 'sparkle', 'hauptgaenge' => 'crown', 'desserts' => 'gem',
            'vegan' => 'heart', 'kids' => 'star',
        ],
        'bar' => [
            'signature' => 'cocktail', 'klassische_cocktails' => 'cocktail',
            'weine_champagner' => 'wine', 'alkoholfreie_drinks' => 'drink', 'bar_snacks' => 'popcorn',
        ],
        'snacks' => [
            'popcorn_nachos' => 'popcorn', 'suesswaren_eis' => 'icecream',
            'softdrinks_wasser' => 'bottle', 'bier_cider' => 'beer', 'kino_sparmenues' => 'ticket',
        ],
        'shop' => gastro_shop_category_icons(),
    ];
    // Rev. 99: merged shared Bar groups resolve via the bar map on every scope
    // (restaurant/snacks show cocktail/gem/drink — no placeholder 'info').
    // Rev. 116: merged snack groups resolve via the snacks map too (bottle/beer
    // on the restaurant page — no placeholder 'info'); champagne & ice cream get
    // their own luxury icons (wine/icecream).
    return $map[$scope][$key] ?? $map['bar'][$key] ?? $map['snacks'][$key] ?? 'info';
}

/**
 * Rev. 99: icon (sprite key) per filter pill — category tabs get matching icons.
 * All sprite keys exist in assets/img/icons/sprite.svg.
 */
function gastro_pill_icon(string $scope, string $key): string
{
    $map = [
        'all'         => 'menu',
        'vegetarisch' => 'heart',
        'vegan'       => 'heart',
        'glutenfrei'  => 'shield',
        'alkoholfrei' => 'drink',
        'signature'   => 'cocktail',
        'suess'       => 'gem',
        'salzig'      => 'popcorn',
        'bestseller'  => 'star',
        'limitiert'   => 'sparkle',
        'neu'         => 'plus',
        'geschenk'    => 'gift',
    ];
    return $map[$key] ?? 'info';
}

/** Shop filter pills: [key, DE label, EN label]; first entry = "all". */
function gastro_shop_pills(): array
{
    return [
        ['all', 'Alle', 'All'],
        ['bestseller', 'Bestseller', 'Bestseller'],
        ['limitiert', 'Limitiert', 'Limited'],
        ['neu', 'Neu', 'New'],
        ['geschenk', 'Geschenk', 'Gift'],
    ];
}

/**
 * Shop DB fallback: reads the active fanshop_items rows and maps the legacy
 * category enum onto the five shop buckets (schema drift safe — returns []).
 */
function gastro_catalog_fallback_shop(): array
{
    try {
        $rows = pdo()->query(
            'SELECT item_id, sku, category, name_de, name_en, description_de, description_en,
                    price, stock, dietary_json
               FROM fanshop_items WHERE is_active = 1 ORDER BY category, name_de'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('[shop] catalog unavailable (schema drift?): ' . $e->getMessage());
        return [];
    }
    $bucket = [
        'drinkware' => 'drinkware', 'apparel' => 'apparel', 'accessories' => 'apparel',
        'toys' => 'tech', 'posters' => 'prints', 'collectibles' => 'prints',
        'giftcards' => 'bundles',
    ];
    $scopes = gastro_shop_scope_definition()['categories'];
    $sprache = function_exists('i18n_sprache') && i18n_sprache() === 'en';
    $gruppen = [];
    foreach ($rows as $row) {
        $kat = $bucket[(string)($row['category'] ?? '')] ?? 'bundles';
        $meta = json_decode((string)($row['dietary_json'] ?? ''), true);
        $tags = [];
        $specs = [];
        if (is_array($meta)) {
            $rohTags = array_key_exists('tags', $meta) ? (array)$meta['tags'] : (array_is_list($meta) ? $meta : []);
            foreach ($rohTags as $tag) {
                $t = strtolower(trim((string)$tag));
                if ($t !== '') {
                    $tags[] = $t;
                }
            }
            $specs = is_array($meta['specs'] ?? null) ? $meta['specs'] : [];
        }
        $name = (string)$row['name_de'];
        $desc = (string)($row['description_de'] ?? '');
        if ($sprache && trim((string)($row['name_en'] ?? '')) !== '') {
            $name = (string)$row['name_en'];
        }
        if ($sprache && trim((string)($row['description_en'] ?? '')) !== '') {
            $desc = (string)$row['description_en'];
        }
        $gruppen[$kat][] = [
            'id'          => (int)$row['item_id'],
            'ref'         => (string)$row['sku'],
            'name'        => $name,
            'description' => $desc,
            'dietary'     => array_values(array_unique($tags)),
            'allergens'   => '',
            'price'       => round((float)$row['price'], 2),
            'vat'         => 19.0,
            'combi'       => false,
            'stock'       => (int)$row['stock'],
            'specs'       => $specs,
        ];
    }
    $kategorien = [];
    foreach ($scopes as $key => [$labelDe, $labelEn]) {
        if (!isset($gruppen[$key])) {
            continue;
        }
        $kategorien[] = [
            'key'   => $key,
            'label' => $labelEn === $labelDe ? $labelDe : ($sprache ? $labelEn : $labelDe),
            'items' => $gruppen[$key],
        ];
    }
    return $kategorien;
}

/**
 * Rev. 98: enrich Dolibarr-sourced shop items with the local fanshop_items
 * stock + specs + local item_id (the POS/order cart validates against the
 * local ids; Dolibarr ids stay untouched for ERP traceability).
 */
function gastro_shop_enrich_catalog(array $katalog): array
{
    try {
        $rows = pdo()->query(
            'SELECT item_id, sku, stock, dietary_json FROM fanshop_items WHERE is_active = 1'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return $katalog;
    }
    $bySku = [];
    foreach ($rows as $row) {
        $bySku[(string)$row['sku']] = $row;
    }
    foreach ((array)($katalog['categories'] ?? []) as $gi => $group) {
        foreach ((array)($group['items'] ?? []) as $ii => $item) {
            $sku = (string)($item['ref'] ?? '');
            if ($sku === '' || !isset($bySku[$sku])) {
                continue;
            }
            $local = $bySku[$sku];
            $tags = [];
            $specs = [];
            $meta = json_decode((string)($local['dietary_json'] ?? ''), true);
            if (is_array($meta)) {
                $rawTags = array_key_exists('tags', $meta)
                    ? (array)$meta['tags'] : (array_is_list($meta) ? $meta : []);
                foreach ($rawTags as $tag) {
                    $t = strtolower(trim((string)$tag));
                    if ($t !== '') {
                        $tags[] = $t;
                    }
                }
                $specs = is_array($meta['specs'] ?? null) ? $meta['specs'] : [];
            }
            $katalog['categories'][$gi]['items'][$ii]['id']     = (int)$local['item_id'];
            $katalog['categories'][$gi]['items'][$ii]['stock']  = (int)$local['stock'];
            $katalog['categories'][$gi]['items'][$ii]['specs']  = $specs;
            $katalog['categories'][$gi]['items'][$ii]['dietary'] = array_values(array_unique($tags));
            $katalog['categories'][$gi]['items'][$ii]['combi']  = false;
        }
    }
    return $katalog;
}

/**
 * Shared beverage catalog merge (single source of truth for beverages).
 *
 * Appends the Bar & Lounge beverage categories (scope "bar", minus the
 * non-beverage bar snacks) to another catalog — the restaurant page merges
 * them so food AND shared bar beverages are browsable there, while the bar
 * page itself stays drinks-only (no restaurant food ordering controls).
 * Rev. 116: optional $exclude skips category keys (the snacks page keeps only
 * the alcohol-free bar drinks — cocktails & champagne stay on the bar page).
 */
function gastro_catalog_merge_beverages(array $katalog, array $exclude = []): array
{
    $bar = gastro_catalog_load('bar');
    $extra = [];
    foreach ((array)($bar['categories'] ?? []) as $gruppe) {
        $key = (string)($gruppe['key'] ?? '');
        if ($key === 'bar_snacks' || in_array($key, $exclude, true)) {
            continue;
        }
        $gruppe['shared'] = true;
        $extra[] = $gruppe;
    }
    if ($extra !== []) {
        $katalog['categories'] = array_merge((array)($katalog['categories'] ?? []), $extra);
    }
    return $katalog;
}

/**
 * Rev. 100: merge the complete "Snacks & Getränke" catalog (scope "snacks")
 * into another catalog. The restaurant and bar pages call this so every snack
 * and drink item is orderable from the "Restaurant Bar & Lounge" menus, and
 * the POS uses the same snacks table as its single source of truth.
 * Rev. 116: optional $exclude skips category keys (the restaurant page keeps
 * only the drinks — popcorn, sweets and value menus stay on the snacks page).
 */
function gastro_catalog_merge_snacks(array $katalog, array $exclude = []): array
{
    $snacks = gastro_catalog_load('snacks');
    $extra = [];
    foreach ((array)($snacks['categories'] ?? []) as $gruppe) {
        $key = (string)($gruppe['key'] ?? '');
        if ($key !== '' && in_array($key, $exclude, true)) {
            continue;
        }
        $gruppe['shared'] = true;
        $extra[] = $gruppe;
    }
    if ($extra !== []) {
        $katalog['categories'] = array_merge((array)($katalog['categories'] ?? []), $extra);
    }
    return $katalog;
}
