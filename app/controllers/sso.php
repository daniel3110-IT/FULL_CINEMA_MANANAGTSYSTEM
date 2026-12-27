<?php

/**
 * Controller: sso (Rev. 72 / Slice 3) — endpoints of the LDAP SSO bridge.
 * Dispatched BEFORE the layout in app/index.php (pure JSON / redirects):
 *
 *   ?seite=sso&aktion=status     → JSON status (no secrets)
 *   ?seite=sso&aktion=token      → signed handoff token (logged-in LDAP user only)
 *   ?seite=sso&aktion=weiter     → 302 to the Nextcloud handoff URL (LDAP user)
 *   ?seite=sso&aktion=einloesen  → redeem token → local LDAP session (Nextcloud → Web)
 *   ?seite=sso&aktion=logout     → coordinated logout (local end + Nextcloud logout)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/sso_bridge.php';
require_once __DIR__ . '/../includes/externe_portale.php';
require_once __DIR__ . '/../includes/sso_config.php';   // Rev. 101: Authentik OIDC start
require_once __DIR__ . '/../includes/sso_client.php';   // Rev. 101: Authentik OIDC start

$aktion = (string)($_GET['aktion'] ?? 'status');

/** Emit JSON and end the request. */
function sso_antwort(array $daten, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** HTML error page for browser-facing failures (token redemption). */
function sso_fehlerseite(string $text): void
{
    http_response_code(403);
    echo '<main class="ch-container ch-stack">'
       . '<h1>' . e(__t('SSO-Anmeldung fehlgeschlagen', 'SSO sign-in failed')) . '</h1>'
       . '<p>' . e($text) . '</p>'
       . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('login')) . '">'
       . e(__t('Zum Login', 'Go to login')) . '</a></p></main>';
    exit;
}

if ($aktion === 'status') {
    sso_antwort(['ok' => true] + sso_status());
}

// --- Rev. 101: Authentik OIDC login start (authorization-code + PKCE) --------
// The login flow previously had NO initiator (authorizeUrl() was never called,
// sso_state/sso_verifier were only read in sso_callback.php). This endpoint
// creates state + PKCE verifier in the session and redirects to Authentik.
// Fail-fast: any discovery problem lands on the local login with a notice —
// never an automatic retry, so no redirect loop can occur.
if ($aktion === 'oidc_start') {
    if (!authentik_ist_aktiv()) {
        umleitung(seite('login', ['local' => '1']));
    }
    $redirectRoh = (string)($_GET['redirect'] ?? '');
    if ($redirectRoh !== '' && Seite::tryFrom($redirectRoh) !== null
        && !in_array($redirectRoh, ['login', 'register', 'logout', 'sso', 'sso_callback'], true)) {
        redirect_nach_login_merken(seite($redirectRoh));
    }
    $state = bin2hex(random_bytes(16));
    $verifier = AuthentikSsoClient::pkce_verifier();
    $client = new AuthentikSsoClient();
    $auth = $client->authorizeUrl($state, AuthentikSsoClient::pkce_challenge($verifier));
    if (!$auth['ok']) {
        umleitung(seite('login', ['local' => '1', 'sso_fehler' => '1']));
    }
    $_SESSION['sso_state'] = $state;
    $_SESSION['sso_verifier'] = $verifier;
    umleitung((string)$auth['data']);
}

if ($aktion === 'token' || $aktion === 'weiter') {
    if (!sso_aktiv()) {
        sso_antwort(
            ['ok' => false, 'fehler' => 'SSO ist nicht aktiv (Flag sso + CINEHAUS_SSO_SECRET).'],
            503
        );
    }
    $b = benutzer();
    $bid = (int)($b['member_id'] ?? 0);
    if ($b === null || $bid < 1 || !ist_ldap_benutzer($bid)) {
        sso_antwort(
            ['ok' => false, 'fehler' => 'Nur angemeldete LDAP-Konten erhalten ein SSO-Token.'],
            403
        );
    }
    $token = sso_token_erzeugen($bid, (string)($b['email'] ?? ''));
    if ($token === null) {
        sso_antwort(['ok' => false, 'fehler' => 'Token konnte nicht erzeugt werden.'], 500);
    }
    if ($aktion === 'weiter') {
        umleitung(sso_weiter_url($token));
    }
    sso_antwort([
        'ok'          => true,
        'token'       => $token,
        'expires_in'  => sso_ttl(),
        'handoff_url' => sso_weiter_url($token),
    ]);
}

if ($aktion === 'einloesen') {
    $token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
    $claims = sso_token_pruefen($token);
    if ($claims === null) {
        sso_fehlerseite(__t(
            'Das SSO-Token ist ungültig oder abgelaufen.',
            'The SSO token is invalid or expired.'
        ));
    }
    $bid = (int)($claims['sub'] ?? 0);
    $email = (string)($claims['email'] ?? '');
    $treffer = null;
    try {
        $stmt = pdo()->prepare(
            "SELECT member_id, role FROM members
              WHERE member_id = ? AND auth_source = 'ldap' AND is_active = 1"
        );
        $stmt->execute([$bid]);
        $treffer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable) {
        $treffer = null;
    }
    if ($treffer === null) {
        sso_fehlerseite(__t(
            'Kein aktives LDAP-Konto zum SSO-Token gefunden.',
            'No active LDAP account found for the SSO token.'
        ));
    }
    benutzer_eingeloggt((int)$treffer['member_id'], (string)$treffer['role']);
    // Rev. 92: POS container sessions are kiosk sessions (same parity as the
    // direct login in controllers/login.php) — a container hand-off into the
    // POS Kiosk stays inside the POS scope.
    if (function_exists('app_modus') && app_modus() === 'pos') {
        $_SESSION['kiosk'] = 1;
    }
    audit('login', $email, 'SSO (Container → Web)');
    // Rev. 89: land on the container's own entry route (admin → admin_panel /
    // management, pos → admin_pos, control → cinema_control, public → home) —
    // ?seite=home is not in the admin/pos/control allowlists (would 404).
    umleitung(seite(function_exists('modus_start_route') ? modus_start_route() : 'home'));
}

if ($aktion === 'logout') {
    $b = benutzer();
    audit('logout', (string)($b['email'] ?? ''), 'SSO koordiniert');
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    if (sso_aktiv()) {
        umleitung(sso_logout_url());   // coordinated logout: continue at Nextcloud
    }
    // Rev. 89: same container-aware landing route as einloesen.
    umleitung(seite(function_exists('modus_start_route') ? modus_start_route() : 'home'));
}

sso_antwort(['ok' => false, 'fehler' => 'Unbekannte SSO-Aktion.'], 400);
