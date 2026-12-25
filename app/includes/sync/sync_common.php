<?php

/**
 * Rev. 85 (S7): shared helpers for the cross-service sync adapters.
 * Contract: every sync returns ['ok'=>bool,'data'=>mixed,'error'=>string], never throws.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../integrations.php';

/** Resolve the first endpoint BaseUrl for an instance key (e.g. 'api', 'ocs'). */
function sync_endpoint_url(int $instanceId, string $endpointKey = 'api'): string
{
    try {
        $stmt = pdo()->prepare(
            'SELECT base_url FROM service_endpoints WHERE instance_id = ? AND endpoint_key = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([$instanceId, $endpointKey]);
        $url = $stmt->fetchColumn();
        return $url === false ? '' : (string)$url;
    } catch (Throwable) {
        return '';
    }
}

/** Resolve an ENV secret value by name (never stored in DB). */
function sync_env_secret(?string $envName): string
{
    if ($envName === null || trim($envName) === '') {
        return '';
    }
    return trim((string)(getenv($envName) ?: ''));
}

/** Standard success/skip envelope. */
function sync_envelope(bool $ok, mixed $data = null, string $error = ''): array
{
    return ['ok' => $ok, 'data' => $data, 'error' => $error];
}
