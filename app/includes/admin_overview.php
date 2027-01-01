<?php

/**
 * Rev. 103: Admin Overview data provider for Management Center → Start & Übersicht.
 *
 * Restores the "Admin-Übersicht" (Admin Overview) section as the primary block
 * on the Start & Übersicht landing page (route `management`): system health,
 * user/sync statistics, quick admin actions and service status cards.
 * RBAC: only management roles (mgmt short-circuit or a seeded administration
 * right) receive the data set — plain staff never sees admin internals.
 */

declare(strict_types=1);

require_once __DIR__ . '/service_urls.php';

/**
 * May the current session see the Admin Overview section? (RBAC)
 * mgmt short-circuit OR one of the seeded administration rights.
 */
function admin_overview_darf(): bool
{
    if (!function_exists('benutzer') || benutzer() === null) {
        return false;
    }
    if (function_exists('hat_rolle') && hat_rolle('mgmt')) {
        return true;
    }
    foreach ([
        'dashboard.view', 'iam.manage', 'employees.manage', 'employees.view',
        'system.manage', 'erp.manage', 'sso.manage',
    ] as $recht) {
        if (function_exists('hat_recht') && hat_recht($recht)) {
            return true;
        }
    }
    return false;
}

/**
 * User / sync statistics for the Admin Overview (best-effort, never fatal).
 * Uses the `members` table (member_id, role, is_active, auth_source).
 *
 * @return array{users_total:int, users_active:int, users_ldap:int, users_staff:int}
 */
function admin_overview_stats(): array
{
    $stats = ['users_total' => 0, 'users_active' => 0, 'users_ldap' => 0, 'users_staff' => 0];
    try {
        $row = pdo()->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(is_active = 1), 0) AS aktiv,
                    COALESCE(SUM(LOWER(COALESCE(auth_source, '')) = 'ldap'), 0) AS ldap,
                    COALESCE(SUM(role IN ('mitarbeiter','mgmt')), 0) AS staff
               FROM members"
        )->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            $stats['users_total']  = (int)($row['total'] ?? 0);
            $stats['users_active'] = (int)($row['aktiv'] ?? 0);
            $stats['users_ldap']   = (int)($row['ldap'] ?? 0);
            $stats['users_staff']  = (int)($row['staff'] ?? 0);
        }
    } catch (Throwable) {
        // Older schema (no auth_source) → keep zero counters.
    }
    return $stats;
}

/**
 * Service status cards for the Admin Overview. `ok` is true when the service
 * base URL is configured (CINEHAUS_URL_* in .env) or the matching integration
 * flag is on; the view renders an Online/Offline badge from it.
 *
 * @return list<array{key:string, label:string, url:string, icon:string, status:string, ok:bool}>
 */
function admin_overview_services(): array
{
    $defs = [
        ['nextcloud', 'Nextcloud 35', service_url('nextcloud'), 'key', 'nextcloud'],
        ['dolibarr', 'Dolibarr ERP/CRM', service_url('dolibarr'), 'info', 'erp_dolibarr'],
        ['invoice_ninja', 'Invoice Ninja', service_url('invoice_ninja'), 'ticket', 'erp_invoiceninja'],
        ['management_center', 'Management Center', service_url('management_center'), 'menu', null],
        ['pos_kiosk', 'POS Kiosk', service_url('pos_kiosk'), 'ticket', null],
        ['control_center', 'CinemaControlSystem Center', service_url('control_center'), 'key', null],
    ];
    $out = [];
    foreach ($defs as [$key, $label, $url, $icon, $flag]) {
        $configured = trim($url) !== '';
        $flagOn = $flag !== null && function_exists('integration_enabled')
            && integration_enabled($flag);
        $ok = $configured && ($flag === null || $flagOn);
        $out[] = [
            'key'    => $key,
            'label'  => $label,
            'url'    => rtrim($url, '/') . '/',
            'icon'   => $icon,
            'status' => $ok ? 'Online' : 'Offline',
            'ok'     => $ok,
        ];
    }
    return $out;
}

/**
 * Quick admin action links (RBAC-filtered like the launcher registry).
 *
 * @return list<array{label:string, link:string, icon:string}>
 */
function admin_overview_quick_actions(): array
{
    $katalog = [
        ['admin_users', 'employees.view', ['Benutzer & Mitarbeiter', 'Users & staff'], 'users'],
        ['admin_employees', 'employees.manage', ['Mitarbeiterverwaltung', 'Staff management'], 'users'],
        ['admin_groups_roles', 'iam.manage', ['Gruppen & Rollen', 'Groups & roles'], 'key'],
        ['admin_erp_sync', 'erp.manage', ['ERP-Sync', 'ERP sync'], 'key'],
        ['admin_sso', 'sso.manage', ['SSO / Authentik', 'SSO / Authentik'], 'key'],
        ['admin_launcher', null, ['Services & Launcher', 'Services & launcher'], 'key'],
        ['admin_system', 'system.manage', ['System & Split-Stack', 'System & split-stack'], 'menu'],
        ['admin_setup', 'system.manage', ['Setup & Wiederherstellung', 'Setup & recovery'], 'info'],
    ];
    $aus = [];
    $istMgmt = function_exists('hat_rolle') && hat_rolle('mgmt');
    foreach ($katalog as [$route, $recht, [$de, $en], $ico]) {
        if ($recht === null || $istMgmt || (function_exists('hat_recht') && hat_recht((string)$recht))) {
            $aus[] = [
                'label' => __t($de, $en),
                'link'  => seite($route),
                'icon'  => $ico,
            ];
        }
    }
    return $aus;
}

/**
 * Complete Admin Overview data set (stats + services + quick actions).
 *
 * @return array{stats:array<string,int>, services:list<array<string,mixed>>,
 *               quick_actions:list<array<string,mixed>>}
 */
function admin_overview_daten(): array
{
    return [
        'stats'         => admin_overview_stats(),
        'services'      => admin_overview_services(),
        'quick_actions' => admin_overview_quick_actions(),
    ];
}
