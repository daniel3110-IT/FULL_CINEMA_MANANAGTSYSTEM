<?php

/**
 * Rev. 89: Unified app launcher registry for the Management Center.
 *
 * One place for all connected services (Cinema Website, POS Kiosk,
 * CinemaControlSystem Center, Nextcloud 35, Dolibarr ERP/CRM, Invoice Ninja)
 * with deep-links + RBAC visibility hooks: an entry is visible when it has no
 * permission gate (public links) OR the session holds the permission OR has
 * the mgmt role (short-circuit).
 *
 * Rev. 92: every entry carries a `gruppe` (internal | external) so the
 * Services & Launcher view renders two clean card sections — add new
 * services by appending one catalogue entry.
 */

declare(strict_types=1);

require_once __DIR__ . '/service_urls.php';
// Rev. 106c: shared user_oidc login-path helper (env → probed cache → identifier).
require_once __DIR__ . '/externe_portale.php';

/**
 * Launcher catalogue. Each entry: label pair [de, en], absolute URL, icon key,
 * optional permission, `gruppe` (internal | external) and an `sso` flag
 * (same-stack CINEHAUS container — the URL is upgraded to a signed SSO
 * hand-off link for LDAP accounts). Add new services by appending one entry.
 *
 * Rev. 90: URLs resolve from CINEHAUS_URL_* (.env) via service_url() — no
 * hardcoded endpoints.
 *
 * @return array<string,array{label:array{0:string,1:string},url:string,icon:string,
 *               permission:?string,gruppe:string,sso?:bool}>
 */
function service_launcher_katalog(): array
{
    return [
        'cinema_website' => [
            'label' => ['Cinema Website', 'Cinema Website'],
            'desc'  => ['Öffentliche Website mit Programm & Vorverkauf', 'Public website with programme & pre-sales'],
            'url'   => service_url('cinema_website') . '/',
            'icon'  => 'ticket',
            'permission' => null,
            'gruppe' => 'internal',
            'sso'   => true,
        ],
        'pos_kiosk' => [
            'label' => ['POS Kiosk (Kassensystem)', 'POS kiosk (box office)'],
            'desc'  => ['Kassensystem für Vorverkauf und Tagesgeschäft', 'Box office for pre-sales and daily business'],
            'url'   => service_url('pos_kiosk') . '/',
            'icon'  => 'ticket',
            'permission' => 'pos.use',
            'gruppe' => 'internal',
            'sso'   => true,
        ],
        'cinema_control' => [
            'label' => ['CinemaControlSystem Center', 'CinemaControlSystem Center'],
            'desc'  => ['Technik- und Vorführungssteuerung', 'Technical & screening control'],
            'url'   => service_url('control_center') . '/',
            'icon'  => 'menu',
            'permission' => 'cinema_control',
            'gruppe' => 'internal',
            'sso'   => true,
        ],
        'kino_display' => [
            'label' => ['Kino-Display / Foyer-TV', 'Cinema display / Foyer TV'],
            'desc'  => ['Öffentliches Digital-Signage-Display – ohne Login', 'Public digital signage display – no login'],
            'url'   => service_url('kiosk_display') . '/?seite=display',
            'icon'  => 'image',
            'permission' => null,
            'gruppe' => 'internal',
            'sso'   => false,
            'newtab' => true,
        ],
        'nextcloud' => [
            'label' => ['Nextcloud 35 (Groupware & Dateien)', 'Nextcloud 35 (groupware & files)'],
            'desc'  => ['Groupware, Dateien und Kalender', 'Groupware, files & calendar'],
            // Rev. 101: deep-link into the user_oidc SSO entry (docs/external-
            // services-sso.md §3.4) so the Authentik handshake starts directly
            // instead of landing on the plain Nextcloud login form.
            // Rev. 106c: resolved via externe_portale_oidc_login_path()
            // (identifier "authentik", env override or probed cache file).
            'url'   => service_url('nextcloud') . externe_portale_oidc_login_path(),
            'icon'  => 'key',
            'permission' => 'nextcloud.use',
            'gruppe' => 'external',
        ],
        'dolibarr' => [
            'label' => ['Dolibarr ERP/CRM', 'Dolibarr ERP/CRM'],
            'desc'  => ['ERP/CRM und Buchhaltung', 'ERP/CRM & accounting'],
            'url'   => service_url('dolibarr') . '/',
            'icon'  => 'info',
            'permission' => 'erp.manage',
            'gruppe' => 'external',
        ],
        'invoice_ninja' => [
            'label' => ['Invoice Ninja', 'Invoice Ninja'],
            'desc'  => ['Rechnungsstellung und Belege', 'Invoicing & receipts'],
            'url'   => service_url('invoice_ninja') . '/',
            'icon'  => 'ticket',
            'permission' => 'erp.manage',
            'gruppe' => 'external',
        ],
    ];
}

/**
 * Permission-filtered launcher entries for the current session.
 * Same-stack containers (sso flag) get a signed SSO hand-off URL for LDAP
 * accounts so the current login carries over without a secondary prompt.
 * @return list<array{key:string,label:string,desc:string,url:string,icon:string,gruppe:string}>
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
        $desc = is_array($eintrag['desc'] ?? null)
            ? __t((string)$eintrag['desc'][0], (string)$eintrag['desc'][1])
            : '';
        $out[] = [
            'key'    => (string)$key,
            'label'  => __t($eintrag['label'][0], $eintrag['label'][1]),
            'desc'   => $desc,
            'url'    => $url,
            'icon'   => (string)$eintrag['icon'],
            'gruppe' => (string)$eintrag['gruppe'],
            'newtab' => !empty($eintrag['newtab']),
        ];
    }
    return $out;
}
