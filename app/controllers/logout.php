<?php

/**
 * Controller: logout (G8-02 Phase 3) – Logik/State/Endpunkt (kein View).
 * Logout (Rev. 4, FR-2): POST + CSRF, delete session → home page.
 * Called as a small form in the header (not a plain link,
 * so that logout is not triggered by an accidental click/prefetch).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/sso_bridge.php';   // Rev. 72 (Slice 3): coordinated SSO logout
require_once __DIR__ . '/../includes/sso_config.php';   // Rev. 82: Authentik SSO config
require_once __DIR__ . '/../includes/sso_client.php';   // Rev. 82: Authentik OIDC client

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    audit('logout', (string)(benutzer()['email'] ?? ''));
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    // Rev. 82: global single logout — end the shared Authentik SSO session too.
    if (authentik_ist_aktiv()) {
        $client = new AuthentikSsoClient();
        $disc = $client->discover();
        $endSession = is_array($disc['data'] ?? null)
            ? (string)($disc['data']['end_session_endpoint'] ?? '') : '';
        if ($disc['ok'] && $endSession !== '') {
            // Browser-facing IdP origin (never the docker-internal hostname).
            $endSession = function_exists('sso_browser_endpoint')
                ? sso_browser_endpoint($endSession, (string)(authentik_konfig()['public_issuer'] ?? ''))
                : $endSession;
            $startRoute = function_exists('modus_start_route') ? modus_start_route() : 'home';
            $scheme = (function_exists('request_is_https') && request_is_https()) ? 'https' : 'http';
            $host = (string)($_SERVER['HTTP_HOST'] ?? '');
            $postLogout = preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $host) === 1
                ? $scheme . '://' . $host . '/' . seite($startRoute)
                : seite($startRoute);
            $ziel = $endSession . '?' . http_build_query([
                'post_logout_redirect_uri' => $postLogout,
            ]);
            umleitung($ziel);
        }
    }
    // Rev. 72 (Slice 3): coordinated SSO logout — when the SSO bridge is active
    // with a configured handoff, continue at the Nextcloud logout endpoint.
    if (sso_aktiv() && sso_handoff_konfiguriert()) {
        umleitung(sso_logout_url());
    }
}
// Container modes do not serve 'home' — land on the mode's own entry route.
umleitung(seite(function_exists('modus_start_route') ? modus_start_route() : 'home'));
