<?php

/**
 * Auth, role, and session helpers (Rev. 4, FR-1–FR-5).
 *
 * Principle: Every permission check is server-side per request
 * (requireRolle()), never just by hiding menu items.
 *
 * - Passwords: password_hash() with argon2id (fallback: PASSWORD_DEFAULT)
 * - Sessions: httponly + SameSite=Lax, inactivity timeout 30 min,
 *   session_regenerate_id(true) after login
 * - Rate limiting: 5 failed attempts per email in 15 minutes → lockout
 * - Audit: security/content-relevant actions → AenderungsLog
 *
 * Rev. 43: role names mapped to constants:
 *   'kunde' → 'USER', 'mitarbeiter' → 'EMPLOYEE', 'mgmt' → 'ADMIN'
 */

declare(strict_types=1);

require_once __DIR__ . '/../../db.php';

/** Role name mapping (Rev. 43). */
const ROLE_USER      = 'USER';
const ROLE_EMPLOYEE  = 'EMPLOYEE';
const ROLE_ADMIN     = 'ADMIN';

/** Map internal DB role to public role name (Rev. 43). */
function role_name(string $dbRole): string
{
    return match ($dbRole) {
        'mgmt'        => ROLE_ADMIN,
        'mitarbeiter' => ROLE_EMPLOYEE,
        default       => ROLE_USER,
    };
}

/**
 * Rev. 46 (K-1): was the client request served over HTTPS?
 * Covers direct TLS ($_SERVER['HTTPS']) and a TLS-terminating reverse proxy
 * (X-Forwarded-Proto — first hop of a comma-separated proxy chain wins).
 */
function request_is_https(): bool
{
    $https = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    if ($https !== '' && $https !== 'off' && $https !== '0') {
        return true;
    }
    $forwarded = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($forwarded !== '') {
        return trim(explode(',', $forwarded)[0]) === 'https';
    }
    return false;
}

/**
 * Rev. 46 (K-1): 'secure' flag for the session cookie.
 * Env switch KINO_SECURE_COOKIES (1/true = force on, 0/false = force off);
 * when unset the request protocol decides (proxy-aware, see request_is_https()).
 */
function session_cookie_secure(): bool
{
    $switch = strtolower(trim((string)getenv('KINO_SECURE_COOKIES')));
    if ($switch === '1' || $switch === 'true') {
        return true;
    }
    if ($switch === '0' || $switch === 'false') {
        return false;
    }
    return request_is_https();
}

/** Start a secure session (idempotent; call before any session use). */
function session_start_secure(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // Rev. 97: 4-hour persistence (14400 s) — cookie + GC match so a browser
    // refresh never drops the SSO session prematurely.
    $sessionLebensdauer = 14400;
    @ini_set('session.gc_maxlifetime', (string)$sessionLebensdauer);
    session_set_cookie_params([
        'lifetime' => $sessionLebensdauer,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => session_cookie_secure(),   // Rev. 46 (K-1): proxy-aware
    ]);
    // Rev. 83 (S10/S12): per-app session cookie names isolate the containers
    // (the monolith "all" mode keeps the historical CINEHAUSSESS cookie).
    $modusName = strtolower(trim((string)(getenv('CINEHAUS_APP_MODE') ?: 'all')));
    $cookieNamen = [
        'public'  => 'CINEHAUSSESS_PUBLIC',
        'admin'   => 'CINEHAUSSESS_ADMIN',
        'pos'     => 'CINEHAUSSESS_POS',
        'control' => 'CINEHAUSSESS_CONTROL',
    ];
    session_name($cookieNamen[$modusName] ?? 'CINEHAUSSESS');
    session_start();

    // Rev. 97: inactivity timeout raised to 4 hours (was 30 min) — matches the
    // Authentik access-token lifetime so page reloads keep the SSO session.
    $timeout = 14400;
    if (
        isset($_SESSION['letzter_aktivitaet'])
        && (time() - (int)$_SESSION['letzter_aktivitaet']) > $timeout
    ) {
        session_unset();
        // Rev. P2 (Q-6): issue a new session ID after timeout.
        session_regenerate_id(true);
    }
    $_SESSION['letzter_aktivitaet'] = time();

    // Rev. 97: silent OIDC token refresh — when the stored access token is
    // about to expire, renew it with the refresh token so the user stays
    // signed in across page reloads (best-effort, never fatal).
    if (!empty($_SESSION['sso_refresh_token'])
        && (int)($_SESSION['sso_token_exp'] ?? 0) <= time() + 60) {
        try {
            require_once __DIR__ . '/../../includes/sso_client.php';
            $ssoClient = new AuthentikSsoClient();
            $ssoRefresh = $ssoClient->refreshToken((string)$_SESSION['sso_refresh_token']);
            if ($ssoRefresh['ok'] && is_array($ssoRefresh['data'])) {
                $_SESSION['sso_access_token'] = (string)($ssoRefresh['data']['access_token'] ?? '');
                if (!empty($ssoRefresh['data']['refresh_token'])) {
                    $_SESSION['sso_refresh_token'] = (string)$ssoRefresh['data']['refresh_token'];
                }
                $expIn = (int)($ssoRefresh['data']['expires_in'] ?? 14400);
                $_SESSION['sso_token_exp'] = time() + max(60, $expIn);
            }
        } catch (Throwable) {
            // Degrade silently — the local session stays valid.
        }
    }
}

/** Password hash (argon2id where available). */
function passwort_hashen(string $passwort): string
{
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    return password_hash($passwort, $algo);
}

/**
 * aktuell eingeloggter Benutzer (oder null). Pro Request genau EINMAL abgefragt.
 * @return array<string,mixed>|null
 */
function benutzer(): ?array
{
    session_start_secure();
    static $cache = null;
    static $geladenFuer = null;

    // Rev. 88: key the request cache on the session user id – it must
    // invalidate when the user changes WITHIN one request. index.php includes
    // header.php before the login controller; header calls benutzer() as a
    // guest (cached null). After benutzer_eingeloggt() the stale null made
    // ist_webadmin() false, so cinewebadmin was redirected to `management`
    // instead of `admin_panel` right after login.
    $id = (int)($_SESSION['benutzer_id'] ?? 0);
    if ($geladenFuer === $id) {
        return $cache;
    }
    $geladenFuer = $id;
    if ($id <= 0) {
        return $cache = null;
    }
    $stmt = pdo()->prepare(
        'SELECT member_id, email, name, role, is_active, auth_source FROM members
         WHERE member_id = ? AND is_active = 1'
    );
    $stmt->execute([$id]);
    $row = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);

    // Account has since been deactivated/deleted → discard session.
    if ($row === null) {
        unset($_SESSION['benutzer_id']);
        return $cache = null;
    }
    return $cache = $row;
}

/** ID of the logged-in user (or null). */
function benutzer_id(): ?int
{
    $b = benutzer();
    return $b === null ? null : (int)$b['member_id'];
}

/**
 * Does the current session have the required role?
 * Rev. 30 role hierarchy (client order): mgmt ⊇ mitarbeiter ⊇ kunde –
 * admins fulfil every employee page, employees fulfil every customer page.
 */
function hat_rolle(string $rolle): bool
{
    $b = benutzer();
    if ($b === null) {
        return false;
    }
    $stufen = ['kunde' => 0, 'mitarbeiter' => 1, 'mgmt' => 2];
    $hat  = $stufen[$b['role']] ?? -1;
    $soll = $stufen[$rolle] ?? PHP_INT_MAX;
    return $hat >= $soll;
}

/** Is the current user staff (admin 'mgmt' OR employee 'mitarbeiter')? (Rev. 30) */
function ist_personal(): bool
{
    $b = benutzer();
    return $b !== null && in_array((string)$b['role'], ['mgmt', 'mitarbeiter'], true);
}

/**
 * Safe HTTP redirect: discards any output already begun
 * (output buffering in index.php), sends Location and ends.
 */
function umleitung(string $url): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $url);
    exit;
}

/** Remember the target URL for the redirect after login (server-side, safe). */
function redirect_nach_login_merken(string $url): void
{
    session_start_secure();
    $_SESSION['redirect_nach_login'] = $url;
}

/** Get and reset the remembered redirect target (null if none). */
function redirect_nach_login(): ?string
{
    session_start_secure();
    $url = $_SESSION['redirect_nach_login'] ?? null;
    unset($_SESSION['redirect_nach_login']);
    return is_string($url) && $url !== '' ? $url : null;
}

/** Nach Login/Rollenwechsel: Session-ID erneuern (Session-Fixation-Schutz). */
function benutzer_eingeloggt(int $id, string $rolle): void
{
    session_start_secure();
    session_regenerate_id(true);
    $_SESSION['benutzer_id'] = $id;
    $_SESSION['rolle'] = $rolle;
    $_SESSION['letzter_aktivitaet'] = time();
    // Rev. 84 (S5b, D6): stamp the account mode (prod|dev|sim) into the session.
    $_SESSION['account_mode'] = 'prod';
    try {
        $stmt = pdo()->prepare('SELECT account_mode FROM members WHERE member_id = ?');
        $stmt->execute([$id]);
        $modus = (string)($stmt->fetchColumn() ?: 'prod');
        if (in_array($modus, ['prod', 'dev', 'sim'], true)) {
            $_SESSION['account_mode'] = $modus;
        }
    } catch (Throwable) {
        // Older DB without AccountMode → stay in prod mode.
    }
}

/** Rev. 84 (S5b, D6): account mode of the current session (prod|dev|sim). */
function record_mode(): string
{
    $m = (string)($_SESSION['account_mode'] ?? 'prod');
    return in_array($m, ['prod', 'dev', 'sim'], true) ? $m : 'prod';
}

/** Rev. 84 (S5c): simulation / training account? */
function ist_sim_konto(): bool
{
    return record_mode() === 'sim';
}
