<?php

/**
 * Rev. 83 (ADR-Rev83-01): container app-mode + route allowlists + login domains.
 *
 * CINEHAUS_APP_MODE selects what a container serves (default "all" = current
 * monolith behaviour, nothing enforced):
 *   all      monolith / dev default — no allowlist, historical login behaviour
 *   api      core-api container — no web routes (REST only, dispatched outside)
 *   public   Cinema Website (:8081) — customer pages + customer login only
 *   admin    Management Center (:8098) — internal admin/management suite +
 *            Website-Admin + SSO entry
 *   pos      POS kiosk (:8099) — POS routes only; sessions become kiosk sessions
 *   control  CinemaControlSystem Center (:8100) web shell only
 *
 * Rev. 89: service naming — :8081 "Cinema Website", :8098 "Management Center",
 * :8100 "CinemaControlSystem Center".
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** Current app-mode (whitelisted; unknown values fall back to "all"). */
function app_modus(): string
{
    $m = strtolower(trim((string)(getenv('CINEHAUS_APP_MODE') ?: 'all')));
    // Rev. 107: + kiosk_display (public, zero-auth Digital Signage container).
    return in_array($m, ['all', 'api', 'public', 'admin', 'pos', 'control', 'kiosk_display'], true) ? $m : 'all';
}

/**
 * Routes served by a mode (empty list = no web route served).
 * @return list<string>
 */
function modus_routen(string $modus): array
{
    $public = [
        'home', 'program', 'archive', 'seating_chart', 'reservation', 'screening',
        'seats', 'reservation_ticket', 'write_review', 'reviews', 'imprint', 'privacy',
        'register', 'login', 'logout', 'account', 'specials', 'deals', 'vouchers',
        'snacks', 'combo', 'film', 'accessibility', 'gallery', 'gruppenkino', 'news', 'faq',
        // Rev. 105: unified public Gallery (5 subcategories incl. interactive 2D floor plan).
        'galerie',
        'gastronomie', 'bar',
        // Rev. 98: cinema merchandise shop (Gastronomie & Shop -> Shop).
        'shop',
        // Rev. 87: Rev. 85 public routes (fan-shop + API overview) were missing
        // from the public allowlist and 404'd on :8081.
        'fanshop', 'api_rev85',
        'member', 'chat_status', 'chat_send', 'chat_vorschlaege', 'chat_kontakt',
        // Rev. 89: SSO endpoints on the Cinema Website — centralized login via
        // OpenLDAP + Authentik. sso_callback is the registered Authentik
        // redirect URI (http://localhost:8081/?seite=sso_callback); sso is the
        // cross-container hand-off redemption target (Rev. 89 seamless SSO).
        'sso', 'sso_callback',
        // Rev. 107: public localized RSS feed of the internal cinema news.
        'news_rss',
        // Rev. 107: public zero-auth Digital Signage (kiosk page + public API).
        'display', 'api_public_display',
        // Rev. 114: POS pairing entry + public device API (register/status/
        // heartbeat/config) — the /pos and /display pairing screens poll these.
        'pos', 'api_device_public',
        // Phase II F-158: standardized health probe.
        'health',
    ];
    $pos = ['admin_pos', 'admin_pos_bon', 'admin_scan', 'kiosk', 'login', 'logout', 'sso', 'sso_callback',
        // Rev. 114: POS device pairing screen + public device API (pairing/heartbeat).
        // Phase II F-158: health probe allowed in the POS container too.
        'pos', 'api_device_public', 'health'];
    // Rev. 107: public zero-auth Digital Signage container (kiosk display).
    $kioskDisplay = ['display', 'api_public_display', 'news_rss',
        // Rev. 114: pairing lock + heartbeat/config for registered displays.
        // Phase II F-158: health probe allowed in the kiosk display container.
        'api_device_public', 'health'];
    $control = ['cinema_control', 'login', 'logout', 'sso', 'sso_callback', 'health'];
    return match ($modus) {
        'public'  => $public,
        'api'     => [],
        'pos'     => $pos,
        'control' => $control,
        'kiosk_display' => $kioskDisplay,
        // Admin-Suite: Internal Management + Website-Admin + SSO entry.
        // Rev. 113 (follow-up): admin_pos / admin_pos_bon / admin_scan are served
        // here too — the "Verkauf & Kasse" menu links them (Kassensystem,
        // Ticket-Scan) and the old exclusion produced dead 404 menu links.
        // Only the customer kiosk and the Cinema Control Center keep their own
        // containers (ADR-01 app-mode isolation).
        // Rev. 87: the management AI chat endpoints (JSON, dispatched before the
        // layout) are not in seiten_recht_map() — add them explicitly, otherwise
        // the widget 404s on the Admin Suite (:8098).
        'admin'   => array_values(array_unique(array_merge(
            array_diff(array_keys(seiten_recht_map()),
                ['kiosk', 'cinema_control']),
            // Rev. 89: "Mein Konto" employee self-service hub lives in the
            // Management Center (admin mode) — add the non-admin_* route.
            // Rev. 115: chat_status is served in admin mode too (204-free JSON
            // poll) — prevents 404 noise if the widget ever polls here.
            ['login', 'logout', 'sso', 'sso_callback', 'chat_mgmt_send', 'chat_mgmt_status',
             'chat_status', 'my_account',
             'facility_map', 'gallery_vector_map',
             // Rev. 114: launcher Section 1 links + device API + device pairing
             // shells must open from the Management Center too.
             'pos', 'display', 'api_device_public', 'api_public_display',
             // Phase II F-158: health probe in the admin container.
             'health']
        ))),
        default   => [],
    };
}

/** May this container serve the given route? ("all" enforces nothing.) */
function modus_erlaubt_route(string $route): bool
{
    $modus = app_modus();
    if ($modus === 'all') {
        return true;
    }
    return in_array($route, modus_routen($modus), true);
}

/** Routes a POS kiosk session may reach (kiosk lockdown, Rev. 83). @return list<string> */
function kiosk_routen(): array
{
    return ['admin_pos', 'admin_pos_bon', 'admin_scan', 'kiosk', 'login', 'logout', 'sso', 'sso_callback'];
}

/**
 * Rev. 87: landing route of the current container mode (split-stack fix).
 * A bare "/" request (no ?seite=) and the post-login fallback resolve to the
 * container's own entry route instead of 404 "Seite nicht gefunden":
 *   admin → admin_panel (cinewebadmin) / management (LDAP staff) ·
 *   pos → admin_pos · control → cinema_control · public/all → home.
 *
 * Rev. 88: the Website-Admin route group (admin_panel …) was exclusive to the
 * local `cinewebadmin` account (ADR-Rev83-02). LDAP staff (mgmt/mitarbeiter)
 * landed on admin_panel right after login and got a 403. They now start on
 * the Management Interface (requireRolle('mitarbeiter')); cinewebadmin keeps
 * admin_panel. Rev. 92: the Website-Admin group is RBAC-gated (see
 * route_guard()) — the landing route is unchanged.
 */
function modus_start_route(?string $modus = null): string
{
    return match ($modus ?? app_modus()) {
        'admin'   => ist_webadmin() ? 'admin_panel' : 'management',
        'pos'     => 'admin_pos',
        'control' => 'cinema_control',
        'kiosk_display' => 'display',
        default   => 'home',
    };
}

/**
 * Rev. 83 (ADR-Rev83-02): login-domain separation per container mode.
 * Rev. 88: the public container uses the unified credential form too – every
 * account type may sign in there (Kunde, Mitarbeiter, Admin incl. cinewebadmin
 * fallback). Management pages stay on the Admin-Suite (:8098) via the
 * per-container route allowlist (modus_routen). Internal containers remain
 * staff-only (never kunde) · all: combined dev/monolith behaviour.
 */
function login_domaene_ok(string $rolle, ?string $modus = null): bool
{
    $modus = $modus ?? app_modus();
    return match ($modus) {
        'public'                  => true,
        'admin', 'pos', 'control' => $rolle !== 'kunde',
        default                   => true,
    };
}
