<?php

/**
 * Rev. 121 (F-036): Gastronomy Dev/Test simulation — shared DML helpers
 * (CLI helpers only; the Dev/Test environment guard lives in
 * gastro_sim_runner.php).
 */

declare(strict_types=1);

// --- DML helpers (defensive; same contract as the app helpers) --------------
function sim_table_exists(string $table): bool
{
    if (preg_match('/^[a-z_][a-z0-9_]*$/', $table) !== 1) {
        return false;
    }
    try {
        pdo()->prepare('SELECT 1 FROM `' . $table . '` LIMIT 1')->execute();
        return true;
    } catch (Throwable) {
        return false;
    }
}

function sim_column_exists(string $table, string $column): bool
{
    try {
        $stmt = pdo()->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable) {
        return false;
    }
}

/** @return list<array<string,mixed>> */
function sim_pick_menu_items(int $max = 3): array
{
    try {
        $stmt = pdo()->prepare('SELECT id, name, price FROM menu_items WHERE is_active = 1 LIMIT 60');
        $stmt->execute();
        $all = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    if ($all === []) {
        return [];
    }
    shuffle($all);
    return array_slice($all, 0, max(1, $max));
}

/** @return list<array<string,mixed>> */
function sim_pick_tables(int $max = 20): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT dining_table_id, label, area, seats FROM dining_tables WHERE is_active = 1 LIMIT 60'
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/** Insert a gastro_orders row (status/priority/age overridable for sim). */
function sim_insert_kds_order(
    ?int $tableId,
    ?int $reservationId,
    string $orderType,
    string $status,
    int $priority,
    int $ageMinutes
): ?int {
    $picked = sim_pick_menu_items(random_int(1, 3));
    if ($picked === []) {
        return null;
    }
    $items = [];
    $total = 0.0;
    foreach ($picked as $mi) {
        $qty = random_int(1, 2);
        $price = (float)$mi['price'];
        $items[] = [
            'item_id'    => (int)$mi['id'],
            'name'       => (string)$mi['name'],
            'qty'        => $qty,
            'note'       => '',
            'unit_price' => $price,
        ];
        $total += $price * $qty;
    }
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO gastro_orders
                (table_id, reservation_id, order_type, status, priority, items_json,
                 total_netto, created_at, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? MINUTE), NULL)'
        );
        $stmt->execute([
            $tableId,
            $reservationId,
            $orderType,
            $status,
            $priority,
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            round($total, 2),
            max(0, $ageMinutes),
        ]);
        return (int)pdo()->lastInsertId();
    } catch (Throwable $e) {
        fwrite(STDERR, '[gastro-sim] kds insert failed: ' . $e->getMessage() . "\n");
        return null;
    }
}

/** Scenario 3 — inventory & stock depletion (recipes, stock rows, consumption). */
function sim_scenario_inventory_depletion(int $count, array $cfg, string $markerEmail = ''): void
{
    if (!sim_table_exists('gastro_stock') || !sim_table_exists('gastro_recipes')) {
        echo "[gastro-sim] inventory_depletion skipped (Rev. 120 tables missing).\n";
        return;
    }
    $ingredients = array_values((array)($cfg['ingredients']
        ?? ['Rindfleisch', 'Mehl', 'Butter', 'Tomate', 'Kaffeebohnen']));
    if ($ingredients === []) {
        return;
    }
    $baseline = max(100, (int)($cfg['baseline_grams'] ?? 3000));
    $low = max(1, (int)($cfg['threshold_low'] ?? 800));
    $crit = max(0, (int)($cfg['threshold_critical'] ?? 250));

    // 1) Ensure recipe lines exist for a few menu items (per-item idempotent).
    $items = sim_pick_menu_items(4);
    $recipeLines = 0;
    foreach ($items as $mi) {
        try {
            $chk = pdo()->prepare('SELECT COUNT(*) FROM gastro_recipes WHERE menu_item_id = ?');
            $chk->execute([(int)$mi['id']]);
            if ((int)$chk->fetchColumn() > 0) {
                continue;
            }
            foreach (array_slice($ingredients, 0, 3) as $ing) {
                $stmt = pdo()->prepare(
                    'INSERT INTO gastro_recipes
                        (menu_item_id, ingredient_name, quantity, unit, cost_per_unit, portion_yield)
                     VALUES (?, ?, ?, ?, ?, 1.00)'
                );
                $stmt->execute([
                    (int)$mi['id'],
                    (string)$ing,
                    round(random_int(50, 250), 3),
                    'g',
                    round(random_int(5, 45) / 1000, 4),
                ]);
                $recipeLines++;
            }
        } catch (Throwable $e) {
            fwrite(STDERR, '[gastro-sim] recipe insert failed: ' . $e->getMessage() . "\n");
            break;
        }
    }

    // 2) Ensure stock rows exist (baseline) — INSERT IGNORE keeps existing rows.
    foreach ($ingredients as $ing) {
        try {
            $stmt = pdo()->prepare(
                'INSERT IGNORE INTO gastro_stock
                    (ingredient_name, current_qty, unit, threshold_low, threshold_critical)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([(string)$ing, $baseline, 'g', $low, $crit]);
        } catch (Throwable $e) {
            fwrite(STDERR, '[gastro-sim] stock insert failed: ' . $e->getMessage() . "\n");
            break;
        }
    }

    // 3) Simulated consumption: decrement random ingredient quantities.
    $depleted = 0;
    $minUse = (int)max(50, (int)floor($baseline / 6));
    $maxUse = (int)max(100, (int)floor($baseline / 2));
    for ($i = 0; $i < $count; $i++) {
        $ing = (string)$ingredients[array_rand($ingredients)];
        $use = random_int($minUse, max($minUse, $maxUse));
        try {
            $stmt = pdo()->prepare(
                'UPDATE gastro_stock SET current_qty = GREATEST(0, current_qty - ?)
                  WHERE ingredient_name = ?'
            );
            $stmt->execute([$use, $ing]);
            $depleted++;
        } catch (Throwable $e) {
            fwrite(STDERR, '[gastro-sim] stock update failed: ' . $e->getMessage() . "\n");
            break;
        }
    }

    // 4) Report low-stock / critical thresholds.
    $alerts = 0;
    $critical = 0;
    try {
        $stmt = pdo()->prepare(
            'SELECT
                SUM(CASE WHEN current_qty <= threshold_low THEN 1 ELSE 0 END) AS low_cnt,
                SUM(CASE WHEN current_qty <= threshold_critical THEN 1 ELSE 0 END) AS crit_cnt
               FROM gastro_stock'
        );
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $alerts = (int)($row['low_cnt'] ?? 0);
        $critical = (int)($row['crit_cnt'] ?? 0);
    } catch (Throwable) {
        // counters stay 0
    }
    echo "[gastro-sim] inventory_depletion: {$recipeLines} recipe lines, {$depleted} consumption steps, "
        . "{$alerts} low-stock alerts ({$critical} critical).\n";
}

