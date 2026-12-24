<?php

/**
 * Rev. 83 (ADR-Rev83-01): container app-mode + route allowlists + login domains.
 *
 * CINEHAUS_APP_MODE selects what a container serves (default "all" = current
 * monolith behaviour, nothing enforced):
 *   all      monolith / dev default — no allowlist, historical login behaviour
 *   api      core-api container — no web routes (REST only, dispatched outside)
 *   public   public website — customer pages + customer login only
 *   admin    internal Admin/Management suite + Website-Admin + SSO entry
 *   pos      POS kiosk — POS routes only; sessions become kiosk sessions
 *   control  CinemaControlSystem web shell only
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/** Current app-mode (whitelisted; unknown values fall back to "all"). */
function app_modus(): string
{
    $m = strtolower(trim((string)(getenv('CINEHAUS_APP_MODE') ?: 'all')));
    return in_array($m, ['all', 'api', 'public', 'admin', 'pos', 'control'], true) ? $m : 'all';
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
        'gastronomie', 'bar',
        'member', 'chat_status', 'chat_send', 'chat_vorschlaege', 'chat_kontakt',
    ];
    $pos = ['admin_pos', 'admin_pos_bon', 'admin_scan', 'login', 'logout', 'sso', 'sso_callback'];
    $control = ['cinema_control', 'login', 'logout', 'sso', 'sso_callback'];
    return match ($modus) {
        'public'  => $public,
        'api'     => [],
        'pos'     => $pos,
        'control' => $control,
        // Admin-Suite: Internal Management + Website-Admin + SSO entry, but NOT
        // the POS workspace and NOT the Cinema Control Center (own containers).
        'admin'   => array_values(array_unique(array_merge(
            array_diff(array_keys(seiten_recht_map()),
                ['admin_pos', 'admin_pos_bon', 'admin_scan', 'cinema_control']),
            ['login', 'logout', 'sso', 'sso_callback']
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
    return ['admin_pos', 'admin_pos_bon', 'admin_scan', 'login', 'logout', 'sso', 'sso_callback'];
}

/**
 * Rev. 83 (ADR-Rev83-02): login-domain separation per container mode.
 * public: customers only · admin/pos/control: staff/admin only (never kunde) ·
 * all: combined dev/monolith behaviour (historical).
 */
function login_domaene_ok(string $rolle, ?string $modus = null): bool
{
    $modus = $modus ?? app_modus();
    return match ($modus) {
        'public'                  => $rolle === 'kunde',
        'admin', 'pos', 'control' => $rolle !== 'kunde',
        default                   => true,
    };
}
