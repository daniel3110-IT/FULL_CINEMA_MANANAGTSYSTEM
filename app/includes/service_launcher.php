<?php

/**
 * Rev. 89: Unified app launcher registry for the Management Center.
 *
 * One place for all connected services (Cinema Website, POS Kiosk,
 * CinemaControlSystem Center, Nextcloud 35, Dolibarr ERP/CRM, Invoice Ninja)
 * with deep-links + RBAC visibility hooks: an entry is visible when it has no
 * permission gate (public links) OR the session holds the permission OR has
 * the mgmt role (short-circuit).
 */

declare(strict_types=1);

require_once __DIR__ . '/service_urls.php';

/**
 * Launcher catalogue. Each entry: label pair [de, en], absolute URL, icon key,
 * optional permission and an `sso` flag (same-stack CINEHAUS container — the
 * URL is upgraded to a signed SSO hand-off link for LDAP accounts). Add new
 * services by appending one entry.
 *
 * Rev. 90: URLs resolve from CINEHAUS_URL_* (.env) via service_url() — no
 * hardcoded endpoints.
 *
 * @return array<string,array{label:array{0:string,1:string},url:string,icon:string,permission:?string,sso?:bool}>
 */
function service_launcher_katalog(): array
{
    return [
        'cinema_website' => [
            'label' => ['Cinema Website', 'Cinema Website'],
            'url'   => service_url('cinema_website') . '/',
            'icon'  => 'ticket',
            'permission' => null,
            'sso'   => true,
        ],
        'pos_kiosk' => [
            'label' => ['POS Kiosk (Kassensystem)', 'POS kiosk (box office)'],
            'url'   => service_url('pos_kiosk') . '/',
            'icon'  => 'ticket',
            'permission' => 'pos.use',
            'sso'   => true,
        ],
        'cinema_control' => [
            'label' => ['CinemaControlSystem Center', 'CinemaControlSystem Center'],
            'url'   => service_url('control_center') . '/',
            'icon'  => 'menu',
            'permission' => 'cinema_control',
            'sso'   => true,
        ],
        'nextcloud' => [
            'label' => ['Nextcloud 35 (Groupware & Dateien)', 'Nextcloud 35 (groupware & files)'],
            'url'   => service_url('nextcloud') . '/',
            'icon'  => 'key',
            'permission' => 'nextcloud.use',
        ],
        'dolibarr' => [
            'label' => ['Dolibarr ERP/CRM', 'Dolibarr ERP/CRM'],
            'url'   => service_url('dolibarr') . '/',
            'icon'  => 'info',
            'permission' => 'erp.manage',
        ],
        'invoice_ninja' => [
            'label' => ['Invoice Ninja', 'Invoice Ninja'],
            'url'   => service_url('invoice_ninja') . '/',
            'icon'  => 'ticket',
            'permission' => 'erp.manage',
        ],
    ];
}

/**
 * Permission-filtered launcher entries for the current session.
 * Same-stack containers (sso flag) get a signed SSO hand-off URL for LDAP
 * accounts so the current login carries over without a secondary prompt.
 * @return list<array{key:string,label:string,url:string,icon:string}>
 */
function service_launcher_sichtbar(): array
{
    require_once __DIR__ . '/sso_bridge.php';
    $b = function_exists('benutzer') ? benutzer() : null;
    $uid = (int)($b['member_id'] ?? 0);
    $email = (string)($b['email'] ?? '');
    $istLdap = $uid > 0 && strtolower((string)($b['auth_source'] ?? '')) === 'ldap';
    $out = [];
    foreach (service_launcher_katalog() as $key => $eintrag) {
        $erlaubt = $eintrag['permission'] === null
            || !function_exists('hat_rolle')
            || hat_rolle('mgmt')
            || hat_recht((string)$eintrag['permission']);
        if (!$erlaubt) {
            continue;
        }
        $url = (string)$eintrag['url'];
        if ($istLdap && !empty($eintrag['sso'])) {
            $url = sso_container_url($url, $uid, $email);
        }
        $out[] = [
            'key'   => (string)$key,
            'label' => __t($eintrag['label'][0], $eintrag['label'][1]),
            'url'   => $url,
            'icon'  => (string)$eintrag['icon'],
        ];
    }
    return $out;
}
