<?php

/**
 * Canonical navigation for the Management-Interface (Rev. 57/58).
 *
 * Rev. 57/58: the Management-Interface owns the OPERATIONAL cinema workspace —
 * landing page, reporting (Statistiken), Programmierung (Filme, Filmarchiv,
 * merged Kinoplan & Zeitplan, Specials), Vertrieb & Kasse and Inhalte &
 * Community. Rev. 58 moved the system/HR/integration modules (Personal-
 * verwaltung, System & Einstellungen, KI, Wissensbasis, API & Sync, Nextcloud,
 * API-Ansicht, Webhook-Queue) to the Admin-Interface (admin_nav.php) and
 * deprecated Container-Status (no nav entry).
 *
 * Route ownership (single source of truth): keys of this array render with the
 * management sidebar in includes/admin_panel_shell.php; all other panel routes
 * render with the Admin-Interface sidebar.
 */

declare(strict_types=1);

// Rev. 95: declarative sidebar registry — group_id, label, requires gate and
// items. New modules/permission tiers are appended here (no template change).
$managementNavConfig = [
    [
        'group_id' => 'start',
        'label'    => ['Start', 'Start'],
        'requires' => null,
        'items'    => [
            'management'     => ['label' => ['Management Center', 'Management Center'], 'icon' => 'menu', 'requires' => null],
            // Rev. 102 (Slice 3): employee_profile is no longer a nav entry —
            // "Mein Profil" exists exactly once: the self-service modal in the
            // top-right user profile dropdown (route stays for no-JS fallback).
            // Rev. 98: the redundant standalone "Kassensystem" entry was removed —
            // the POS (admin_pos) is launched via "Services & Launcher" (service
            // launcher registry). The route/controller stays fully intact.
            'facility_map'   => ['label' => ['Lageplan & Grundrisse', 'Site & floor plan'], 'icon' => 'cin', 'requires' => null],
            'admin_launcher' => ['label' => ['Services & Launcher', 'Services & Launcher'], 'icon' => 'key', 'requires' => null],
            // Rev. 115 (audit fix F5): the Vector Map gallery lives ONLY in the
            // Start category (staffFree) — its single label registry entry moved
            // here from the old system/admin_catalog group.
            'gallery_vector_map' => [
                'label' => ['Galerie: Lageplan (Vector Map)', 'Gallery: map (Vector Map)'],
                'icon' => 'cin', 'requires' => null,
            ],
        ],
    ],
    [
        'group_id' => 'analytics',
        'label'    => ['Auswertung', 'Analytics'],
        'requires' => null,
        'items'    => [
            'admin_statistics' => ['label' => ['Kennzahlen & Statistiken', 'Key figures & statistics'], 'icon' => 'star', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'programming',
        'label'    => ['Programmierung', 'Programming'],
        'requires' => null,
        'items'    => [
            'admin_films'         => ['label' => ['Filme', 'Films'], 'icon' => 'film', 'requires' => null],
            'admin_films_archive' => ['label' => ['Filmarchiv', 'Film archive'], 'icon' => 'film', 'requires' => null],
            'admin_schedule'      => ['label' => ['Kinoplan & Zeitplan', 'Cinema schedule & timeline'], 'icon' => 'calendar', 'requires' => null],
            'admin_specials'      => ['label' => ['Specials, Deals & Events', 'Specials, Deals & Events'], 'icon' => 'star', 'requires' => null],
            // Rev. 102 (Slice 4): admin_collections removed from navigation —
            // Film-Kollektionen are merged into the Filmarchiv sub-tab
            // (admin_films_archive&tab=kollektionen); route stays for bookmarks.
        ],
    ],
    [
        'group_id' => 'sales',
        'label'    => ['Vertrieb & Kasse', 'Sales & Box Office'],
        'requires' => null,
        'items'    => [
            'admin_reservations'  => ['label' => ['Reservierungen', 'Reservations'], 'icon' => 'seat', 'requires' => null],
            'admin_vouchers'      => ['label' => ['Gutscheine', 'Vouchers'], 'icon' => 'gift', 'requires' => null],
            'admin_snacks'        => ['label' => ['Snacks & Getränke', 'Snacks & Drinks'], 'icon' => 'popcorn', 'requires' => null],
            'admin_receipts'      => ['label' => ['Belege / PDF-Vorschau', 'Receipts / PDF preview'], 'icon' => 'ticket', 'requires' => null],
            'admin_pricing_rules' => ['label' => ['Preisregeln', 'Pricing rules'], 'icon' => 'ticket', 'requires' => null],
            'admin_loyalty'       => ['label' => ['Treuepunkte', 'Loyalty'], 'icon' => 'star', 'requires' => null],
            'admin_loyalty_tiers' => ['label' => ['Treue-Stufen & Prämien', 'Loyalty tiers & rewards'], 'icon' => 'star', 'requires' => null],
            'admin_scan'          => ['label' => ['Ticket-Scan', 'Ticket scan'], 'icon' => 'ticket', 'requires' => null],
            'admin_accounting'    => ['label' => ['Buchungen / Rechnungswesen', 'Bookings / Accounting'], 'icon' => 'ticket', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'admin_users',
        'label'    => ['Administration — Benutzer & Rechte', 'Administration — Users & Permissions'],
        'requires' => null,
        'items'    => [
            'admin_panel'        => ['label' => ['Admin-Übersicht', 'Admin overview'], 'icon' => 'menu', 'requires' => null],
            'admin_users'        => ['label' => ['Benutzer & Mitarbeiter', 'Users & staff'], 'icon' => 'users', 'requires' => null],
            'admin_employees'    => ['label' => ['Mitarbeiterverwaltung', 'Staff management'], 'icon' => 'users', 'requires' => null],
            'admin_groups_roles' => ['label' => ['Gruppen & Rollen', 'Groups & roles'], 'icon' => 'users', 'requires' => null],
            'admin_iam'          => ['label' => ['Berechtigungs-Matrix', 'Permission matrix'], 'icon' => 'key', 'requires' => null],
            'admin_shifts'       => ['label' => ['Schichtplan', 'Shift schedule'], 'icon' => 'calendar', 'requires' => null],
            'admin_time_tracking' => ['label' => ['Zeiterfassung', 'Time tracking'], 'icon' => 'calendar', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'admin_system',
        'label'    => ['Administration — System & Infrastruktur', 'Administration — System & Infrastructure'],
        'requires' => null,
        'items'    => [
            'admin_system'            => [
                'label' => ['System & Split-Stack', 'System & split-stack'], 'icon' => 'menu', 'requires' => null,
            ],
            // Rev. 114: Device Registration — pending pairing requests, sequential IDs, live status.
            'admin_device_registration' => [
                'label' => ['Geräte-Registrierung', 'Device Registration'],
                'icon' => 'key',
                'requires' => 'devices.manage',
            ],
            'admin_sso'               => ['label' => ['SSO / Authentik', 'SSO / Authentik'], 'icon' => 'key', 'requires' => null],
            'admin_nextcloud'         => ['label' => ['Integrationen', 'Integrations'], 'icon' => 'key', 'requires' => null],
            'admin_external_links'    => ['label' => ['Externe Links', 'External links'], 'icon' => 'key', 'requires' => null],
            'admin_api_view'          => ['label' => ['Debug & System-Status', 'Debug & system status'], 'icon' => 'info', 'requires' => null],
            'admin_sim_containers'    => ['label' => ['Simulation & Test-Container', 'Simulation & test containers'], 'icon' => 'menu', 'requires' => null],
            'admin_setup'             => ['label' => ['Setup & Wiederherstellung', 'Setup & recovery'], 'icon' => 'info', 'requires' => null],
            'admin_module_config'     => ['label' => ['Modul-Konfiguration', 'Module configuration'], 'icon' => 'menu', 'requires' => null],
            'admin_erp_sync'          => ['label' => ['ERP-Sync', 'ERP sync'], 'icon' => 'key', 'requires' => null],
            'admin_accounting_config' => ['label' => ['Externe Buchhaltung', 'External accounting'], 'icon' => 'ticket', 'requires' => null],
        ],
    ],
    [
        'group_id' => 'admin_catalog',
        'label'    => ['Administration — Inhalte & Katalog', 'Administration — Content & Catalog'],
        'requires' => null,
        'items'    => [
            'admin_pos_config' => ['label' => ['Zahlungsmethoden', 'Payment methods'], 'icon' => 'ticket', 'requires' => null],
            'admin_templates'  => ['label' => ['Belegvorlagen', 'Receipt templates'], 'icon' => 'ticket', 'requires' => null],
            'admin_floors'     => ['label' => ['Sitzpläne & Raumskizzen', 'Seat plans & floor layouts'], 'icon' => 'map-pin', 'requires' => null],
            'admin_restaurant' => ['label' => ['Gastronomie-Katalog', 'Gastronomy catalog'], 'icon' => 'drink', 'requires' => null],
            'admin_bar'        => ['label' => ['Bar & Lounge', 'Bar & Lounge'], 'icon' => 'cocktail', 'requires' => null],
            'admin_guestbook'  => ['label' => ['Gästebuch / Rezensionen', 'Guestbook / Reviews'], 'icon' => 'mail', 'requires' => null],
            'admin_news'       => ['label' => ['News-CMS', 'News CMS'], 'icon' => 'mail', 'requires' => null],
            'admin_gallery'    => ['label' => ['Fotogalerie', 'Photo gallery'], 'icon' => 'image', 'requires' => null],
            // Rev. 108: Digital Signage admin — Kino-Display / Foyer-TV (Screens, Playlist, Live-Ops, Craft).
            'admin_signage'    => ['label' => ['Kino-Display (Signage)', 'Cinema display (signage)'], 'icon' => 'image', 'requires' => null],
            // Rev. 103/115: Galerie subcategories (VectorCraft, PhotoCraft).
            // Rev. 115 (audit fix F5): the duplicate gallery_vector_map entry was
            // removed — the single staffFree entry lives in the Start category.
            'gallery_vectorcraft' => [
                'label' => ['Galerie: VectorCraft', 'Gallery: VectorCraft'],
                'icon' => 'image', 'requires' => null,
            ],
            'gallery_photocraft'  => [
                'label' => ['Galerie: PhotoCraft', 'Gallery: PhotoCraft'],
                'icon' => 'image', 'requires' => null,
            ],
        ],
    ],
    [
        'group_id' => 'admin_ai',
        'label'    => ['Administration — KI & Logs', 'Administration — AI & Logs'],
        'requires' => null,
        'items'    => [
            'admin_ai'        => ['label' => ['KI & Agenten', 'AI & agents'], 'icon' => 'star', 'requires' => null],
            'admin_ai_chat'   => ['label' => ['KI-Chat-Verlauf', 'AI chat history'], 'icon' => 'sparkle', 'requires' => null],
            'admin_knowledge' => ['label' => ['Wissensbasis', 'Knowledge base'], 'icon' => 'info', 'requires' => null],
            'admin_webhooks'  => ['label' => ['Webhook-Queue', 'Webhook queue'], 'icon' => 'info', 'requires' => null],
            'admin_api'       => ['label' => ['API & Sync', 'API & Sync'], 'icon' => 'ticket', 'requires' => null],
            'admin_talk'      => ['label' => ['Nextcloud Talk', 'Nextcloud Talk'], 'icon' => 'phone', 'requires' => null],
        ],
    ],
    // Rev. 108: Cinema Marketing System (RBAC marketing.manage).
    [
        'group_id' => 'marketing',
        'label'    => ['Marketing', 'Marketing'],
        'requires' => 'marketing.manage',
        'items'    => [
            'admin_marketing'       => ['label' => ['Marketing-Dashboard', 'Marketing dashboard'], 'icon' => 'star', 'requires' => 'marketing.manage'],
            // Rev. 114: Display Configurator — individual display config + master rollout.
            'admin_display_config'  => [
                'label' => ['Display-Konfigurator', 'Display Configurator'],
                'icon' => 'image',
                'requires' => 'displays.configure',
            ],
            'admin_campaigns'       => ['label' => ['Kampagnen', 'Campaigns'], 'icon' => 'star', 'requires' => 'marketing.manage'],
            'admin_ads'             => ['label' => ['Anzeigen', 'Ads'], 'icon' => 'film', 'requires' => 'marketing.manage'],
            'admin_social_posts'    => ['label' => ['Social Media', 'Social media'], 'icon' => 'sparkle', 'requires' => 'marketing.manage'],
            'admin_email_campaigns' => ['label' => ['E-Mail-Kampagnen', 'Email campaigns'], 'icon' => 'ticket', 'requires' => 'marketing.manage'],
            'admin_messenger'       => ['label' => ['Messenger', 'Messenger'], 'icon' => 'phone', 'requires' => 'marketing.manage'],
            'admin_promo_codes'     => ['label' => ['Promo-Codes', 'Promo codes'], 'icon' => 'ticket', 'requires' => 'marketing.manage'],
            'admin_event_marketing' => ['label' => ['Event-Marketing', 'Event marketing'], 'icon' => 'calendar', 'requires' => 'marketing.manage'],
            'admin_template_editor' => ['label' => ['Template-Editor', 'Template editor'], 'icon' => 'menu', 'requires' => 'marketing.manage'],
            'admin_sim_marketing'   => ['label' => ['Marketing-Simulation', 'Marketing simulation'], 'icon' => 'star', 'requires' => 'marketing.manage'],
        ],
    ],
    // Rev. 108+: Facility management (RBAC facility.manage / maps.view).
    [
        'group_id' => 'facility',
        'label'    => ['Haustechnik', 'Facility'],
        'requires' => 'facility.manage',
        'items'    => [
            'admin_facility'    => ['label' => ['Haustechnik', 'Facility management'], 'icon' => 'info', 'requires' => 'facility.manage'],
            'admin_maintenance' => ['label' => ['Wartung', 'Maintenance'], 'icon' => 'info', 'requires' => 'maintenance.manage'],
            'admin_equipment'   => ['label' => ['Ausstattung', 'Equipment'], 'icon' => 'info', 'requires' => 'equipment.manage'],
            'admin_parking'     => ['label' => ['Parkplätze', 'Parking'], 'icon' => 'info', 'requires' => 'parking.manage'],
            // Rev. 109: merged "Geländeplan & Grundrisse" — one unified employee
            // view (outdoor grounds + UG -3 … 3. OG floor switching).
            'admin_site_map'    => ['label' => ['Geländeplan & Grundrisse', 'Site & floor plans'], 'icon' => 'cin', 'requires' => 'maps.view'],
        ],
    ],
    // Rev. 112: POS & Display Integrations — 1:n registry for POS terminals and
    // interactive/digital displays (kiosk lock, live preview, offline fallback).
    [
        'group_id' => 'pos_display',
        'label'    => ['POS & Display Integrationen', 'POS & Display Integrations'],
        'requires' => 'containers.manage',
        'items'    => [
            // Rev. 113 (follow-up): Kassensystem entry back in the menu (the POS
            // workspace route). The "Services & Launcher" entry stays as the
            // container link with SSO hand-off.
            'admin_pos'              => [
                'label'    => ['Kassensystem', 'Box office'],
                'icon'     => 'ticket',
                'requires' => null,
            ],
            // Rev. 114: the old Rev. 112 JSON-file registries (admin_pos_registry,
            // admin_display_registry) were superseded by the DB-backed pages:
            //   Device Registration  -> System & Infrastruktur group (admin_system)
            //   Display Configurator -> Marketing group (admin_display_config)
            // Routes stay registered for backward-compatible bookmarks.
        ],
    ],
];

// Legacy label-keyed shape for route ownership + RBAC visibility in
// includes/admin_panel_shell.php (any route listed here renders with the
// management sidebar).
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

// Rev. 95: the former trailing groups (Personal, Gastronomie, Kommunikation,
// Entwicklung & Simulation) and the obsolete "Externe Portale" entry remain
// consolidated above. "Services & Launcher" (admin_launcher) is the single
// config-driven launcher grid; obsolete admin_saas_links / admin_portale links
// no longer appear in the sidebar (routes remain for backward compatibility).
