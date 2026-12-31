<?php

/**
 * Rev. 121 (F-036): Gastronomy Dev/Test simulation — scenario implementations
 * (table lifecycle, KDS/bar-order flow, inventory depletion). Dev/Test only.
 */

declare(strict_types=1);

require_once __DIR__ . '/gastro_sim_lib.php';

/** Scenario 1 — table & reservation lifecycle (walk-ins, states, bill-ready). */
function sim_scenario_table_lifecycle(int $count, array $cfg, string $markerEmail): void
{
    if (!sim_table_exists('table_reservations') || !sim_table_exists('dining_tables')) {
        echo "[gastro-sim] table_lifecycle skipped (Rev. 84 tables missing).\n";
        return;
    }
    $tables = sim_pick_tables();
    if ($tables === []) {
        echo "[gastro-sim] table_lifecycle skipped (no dining tables).\n";
        return;
    }
    $hasState = sim_column_exists('table_reservations', 'table_state');
    $states = (array)($cfg['states'] ?? ['reserved', 'occupied', 'billing']);
    $kinds = (array)($cfg['kinds'] ?? ['walkin', 'pre', 'post']);
    $created = 0;
    $orders = 0;
    for ($i = 0; $i < $count; $i++) {
        $table = $tables[$i % count($tables)];
        $state = (string)$states[$i % max(1, count($states))];
        $kind = (string)$kinds[$i % max(1, count($kinds))];
        $party = random_int(1, max(1, (int)$table['seats']));
        $offset = random_int(-20, 40);
        $slotStart = date('Y-m-d H:i:s', time() + $offset * 60);
        $slotEnd = date('Y-m-d H:i:s', time() + ($offset + 90) * 60);
        try {
            $cols = 'dining_table_id, member_id, guest_name, guest_email, party_size, area,
                     slot_start, slot_end, kind, status, note, record_mode'
                . ($hasState ? ', table_state' : '');
            $vals = '?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?' . ($hasState ? ', ?' : '');
            $stmt = pdo()->prepare(
                'INSERT INTO table_reservations (' . $cols . ') VALUES (' . $vals . ')'
            );
            $params = [
                (int)$table['dining_table_id'],
                'SIM Gast ' . ($i + 1),
                $markerEmail,
                $party,
                (string)$table['area'],
                $slotStart,
                $slotEnd,
                $kind,
                'confirmed',
                'gastro-sim',
                'sim',
            ];
            if ($hasState) {
                $params[] = $state;
            }
            $stmt->execute($params);
            $resId = (int)pdo()->lastInsertId();
            $created++;
            // bill-ready trigger: attach a KDS order (ready) for occupied/billing tables
            if (in_array($state, ['occupied', 'billing'], true)) {
                $oStatus = $state === 'billing' ? 'ready' : (string)(['new', 'preparing'][$i % 2]);
                $oid = sim_insert_kds_order(
                    (int)$table['dining_table_id'],
                    $resId,
                    'dine_in',
                    $oStatus,
                    0,
                    random_int(2, 25)
                );
                if ($oid !== null) {
                    $orders++;
                }
            }
        } catch (Throwable $e) {
            fwrite(STDERR, '[gastro-sim] reservation insert failed: ' . $e->getMessage() . "\n");
        }
    }
    echo "[gastro-sim] table_lifecycle: {$created} reservations, {$orders} linked KDS orders.\n";
}

/** Scenario 2 — KDS & counter order flow + bar preorder pickups. */
function sim_scenario_kds_orders(int $count, array $cfg, string $markerEmail): void
{
    if (!sim_table_exists('gastro_orders')) {
        echo "[gastro-sim] kds_orders skipped (gastro_orders missing — import Rev. 120 migration).\n";
        return;
    }
    $statuses = (array)($cfg['statuses'] ?? ['new', 'preparing', 'ready', 'bumped']);
    $rushProb = (float)($cfg['rush_probability'] ?? 0.2);
    $made = 0;
    for ($i = 0; $i < $count; $i++) {
        $status = (string)$statuses[$i % max(1, count($statuses))];
        $priority = (random_int(1, 100) / 100.0) < $rushProb ? 99 : 0;
        $orderType = $i % 2 === 0 ? 'takeaway' : 'seat_service';
        $oid = sim_insert_kds_order(null, null, $orderType, $status, $priority, random_int(0, 20));
        if ($oid !== null) {
            $made++;
        }
    }
    $preorders = 0;
    if (!empty($cfg['with_bar_preorders']) && sim_table_exists('bar_preorders')
        && sim_table_exists('bar_drinks')) {
        $preorders = sim_scenario_bar_preorders(max(1, (int)floor($count / 2)), $markerEmail);
    }
    echo "[gastro-sim] kds_orders: {$made} KDS orders, {$preorders} bar preorders.\n";
}

/** Helper for scenario 2 — bar_preorders in requested/prepared/delivered states. */
function sim_scenario_bar_preorders(int $count, string $markerEmail): int
{
    try {
        $stmt = pdo()->prepare('SELECT id, name, price FROM bar_drinks WHERE is_active = 1 LIMIT 40');
        $stmt->execute();
        $drinks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return 0;
    }
    if ($drinks === []) {
        return 0;
    }
    $statuses = ['requested', 'prepared', 'delivered'];
    $made = 0;
    for ($i = 0; $i < $count; $i++) {
        $drink = $drinks[array_rand($drinks)];
        $qty = random_int(1, 2);
        $price = (float)$drink['price'];
        $items = json_encode([[
            'id' => (int)$drink['id'], 'name' => (string)$drink['name'], 'qty' => $qty,
        ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        try {
            $stmt = pdo()->prepare(
                'INSERT INTO bar_preorders
                    (member_id, guest_name, guest_email, screening_id, pickup_slot,
                     items_json, total, status, record_mode)
                 VALUES (NULL, ?, ?, NULL, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                'SIM Bar Gast ' . ($i + 1),
                $markerEmail,
                $i % 2 === 0 ? 'preshow' : 'intermission',
                $items,
                round($price * $qty, 2),
                $statuses[$i % count($statuses)],
                'sim',
            ]);
            $made++;
        } catch (Throwable $e) {
            fwrite(STDERR, '[gastro-sim] bar_preorder insert failed: ' . $e->getMessage() . "\n");
            break;
        }
    }
    return $made;
}
