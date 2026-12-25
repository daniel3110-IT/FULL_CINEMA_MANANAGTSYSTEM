<?php

/**
 * Rev. 95: panel title map moved out of admin_panel_shell.php (350-line cap).
 *
 * Helper: title for the panel heading from the page key. Kept for backward
 * compatibility; the panel chrome itself no longer renders a breadcrumb/H1
 * (Rev. 95 removed the redundant page header).
 */

declare(strict_types=1);

/**
 * Helper: title for the panel heading from the page key.
 */
function titel_für_panel(string $seiteKey, bool $istMgmt = false): string
{
    // Rev. 45 (G3-09): panel title via __t() (German/English).
    // Rev. 48.6: prefix in a variable keeps the title map within 120 columns.
    // Rev. 57: prefix follows the owning interface (management pages must not
    // show "Admin-Interface:" in breadcrumb/H1).
    $mi = $istMgmt ? 'Management-Interface: ' : 'Admin-Interface: ';
    $titelMap = [
        'admin_panel'        => __t('Admin-Interface', 'Admin Interface'),
        'admin_pos'          => __t('Kassensystem', 'Box office system'),
        'admin_pos_bon'      => __t('Kassensystem: Bon', 'Box office system: receipt'),
        'admin_pos_config'   => __t($mi . 'POS-Konfiguration', $mi . 'POS configuration'),
        // Rev. 67 (WP3): accounting subpage (Admin / Buchhaltung only).
        'admin_accounting'   => __t($mi . 'Buchungen / Rechnungswesen', $mi . 'Bookings / Accounting'),
        // Rev. 73: employee time tracking + external accounting config.
        'admin_time_tracking'     => __t($mi . 'Zeiterfassung', $mi . 'Time tracking'),
        'admin_accounting_config' => __t($mi . 'Externe Buchhaltung', $mi . 'External accounting'),
        'admin_external_links' => __t($mi . 'Externe Links', $mi . 'External links'),
        'admin_saas_links'     => __t($mi . 'Externe Systeme', $mi . 'External systems'),
        'admin_portale'        => __t($mi . 'Externe Portale', $mi . 'External portals'),
        'admin_films'        => __t($mi . 'Filme', $mi . 'Films'),
        'admin_films_archive' => __t($mi . 'Filmarchiv', $mi . 'Film archive'),
        'admin_schedule'     => __t($mi . 'Kinoplan', $mi . 'Cinema schedule'),
        'admin_specials'     => __t($mi . 'Specials, Deals & Events', $mi . 'Specials, Deals & Events'),
        'admin_reservations' => __t($mi . 'Reservierungen', $mi . 'Reservations'),
        'admin_vouchers'     => __t($mi . 'Gutscheine', $mi . 'Vouchers'),
        'admin_receipts'     => __t($mi . 'Belege / PDF-Vorschau', $mi . 'Receipts / PDF preview'),
        'admin_snacks'       => __t($mi . 'Snacks & Getränke', $mi . 'Snacks & Drinks'),
        'admin_employees'    => __t($mi . 'employees', $mi . 'Staff'),
        'admin_users'        => __t($mi . 'Benutzer & Kunden', $mi . 'Users & Customers'),
        'admin_guestbook'    => __t($mi . 'Gästebuch / Rezensionen', $mi . 'Guestbook / Reviews'),
        'admin_news'         => __t($mi . 'News-CMS', $mi . 'News CMS'),
        'admin_system'       => __t($mi . 'System & Einstellungen', $mi . 'System & settings'),
        'admin_ai'           => __t($mi . 'KI / Chatbot', $mi . 'AI / Chatbot'),
        'admin_knowledge'    => __t($mi . 'Wissensbasis', $mi . 'Knowledge base'),
        'admin_api'          => __t($mi . 'API & Sync', $mi . 'API & Sync'),
        'admin_nextcloud'    => __t($mi . 'Externe Services', $mi . 'External services'),
        'admin_api_view'     => __t($mi . 'API-Ansicht', $mi . 'API view'),
        'admin_gallery'      => __t($mi . 'Fotogalerie', $mi . 'Photo gallery'),
        'admin_statistics'   => __t($mi . 'Statistiken', $mi . 'Statistics'),
        'admin_timeline'     => __t($mi . 'Vorführungs-Zeitplan', $mi . 'Screening schedule'),
        // Rev. 58: Container-Status is deprecated (route kept for compatibility only).
        'admin_containers'   => __t($mi . 'Container-Status (veraltet)', $mi . 'Container status (deprecated)'),
        // Rev. 57: management landing + the SaaS admin pages.
        'management'          => __t('Management-Interface', 'Management Interface'),
        'admin_pricing_rules' => __t($mi . 'Preisregeln', $mi . 'Pricing rules'),
        'admin_loyalty'       => __t($mi . 'Treuepunkte', $mi . 'Loyalty'),
        'admin_loyalty_tiers' => __t($mi . 'Treue-Stufen & Prämien', $mi . 'Loyalty tiers & rewards'),
        'admin_collections'   => __t($mi . 'Film-Kollektionen', $mi . 'Film collections'),
        'admin_webhooks'      => __t($mi . 'Webhook-Queue', $mi . 'Webhook queue'),
        'admin_scan'          => __t($mi . 'Ticket-Scan', $mi . 'Ticket scan'),
        // Rev. 92: titles for the Management Center self-service + launcher routes.
        'my_account'           => __t($mi . 'Mein Konto', $mi . 'My account'),
        // Rev. 94: dark-mode Groups & Roles manager.
        'admin_groups_roles'   => __t($mi . 'Gruppen & Rollen', $mi . 'Groups & roles'),
        'admin_launcher'       => __t($mi . 'Services & Launcher', $mi . 'Services & launcher'),
        'admin_sim_containers' => __t($mi . 'Simulation & Test-Container', $mi . 'Simulation & test containers'),
    ];
    return $titelMap[$seiteKey] ?? __t('Admin-Interface', 'Admin Interface');
}
