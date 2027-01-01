<?php

/**
 * Controller: admin_sso_telemetry (Rev. 122, F-106) — SSO telemetry monitor:
 * Authentik login success/failure rates, SSO event log, local fallback usage.
 * Read-only dashboard; gracefully disabled when sso/authentik flags are OFF.
 */

declare(strict_types=1);

$ssoAktiv = integration_enabled('sso') && integration_enabled('authentik');

// Login success/failure rates (last 7 days) from login_attempts.
$ssoStats = ['total' => 0, 'success' => 0, 'failed' => 0];
try {
    $row = pdo()->query(
        'SELECT COUNT(*) AS total, SUM(success = 1) AS ok, SUM(success = 0) AS failed
           FROM login_attempts WHERE created_at > (NOW() - INTERVAL 7 DAY)'
    )->fetch(PDO::FETCH_ASSOC);
    if (is_array($row)) {
        $ssoStats = [
            'total'   => (int)($row['total'] ?? 0),
            'success' => (int)($row['ok'] ?? 0),
            'failed'  => (int)($row['failed'] ?? 0),
        ];
    }
} catch (Throwable) {
    // keep zeros
}

// SSO events from the audit log (Authentik/OIDC bridge actions).
$ssoEvents = [];
try {
    $stmt = pdo()->query(
        "SELECT created_at, action, object, detail FROM audit_log
          WHERE action LIKE 'sso%' OR action LIKE '%authentik%'
          ORDER BY id DESC LIMIT 20"
    );
    $ssoEvents = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $ssoEvents = [];
}

// Local fallback usage = successful non-SSO logins in the same window.
$ssoFallback = 0;
try {
    $fb = pdo()->query(
        "SELECT COUNT(*) AS n FROM audit_log
          WHERE action LIKE 'login%' AND action NOT LIKE 'sso%'
            AND created_at > (NOW() - INTERVAL 7 DAY)"
    )->fetch(PDO::FETCH_ASSOC);
    $ssoFallback = (int)(is_array($fb) ? ($fb['n'] ?? 0) : 0);
} catch (Throwable) {
    $ssoFallback = 0;
}

// IdP latency: measured only when the IdP endpoint is reachable (best effort).
$ssoIdpLatencyMs = null;
if ($ssoAktiv) {
    $t0 = microtime(true);
    $ctx = stream_context_create(['http' => ['timeout' => 2, 'ignore_errors' => true]]);
    @file_get_contents('http://authentik-server:9000/-/health/live/', false, $ctx);
    $ssoIdpLatencyMs = (int)round((microtime(true) - $t0) * 1000);
}

$renderView = true;
