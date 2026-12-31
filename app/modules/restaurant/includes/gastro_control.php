<?php

/**
 * Rev. 120 (F-035): Gastronomie Management Control Center — shared domain
 * helpers (module: app/modules/restaurant/).
 *
 * All database access is DML-only via pdo()->prepare() (the cinehaus_app user
 * is DML-only; schema DDL lives in app/sql/cinehausdb.sql and
 * database/migrations/). Every helper degrades to an empty result when the
 * Rev. 120 tables/columns are missing — existing pages stay functional on
 * legacy databases.
 */

declare(strict_types=1);

// Rev. 121 (F-036): floor helpers moved to gastro_floor.php (350-line cap).
require_once __DIR__ . '/gastro_floor.php';

/**
 * Is the bar module active? Fail-safe: false when the module registry or the
 * bar module.json is unavailable (the bar integration stays optional).
 */
function gastro_control_bar_active(): bool
{
    if (!function_exists('module_enabled')) {
        $registry = __DIR__ . '/../../module_registry.php';
        if (is_file($registry)) {
            require_once $registry;
        }
    }
    return function_exists('module_enabled') && module_enabled('bar');
}

/** Does a table column exist? (DML read on information_schema.) */
function gastro_control_column_exists(string $table, string $column): bool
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

/** Does a table exist? (defensive probe with a prepared SELECT.) */
function gastro_control_table_exists(string $table): bool
{
    if (preg_match('/^[a-z_][a-z0-9_]*$/', $table) !== 1) {
        return false;
    }
    try {
        $stmt = pdo()->prepare('SELECT 1 FROM `' . $table . '` LIMIT 1');
        $stmt->execute();
        return true;
    } catch (Throwable) {
        return false;
    }
}

/** Localized live table state labels (Free / Reserved / Occupied / Billing). */
function gastro_table_state_label(string $state): string
{
    return match ($state) {
        'free'     => __t('Frei', 'Free'),
        'reserved' => __t('Reserviert', 'Reserved'),
        'occupied' => __t('Belegt', 'Occupied'),
        'billing'  => __t('Abrechnung', 'Billing'),
        default    => $state,
    };
}

/**
 * Normalize an items_json payload to a display list (name fallback via $names).
 *
 * @param array<int,string> $menuNames menu item id => name
 * @return list<array{item_id:int,name:string,qty:int,note:string,unit_price:float}>
 */
function gastro_control_order_items(string $itemsJson, array $menuNames = []): array
{
    $raw = json_decode($itemsJson, true);
    if (!is_array($raw)) {
        return [];
    }
    $out = [];
    foreach ($raw as $item) {
        if (!is_array($item)) {
            continue;
        }
        $qty = max(1, (int)($item['qty'] ?? $item['quantity'] ?? 1));
        $itemId = (int)($item['item_id'] ?? $item['id'] ?? 0);
        $name = trim((string)($item['name'] ?? ''));
        if ($name === '') {
            $name = (string)($menuNames[$itemId] ?? ('#' . $itemId));
        }
        $out[] = [
            'item_id'    => $itemId,
            'name'       => $name,
            'qty'        => $qty,
            'note'       => (string)($item['note'] ?? ''),
            'unit_price' => (float)($item['unit_price'] ?? $item['price'] ?? 0.0),
        ];
    }
    return $out;
}

/** Menu item id => name map (KDS ticket name resolution). */
function gastro_control_menu_names(): array
{
    try {
        $stmt = pdo()->prepare('SELECT id, name FROM menu_items');
        $stmt->execute();
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(int)$row['id']] = (string)$row['name'];
        }
        return $out;
    } catch (Throwable) {
        return [];
    }
}

/** Stock levels at or below the low-stock threshold. */
function gastro_control_stock_alerts(int $limit = 50): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT stock_id, ingredient_name, current_qty, unit, threshold_low, threshold_critical
               FROM gastro_stock
              WHERE current_qty <= threshold_low
              ORDER BY current_qty ASC
              LIMIT ' . max(1, min(200, $limit))
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    // Rev. 121 (F-036): severity classification (critical vs. low).
    foreach ($rows as &$row) {
        $qty = (float)($row['current_qty'] ?? 0);
        $crit = (float)($row['threshold_critical'] ?? 0);
        $row['severity'] = ($qty <= $crit) ? 'critical' : 'low';
    }
    unset($row);
    return $rows;
}

/** Full stock level overview (ordered by ingredient name). */
function gastro_control_stock_list(int $limit = 100): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT stock_id, ingredient_name, current_qty, unit, threshold_low, threshold_critical
               FROM gastro_stock
              ORDER BY ingredient_name ASC
              LIMIT ' . max(1, min(200, $limit))
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/**
 * Recipe & portion costing: active menu items with aggregated ingredient cost
 * and computed margin percentage + low-stock alerts.
 *
 * @return array{items: list<array<string,mixed>>, alerts: list<array<string,mixed>>}
 */
function gastro_control_inventory(): array
{
    $items = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT id, category, name, price
               FROM menu_items WHERE is_active = 1
              ORDER BY category, sort_order, id'
        );
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return ['items' => [], 'alerts' => [], 'stock' => [], 'low_margin_count' => 0];
    }
    $costs = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT menu_item_id, COALESCE(SUM(quantity * cost_per_unit), 0) AS ingredient_cost
               FROM gastro_recipes GROUP BY menu_item_id'
        );
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $costs[(int)$row['menu_item_id']] = (float)$row['ingredient_cost'];
        }
    } catch (Throwable) {
        $costs = [];
    }
    // Rev. 121 (F-036): recipe line count per menu item.
    $counts = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT menu_item_id, COUNT(*) AS cnt FROM gastro_recipes GROUP BY menu_item_id'
        );
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[(int)$row['menu_item_id']] = (int)$row['cnt'];
        }
    } catch (Throwable) {
        $counts = [];
    }
    $out = [];
    $lowMargin = 0;
    foreach ($items as $item) {
        $id = (int)$item['id'];
        $price = (float)$item['price'];
        $cost = $costs[$id] ?? 0.0;
        $margin = ($price > 0.0 && $cost > 0.0)
            ? round((($price - $cost) / $price) * 100.0, 1)
            : null;
        $marginWarning = ($margin !== null && $margin < 30.0);
        if ($marginWarning) {
            $lowMargin++;
        }
        $out[] = [
            'id'               => $id,
            'category'         => (string)$item['category'],
            'name'             => (string)$item['name'],
            'price'            => $price,
            'cost'             => round($cost, 2),
            'margin'           => $margin,
            'margin_warning'   => $marginWarning,
            'ingredient_count' => $counts[$id] ?? 0,
        ];
    }
    return [
        'items' => $out,
        'alerts' => gastro_control_stock_alerts(),
        'stock' => gastro_control_stock_list(),
        'low_margin_count' => $lowMargin,
    ];
}

/** Bar preorder pickup queue (only when the bar module is active). */
function gastro_control_preorders(int $limit = 100): array
{
    if (!gastro_control_bar_active()) {
        return [];
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT p.id, p.guest_name, p.pickup_slot, p.total, p.status, p.created_at,
                    a.date, a.screening_time
               FROM bar_preorders p
               LEFT JOIN screenings a ON a.screening_id = p.screening_id
              ORDER BY p.created_at DESC
              LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    // Rev. 121 (F-036): elapsed time + aging flag for pending pickups.
    $now = time();
    foreach ($rows as &$row) {
        $ts = strtotime((string)($row['created_at'] ?? ''));
        $elapsed = $ts !== false ? max(0, (int)floor(($now - $ts) / 60)) : 0;
        $row['elapsed_minutes'] = $elapsed;
        $row['is_aging'] = in_array((string)$row['status'], ['requested', 'prepared'], true)
            && $elapsed >= 15;
    }
    unset($row);
    return $rows;
}

/** Deterministic pickup code shown at the bar counter (e.g. B-0007). */
function gastro_control_pickup_code(int $preorderId): string
{
    return 'B-' . str_pad((string)max(0, $preorderId), 4, '0', STR_PAD_LEFT);
}

/** Token-only badge modifier class for a live table state. */
function gastro_table_badge_class(string $state): string
{
    return match ($state) {
        'reserved' => 'ch-badge--lux',
        'occupied' => 'ch-badge--warn',
        'billing'  => 'ch-badge--warn',
        default    => 'ch-badge--ok',
    };
}

/** Token-only badge modifier class for a KDS order status. */
function gastro_kds_badge_class(string $status): string
{
    return match ($status) {
        'new'       => 'ch-badge--warn',
        'preparing' => 'ch-badge--warn',
        'ready'     => 'ch-badge--ok',
        'recalled'  => 'ch-badge--warn',
        default     => '',
    };
}




