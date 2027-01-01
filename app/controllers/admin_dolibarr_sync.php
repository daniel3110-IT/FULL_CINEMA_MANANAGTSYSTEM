<?php

/**
 * Controller: admin_dolibarr_sync (Rev. 122, F-110) — Dolibarr product/stock
 * sync monitor + manual per-entity resync trigger.
 * Read-only dashboard; gracefully disabled when erp_dolibarr flag is OFF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/erp_client.php';
require_once __DIR__ . '/../includes/sync_log.php';
require_once __DIR__ . '/../includes/integration_contract.php';

$doliAktiv   = integration_enabled('erp_dolibarr');
$doliLetzter = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'resync') {
        $entity = preg_replace('/[^a-z_]/', '', (string)($_POST['entity'] ?? 'product')) ?: 'product';
        if (!$doliAktiv) {
            $doliLetzter = integration_result_disabled();
        } else {
            $start = microtime(true);
            $r = erp_client_request('dolibarr', 'GET', '/api/index.php/status', [], 5);
            $ms = (int)round((microtime(true) - $start) * 1000);
            sync_log_write('dolibarr', $entity, null, 'resync',
                $r['ok'] ? 'success' : 'failed',
                ['trigger' => 'admin_manual'],
                $r['ok'] ? null : (string)($r['error'] ?? 'error'), $ms);
            audit('dolibarr_resync', $entity, $r['ok'] ? 'OK' : 'FAIL: ' . (string)($r['error'] ?? ''));
            $doliLetzter = $r;
        }
    }
}

$doliSummary = sync_log_summary('dolibarr');
$doliRecent  = sync_log_recent('dolibarr', 30);
$renderView  = true;
