<?php

/**
 * Rev. 85 (S7): IntegrationOrchestrator - loads active ServiceIntegrationInstance rows,
 * resolves ServiceEndpoint (BaseUrl + ENV secret name), dispatches to the matching
 * sync service and logs results. Core runs with all integrations OFF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/integrations.php';

/** Integration flag key per service type (integrations.json / CINEHAUS_INTEGRATION_*). */
const ORCH_SERVICE_FLAG = [
    'nextcloud'    => 'nextcloud',
    'dolibarr'     => 'erp_dolibarr',
    'invoiceninja' => 'erp_invoiceninja',
    'mail'         => 'mail_sim',
    'teamchat'     => 'talk',
    'ldap'         => 'ldap',
    'imdb'         => 'imdb',
];

/** Active integration instances (optionally filtered by service type). */
function orchestrator_instances(?string $serviceType = null, bool $activeOnly = true): array
{
    try {
        $sql = 'SELECT * FROM service_instances WHERE 1=1';
        $args = [];
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        if ($serviceType !== null && $serviceType !== '') {
            $sql .= ' AND service_type = ?';
            $args[] = $serviceType;
        }
        $sql .= ' ORDER BY instance_id';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/** Endpoints of one instance. */
function orchestrator_endpoints(int $instanceId): array
{
    try {
        $stmt = pdo()->prepare('SELECT * FROM service_endpoints WHERE instance_id = ? AND is_active = 1');
        $stmt->execute([$instanceId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/** Write a ServiceSyncLog row (failure-tolerant). */
function orchestrator_log(int $instanceId, string $direction, string $status, string $detail): void
{
    try {
        pdo()->prepare(
            'INSERT INTO service_sync_logs (instance_id, direction, status, detail) VALUES (?, ?, ?, ?)'
        )->execute([$instanceId, $direction, $status, mb_substr($detail, 0, 500)]);
    } catch (Throwable) {
        // logging must never break the caller
    }
}

/** Normalise a client result into the standard envelope. */
function orchestrator_result(bool $ok, mixed $data = null, string $error = '', bool $skipped = false): array
{
    return ['ok' => $ok, 'data' => $data, 'error' => $error, 'skipped' => $skipped];
}

/**
 * Dispatch a sync for one service type across all active instances of that type.
 * @return array{ok:bool,data:mixed,error:string,skipped:bool}
 */
function orchestrator_sync(string $serviceType, string $direction = 'push'): array
{
    $flag = ORCH_SERVICE_FLAG[$serviceType] ?? $serviceType;
    if (!integration_enabled($flag)) {
        return orchestrator_result(true, null, '', true);
    }
    $map = [
        'nextcloud'    => 'nextcloud_sync_run',
        'dolibarr'     => 'dolibarr_sync_run',
        'invoiceninja' => 'invoiceninja_sync_run',
        'mail'         => 'mail_group_sync_run',
        'teamchat'     => 'teamchat_sync_run',
    ];
    $fn = $map[$serviceType] ?? null;
    if ($fn === null || !function_exists($fn)) {
        return orchestrator_result(true, null, '', true);
    }
    $results = [];
    foreach (orchestrator_instances($serviceType) as $inst) {
        $res = $fn($inst, $direction);
        orchestrator_log((int)$inst['instance_id'], $direction,
            ($res['ok'] ?? false) ? 'ok' : 'error', (string)($res['error'] ?? ''));
        $results[] = $res;
    }
    $allOk = true;
    foreach ($results as $r) {
        if (($r['ok'] ?? false) !== true) {
            $allOk = false;
        }
    }
    return orchestrator_result($allOk, $results, $allOk ? '' : 'one or more syncs failed');
}

/** Run the orchestrator over every active instance (all service types). */
function integration_orchestrator_run(string $direction = 'push'): array
{
    $summary = [];
    $allOk = true;
    foreach (['nextcloud', 'dolibarr', 'invoiceninja', 'mail', 'teamchat'] as $type) {
        $res = orchestrator_sync($type, $direction);
        $summary[$type] = $res;
        if (($res['ok'] ?? false) !== true) {
            $allOk = false;
        }
    }
    return orchestrator_result($allOk, $summary, $allOk ? '' : 'one or more syncs failed');
}

require_once __DIR__ . '/sync/sync_common.php';
require_once __DIR__ . '/sync/nextcloud_sync.php';
require_once __DIR__ . '/sync/dolibarr_sync.php';
require_once __DIR__ . '/sync/invoiceninja_sync.php';
require_once __DIR__ . '/sync/mail_group_sync.php';
require_once __DIR__ . '/sync/teamchat_sync.php';
