<?php

/**
 * Controller: admin_fanshop_mirror (Rev. 122, F-111) — fan-shop order mirror:
 * queue fanshop orders to Dolibarr with strict idempotency keys (no
 * duplicate orders). Gracefully disabled when erp_dolibarr flag is OFF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/erp_client.php';
require_once __DIR__ . '/../includes/sync_log.php';
require_once __DIR__ . '/../includes/idempotency_guard.php';
require_once __DIR__ . '/../includes/integration_contract.php';

$fsAktiv   = integration_enabled('erp_dolibarr');
$fsMeldung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'mirror') {
        $orderId = (int)($_POST['order_id'] ?? 0);
        if (!$fsAktiv) {
            $fsMeldung = 'Integration disabled';
        } else {
            $order = null;
            try {
                $stmt = pdo()->prepare(
                    'SELECT order_id, order_number, status, total
                       FROM fanshop_orders WHERE order_id = ?'
                );
                $stmt->execute([$orderId]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (Throwable) {
                $order = null;
            }
            if (!is_array($order)) {
                $fsMeldung = 'Bestellung nicht gefunden.';
            } else {
                $claim = idempotency_key_claim('fanshop_order',
                                               (string)$order['order_id'], 'dolibarr');
                if (!$claim['claimed']) {
                    $fsMeldung = 'Bereits gespiegelt (Idempotenz) — remote_id: '
                        . ($claim['remote_id'] ?? '—');
                } else {
                    $start = microtime(true);
                    $r = erp_client_request('dolibarr', 'POST', '/api/index.php/orders', [
                        'ref'       => (string)$order['order_number'],
                        'total_ttc' => (float)$order['total'],
                    ]);
                    $ms = (int)round((microtime(true) - $start) * 1000);
                    sync_log_write('dolibarr', 'order', (string)$order['order_number'],
                        'create', $r['ok'] ? 'success' : 'failed',
                        ['idempotency' => 'claim'], $r['ok'] ? null : (string)$r['error'], $ms);
                    if ($r['ok']) {
                        $remote = is_array($r['data']) ? (string)($r['data']['id'] ?? '') : '';
                        idempotency_key_set_remote('fanshop_order',
                            (string)$order['order_id'], 'dolibarr', $remote);
                        audit('fanshop_mirror', (string)$order['order_number'], 'OK');
                        $fsMeldung = 'Gespiegelt → Dolibarr (remote_id: '
                            . ($remote !== '' ? $remote : '—') . ')';
                    } else {
                        // failed push: release the claim so a retry is possible
                        idempotency_key_release('fanshop_order',
                            (string)$order['order_id'], 'dolibarr');
                        audit('fanshop_mirror', (string)$order['order_number'],
                            'FAIL: ' . (string)$r['error']);
                        $fsMeldung = 'Mirror fehlgeschlagen: ' . (string)$r['error'];
                    }
                }
            }
        }
    }
}

$fsOrders = [];
try {
    $fsOrders = pdo()->query(
        'SELECT order_id, order_number, status, total, created_at
           FROM fanshop_orders ORDER BY order_id DESC LIMIT 50'
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $fsOrders = [];
}
$fsKeys = idempotency_keys_list('dolibarr', 50);
$renderView = true;
