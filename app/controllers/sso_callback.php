<?php

/**
 * Controller: sso_callback (Rev. 82) — Authentik OIDC authorization-code callback.
 *
 * Dispatched BEFORE the layout in app/index.php (pure redirect / small error page).
 * Flow: verify state + PKCE → exchange code → read claims (email, groups) →
 * find/provision local Benutzer (IdP-managed: AuthQuelle='ldap') → map groups to
 * CINEHAUS RBAC role (mgmt > mitarbeiter > kunde) → start session → redirect.
 * Server-side truth: the role is recomputed from IdP groups on every login; a
 * local (break-glass) account keeps its role and is never demoted.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/sso_config.php';
require_once __DIR__ . '/../includes/sso_client.php';

/** Small HTML error page + end. */
function sso_callback_fehler(string $text): void
{
    http_response_code(403);
    echo '<main class="ch-container ch-stack">'
        . '<h1>' . e(__t('SSO-Anmeldung fehlgeschlagen', 'SSO sign-in failed')) . '</h1>'
        . '<p>' . e($text) . '</p>'
        . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('login')) . '&local=1">'
        . e(__t('Zurück zum Login', 'Back to login')) . '</a></p></main>';
    exit;
}

/** Find or provision the local Benutzer row for an IdP identity. */
function sso_callback_benutzer(string $email, string $name, string $role): ?array
{
    $stmt = pdo()->prepare(
        'SELECT member_id, email, name, role, is_active, auth_source FROM members
          WHERE email = ? ORDER BY member_id LIMIT 1'
    );
    $stmt->execute([$email]);
    $treffer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($treffer !== null) {
        if ((int)$treffer['is_active'] !== 1) {
            return null;   // deactivated account → deny
        }
        // Only sync the role for IdP-managed accounts; never demote a local
        // break-glass account.
        if ((string)($treffer['auth_source'] ?? '') === 'ldap' && $role !== '') {
            $upd = pdo()->prepare('UPDATE members SET role = ? WHERE member_id = ?');
            $upd->execute([$role, (int)$treffer['member_id']]);
            $treffer['role'] = $role;
        }
        return $treffer;
    }

    // Provision a new IdP-managed account (PassHash '!sso' = no local login).
    $name = $name !== '' ? $name : (string)strstr($email, '@', true);
    try {
        $ins = pdo()->prepare(
            "INSERT INTO members (email, name, password_hash, role, is_active, auth_source)
             VALUES (?, ?, '!sso', ?, 1, 'ldap')"
        );
        $ins->execute([$email, $name, $role !== '' ? $role : 'kunde']);
        $id = (int)pdo()->lastInsertId();
    } catch (Throwable $ex) {
        error_log('[sso_callback] provisioning failed: ' . $ex->getMessage());
        return null;
    }
    return ['member_id' => $id, 'email' => $email, 'name' => $name,
            'role' => ($role !== '' ? $role : 'kunde'), 'is_active' => 1, 'auth_source' => 'ldap'];
}

// --- guard: SSO must be active ---------------------------------------------
if (!authentik_ist_aktiv()) {
    umleitung(seite('login'));
}

$code  = (string)($_GET['code'] ?? '');
$state = (string)($_GET['state'] ?? '');
$errId = (string)($_GET['error'] ?? '');
if ($errId !== '' || $code === '') {
    sso_callback_fehler(__t(
        'Der Identitätsanbieter hat die Anmeldung abgelehnt.',
        'The identity provider rejected the sign-in.'
    ));
}

// --- CSRF: state must match the value stored by login.php ------------------
$erwarteterState = (string)($_SESSION['sso_state'] ?? '');
$verifier        = (string)($_SESSION['sso_verifier'] ?? '');
unset($_SESSION['sso_state'], $_SESSION['sso_verifier']);
if ($erwarteterState === '' || !hash_equals($erwarteterState, $state) || $verifier === '') {
    sso_callback_fehler(__t(
        'Ungültiger oder abgelaufener SSO-Status.',
        'Invalid or expired SSO state.'
    ));
}

// --- token exchange --------------------------------------------------------
$client = new AuthentikSsoClient();
$tokenRes = $client->exchangeCode($code, $verifier);
if (!$tokenRes['ok']) {
    sso_callback_fehler(__t(
        'Der Token-Austausch ist fehlgeschlagen.',
        'The token exchange failed.'
    ));
}
$tokens = is_array($tokenRes['data']) ? $tokenRes['data'] : [];
$idToken = (string)($tokens['id_token'] ?? '');
$accessToken = (string)($tokens['access_token'] ?? '');

// Validate the id_token claims (issuer / expiry / audience).
$claims = [];
if ($idToken !== '') {
    $c = $client->idTokenClaims($idToken);
    if (!$c['ok']) {
        sso_callback_fehler(__t('Ungültiges ID-Token.', 'Invalid ID token.'));
    }
    $claims = is_array($c['data']) ? $c['data'] : [];
}

// Prefer userinfo (carries the `groups` claim); fall back to the id_token.
$groups = [];
if ($accessToken !== '') {
    $u = $client->userInfo($accessToken);
    if ($u['ok'] && is_array($u['data'])) {
        $claims = array_merge($claims, $u['data']);
    }
}
$gruppenRoh = $claims['groups'] ?? ($claims['ak_groups'] ?? []);
if (is_array($gruppenRoh)) {
    foreach ($gruppenRoh as $g) {
        if (is_string($g) && $g !== '') {
            $groups[] = $g;
        }
    }
}

$email = trim((string)($claims['email'] ?? ($claims['preferred_username'] ?? '')));
if ($email === '') {
    sso_callback_fehler(__t(
        'Keine E-Mail-Adresse vom Identitätsanbieter erhalten.',
        'No e-mail address received from the identity provider.'
    ));
}

$name = trim((string)($claims['name'] ?? ($claims['preferred_username'] ?? '')));
$role = $client->mapRole($groups);
$benutzer = sso_callback_benutzer($email, $name, $role);
if ($benutzer === null) {
    sso_callback_fehler(__t(
        'Konto konnte nicht bereitgestellt werden.',
        'Account could not be provisioned.'
    ));
}

benutzer_eingeloggt((int)$benutzer['member_id'], (string)$benutzer['role']);
// Rev. 97: store the refresh token + expiry so session_start_secure() can
// silently renew the access token on page reloads (4-hour SSO session).
if (!empty($tokens['refresh_token'])) {
    $_SESSION['sso_refresh_token'] = (string)$tokens['refresh_token'];
}
$_SESSION['sso_access_token'] = $accessToken;
$_SESSION['sso_token_exp'] = time() + max(60, (int)($tokens['expires_in'] ?? 14400));
// Rev. 92: POS container sessions are kiosk sessions (parity with the direct
// login in controllers/login.php).
if (function_exists('app_modus') && app_modus() === 'pos') {
    $_SESSION['kiosk'] = 1;
}
audit('login', $email, 'Authentik SSO, Rolle: ' . (string)$benutzer['role']);
// Rev. 89: container-aware fallback (admin → admin_panel/management, pos →
// admin_pos, control → cinema_control, public → home) instead of hard "home".
umleitung(redirect_nach_login()
    ?? seite(function_exists('modus_start_route') ? modus_start_route() : 'home'));
