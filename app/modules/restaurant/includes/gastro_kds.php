<?php

/**
 * Rev. 120 (F-035): Gastronomie Management Control Center — KDS-lite queue
 * helpers (module: app/modules/restaurant/). DML-only via pdo()->prepare().
 *
 * Status workflow: new -> preparing -> ready -> bumped (recall from ready /
 * bumped -> recalled). Server-side truth: only the transitions returned by
 * gastro_kds_transitions() are accepted by the JSON API.
 */

declare(strict_types=1);

require_once __DIR__ . '/gastro_control.php';

/** KDS order workflow: current status => allowed next statuses. */
function gastro_kds_transitions(): array
{
    return [
        'new'       => ['preparing'],
        'preparing' => ['ready'],
        'ready'     => ['bumped', 'recalled'],
        'bumped'    => ['recalled'],
        'recalled'  => [],
    ];
}

/** Is the status transition allowed by the KDS state machine? */
function gastro_kds_can_transition(string $from, string $to): bool
{
    return in_array($to, gastro_kds_transitions()[$from] ?? [], true);
}

/** Localized KDS status label. */
function gastro_kds_status_label(string $status): string
{
    return match ($status) {
        'new'       => __t('Neu', 'New'),
        'preparing' => __t('In Zubereitung', 'Preparing'),
        'ready'     => __t('Fertig', 'Ready'),
        'bumped'    => __t('Abgeholt', 'Bumped'),
        'recalled'  => __t('Storniert', 'Recalled'),
        default     => $status,
    };
}

/**
 * KDS-lite queue: orders with resolved items (name, qty, note).
 *
 * @return list<array<string,mixed>>
 */
function gastro_control_kds_orders(int $limit = 100): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT o.order_id, o.table_id, o.reservation_id, o.order_type, o.status,
                    o.priority, o.items_json, o.total_netto, o.created_at, o.updated_at,
                    t.label AS table_label, r.guest_name
               FROM gastro_orders o
               LEFT JOIN dining_tables t ON t.dining_table_id = o.table_id
               LEFT JOIN table_reservations r ON r.id = o.reservation_id
              ORDER BY FIELD(o.status, \'new\', \'preparing\', \'ready\', \'bumped\', \'recalled\'),
                       o.priority DESC, o.created_at ASC
              LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    $names = gastro_control_menu_names();
    $now = time();
    $out = [];
    foreach ($rows as $row) {
        $status = (string)$row['status'];
        $createdTs = strtotime((string)$row['created_at']);
        $elapsed = $createdTs !== false ? max(0, (int)floor(($now - $createdTs) / 60)) : 0;
        // Rev. 121 (F-036): aging warning thresholds (new: 8 min, preparing: 15 min)
        // + rush flag (priority >= 50, e.g. set by the kds_rush action).
        $agingLimit = $status === 'new' ? 8 : 15;
        $priority = (int)$row['priority'];
        $out[] = [
            'order_id'       => (int)$row['order_id'],
            'table_id'       => (int)($row['table_id'] ?? 0),
            'reservation_id' => (int)($row['reservation_id'] ?? 0),
            'order_type'     => (string)$row['order_type'],
            'status'         => $status,
            'status_label'   => gastro_kds_status_label($status),
            'priority'       => $priority,
            'is_rush'        => $priority >= 50,
            'elapsed_minutes' => $elapsed,
            'is_aging'       => in_array($status, ['new', 'preparing'], true) && $elapsed >= $agingLimit,
            'table_label'    => (string)($row['table_label'] ?? ''),
            'guest_name'     => (string)($row['guest_name'] ?? ''),
            'total_netto'    => (float)$row['total_netto'],
            'created_at'     => (string)$row['created_at'],
            'items'          => gastro_control_order_items((string)$row['items_json'], $names),
        ];
    }
    return $out;
}

/**
 * Counter / 3-click checkout snack order ingestion (F-001): pushes a POS snack
 * basket into the KDS queue without duplicate data entry. Called by the POS
 * controller only when the restaurant module is active (module_enabled()).
 * Fail-safe: no-op when the Rev. 120 gastro_orders table is missing.
 *
 * @param list<array<string,mixed>> $positionen snack_bestellung_pruefen() rows
 */
function gastro_kds_ingest_pos_snacks(array $positionen): void
{
    if ($positionen === [] || !gastro_control_table_exists('gastro_orders')) {
        return;
    }
    $items = [];
    $total = 0.0;
    foreach ($positionen as $pos) {
        $qty = max(1, (int)($pos['quantity'] ?? $pos['qty'] ?? 1));
        $price = (float)($pos['unit_price'] ?? 0.0);
        $items[] = [
            'item_id'    => (int)($pos['id'] ?? 0),
            'name'       => (string)($pos['name'] ?? ''),
            'qty'        => $qty,
            'note'       => '',
            'unit_price' => $price,
        ];
        $total += $price * $qty;
    }
    if ($items === []) {
        return;
    }
    $by = function_exists('benutzer_id') ? (int)(benutzer_id() ?? 0) : 0;
    try {
        $stmt = pdo()->prepare(
            "INSERT INTO gastro_orders
                (table_id, reservation_id, order_type, status, priority, items_json, total_netto, created_by)
             VALUES (NULL, NULL, 'takeaway', 'new', 0, ?, ?, ?)"
        );
        $stmt->execute([
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            round($total, 2),
            $by > 0 ? $by : null,
        ]);
    } catch (Throwable $e) {
        error_log('[gastro_control] kds ingest: ' . $e->getMessage());
    }
}
/**
 * POS integration entry point (guarded): called by the POS controller after a
 * successful checkout. Runs only when the restaurant module is active; converts
 * the snack cart map (Snack-ID => quantity) into KDS queue rows. Fail-safe
 * no-op when the module is inactive or the Rev. 120 schema is missing.
 *
 * @param array<int,int> $snackMengen Snack-ID => quantity
 */
function gastro_kds_ingest_pos_cart(array $snackMengen): void
{
    if ($snackMengen === []) {
        return;
    }
    if (!function_exists('module_enabled')) {
        $registry = __DIR__ . '/../../module_registry.php';
        if (!is_file($registry)) {
            return;
        }
        require_once $registry;
    }
    if (!function_exists('module_enabled') || !module_enabled('restaurant')) {
        return;
    }
    if (!function_exists('pos_snacks_positionen')) {
        $lib = __DIR__ . '/../../../includes/pos_snacks.php';
        if (is_file($lib)) {
            require_once $lib;
        }
    }
    if (!function_exists('pos_snacks_positionen')) {
        return;
    }
    $positionen = pos_snacks_positionen($snackMengen);
    gastro_kds_ingest_pos_snacks($positionen['positionen']);
}

/**
 * Server-side action list for a KDS ticket (buttons rendered by the view/JS —
 * the client never derives state transitions itself).
 *
 * @return list<array{next:string,label:string}>
 */
function gastro_kds_actions_for(string $status): array
{
    $labels = [
        'preparing' => __t('Zubereiten', 'Start preparing'),
        'ready'     => __t('Fertig melden', 'Mark ready'),
        'bumped'    => __t('Bump (abgeholt)', 'Bump (picked up)'),
        'recalled'  => __t('Recall / Storno', 'Recall / void'),
    ];
    $actions = [];
    foreach (gastro_kds_transitions()[$status] ?? [] as $next) {
        $actions[] = ['next' => $next, 'label' => (string)($labels[$next] ?? $next)];
    }
    return $actions;
}


