<?php

/**
 * Canonical Management Center navigation registry (Phase II S2-001, F-140).
 *
 * Single source of truth: the 7-group hierarchy per BLUEPRINT_MANAGEMENT_AND_ADMIN §2
 * (Start & Live · Programme & Films · Sales & Guests · Gastronomy & Shop ·
 * Marketing · People & Organisation · System & Infrastructure).
 * Feeds the mega-menu (mgmt_nav_categories + mgmt_meganav), the Ctrl+K command
 * palette (admin_panel_shell.php) and the legacy $managementGruppen shape.
 */

declare(strict_types=1);

$managementNavConfig = [
    [
        'group_id' => 'start_live',
        'label'    => ['Start & Live', 'Start & Live'],
        'icon'     => 'menu',
        'requires' => null,
        'items'    => [
            'management'       => ['label' => ['Management Center', 'Management Center'], 'icon' => 'menu', 'requires' => null],
            // Rev. 116: "Services & Launcher" moved here from System & Infrastruktur.
            'admin_launcher'   => ['label' => ['Services & Launcher', 'Services & Launcher'], 'icon' => 'key', 'requires' => null],
            'facility_map'     => ['label' => ['Lageplan & Grundrisse', 'Site & floor plan'], 'icon' => 'cin', 'requires' => null],
            'admin_statistics' => ['label' => ['Kennzahlen & Statistiken', 'Key figures & statistics'], 'icon' => 'star', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'programme',
        'label'    => ['Programm & Filme', 'Programme & Films'],
        'icon'     => 'film',
        'requires' => null,
        'items'    => [
            'admin_films'         => ['label' => ['Filme', 'Films'], 'icon' => 'film', 'requires' => null],
            'admin_films_archive' => ['label' => ['Filmarchiv', 'Film archive'], 'icon' => 'film', 'requires' => null],
            'admin_collections'   => ['label' => ['Film-Kollektionen', 'Film collections'], 'icon' => 'film', 'requires' => null],
            'admin_schedule'      => ['label' => ['Kinoplan & Zeitplan', 'Cinema schedule & timeline'], 'icon' => 'calendar', 'requires' => null],
            // Rev. F069: dynamic hall & venue management (permission-gated).
            'admin_halls'         => ['label' => ['Säle & Locations', 'Halls & Venues'], 'icon' => 'cin', 'requires' => 'halls.manage'],
            'admin_timeline'      => ['label' => ['Vorführungs-Zeitplan', 'Screening timeline'], 'icon' => 'calendar', 'requires' => null],
            'admin_imdb'          => ['label' => ['IMDb-Katalog', 'IMDb catalog'], 'icon' => 'film', 'requires' => null],
            'admin_halltech'      => ['label' => ['Saal-Technik', 'Hall tech'], 'icon' => 'film', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'sales_guests',
        'label'    => ['Vertrieb & Gäste', 'Sales & Guests'],
        'icon'     => 'ticket',
        'requires' => null,
        'items'    => [
            'admin_reservations'  => ['label' => ['Reservierungen', 'Reservations'], 'icon' => 'seat', 'requires' => null],
            'admin_pos'           => ['label' => ['Kassensystem', 'Box office'], 'icon' => 'ticket', 'requires' => null],
            'admin_pos_config'    => ['label' => ['Zahlungsmethoden', 'Payment methods'], 'icon' => 'ticket', 'requires' => null],
            'admin_pos_registry'  => ['label' => ['Kassen-Registry', 'POS registry'], 'icon' => 'ticket', 'requires' => 'containers.manage'],
            'admin_vouchers'      => ['label' => ['Gutscheine', 'Vouchers'], 'icon' => 'gift', 'requires' => null],
            'admin_scan'          => ['label' => ['Ticket-Scan', 'Ticket scan'], 'icon' => 'ticket', 'requires' => null],
            'admin_receipts'      => ['label' => ['Belege / PDF-Vorschau', 'Receipts / PDF preview'], 'icon' => 'ticket', 'requires' => null],
            'admin_accounting'    => ['label' => ['Buchungen / Rechnungswesen', 'Bookings / Accounting'], 'icon' => 'ticket', 'requires' => null],
            'admin_pricing_rules' => ['label' => ['Preisregeln', 'Pricing rules'], 'icon' => 'ticket', 'requires' => null],
            'admin_loyalty'       => ['label' => ['Treuepunkte', 'Loyalty'], 'icon' => 'star', 'requires' => null],
            'admin_loyalty_tiers' => ['label' => ['Treue-Stufen & Prämien', 'Loyalty tiers & rewards'], 'icon' => 'star', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'gastro_shop',
        'label'    => ['Gastronomie & Shop', 'Gastronomy & Shop'],
        'icon'     => 'popcorn',
        'requires' => null,
        'items'    => [
            'admin_restaurant' => ['label' => ['Gastronomie-Katalog', 'Gastronomy catalog'], 'icon' => 'drink', 'requires' => null],
            // Rev. 120 (F-035): Gastronomie Management Control Center.
            'admin_gastro_control' => ['label' => ['Gastronomie Steuerung', 'Gastronomy control'], 'icon' => 'menu', 'requires' => 'gastro.manage'],
            'admin_bar'        => ['label' => ['Bar & Lounge', 'Bar & Lounge'], 'icon' => 'cocktail', 'requires' => null],
            'admin_snacks'     => ['label' => ['Snacks & Getränke', 'Snacks & Drinks'], 'icon' => 'popcorn', 'requires' => null],
            'admin_specials'   => ['label' => ['Specials, Deals & Events', 'Specials, Deals & Events'], 'icon' => 'star', 'requires' => null],
            'admin_fanshop'    => ['label' => ['Fan-Shop', 'Fan shop'], 'icon' => 'gift', 'requires' => 'fanshop.manage'],
            'admin_floors'     => ['label' => ['Sitzpläne & Raumskizzen', 'Seat plans & floor layouts'], 'icon' => 'map-pin', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'content_marketing',
        // Rev. 124: renamed "Marketing" → "Marketing & Event" (client order 2026-12-31).
        'label'    => ['Marketing & Event', 'Marketing & Events'],
        'icon'     => 'image',
        'requires' => null,
        'items'    => [
            'admin_news'            => ['label' => ['News-CMS', 'News CMS'], 'icon' => 'mail', 'requires' => null],
            'admin_knowledge'       => ['label' => ['Wissensbasis', 'Knowledge base'], 'icon' => 'info', 'requires' => null],
            'admin_gallery'         => ['label' => ['Fotogalerie', 'Photo gallery'], 'icon' => 'image', 'requires' => null],
            // Rev. 116: Marketing area (Inhalte tab; formerly "Inhalte & Marketing") — gated like
            // VectorCraft/PhotoCraft; the every-employee map is Start & Live →
            // facility_map ("Lageplan & Grundrisse").
            'gallery_vector_map'    => ['label' => ['Galerie: Lageplan (Vector Map)', 'Gallery: map (Vector Map)'], 'icon' => 'cin', 'requires' => 'gallery.manage'],
            'gallery_vectorcraft'   => ['label' => ['Galerie: VectorCraft', 'Gallery: VectorCraft'], 'icon' => 'image', 'requires' => null],
            'gallery_photocraft'    => ['label' => ['Galerie: PhotoCraft', 'Gallery: PhotoCraft'], 'icon' => 'image', 'requires' => null],
            'admin_signage'         => ['label' => ['Kino-Display (Signage)', 'Cinema display (signage)'], 'icon' => 'image', 'requires' => null],
            'admin_marketing'       => ['label' => ['Marketing-Dashboard', 'Marketing dashboard'], 'icon' => 'star', 'requires' => 'marketing.manage'],
            'admin_campaigns'       => ['label' => ['Kampagnen', 'Campaigns'], 'icon' => 'star', 'requires' => 'marketing.manage'],
            'admin_ads'             => ['label' => ['Anzeigen', 'Ads'], 'icon' => 'film', 'requires' => 'marketing.manage'],
            'admin_social_posts'    => ['label' => ['Social Media', 'Social media'], 'icon' => 'sparkle', 'requires' => 'marketing.manage'],
            'admin_email_campaigns' => ['label' => ['E-Mail-Kampagnen', 'Email campaigns'], 'icon' => 'ticket', 'requires' => 'marketing.manage'],
            'admin_messenger'       => ['label' => ['Messenger', 'Messenger'], 'icon' => 'phone', 'requires' => 'marketing.manage'],
            'admin_promo_codes'     => ['label' => ['Promo-Codes', 'Promo codes'], 'icon' => 'ticket', 'requires' => 'marketing.manage'],
            'admin_event_marketing' => ['label' => ['Event-Marketing', 'Event marketing'], 'icon' => 'calendar', 'requires' => 'marketing.manage'],
            'admin_sim_marketing'   => ['label' => ['Marketing-Simulation', 'Marketing simulation'], 'icon' => 'star', 'requires' => 'marketing.manage'],
            'admin_templates'       => ['label' => ['Belegvorlagen', 'Receipt templates'], 'icon' => 'ticket', 'requires' => null],
            'admin_template_editor' => ['label' => ['Template-Editor', 'Template editor'], 'icon' => 'menu', 'requires' => 'marketing.manage'],
            'admin_craft'           => ['label' => ['VectorCraft & PhotoCraft', 'VectorCraft & PhotoCraft'], 'icon' => 'image', 'requires' => 'craft.generate'],
        ],
    ],
    [
        'group_id' => 'people',
        'label'    => ['Personal & Organisation', 'People & Organisation'],
        'icon'     => 'users',
        'requires' => null,
        'items'    => [
            'admin_users'        => ['label' => ['Benutzer & Mitarbeiter', 'Users & staff'], 'icon' => 'users', 'requires' => null],
            'admin_employees'    => ['label' => ['Mitarbeiterverwaltung', 'Staff management'], 'icon' => 'users', 'requires' => null],
            'admin_groups_roles' => ['label' => ['Gruppen & Rollen', 'Groups & roles'], 'icon' => 'users', 'requires' => null],
            'admin_iam'          => ['label' => ['Berechtigungs-Matrix', 'Permission matrix'], 'icon' => 'key', 'requires' => null],
            'admin_organizations' => ['label' => ['Organisationen', 'Organizations'], 'icon' => 'users', 'requires' => 'organization.manage'],
            'admin_guestbook'    => ['label' => ['Gästebuch / Rezensionen', 'Guestbook / Reviews'], 'icon' => 'mail', 'requires' => null],
            'admin_time_tracking' => ['label' => ['Zeiterfassung', 'Time tracking'], 'icon' => 'calendar', 'requires' => null],
            'admin_shifts'       => ['label' => ['Schichtplan', 'Shift schedule'], 'icon' => 'calendar', 'requires' => null],
            'admin_panel'        => ['label' => ['Website-Admin-Übersicht', 'Website admin overview'], 'icon' => 'menu', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'system',
        'label'    => ['System & Infrastruktur', 'System & Infrastructure'],
        'icon'     => 'key',
        'requires' => null,
        'items'    => [
            'admin_system'              => ['label' => ['System & Split-Stack', 'System & split-stack'], 'icon' => 'menu', 'requires' => null],
            // Rev. 122: admin_containers ("Container-Status") merged into admin_sim_containers.
            'admin_sim_containers'      => ['label' => ['Simulation & Test-Container', 'Simulation & test containers'], 'icon' => 'menu', 'requires' => null],
            'admin_nextcloud'           => ['label' => ['Integrationen', 'Integrations'], 'icon' => 'key', 'requires' => null],
            'admin_api'                 => ['label' => ['API & Sync', 'API & Sync'], 'icon' => 'ticket', 'requires' => null],
            'admin_api_view'            => ['label' => ['Debug & System-Status', 'Debug & system status'], 'icon' => 'info', 'requires' => null],
            'admin_webhooks'            => ['label' => ['Webhook-Queue', 'Webhook queue'], 'icon' => 'info', 'requires' => null],
            'admin_sso'                 => ['label' => ['SSO / Authentik', 'SSO / Authentik'], 'icon' => 'key', 'requires' => null],
            'admin_erp_sync'            => ['label' => ['ERP-Sync', 'ERP sync'], 'icon' => 'key', 'requires' => null],
            'admin_external_links'      => ['label' => ['Externe Links', 'External links'], 'icon' => 'key', 'requires' => null],
            'admin_saas_links'          => ['label' => ['Externe Systeme', 'External systems'], 'icon' => 'key', 'requires' => 'links.use'],
            'admin_portale'             => ['label' => ['Externe Portale', 'External portals'], 'icon' => 'key', 'requires' => 'links.use'],
            'admin_services'            => ['label' => ['Connected Services', 'Connected services'], 'icon' => 'key', 'requires' => 'services.manage'],
            'admin_ai'                  => ['label' => ['KI & Agenten', 'AI & agents'], 'icon' => 'star', 'requires' => null],
            'admin_ai_chat'             => ['label' => ['KI-Chat-Verlauf', 'AI chat history'], 'icon' => 'sparkle', 'requires' => null],
            'admin_talk'                => ['label' => ['Nextcloud Talk', 'Nextcloud Talk'], 'icon' => 'phone', 'requires' => null],
            'admin_setup'               => ['label' => ['Setup & Wiederherstellung', 'Setup & recovery'], 'icon' => 'info', 'requires' => null],
            'admin_module_config'       => ['label' => ['Modul-Konfiguration', 'Module configuration'], 'icon' => 'menu', 'requires' => null],
            'admin_device_registration' => ['label' => ['Geräte-Registrierung', 'Device Registration'], 'icon' => 'key', 'requires' => 'devices.manage'],
            'admin_display_config'      => ['label' => ['Display-Konfigurator', 'Display Configurator'], 'icon' => 'image', 'requires' => 'displays.configure'],
            'admin_accounting_config'   => ['label' => ['Externe Buchhaltung', 'External accounting'], 'icon' => 'ticket', 'requires' => null],
            'admin_facility'            => ['label' => ['Haustechnik', 'Facility management'], 'icon' => 'info', 'requires' => 'facility.manage'],
            'admin_maintenance'         => ['label' => ['Wartung', 'Maintenance'], 'icon' => 'info', 'requires' => 'maintenance.manage'],
            'admin_equipment'           => ['label' => ['Ausstattung', 'Equipment'], 'icon' => 'info', 'requires' => 'equipment.manage'],
            'admin_parking'             => ['label' => ['Parkplätze', 'Parking'], 'icon' => 'info', 'requires' => 'parking.manage'],
            'admin_site_map'            => ['label' => ['Geländeplan & Grundrisse', 'Site & floor plans'], 'icon' => 'cin', 'requires' => 'maps.view'],
        ],
    ],
];

// Legacy label-keyed shape for route ownership + RBAC visibility in the shell
// (any route listed here renders with the management navigation).
$managementGruppen = [];
foreach ($managementNavConfig as $gruppe) {
    $gruppenLabel = __t($gruppe['label'][0], $gruppe['label'][1]);
    $managementGruppen[$gruppenLabel] = [];
    foreach ($gruppe['items'] as $seiteKey => $meta) {
        $managementGruppen[$gruppenLabel][$seiteKey] = [
            __t($meta['label'][0], $meta['label'][1]),
            $meta['icon'],
        ];
    }
}
