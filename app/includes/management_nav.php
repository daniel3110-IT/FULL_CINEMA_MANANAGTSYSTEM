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
            'admin_launcher' => ['label' => ['Services & Launcher', 'Services & Launcher'], 'icon' => 'key', 'requires' => null],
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
            'admin_system'            => ['label' => ['System & Split-Stack', 'System & split-stack'], 'icon' => 'menu', 'requires' => null],
            'admin_sso'               => ['label' => ['SSO / Authentik', 'SSO / Authentik'], 'icon' => 'key', 'requires' => null],
            'admin_nextcloud'         => ['label' => ['Integrationen', 'Integrations'], 'icon' => 'key', 'requires' => null],
            'admin_external_links'    => ['label' => ['Externe Links', 'External links'], 'icon' => 'key', 'requires' => null],
            'admin_api_view'          => ['label' => ['Debug & System-Status', 'Debug & system status'], 'icon' => 'info', 'requires' => null],
            'admin_sim_containers'    => ['label' => ['Simulation & Test-Container', 'Simulation & test containers'], 'icon' => 'menu', 'requires' => null],
            'admin_setup'             => ['label' => ['Setup & Wiederherstellung', 'Setup & recovery'], 'icon' => 'info', 'requires' => null],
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
            // Rev. 103: Galerie subcategories (Vector Map, VectorCraft, PhotoCraft).
            'gallery_vector_map'  => [
                'label' => ['Galerie: Lageplan (Vector Map)', 'Gallery: map (Vector Map)'],
                'icon' => 'map-pin', 'requires' => null,
            ],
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
