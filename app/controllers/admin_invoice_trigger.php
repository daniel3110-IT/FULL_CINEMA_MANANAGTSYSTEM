<?php

/**
 * Controller: admin_invoice_trigger (Rev. 122, F-113) — completed booking →
 * idempotent invoice draft in Invoice Ninja. Gracefully disabled when the
 * erp_invoiceninja flag is OFF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/erp_client.php';
require_once __DIR__ . '/../includes/sync_log.php';
require_once __DIR__ . '/../includes/idempotency_guard.php';
require_once __DIR__ . '/../includes/integration_contract.php';

$ivtAktiv   = integration_enabled('erp_invoiceninja');
$ivtMeldung = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'invoice_trigger') {
        $resId = (int)($_POST['reservation_id'] ?? 0);
        if (!$ivtAktiv) {
            $ivtMeldung = 'Integration disabled';
        } else {
            $res = null;
            try {
                $stmt = pdo()->prepare(
                    'SELECT reservation_id, name, mail, status, total_price
                       FROM reservations WHERE reservation_id = ?'
                );
                $stmt->execute([$resId]);
                $res = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (Throwable) {
                $res = null;
            }
            if (!is_array($res) || (string)$res['status'] !== 'abgeholt') {
                $ivtMeldung = 'Nur abgeholte Buchungen sind für die Rechnung qualifiziert.';
            } else {
                $claim = idempotency_key_claim('booking',
                                               (string)$res['reservation_id'], 'invoice_ninja');
                if (!$claim['claimed']) {
                    $ivtMeldung = 'Rechnung bereits erzeugt (Idempotenz) — remote_id: '
                        . ($claim['remote_id'] ?? '—');
                } else {
                    $start = microtime(true);
                    $r = erp_client_request('invoiceninja', 'POST', '/api/v1/invoices', [
                        'client' => ['name' => (string)($res['name'] ?? ''),
                                     'email' => (string)($res['mail'] ?? '')],
                        'amount' => (float)($res['total_price'] ?? 0),
                        'booking_ref' => 'reservation-' . (string)$res['reservation_id'],
                    ]);
                    $ms = (int)round((microtime(true) - $start) * 1000);
                    sync_log_write('invoice_ninja', 'invoice',
                        'reservation-' . (string)$res['reservation_id'],
                        'create', $r['ok'] ? 'success' : 'failed',
                        ['idempotency' => 'claim'], $r['ok'] ? null : (string)$r['error'], $ms);
                    if ($r['ok']) {
                        $remote = is_array($r['data']) ? (string)($r['data']['data']['id'] ?? $r['data']['id'] ?? '') : '';
                        idempotency_key_set_remote('booking',
                            (string)$res['reservation_id'], 'invoice_ninja', $remote);
                        audit('invoice_trigger', 'reservation-' . (string)$res['reservation_id'], 'OK');
                        $ivtMeldung = 'Rechnungsentwurf erzeugt (remote_id: '
                            . ($remote !== '' ? $remote : '—') . ')';
                    } else {
                        idempotency_key_release('booking',
                            (string)$res['reservation_id'], 'invoice_ninja');
                        audit('invoice_trigger', 'reservation-' . (string)$res['reservation_id'],
                            'FAIL: ' . (string)$r['error']);
                        $ivtMeldung = 'Rechnungs-Trigger fehlgeschlagen: ' . (string)$r['error'];
                    }
                }
            }
        }
    }
}

$ivtBookings = [];
try {
    $ivtBookings = pdo()->query(
        "SELECT reservation_id, name, mail, status, total_price
           FROM reservations WHERE status = 'abgeholt'
          ORDER BY reservation_id DESC LIMIT 50"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $ivtBookings = [];
}
$ivtKeys = idempotency_keys_list('invoice_ninja', 50);
$renderView = true;
