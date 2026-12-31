<?php

/**
 * Controller: admin_gastro_control (Rev. 120, F-035) — Gastronomie Management
 * Control Center (table floor, KDS-lite queue, inventory costing, bar pickup).
 *
 * Access: route_guard (admin_gastro_control => gastro.manage) + requireRolle('mgmt')
 * (mgmt short-circuit or the mapped gastro.manage permission).
 * All writes: CSRF + server validation + audit(). Output: views/gastro_control.php.
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/gastro_control.php';
require_once __DIR__ . '/../includes/gastro_kds.php';
require_once __DIR__ . '/../includes/gastro_telemetry.php';

$gastroFehler = [];
$gastroOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'table_state') {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        $state = (string)($_POST['state'] ?? '');
        if ($resId > 0 && in_array($state, ['free', 'reserved', 'occupied', 'billing'], true)) {
            if (gastro_control_column_exists('table_reservations', 'table_state')) {
                $stmt = pdo()->prepare('UPDATE table_reservations SET table_state = ? WHERE id = ?');
                $stmt->execute([$state, $resId]);
                audit('gastro_table_state', '#' . $resId, $state);
                umleitung(seite('admin_gastro_control') . '&ok=1');
            } else {
                $gastroFehler[] = __t(
                    'Tabellenzustand nicht verfügbar — Rev.-120-Migration einspielen.',
                    'Table state unavailable — import the Rev. 120 migration.'
                );
            }
        }
    }

    if ($aktion === 'preorder_status' && gastro_control_bar_active()) {
        $preId = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if ($preId > 0 && in_array($status, ['prepared', 'delivered', 'cancelled'], true)) {
            $stmt = pdo()->prepare('UPDATE bar_preorders SET status = ? WHERE id = ?');
            $stmt->execute([$status, $preId]);
            audit('gastro_preorder_status', '#' . $preId, $status);
            umleitung(seite('admin_gastro_control') . '&ok=1');
        }
    }

    // Rev. 121 (F-036): table note + split/merge bill preparation.
    if ($aktion === 'table_note') {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        $note = trim((string)($_POST['note'] ?? ''));
        if ($resId > 0) {
            $stmt = pdo()->prepare('UPDATE table_reservations SET note = ? WHERE id = ?');
            $stmt->execute([$note !== '' ? substr($note, 0, 255) : null, $resId]);
            audit('gastro_table_note', '#' . $resId, $note !== '' ? substr($note, 0, 80) : '(empty)');
            umleitung(seite('admin_gastro_control') . '&ok=1');
        }
    }

    if ($aktion === 'table_split') {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        $split = max(1, min(9, (int)($_POST['split_count'] ?? 1)));
        if ($resId > 0) {
            if (gastro_control_column_exists('table_reservations', 'split_count')) {
                $stmt = pdo()->prepare('UPDATE table_reservations SET split_count = ? WHERE id = ?');
                $stmt->execute([$split, $resId]);
                audit('gastro_table_split', '#' . $resId, 'split ' . $split);
                umleitung(seite('admin_gastro_control') . '&ok=1');
            } else {
                $gastroFehler[] = __t(
                    'Split-Zähler nicht verfügbar — Rev.-121-Migration einspielen.',
                    'Split counter unavailable — import the Rev. 121 migration.'
                );
            }
        }
    }
}

if (isset($_GET['ok'])) {
    $gastroOk = __t('Gespeichert.', 'Saved.');
}

$gastroBarActive = gastro_control_bar_active();
$gastroFloor = gastro_control_floor_tables();
$gastroOrders = gastro_control_kds_orders();
$gastroInventory = gastro_control_inventory();
$gastroPreorders = $gastroBarActive ? gastro_control_preorders() : [];
$gastroMenuNames = gastro_control_menu_names();

// Rev. 121 (F-036): operational telemetry counters + floor quick-filters.
$gastroTelemetry = gastro_control_telemetry();
$gastroFilterArea = (string)($_GET['area'] ?? 'all');
if (!in_array($gastroFilterArea, ['all', 'restaurant', 'bar', 'lounge'], true)) {
    $gastroFilterArea = 'all';
}
$gastroFilterState = (string)($_GET['state'] ?? 'all');
if (!in_array($gastroFilterState, ['all', 'free', 'reserved', 'occupied', 'billing'], true)) {
    $gastroFilterState = 'all';
}
if ($gastroFilterArea !== 'all' || $gastroFilterState !== 'all') {
    $gastroFloor = array_values(array_filter(
        $gastroFloor,
        static fn(array $t): bool => ($gastroFilterArea === 'all' || (string)$t['area'] === $gastroFilterArea)
            && ($gastroFilterState === 'all' || (string)$t['state'] === $gastroFilterState)
    ));
}
$renderView = true;
