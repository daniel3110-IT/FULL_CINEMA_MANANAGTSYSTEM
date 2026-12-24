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
    $floorsZonen = pdo()->query('SELECT * FROM OpsZone ORDER BY SortOrder, ID_OpsZone')
        ->fetchAll(PDO::FETCH_ASSOC);
    foreach (pdo()->query(
        "SELECT COALESCE(Zone, 'kino') AS Zone, COUNT(*) AS n FROM Schicht
          WHERE Status <> 'abgesagt' AND Beginn >= NOW()
          GROUP BY COALESCE(Zone, 'kino')"
    )->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
        $floorsSchichten[(string)$zeile['Zone']] = (int)$zeile['n'];
    }
    foreach (pdo()->query(
        "SELECT Area, COUNT(*) AS n FROM TableReservation
          WHERE Status <> 'cancelled' AND DATE(SlotStart) = CURDATE()
          GROUP BY Area"
    )->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
        $floorsReservierungen[(string)$zeile['Area']] = (int)$zeile['n'];
    }
    $floorsVorbestellungen = (int)pdo()->query(
        "SELECT COUNT(*) FROM BarPreorder WHERE Status IN ('requested','prepared')"
    )->fetchColumn();
    $floorsStempelOffen = (int)pdo()->query(
        'SELECT COUNT(*) FROM MitarbeiterZeiterfassung WHERE BeendetAm IS NULL'
    )->fetchColumn();
} catch (Throwable $e) {
    error_log('[admin_floors] ' . $e->getMessage());
    $floorsFehler = __t(
        'Etagen-Daten nicht verfügbar — app/sql/cinehausdb.sql importieren (Rev. 84 Block).',
        'Floor data unavailable — import app/sql/cinehausdb.sql (Rev. 84 block).'
    );
}

$renderView = true;
