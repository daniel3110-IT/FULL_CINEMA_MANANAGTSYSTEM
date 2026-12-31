<?php

/**
 * Controller: gastro_kds_api (Rev. 120, F-035) — JSON endpoint of the
 * Gastronomie Management KDS-lite queue. Pure JSON, no layout.
 * RBAC: requireRecht('gastro.manage') (mgmt short-circuit included).
 *
 * GET  ?seite=gastro_kds_api&aktion=list               -> queue list
 * POST aktion=kds_list | kds_transition | kds_bump | kds_create
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gastro_control.php';
require_once __DIR__ . '/../includes/gastro_kds.php';

requireRecht('gastro.manage');

function gastro_kds_json(array $data, int $code = 200): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Enrich orders with badge class + server-side allowed actions. */
function gastro_kds_enrich(array $orders): array
{
    foreach ($orders as &$order) {
        $order['badge_class'] = gastro_kds_badge_class((string)$order['status']);
        $order['actions'] = gastro_kds_actions_for((string)$order['status']);
    }
    unset($order);
    return $orders;
}

$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$aktion = (string)($_POST['aktion'] ?? ($_GET['aktion'] ?? 'list'));

if ($method === 'GET') {
    if ($aktion !== 'list') {
        gastro_kds_json(['ok' => false, 'orders' => [], 'error' => 'unknown_action'], 400);
    }
    gastro_kds_json([
        'ok' => true,
        'orders' => gastro_kds_enrich(gastro_control_kds_orders()),
        'error' => '',
    ]);
}

csrf_verify($_POST['csrf_token'] ?? null);

if ($aktion === 'kds_list') {
    gastro_kds_json([
        'ok' => true,
        'orders' => gastro_kds_enrich(gastro_control_kds_orders()),
        'error' => '',
    ]);
}

if ($aktion === 'kds_transition' || $aktion === 'kds_bump') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = $aktion === 'kds_bump' ? 'bumped' : (string)($_POST['new_status'] ?? '');
    if ($orderId < 1) {
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'missing_order_id'], 400);
    }
    try {
        $stmt = pdo()->prepare('SELECT status FROM gastro_orders WHERE order_id = ?');
        $stmt->execute([$orderId]);
        $current = (string)($stmt->fetchColumn() ?: '');
    } catch (Throwable) {
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'orders_unavailable'], 503);
    }
    if ($current === '') {
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'order_not_found'], 404);
    }
    if (!gastro_kds_can_transition($current, $newStatus)) {
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'invalid_transition'], 409);
    }
    $stmt = pdo()->prepare(
        "UPDATE gastro_orders
            SET status = ?, bumped_at = CASE WHEN ? = 'bumped' THEN NOW() ELSE bumped_at END
          WHERE order_id = ?"
    );
    $stmt->execute([$newStatus, $newStatus, $orderId]);
    audit('gastro_kds_transition', '#' . $orderId, $current . ' -> ' . $newStatus);
    gastro_kds_json([
        'ok' => true,
        'data' => ['order_id' => $orderId, 'new_status' => $newStatus],
        'error' => '',
    ]);
}

// Rev. 121 (F-036): rush / priority flagging (priority 99 = top of the queue).
if ($aktion === 'kds_rush') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($orderId < 1) {
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'missing_order_id'], 400);
    }
    try {
        $chk = pdo()->prepare('SELECT status FROM gastro_orders WHERE order_id = ?');
        $chk->execute([$orderId]);
        $current = (string)($chk->fetchColumn() ?: '');
        if ($current === '') {
            gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'order_not_found'], 404);
        }
        if (!in_array($current, ['new', 'preparing', 'ready'], true)) {
            gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'order_closed'], 409);
        }
        $stmt = pdo()->prepare('UPDATE gastro_orders SET priority = 99 WHERE order_id = ?');
        $stmt->execute([$orderId]);
    } catch (Throwable $e) {
        error_log('[gastro_kds_api] rush: ' . $e->getMessage());
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'orders_unavailable'], 503);
    }
    audit('gastro_kds_rush', '#' . $orderId, 'priority 99');
    gastro_kds_json([
        'ok' => true,
        'data' => ['order_id' => $orderId, 'priority' => 99],
        'error' => '',
    ]);
}

if ($aktion === 'kds_create') {
    $tableId = (int)($_POST['table_id'] ?? 0);
    $orderType = (string)($_POST['order_type'] ?? 'takeaway');
    if (!in_array($orderType, ['dine_in', 'takeaway', 'seat_service'], true)) {
        $orderType = 'takeaway';
    }
    $itemsRaw = json_decode((string)($_POST['items'] ?? '[]'), true);
    if (!is_array($itemsRaw) || $itemsRaw === []) {
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'missing_items'], 400);
    }
    $items = [];
    $total = 0.0;
    try {
        foreach ($itemsRaw as $it) {
            if (!is_array($it)) {
                continue;
            }
            $itemId = (int)($it['item_id'] ?? 0);
            $qty = max(1, min(99, (int)($it['qty'] ?? 1)));
            $note = trim((string)($it['note'] ?? ''));
            if ($itemId < 1) {
                continue;
            }
            $stmt = pdo()->prepare('SELECT name, price FROM menu_items WHERE id = ? AND is_active = 1');
            $stmt->execute([$itemId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'unknown_item:' . $itemId], 422);
            }
            $price = (float)$row['price'];
            $items[] = [
                'item_id'    => $itemId,
                'name'       => (string)$row['name'],
                'qty'        => $qty,
                'note'       => substr($note, 0, 120),
                'unit_price' => $price,
            ];
            $total += $price * $qty;
        }
    } catch (Throwable) {
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'catalogue_unavailable'], 503);
    }
    if ($items === []) {
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'missing_items'], 400);
    }
    $reservationId = (int)($_POST['reservation_id'] ?? 0);
    if ($reservationId < 1 && $tableId > 0) {
        try {
            $stmt = pdo()->prepare(
                "SELECT id FROM table_reservations
                  WHERE dining_table_id = ? AND status IN ('requested','confirmed')
                    AND slot_start >= CURDATE() AND slot_start < (CURDATE() + INTERVAL 1 DAY)
                  ORDER BY slot_start ASC LIMIT 1"
            );
            $stmt->execute([$tableId]);
            $reservationId = (int)($stmt->fetchColumn() ?: 0);
        } catch (Throwable) {
            $reservationId = 0;
        }
    }
    $by = function_exists('benutzer_id') ? (int)(benutzer_id() ?? 0) : 0;
    try {
        $stmt = pdo()->prepare(
            "INSERT INTO gastro_orders
                (table_id, reservation_id, order_type, status, priority, items_json, total_netto, created_by)
             VALUES (?, ?, ?, 'new', 0, ?, ?, ?)"
        );
        $stmt->execute([
            $tableId > 0 ? $tableId : null,
            $reservationId > 0 ? $reservationId : null,
            $orderType,
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            round($total, 2),
            $by > 0 ? $by : null,
        ]);
        $orderId = (int)pdo()->lastInsertId();
    } catch (Throwable $e) {
        error_log('[gastro_kds_api] create: ' . $e->getMessage());
        gastro_kds_json(['ok' => false, 'data' => null, 'error' => 'orders_unavailable'], 503);
    }
    audit('gastro_kds_create', '#' . $orderId, $orderType . ' ' . number_format($total, 2, '.', ''));
    gastro_kds_json([
        'ok' => true,
        'data' => ['order_id' => $orderId, 'total_netto' => round($total, 2)],
        'error' => '',
    ], 201);
}

gastro_kds_json(['ok' => false, 'error' => 'unknown_action'], 400);

