<?php

/**
 * Controller: admin_floors (Rev. 84 S5d) — multi-floor & zone operations board.
 *
 * Read-only board: ops zones, upcoming shifts per zone, today's table
 * reservations per area, open bar pre-orders, open time entries.
 * RBAC: admin_floors => floors.view (mgmt short-circuit; seeded roles 1/5/6).
 */

declare(strict_types=1);

$floorsZonen = [];
$floorsSchichten = [];
$floorsReservierungen = [];
$floorsVorbestellungen = 0;
$floorsStempelOffen = 0;
$floorsFehler = '';

try {
    $floorsZonen = pdo()->query('SELECT * FROM ops_zones ORDER BY sort_order, id')
        ->fetchAll(PDO::FETCH_ASSOC);
    foreach (pdo()->query(
        "SELECT COALESCE(zone, 'kino') AS zone, COUNT(*) AS n FROM shifts
          WHERE status <> 'abgesagt' AND start_time >= NOW()
          GROUP BY COALESCE(zone, 'kino')"
    )->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
        $floorsSchichten[(string)$zeile['zone']] = (int)$zeile['n'];
    }
    foreach (pdo()->query(
        "SELECT area, COUNT(*) AS n FROM table_reservations
          WHERE status <> 'cancelled' AND DATE(slot_start) = CURDATE()
          GROUP BY area"
    )->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
        $floorsReservierungen[(string)$zeile['area']] = (int)$zeile['n'];
    }
    $floorsVorbestellungen = (int)pdo()->query(
        "SELECT COUNT(*) FROM bar_preorders WHERE status IN ('requested','prepared')"
    )->fetchColumn();
    $floorsStempelOffen = (int)pdo()->query(
        'SELECT COUNT(*) FROM time_entries WHERE ended_at IS NULL'
    )->fetchColumn();
} catch (Throwable $e) {
    error_log('[admin_floors] ' . $e->getMessage());
    $floorsFehler = __t(
        'Etagen-Daten nicht verfügbar — app/sql/cinehausdb.sql importieren (Rev. 84 Block).',
        'Floor data unavailable — import app/sql/cinehausdb.sql (Rev. 84 block).'
    );
}

$renderView = true;
