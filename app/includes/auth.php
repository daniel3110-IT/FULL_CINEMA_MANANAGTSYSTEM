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

require_once __DIR__ . '/../db.php';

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
            require_once __DIR__ . '/sso_client.php';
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

// ---------------------------------------------------------------------------
// Rev. 83 (ADR-Rev83-02) — Website-Admin identity. The Website-Admin section
// (former Admin-Interface: admin_panel, users, employees, system, integrations)
// is RBAC-gated since Rev. 92: `ist_webadmin()` (optional local account
// `cinewebadmin`, env KINO_WEBADMIN_LOGIN) OR `mgmt` OR the mapped permission
// (`route_guard()`). The dedicated `cinewebadmin` account is no longer required
// (ADR-Rev83-02 revised by Rev. 92).
// ---------------------------------------------------------------------------

/** Configured cinewebadmin login identifier (default: cinewebadmin). */
function webadmin_kennung(): string
{
    $v = trim((string)(getenv('KINO_WEBADMIN_LOGIN') ?: ''));
    return $v !== '' ? $v : 'cinewebadmin';
}

/** Is the current session the dedicated local Website-Admin account? (Rev. 83; optional since Rev. 92) */
function ist_webadmin(): bool
{
    $b = benutzer();
    if ($b === null) {
        return false;
    }
    if ((string)($b['auth_source'] ?? '') !== 'lokal') {
        return false;   // LDAP/SSO identities never hold Website-Admin access
    }
    $kennung = webadmin_kennung();
    foreach (['name', 'email'] as $feld) {
        $wert = trim((string)($b[$feld] ?? ''));
        if ($wert !== '' && strcasecmp($wert, $kennung) === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Rev. 83 (ADR-Rev83-03): Website-Admin route group of the former
 * Admin-Interface (admin_nav.php scope). Everything else in seiten_recht_map()
 * belongs to the Internal Management suite (SSO staff RBAC as before).
 * @return list<string>
 */
function webadmin_seiten(): array
{
    return [
        'admin_panel', 'admin_users', 'admin_employees', 'admin_system',
        'admin_pos_config', 'admin_external_links', 'admin_ai', 'admin_knowledge',
        'admin_api', 'admin_nextcloud', 'admin_sso', 'admin_api_view', 'admin_erp_sync', 'admin_setup',
        'admin_webhooks', 'admin_containers', 'admin_accounting_config',
    ];
}

// ---------------------------------------------------------------------------
// Rev. 65 (OT-002): "Mein CineCube" member center access gate.
// Customers ('kunde') and admins ('mgmt') only — regular staff ('mitarbeiter')
// is explicitly excluded (the hierarchy in hat_rolle() would otherwise admit
// every logged-in role). Server-side truth: enforced in the member controller
// and on the member API v2 endpoints — never only by hiding the nav link.
// ---------------------------------------------------------------------------

/** May the current user use the member center ("Mein CineCube")? (Rev. 65) */
function darf_mitgliederbereich(): bool
{
    $b = benutzer();
    if ($b === null) {
        return false;
    }
    return in_array((string)$b['role'], ['kunde', 'mgmt'], true);
}

/** Guard for the member center: 403 for staff, login link for guests (Rev. 65). */
function requireMitgliederbereich(): void
{
    if (darf_mitgliederbereich()) {
        return;
    }
    http_response_code(403);
    echo '<main class="ch-container ch-stack">'
        . '<h1>Zugriff verweigert (403)</h1>'
        . '<p>Dieser Bereich ist für Mitarbeiter nicht verfügbar.</p>'
        . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('login')) . '">Anmelden</a> '
        . '<a class="ch-btn" href="' . e(seite('home')) . '">Zur Startseite</a></p>'
        . '</main>';
    exit;
}

// ---------------------------------------------------------------------------
// Rev. 80: strict "Mein CineClub" access — ONLY active members.
// Staff (mgmt/mitarbeiter) are NOT admitted unless they explicitly hold an
// active membership (mitglied_status()['ist'] === true).
// ---------------------------------------------------------------------------

/** Does the user have an active CINEHAUS membership? (Rev. 80) */
function hat_aktive_mitgliedschaft(?int $benutzerId): bool
{
    if ($benutzerId === null || $benutzerId <= 0) {
        return false;
    }
    require_once __DIR__ . '/members.php';
    $status = mitglied_status($benutzerId);
    return ($status['ist'] ?? false) === true;
}

/** Guard for "Mein CineClub": login redirect for guests, 403 for non-members (Rev. 80). */
function requireCineClub(): void
{
    $b = benutzer();
    if ($b === null) {
        redirect_nach_login_merken((string)($_SERVER['REQUEST_URI'] ?? ''));
        umleitung(seite('login'));
    }
    if (hat_aktive_mitgliedschaft((int)$b['member_id'])) {
        return;
    }
    http_response_code(403);
    echo '<main class="ch-container ch-stack">'
        . '<h1>' . e(__t('Zugriff verweigert (403)', 'Access denied (403)')) . '</h1>'
        . '<p>' . e(__t(
            'Mein CineClub ist nur für aktive Mitglieder verfügbar.',
            'Mein CineClub is only available to active members.'
        )) . '</p>'
        . '<p><a class="ch-btn ch-btn--primary" href="'
        . e(seite('account') . '&tab=mitgliedschaft') . '">'
        . e(__t('Mitglied werden', 'Become a member')) . '</a> '
        . '<a class="ch-btn" href="' . e(seite('home')) . '">'
        . e(__t('Zur Startseite', 'Back to the home page')) . '</a></p>'
        . '</main>';
    exit;
}

// ---------------------------------------------------------------------------
// Rev. 39 (§6.2/§6.4, T-403): RBAC – global admin + 8 roles (1..n per employee)
//
// R-1: Rolle 'mgmt' = global admin → every permission (short-circuit).
// R-2: an employee holds 1..n roles; permissions are the UNION.
// R-3: customers ('kunde') never get roles.
// R-4: legacy enum stays: mgmt ⇔ admin, mitarbeiter ⇔ ≥ 1 role.
// ---------------------------------------------------------------------------

/**
 * Page → permission map (single source of truth, Rev. 46 K-3).
 * Enforced centrally by route_guard() in the front controller BEFORE any
 * output: mapped admin routes need role 'mgmt' OR the mapped permission;
 * admin_* routes NOT listed here are denied by default (fail-closed).
 * @return array<string,string>
 */
function seiten_recht_map(): array
{
    return [
        'admin_panel'        => 'dashboard.view',
        // Rev. 60A: standalone Kassensystem – the boxoffice_sales role holds pos.use.
        'admin_pos'          => 'pos.use',
        'admin_pos_bon'      => 'pos.use',
        'kiosk'              => 'pos.use',
        'admin_pos_config'   => 'pos.manage',
        // Rev. 60B: external SaaS links (admin CRUD + management view).
        'admin_external_links' => 'links.manage',
        'admin_saas_links'     => 'links.use',
        // Rev. 72 (Slice 2): "Externe Portale" (Management; additionally gated
        // to LDAP accounts in controllers/admin_portale.php + management_nav.php).
        'admin_portale'        => 'links.use',
        // Rev. 67 (WP3): accounting subpage (Tagesabschluss + Kassenbuch) —
        // reachable for Admin (mgmt short-circuit) or Buchhaltung (accounting.view).
        'admin_accounting'     => 'accounting.view',
        // Rev. 73: employee time tracking (Management-Interface, self + manage)
        // and external accounting configuration (Admin, mgmt-only).
        'admin_time_tracking'     => 'timetracking.view',
        'admin_accounting_config' => 'accounting.manage',
        'management'         => 'management.view',
        'admin_statistics'   => 'stats.view',
        'admin_employees'    => 'employees.manage',
        'admin_users'        => 'employees.view',
        'admin_guestbook'    => 'guestbook.moderate',
        'admin_films'        => 'films.manage',
        'admin_schedule'     => 'screenings.manage',
        'admin_timeline'     => 'planner.gantt',
        'admin_reservations' => 'bookings.view',
        'admin_news'         => 'news.manage',
        'admin_specials'     => 'specials.manage',
        'admin_snacks'       => 'snacks.manage',
        'admin_vouchers'     => 'vouchers.redeem',
        'admin_receipts'     => 'receipts.preview',
        // G5-02 (C-04): previously missing admin routes
        'admin_system'       => 'system.manage',
        'admin_ai'           => 'ai.manage',
        'admin_knowledge'    => 'knowledge.manage',
        'admin_api'          => 'api.manage',
        'admin_api_view'     => 'api.manage',
        'admin_nextcloud'    => 'nextcloud.manage',
        // Rev. 58: admin_containers is DEPRECATED (route kept for compatibility;
        // no navigation entry in admin_nav.php / management_nav.php anymore).
        'admin_containers'   => 'containers.view',
        // Rev. 48 (M1): photo gallery CRUD (mgmt) – new permission key, fail-closed
        'admin_gallery'      => 'gallery.manage',
        // Rev. 103: Galerie subcategories (Vector Map, VectorCraft, PhotoCraft).
        // Rev. 108+: gallery_vector_map is the unified staff map (every employee,
        // controller guard requireRolle('mitarbeiter')) — no gallery.manage mapping.
        'gallery_vectorcraft'  => 'gallery.manage',
        'gallery_photocraft'   => 'gallery.manage',
        'admin_films_archive' => 'films.manage',
        // Rev. 53: SaaS extension admin pages (mgmt-only rights, fail-closed)
        'admin_pricing_rules' => 'pricing.manage',
        'admin_loyalty'       => 'loyalty.manage',
        'admin_loyalty_tiers' => 'loyalty.manage',
        'admin_collections'   => 'films.manage',
        'admin_webhooks'      => 'webhooks.manage',
        'admin_scan'          => 'tickets.scan',
        // Rev. 82: SSO / Authentik configuration (mgmt-only; global-admin short-circuit).
        'admin_sso'           => 'sso.manage',
        'admin_erp_sync'      => 'erp.manage',   // Rev. 83 (S17): ERP sync monitor
        'admin_shifts'        => 'employees.manage',   // Rev. 83 (S20): shift scheduling (internal mgmt)
        'admin_restaurant'    => 'restaurant.manage',  // Rev. 84 (S2c): gastronomy & restaurant mgmt
        'admin_bar'           => 'bar.manage',         // Rev. 84 (S3c): bar & lounge management
        'admin_floors'        => 'floors.view',        // Rev. 84 (S5d): operations board
        'admin_talk'          => 'talk.use',           // Rev. 84 (S6b): Nextcloud Talk rooms
        'admin_ai_chat'       => 'ai.manage',          // Rev. 84 (S6d): management AI (mgmt only)
        'admin_setup'         => 'system.manage',   // Rev. 83 (S21): operator setup wizard
        'admin_module_config' => 'system.manage',   // Rev. 113 (Slice P5): extension modules on/off
        // Rev. 71: standalone Cinema Control Center — mgmt-only by design
        // (no employee role holds 'cinema_control'; global-admin short-circuit).
        'cinema_control'      => 'cinema_control',
        // Rev. 85 (S3/S9): new management modules (fail-closed; permissions seeded to roles).
        'admin_iam'           => 'iam.manage',
        'admin_services'      => 'services.manage',
        'admin_fanshop'       => 'fanshop.manage',
        'admin_templates'     => 'templates.manage',
        'admin_halltech'      => 'halltech.manage',
        'admin_imdb'          => 'imdb.manage',
        'admin_organizations' => 'organization.manage',
        // Rev. 89: Management Center modules — "Mein Konto" self-service hub,
        // unified app launcher and the Simulation & Test Containers subpage.
        // (Fail-closed: mgmt short-circuits; employees need the permission.)
        'my_account'           => 'account.self',
        // Rev. 101: dedicated employee profile page (staff self-service; the
        // controller pins non-mgmt users to their own member_id).
        'employee_profile'     => 'account.self',
        'admin_launcher'       => 'launcher.use',
        'admin_sim_containers' => 'containers.manage',
        // Rev. 94: dark-mode Groups & Roles manager (IAM permission, mgmt short-circuit).
        'admin_groups_roles'   => 'iam.manage',
        // Rev. 107: Digital Signage admin + VectorCraft/PhotoCraft generator API.
        'admin_signage'        => 'signage.manage',
        'admin_craft'          => 'craft.generate',
        // Rev. 108: Cinema Marketing System routes (fail-closed, marketing.manage).
        'admin_marketing'        => 'marketing.manage',
        'admin_campaigns'        => 'marketing.manage',
        'admin_ads'              => 'marketing.manage',
        'admin_social_posts'     => 'marketing.manage',
        'admin_email_campaigns'  => 'marketing.manage',
        'admin_messenger'        => 'marketing.manage',
        'admin_promo_codes'      => 'marketing.manage',
        'admin_template_editor'  => 'marketing.manage',
        'admin_sim_marketing'    => 'marketing.manage',
        'admin_event_marketing'  => 'marketing.manage',
        // Rev. 108+: facility management routes.
        'admin_facility'         => 'facility.manage',
        'admin_maintenance'      => 'maintenance.manage',
        'admin_equipment'        => 'equipment.manage',
        'admin_parking'          => 'parking.manage',
        'admin_site_map'         => 'maps.view',
        'admin_floor_plans'      => 'maps.view',
        // Rev. 112: POS & Display 1:n registries (fail-closed, containers.manage).
        'admin_pos_registry'     => 'containers.manage',
        'admin_display_registry' => 'containers.manage',
        // Rev. 114: Device Registration + Display Configurator (fail-closed).
        'admin_device_registration' => 'devices.manage',
        'admin_display_config'      => 'displays.configure',
    ];
}

/**
 * Permission set of an employee (JOIN MitarbeiterRolle → RolleRecht).
 * @return array<string,true>
 */
function rechte_laden(int $benutzerId): array
{
    static $cache = [];
    if (isset($cache[$benutzerId])) {
        return $cache[$benutzerId];
    }
    $rechte = [];
    try {
        // Rev. 85 (S5): permission union = role permissions UNION inherited
        // department permissions (roles ∪ departments, D-85-05).
        $stmt = pdo()->prepare(
            'SELECT DISTINCT rr.permission
             FROM member_roles mr
             JOIN role_permissions rr ON rr.role_id = mr.role_id
             WHERE mr.member_id = ?
             UNION
             SELECT DISTINCT dr.permission
             FROM member_roles mr
             JOIN roles pr ON pr.role_id = mr.role_id
             JOIN department_permissions dr ON dr.department_id = pr.department_id
             WHERE mr.member_id = ?'
        );
        $stmt->execute([$benutzerId, $benutzerId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            $rechte[(string)$zeile['permission']] = true;
        }
    } catch (Throwable) {
        // Table missing (older DB) → empty set; core stays usable.
    }
    return $cache[$benutzerId] = $rechte;
}

/** Does the current user have the permission? (R-1 short-circuit for mgmt) */
function hat_recht(string $recht): bool
{
    $b = benutzer();
    if ($b === null) {
        return false;
    }
    if ((string)$b['role'] === 'mgmt') {
        return true;
    }
    return isset(rechte_laden((int)$b['member_id'])[$recht]);
}

/**
 * Rev. 71: may the current user write? External auditors (`auditor.readonly`,
 * accounting role 8) get render-only pages — write handlers check this helper
 * in addition to their own permission and reject POSTs with 403.
 */
function darf_schreiben(): bool
{
    if (hat_rolle('mgmt')) {
        return true;
    }
    return !hat_recht('auditor.readonly');
}

/** Role(s) of the user as a key list (for admin_employees). @return list<string> */
function benutzer_rollen(int $benutzerId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT pr.key_name FROM member_roles mr
             JOIN roles pr ON pr.role_id = mr.role_id
             WHERE mr.member_id = ? ORDER BY pr.sort_order'
        );
        $stmt->execute([$benutzerId]);
        return array_map(
            static fn(array $z): string => (string)$z['key_name'],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    } catch (Throwable) {
        return [];
    }
}

/** Permission of the CURRENT route (via $GLOBALS['CINEHAUS_SEITE']). */
function seiten_recht_aktuell(): ?string
{
    $seite = (string)($GLOBALS['CINEHAUS_SEITE'] ?? '');
    return $seite !== '' ? (seiten_recht_map()[$seite] ?? null) : null;
}

/** 403 UX like requireRolle(), but for a single permission. */
function requireRecht(string $recht): void
{
    if (hat_recht($recht)) {
        return;
    }
    http_response_code(403);
    // Rev. 94: ch-forbidden centers the authenticated 403 notice in the viewport.
    echo '<main class="ch-container ch-stack ch-forbidden">'
       . '<h1>Zugriff verweigert (403)</h1>'
       . '<p>Diese Seite benötigt das Recht <strong>' . e($recht) . '</strong>.</p>'
       . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('login')) . '">Anmelden</a> '
       . '<a class="ch-btn" href="' . e(seite('home')) . '">Zur Startseite</a></p>'
       . '</main>';
    exit;
}

/**
 * Gatekeeper for protected pages: without a matching role → 403 + notice.
 * Call at the top of the page; aborts execution.
 */
function requireRolle(string $rolle): void
{
    if (hat_rolle($rolle)) {
        return;
    }
    // Rev. 39 (I-02): pages with RBAC mapping may be accessed via
    // ihr Recht erreichbar sein (z. B. Kasse → admin_reservations).
    if ($rolle === 'mgmt') {
        $recht = seiten_recht_aktuell();
        if ($recht !== null && hat_recht($recht)) {
            return;
        }
    }
    http_response_code(403);
    // Rev. 52 (Q-1): toter Ternary – beide Zweige waren identisch.
    // Rev. 94: ch-forbidden centers the authenticated 403 notice in the viewport.
    $ziel = seite('login');
    echo '<main class="ch-container ch-stack ch-forbidden">'
       . '<h1>Zugriff verweigert (403)</h1>'
       . '<p>Diese Seite benötigt die Rolle <strong>' . e($rolle) . '</strong>.</p>'
       . '<p><a class="ch-btn ch-btn--primary" href="' . e($ziel) . '">Anmelden</a> '
       . '<a class="ch-btn" href="' . e(seite('home')) . '">Zur Startseite</a></p>'
       . '</main>';
    exit;
}

/**
 * Rev. 46 (K-3): central route guard — single source of truth for admin auth.
 *
 * Called by the front controller (index.php) for EVERY route BEFORE any layout
 * or page include. Policy:
 * - Routes listed in seiten_recht_map() are reachable with role 'mgmt' OR the
 *   mapped permission (RBAC union rule R-1/R-2); otherwise 403 (requireRecht).
 * - Admin routes (admin_*) WITHOUT a map entry are denied for everyone
 *   (default-deny) — a new admin page only opens after registering it here.
 * - All other routes are public here; their page-level guards stay in place.
 */
function route_guard(string $route): void
{
    // Rev. 83 (S8): POS kiosk lockdown — a kiosk session never leaves the POS scope
    // (not even for mgmt; exit requires a fresh non-kiosk login).
    if (!empty($_SESSION['kiosk']) && !in_array(
        $route,
        function_exists('kiosk_routen') ? kiosk_routen()
            : ['admin_pos', 'admin_pos_bon', 'admin_scan', 'login', 'logout', 'sso', 'sso_callback'],
        true
    )) {
        http_response_code(403);
        $t403 = e(__t('Zugriff verweigert (403)', 'Access denied (403)'));
        $tKiosk = e(__t(
            'Kiosk-Modus: nur das Kassensystem ist erreichbar.',
            'Kiosk mode: only the box office system is reachable.'
        ));
        echo '<main class="ch-container ch-stack"><h1>' . $t403 . '</h1>'
           . '<p>' . $tKiosk . '</p>'
           . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('admin_pos')) . '">'
           . e(__t('Zum Kassensystem', 'To the box office system')) . '</a></p></main>';
        exit;
    }
    // Rev. 92: Management Center (:8098, CINEHAUS_APP_MODE=admin) — an
    // unauthenticated visitor is sent to the dedicated employee login screen
    // instead of seeing a raw 403 error wall.
    // Rev. 94: the same applies to the POS Kiosk (:8099) and the
    // CinemaControlSystem Center (:8100) containers — previously an
    // unauthenticated visit there (e.g. opened directly, or an expired SSO
    // hand-off token) showed a raw 403 "Zugriff verweigert" instead of the
    // staff login form. After login the container lands on its own entry
    // route (admin_pos / cinema_control). The monolith keeps its 403 responses.
    $modusGuard = function_exists('app_modus') ? app_modus() : 'all';
    if ($route !== '' && in_array($modusGuard, ['admin', 'pos', 'control'], true)
        && benutzer() === null
        && !in_array($route, [
            'login', 'logout', 'sso', 'sso_callback',
            'chat_mgmt_send', 'chat_mgmt_status',
        ], true)) {
        $loginParams = ['rolle' => 'mitarbeiter'];
        $startRoute = function_exists('modus_start_route') ? modus_start_route() : 'management';
        if ($route !== $startRoute && $route !== 'management') {
            $loginParams['redirect'] = $route;
        }
        umleitung(seite('login', $loginParams));
    }
    // Rev. 83 (ADR-Rev83-02/03) + Rev. 92: the Admin-Interface route group now
    // follows RBAC — the dedicated local `cinewebadmin` account keeps access
    // and global admins ('mgmt') or a session holding the mapped permission are
    // admitted as well (Management Center integration of the Admin Interface).
    // Every other account stays denied (fail-closed).
    if (in_array($route, webadmin_seiten(), true)) {
        $webadminRecht = seiten_recht_map()[$route] ?? null;
        if (ist_webadmin()
            || hat_rolle('mgmt')
            || ($webadminRecht !== null && hat_recht($webadminRecht))) {
            return;
        }
        http_response_code(403);
        $t403 = e(__t('Zugriff verweigert (403)', 'Access denied (403)'));
        echo '<main class="ch-container ch-stack"><h1>' . $t403 . '</h1>'
           . '<p>' . e(__t(
               'Die Website-Administration ist dem Konto cinewebadmin oder einem Administrator vorbehalten.',
               'The website administration is reserved for the cinewebadmin account or an administrator.'
           )) . '</p>'
           . '<p><a class="ch-btn ch-btn--primary" href="'
           . e(seite('login', ['webadmin' => '1'])) . '">'
           . e(__t('Website-Admin-Anmeldung', 'Website-Admin sign-in')) . '</a> '
           . '<a class="ch-btn" href="' . e(seite('home')) . '">'
           . e(__t('Zur Startseite', 'Back to the home page')) . '</a></p></main>';
        exit;
    }
    if ($route === 'admin_launcher') {
        // Rev. 89: the unified app launcher is staff self-service — every staff
        // member (mitarbeiter/mgmt) may open it regardless of role seeds; the
        // entries themselves stay permission-filtered (service_launcher.php)
        // and controllers/admin_launcher.php guards with requireRolle().
        return;
    }
    if (!str_starts_with($route, 'admin_')) {
        return;
    }
    $permission = seiten_recht_map()[$route] ?? null;
    if ($permission === null) {
        error_log('route_guard: unregistrierte Admin-Route "' . $route . '" blockiert.');
        http_response_code(403);
        echo '<main class="ch-container ch-stack"><h1>Zugriff verweigert (403)</h1>'
           . '<p>Diese Admin-Interface-Seite ist nicht registriert.</p>'
           . '<p><a class="ch-btn" href="' . e(seite('home')) . '">Zur Startseite</a></p></main>';
        exit;
    }
    if (hat_rolle('mgmt') || hat_recht($permission)) {
        return;
    }
    requireRecht($permission);
}

// ---------------------------------------------------------------------------
// Rate-Limiting (FR-2): 5 Fehlversuche je E-Mail in 15 Minuten → Sperre
// ---------------------------------------------------------------------------

/** Fehlversuch protokollieren (E-Mail + IP). */
function login_versuch_registrieren(string $email, bool $erfolg): void
{
    $stmt = pdo()->prepare(
        'INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)'
    );
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '?');
    $ok = (int)$erfolg;
    $stmt->execute([$email, $ip, $ok]);
}

/** Is the email currently locked (too many failed attempts)? */
function login_gesperrt(string $email): bool
{
    // Rev. P2 (S-04/Q-2): null-sicherer COUNT-Zugriff; zusaetzlich IP-Fenster,
    // so an attacker cannot permanently lock a single victim email.
    $stmt = pdo()->prepare(
        'SELECT COUNT(*) AS n FROM login_attempts
         WHERE email = ? AND success = 0 AND created_at > (NOW() - INTERVAL 15 MINUTE)'
    );
    $stmt->execute([$email]);
    $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
    if ((int)(is_array($zeile) ? ($zeile['n'] ?? 0) : 0) >= 5) {
        return true;
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '?');
    $stmtIp = pdo()->prepare(
        'SELECT COUNT(*) AS n FROM login_attempts
         WHERE ip_address = ? AND success = 0 AND created_at > (NOW() - INTERVAL 15 MINUTE)'
    );
    $stmtIp->execute([$ip]);
    $zeileIp = $stmtIp->fetch(PDO::FETCH_ASSOC);
    return (int)(is_array($zeileIp) ? ($zeileIp['n'] ?? 0) : 0) >= 20;
}

// ---------------------------------------------------------------------------
// Audit log (FR-4): who changed what
// ---------------------------------------------------------------------------

/** Record action in the audit log (user reference from session if present). */
function audit(string $aktion, string $objekt = '', string $detail = ''): void
{
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO audit_log (member_id, action, object, detail) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([benutzer_id(), $aktion, $objekt, $detail]);
    } catch (PDOException) {
        // Audit must never break the main function – only log.
        error_log('Audit-Eintrag fehlgeschlagen: ' . $aktion . ' / ' . $objekt);
    }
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
