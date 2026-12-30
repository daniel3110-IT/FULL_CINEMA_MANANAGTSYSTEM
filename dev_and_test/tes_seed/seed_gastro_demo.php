<?php

/**
 * CLI: gastronomy demo data (Rev. 88) — 174 realistic records so the
 * Restaurant / Bar & Lounge / Snacks & Getränke pages render a rich catalog
 * from the DB fallback (no Dolibarr needed) and enrich TakePOS picks.
 *
 * Call:  php dev_and_test/tes_seed/seed_gastro_demo.php      (also runs inside seed_all.php)
 *
 * Idempotent (fixed ID band 7601+, upserted each run in ONE transaction via
 * INSERT … ON DUPLICATE KEY UPDATE — FK-safe, reservation_items rows may
 * reference snacks):
 *   MenuItem  7601–7655 (55 dishes: starters 10 · mains 14 · desserts 9 · vegan 11 · kids 11)
 *   BarDrink  7601–7644 (44 drinks: signature 9 · champagne 5 · wine 10 · spirit 7 ·
 *                        mocktail 8 · snack 5)
 *   Snack     7601–7666 (66 items: drinks 9 · popcorn/snacks 16 · grill & eat 14 ·
 *                        specials 5 · sweets 9 · ice 7 · menus 6)
 *   MenuPlan  7601–7609 (9 combo menus: dinner 4 · premiere 2 · seasonal 3)
 *   → 174 demo records. Data pools: seed_gastro_demo_data.php (base 94) +
 *     seed_gastro_demo_data2.php (extras +80), merged in order below.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/seed_gastro_demo.php\n");
}

require __DIR__ . '/../../app/db.php';

$daten = require __DIR__ . '/seed_gastro_demo_data.php';
$extra = require __DIR__ . '/seed_gastro_demo_data2.php';
foreach (['menu', 'bar', 'snack', 'plans'] as $schluessel) {
    $daten[$schluessel] = array_merge(
        (array)($daten[$schluessel] ?? []),
        (array)($extra[$schluessel] ?? [])
    );
}

try {
    pdo()->beginTransaction();

    // Own band only — Rev. 90: FK-safe idempotent upsert (INSERT … ON DUPLICATE
    // KEY UPDATE) instead of DELETE + INSERT. reservation_items.snack_id has a
    // RESTRICT FK to snacks(id) — deleting band rows 7601+ fails with error
    // 1451 as soon as any booking references a demo snack.

    // --- MenuItem: 30 restaurant dishes --------------------------------------
    $stmtMenu = pdo()->prepare(
        'INSERT INTO menu_items (id, category, name, name_en, description, description_en,
                               dietary, allergens, price, in_seat, is_active, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
         ON DUPLICATE KEY UPDATE category = VALUES(category), name = VALUES(name),
           name_en = VALUES(name_en), description = VALUES(description),
           description_en = VALUES(description_en), dietary = VALUES(dietary),
           allergens = VALUES(allergens), price = VALUES(price),
           in_seat = VALUES(in_seat), is_active = 1, sort_order = VALUES(sort_order)'
    );
    foreach ($daten['menu'] as $i => $r) {
        $stmtMenu->execute([
            7601 + $i, $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8], 200 + $i * 10,
        ]);
    }

    // --- BarDrink: 24 bar drinks (NameEn mirrors the brand name) --------------
    $stmtBar = pdo()->prepare(
        'INSERT INTO bar_drinks (id, category, name, name_en, tasting_notes, tasting_notes_en,
                               glass_icon, film_pairing, abv, price, is_active, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
         ON DUPLICATE KEY UPDATE category = VALUES(category), name = VALUES(name),
           name_en = VALUES(name_en), tasting_notes = VALUES(tasting_notes),
           tasting_notes_en = VALUES(tasting_notes_en), glass_icon = VALUES(glass_icon),
           film_pairing = VALUES(film_pairing), abv = VALUES(abv), price = VALUES(price),
           is_active = 1, sort_order = VALUES(sort_order)'
    );
    foreach ($daten['bar'] as $i => $r) {
        $stmtBar->execute([
            7601 + $i, $r[0], $r[1], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], 200 + $i * 10,
        ]);
    }

    // --- Snack: 36 items incl. popcorn, nachos, grill/eat, sweets, ice -------
    $stmtSnack = pdo()->prepare(
        'INSERT INTO snacks (id, category, name, name_en, description, size_label, volume_ml, weight_grams,
                            price, allergens, is_active, combinable, dietary_json)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, ?)
         ON DUPLICATE KEY UPDATE category = VALUES(category), name = VALUES(name),
           name_en = VALUES(name_en), description = VALUES(description),
           size_label = VALUES(size_label), volume_ml = VALUES(volume_ml),
           weight_grams = VALUES(weight_grams), price = VALUES(price),
           allergens = VALUES(allergens), is_active = 1, combinable = 1,
           dietary_json = VALUES(dietary_json)'
    );
    foreach ($daten['snack'] as $i => $r) {
        $stmtSnack->execute([
            7601 + $i, $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8], $r[9],
        ]);
    }

    // --- MenuPlan: 4 combo menus (dinner / premiere / seasonal) ---------------
    $stmtPlan = pdo()->prepare(
        'INSERT INTO menu_plans (id, kind, title, title_en, description, description_en,
                               film_id, valid_from, valid_to, courses, price, is_active)
         VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, NULL, ?, ?, 1)
         ON DUPLICATE KEY UPDATE kind = VALUES(kind), title = VALUES(title),
           title_en = VALUES(title_en), description = VALUES(description),
           description_en = VALUES(description_en), courses = VALUES(courses),
           price = VALUES(price), is_active = 1'
    );
    foreach ($daten['plans'] as $i => $r) {
        $stmtPlan->execute([7601 + $i, $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6]]);
    }

    pdo()->commit();
} catch (Throwable $e) {
    if (pdo()->inTransaction()) {
        pdo()->rollBack();
    }
    fwrite(STDERR, 'Gastro-Demo-Seed fehlgeschlagen: ' . $e->getMessage() . "\n");
    exit(1);
}

printf(
    "Gastro-Demo-Daten angelegt: MenuItem %d, BarDrink %d, Snack %d, MenuPlan %d (%d gesamt).\n",
    count($daten['menu']),
    count($daten['bar']),
    count($daten['snack']),
    count($daten['plans']),
    count($daten['menu']) + count($daten['bar']) + count($daten['snack']) + count($daten['plans'])
);
