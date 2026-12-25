<?php

/**
 * Canonical Admin-Interface navigation (Rev. 41) – replaces the former
 * `ch-adminnav` bottom bar in includes/header.php. Consumed by
 * pages/admin_panel.php and the panel shell (includes/admin_panel_shell.php).
 *
 * Rev. 48.3 (master prompt §3.1): the former dev-only "Dev & Simulation" group
 * is gone — Container-Status is a standard entry under System & Integration.
 *
 * Rev. 48.5 (qwen3_6_plus_master_prompt.md §2 "Tab & Feature Migration"):
 * the 12 operational tabs (Filme, Filmarchiv, Kinoplan, Specials, Deals &
 * Events, reservations, vouchers, snacks & drinks, guestbook /
 * Rezensionen, News-CMS, Fotogalerie) moved to the Admin-Interface
 * (`management_nav.php`). The Admin-Interface keeps the retained scope only:
 * panel start, reporting, users & roles and global system configuration.
 */

declare(strict_types=1);

// Rev. 45 (G3-09): admin labels run via __t() (German/English).
// Rev. 57/58: the Admin-Interface owns the panel start, user & customer
// management and the system/HR/integration modules (Rev. 58 migration):
// Personalverwaltung/Mitarbeiter, System & Einstellungen, KI/Chatbot,
// Wissensbasis, API & Sync, Nextcloud, API-Ansicht, Webhook-Queue.
// Container-Status (admin_containers) is deprecated — intentionally no nav entry.
// Operational cinema tabs stay in the Management-Interface (management_nav.php).
$adminGruppen = [
    __t('Start', 'Start') => [
        'admin_panel' => [__t('Admin-Interface', 'Admin Interface'), 'menu'],
    ],
    __t('Benutzerverwaltung', 'User management') => [
        'admin_users'     => [__t('Benutzer & Kunden', 'Users & Customers'), 'users'],
        'admin_employees' => [__t('Personalverwaltung / Mitarbeiter', 'Staff management'), 'users'],
    ],
    __t('System & Einstellungen', 'System & settings') => [
        'admin_system'     => [__t('Allgemeine Einstellungen', 'General settings'), 'menu'],
        'admin_pos_config' => [__t('POS-Konfiguration', 'POS configuration'), 'ticket'],
        // Rev. 80: "Externe Buchhaltung" merged into "Externe Services" (sub-section there).
        'admin_external_links' => [__t('Externe Links', 'External links'), 'key'],
        'admin_ai'        => [__t('KI / Chatbot', 'AI / Chatbot'), 'star'],
        'admin_knowledge' => [__t('Wissensbasis', 'Knowledge base'), 'info'],
        'admin_api'       => [__t('API & Sync', 'API & Sync'), 'ticket'],
        // Rev. 72 (Slice 2): "Nextcloud" section renamed to "Externe Services" —
        // centralized configuration for LDAP, Mail, Nextcloud + future integrations.
        // (The former Nextcloud portal block moved to Management → Externe Portale.)
        'admin_nextcloud' => [__t('Externe Services', 'External services'), 'key'],
        // Rev. 82: Authentik SSO (OIDC) configuration + health status (mgmt-only).
        'admin_sso'       => [__t('SSO / Authentik', 'SSO / Authentik'), 'key'],
        // Rev. 83 (S17): ERP sync monitor (Dolibarr / Invoice Ninja integration status).
        'admin_erp_sync'  => [__t('ERP-Sync (Dolibarr)', 'ERP sync (Dolibarr)'), 'key'],
        // Rev. 83 (S21): operator setup & demo-data wizard (read-only dashboard).
        'admin_setup'     => [__t('Setup & Demo-Daten', 'Setup & demo data'), 'menu'],
        'admin_api_view'  => [__t('API-Ansicht', 'API view'), 'info'],
        'admin_webhooks'  => [__t('Webhook-Queue', 'Webhook queue'), 'info'],
    ],
];

// Rev. 71: standalone Cinema Control Center entry — admin-only. The link is
// rendered only when hat_recht('cinema_control') is true (mgmt short-circuit;
// no employee role holds the permission by default).
if (hat_recht('cinema_control')) {
    $adminGruppen[__t('Start', 'Start')]['cinema_control'] =
        [__t('CinemaControlSystem Center', 'CinemaControlSystem Center'), 'menu'];
}
