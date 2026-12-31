<?php

/**
 * Rev. 121 (F-036): Gastronomie Management — operational telemetry counters
 * for the CinemaControlSystem-style header bar (module: app/modules/restaurant/).
 *
 * Pure read helpers, DML-only via pdo()->prepare(); degrades to zero counts on
 * legacy schemas or when the bar module is inactive.
 */

declare(strict_types=1);

require_once __DIR__ . '/gastro_floor.php';
require_once __DIR__ . '/gastro_control.php';

/**
 * Live telemetry counters: table states, open KDS tickets, pending bar
 * preorders (bar module active only) and low-stock alert count.
 *
 * @return array{tables_free:int,tables_reserved:int,tables_occupied:int,tables_billing:int,
 *               kds_open:int,kds_ready:int,preorders_pending:int,low_stock_count:int}
 */
function gastro_control_telemetry(): array
{
    $out = [
        'tables_free'       => 0,
        'tables_reserved'   => 0,
        'tables_occupied'   => 0,
        'tables_billing'    => 0,
        'kds_open'          => 0,
        'kds_ready'         => 0,
        'preorders_pending' => 0,
        'low_stock_count'   => 0,
    ];
    foreach (gastro_control_floor_tables() as $t) {
        $state = (string)($t['state'] ?? 'free');
        if ($state === 'free') {
            $out['tables_free']++;
        } elseif ($state === 'reserved') {
            $out['tables_reserved']++;
        } elseif ($state === 'occupied') {
            $out['tables_occupied']++;
        } elseif ($state === 'billing') {
            $out['tables_billing']++;
        }
    }
    try {
        $stmt = pdo()->prepare(
            "SELECT
                SUM(CASE WHEN status IN ('new', 'preparing') THEN 1 ELSE 0 END) AS kds_open,
                SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) AS kds_ready
               FROM gastro_orders"
        );
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            $out['kds_open'] = (int)($row['kds_open'] ?? 0);
            $out['kds_ready'] = (int)($row['kds_ready'] ?? 0);
        }
    } catch (Throwable) {
        // gastro_orders missing on legacy schemas -> keep zero counters
    }
    if (gastro_control_bar_active()) {
        try {
            $stmt = pdo()->prepare(
                "SELECT COUNT(*) FROM bar_preorders WHERE status IN ('requested', 'prepared')"
            );
            $stmt->execute();
            $out['preorders_pending'] = (int)$stmt->fetchColumn();
        } catch (Throwable) {
            $out['preorders_pending'] = 0;
        }
    }
    $out['low_stock_count'] = count(gastro_control_stock_alerts());
    return $out;
}
