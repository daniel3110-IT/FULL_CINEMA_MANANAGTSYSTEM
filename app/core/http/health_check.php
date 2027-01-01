<?php

/**
 * Health check helpers (Phase II, F-158).
 *
 * Shared by the web surfaces (?seite=health) and the REST API
 * (api/index.php?endpunkt=health). Never touches the session or layout;
 * builds the standard JSON snapshot for container and monitoring probes.
 */

declare(strict_types=1);

require_once __DIR__ . '/error_boundary.php';

/** Fast DB reachability probe (own PDO, 1 s timeout; never exits). */
function health_db_ok(): bool
{
    try {
        $config = require dirname(__DIR__, 2) . '/config.php';
        $db = is_array($config['db'] ?? null) ? $config['db'] : [];
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            (string)($db['host'] ?? '127.0.0.1'),
            (string)($db['name'] ?? 'cinemagsys')
        );
        $pdo = new PDO($dsn, (string)($db['user'] ?? ''), (string)($db['pass'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 1,
        ]);
        return $pdo->query('SELECT 1') !== false;
    } catch (Throwable) {
        return false;
    }
}

/**
 * Standard health snapshot (F-158 contract).
 *
 * @return array<string,mixed>
 */
function health_snapshot(string $service): array
{
    $dbOk = health_db_ok();
    $mode = function_exists('app_modus') ? app_modus() : 'all';
    return [
        'status'         => $dbOk ? 'ok' : 'degraded',
        'service'        => $service,
        'mode'           => $mode,
        'checks'         => ['db' => $dbOk, 'php' => true],
        'version'        => '1',
        'timestamp'      => gmdate('c'),
        'correlation_id' => correlation_id(),
    ];
}
