<?php

/**
 * Controller: admin_erp_sync (Rev. 83 S17) — ERP sync monitor.
 *
 * Read-only status of the Dolibarr / Invoice Ninja integration plus a
 * CSRF-protected connectivity test against the provider status endpoint.
 * Writes nothing; the catalogue push runs via CLI (dev_and_test/tes_seed/erp_sync.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/erp_client.php';

$erpProvider = (string)($_GET['provider'] ?? 'dolibarr') === 'invoiceninja' ? 'invoiceninja' : 'dolibarr';
$erpFlag = erp_provider_flag($erpProvider);
$erpAktiv = erp_provider_base($erpProvider) !== '';
$erpKeyOk = $erpAktiv && erp_provider_auth_headers($erpProvider) !== null;
$erpTest = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'erp_status_test') {
        if (!$erpAktiv || !$erpKeyOk) {
            $erpTest = ['ok' => false, 'error' => 'Provider is OFF or the API key is missing.', 'code' => 0];
        } else {
            $erpTest = erp_client_request($erpProvider, 'GET', '/api/index.php/status', [], 5);
            audit('erp_test', $erpProvider, $erpTest['ok'] ? 'OK' : 'FAIL: ' . $erpTest['error']);
        }
    }
}

// Last ERP-related audit entries — SELECT * (only known-safe columns are used
// by the view: Aktion, Objekt, Detail).
$erpLog = [];
try {
    $stmt = pdo()->query(
        "SELECT * FROM audit_log
          WHERE action LIKE 'erp%' OR object IN ('dolibarr', 'invoiceninja')
          LIMIT 20"
    );
    $erpLog = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    $erpLog = [];
}

$renderView = true;
