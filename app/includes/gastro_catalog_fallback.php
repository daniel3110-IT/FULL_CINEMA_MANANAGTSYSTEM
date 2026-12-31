<?php

/**
 * Fallback gastro catalogues (restaurant / bar / snacks) used when the
 * Dolibarr catalogue is unreachable — extracted from gastro_catalog.php
 * (Phase II S3-005 split).
 */

declare(strict_types=1);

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
