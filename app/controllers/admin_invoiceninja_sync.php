<?php

/**
 * Controller: admin_invoiceninja_sync (Rev. 122, F-112) — Invoice Ninja
 * client/invoice sync state, error log viewer, manual retry trigger.
 * Gracefully disabled when erp_invoiceninja flag is OFF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/erp_client.php';
require_once __DIR__ . '/../includes/sync_log.php';
require_once __DIR__ . '/../includes/integration_contract.php';

$invAktiv   = integration_enabled('erp_invoiceninja');
$invLetzter = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'retry') {
        $entity = preg_replace('/[^a-z_]/', '', (string)($_POST['entity'] ?? 'invoice')) ?: 'invoice';
        if (!$invAktiv) {
            $invLetzter = integration_result_disabled();
        } else {
            $start = microtime(true);
            $r = erp_client_request('invoiceninja', 'GET', '/api/v1/health', [], 5);
            $ms = (int)round((microtime(true) - $start) * 1000);
            sync_log_write('invoice_ninja', $entity, null, 'retry',
                $r['ok'] ? 'success' : 'failed',
                ['trigger' => 'admin_manual'],
                $r['ok'] ? null : (string)($r['error'] ?? 'error'), $ms);
            audit('invoice_ninja_retry', $entity, $r['ok'] ? 'OK' : 'FAIL: ' . (string)($r['error'] ?? ''));
            $invLetzter = $r;
        }
    }
}

$invSummary = sync_log_summary('invoice_ninja');
$invRecent  = sync_log_recent('invoice_ninja', 30);
$renderView = true;
