<?php

/**
 * Controller: admin_nc_status (Rev. 122, F-107) — Nextcloud provisioning
 * status: team folders/groups state + manual re-run trigger. Gracefully
 * disabled when the nextcloud flag is OFF (4-key contract, never throws).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/nextcloud_client.php';
require_once __DIR__ . '/../includes/integration_contract.php';

$ncFlag       = integration_enabled('nextcloud');
$ncClient     = new NextcloudClient();
$ncConfigured = $ncClient->isConfigured();
$ncBulkFlag   = integration_enabled('nc_bulk_provision');
$ncHealth     = null;
$ncGruppen    = [];
$ncMeldung    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'provision_rerun') {
        if (!$ncFlag) {
            $ncMeldung = 'Integration disabled';
        } elseif (!$ncConfigured) {
            $ncMeldung = 'Nextcloud ist nicht konfiguriert (Zugang fehlt).';
        } else {
            $ncHealth = $ncClient->health();
            audit('nc_provision_rerun', 'nextcloud', $ncHealth['ok'] ? 'OK' : 'FAIL');
            $ncMeldung = $ncHealth['ok'] ? 'Provisioning-Check OK (verbunden).'
                : 'Provisioning-Check fehlgeschlagen: ' . (string)($ncHealth['detail'] ?? '');
        }
    }
}

if ($ncConfigured) {
    if ($ncHealth === null) {
        $ncHealth = $ncClient->health();
    }
    $ocs = $ncClient->ocs('/cloud/groups');
    if (is_array($ocs) && ($ocs['ok'] ?? false)) {
        $data = $ocs['data'] ?? [];
        $list = is_array($data) ? ($data['ocs']['data']['groups'] ?? []) : [];
        if (is_array($list)) {
            $ncGruppen = $list;
        }
    }
}

$ncLetzteEreignisse = [];
try {
    $stmt = pdo()->query(
        "SELECT created_at, action, detail FROM audit_log
          WHERE action LIKE 'nc_%' OR action LIKE 'nextcloud%'
          ORDER BY id DESC LIMIT 15"
    );
    $ncLetzteEreignisse = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $ncLetzteEreignisse = [];
}

$renderView = true;
