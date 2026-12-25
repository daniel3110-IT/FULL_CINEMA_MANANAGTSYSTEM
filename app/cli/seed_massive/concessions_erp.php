<?php

/**
 * seed_massive module: concessions & ERP source rows (Rev. 71).
 *
 * Adds 20 deterministic snack/menu items (IDs 91000–91019) to the existing
 * `Snack` catalog — these feed the future ERP sync (SPEC_nextcloud_and_erp_
 * integration.md §4, erp_sync in Slice S10).
 */

declare(strict_types=1);

const SEED_MASSIVE_SNACK_BASE = 91000;

/**
 * Insert the concessions catalog rows. Returns the item count.
 */
function seed_massive_concessions_erp(PDO $pdo, bool $dryRun): int
{
    $items = [
        ['getraenk', 'CINEHAUS Cola 0,5 l', 4.50, 500, null, 'Koffein'],
        ['getraenk', 'CINEHAUS Cola Zero 0,5 l', 4.50, 500, null, 'Koffein'],
        ['getraenk', 'Mineralwasser still 0,5 l', 3.50, 500, null, null],
        ['getraenk', 'Mineralwasser spritzig 0,5 l', 3.50, 500, null, null],
        ['getraenk', 'Orangensaft 0,3 l', 4.00, 300, null, null],
        ['getraenk', 'Eistee Pfirsich 0,5 l', 4.50, 500, null, null],
        ['getraenk', 'Bier vom Fass 0,3 l', 5.00, 300, null, 'Gluten'],
        ['getraenk', 'Kaffee', 3.00, 200, null, null],
        ['snack', 'Popcorn Klassik klein', 4.50, null, 80, null],
        ['snack', 'Popcorn Klassik mittel', 6.00, null, 120, null],
        ['snack', 'Popcorn Klassik groß', 7.50, null, 180, null],
        ['snack', 'Popcorn Süß mittel', 6.50, null, 120, null],
        ['snack', 'Nachos mit Käsesauce', 6.50, null, 100, 'Milch'],
        ['snack', 'Tortilla-Chips', 5.00, null, 90, 'Gluten'],
        ['suesse', 'Gummibärchen 200 g', 4.50, null, 200, null],
        ['suesse', 'Schokoladenriegel', 3.00, null, 50, 'Milch, Soja'],
        ['eis', 'Vanilleeis', 3.50, null, 100, 'Milch'],
        ['essen', 'Hot Dog', 5.50, null, 150, 'Gluten, Senf'],
        ['essen', 'Mini-Pizza Margherita', 6.50, null, 180, 'Gluten, Milch'],
        ['menue', 'Kombi Popcorn mittel + Cola 0,5 l', 9.90, 500, 120, 'Koffein'],
    ];
    if ($dryRun) {
        echo '[seed_massive] concessions: planned ' . count($items)
            . " snack items (band 91000+)\n";
        return count($items);
    }
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO snacks
          (id, category, name, description, size_label, volume_ml, weight_grams, price, allergens, is_active)
         VALUES (?,?,?,?,?,?,?,?,?,1)'
    );
    $done = 0;
    foreach ($items as $i => $item) {
        $stmt->execute([
            SEED_MASSIVE_SNACK_BASE + $i,
            $item[0],
            $item[1],
            'CINEHAUS Concessions Katalog (Rev. 71 Seed).',
            null,
            $item[3],
            $item[4],
            $item[2],
            $item[5],
        ]);
        $done++;
    }
    return $done;
}
