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

// Rev. 45 (G3-09): labels run through __t() (German/English).
$managementGruppen = [
    __t('Start', 'Start') => [
        'management' => [__t('Management Center', 'Management Center'), 'menu'],
        // Rev. 89: "Mein Konto" employee self-service hub + unified app launcher.
        'my_account'     => [__t('Mein Konto', 'My Account'), 'user'],
        'admin_launcher' => [__t('Services & Launcher', 'Services & launcher'), 'key'],
        'admin_pos'  => [__t('Kassensystem', 'Box office system'), 'ticket'],
    ],
    // Rev. 57: Statistiken is a dedicated Management-Interface page again
    // (own sidebar entry instead of an anchor on the landing page).
    // Rev. 66 (Slice 3): "Kennzahlen & Statistiken" moved from the landing
    // page into the Auswertung section (label updated accordingly).
    __t('Auswertung', 'Reporting') => [
        'admin_statistics' => [__t('Kennzahlen & Statistiken', 'Key figures & statistics'), 'star'],
    ],
    // Area 2: Filmprogramm & Kinoplan
    __t('Programmierung', 'Programming') => [
        'admin_films'        => [__t('Filme', 'Films'), 'film'],
        'admin_films_archive' => [__t('Filmarchiv', 'Film archive'), 'film'],
        // Rev. 58: merged cinema programme + screening schedule page; the legacy
        // route admin_timeline redirects here (#zeitplan anchor).
        'admin_schedule'     => [__t('Kinoplan & Zeitplan', 'Cinema schedule & timeline'), 'calendar'],
        'admin_specials'     => [__t('Specials, Deals & Events', 'Specials, Deals & Events'), 'star'],
        // Rev. 66 (Slice 4): Film-Kollektionen are managed inside the Filmarchiv
        // page (filter/categorisation + collection management) — the standalone
        // nav entry was removed. The route admin_collections stays for compat.
    ],
    // Area 3: Reservierungen & Besuchenden-Service (+ sales tooling)
    __t('Vertrieb & Kasse', 'Sales & Box office') => [
        'admin_reservations'  => [__t('Reservierungen', 'Reservations'), 'seat'],
        'admin_vouchers'      => [__t('Gutscheine', 'Vouchers'), 'gift'],
        'admin_snacks'        => [__t('Snacks & Getränke', 'Snacks & Drinks'), 'popcorn'],
        'admin_receipts'      => [__t('Belege / PDF-Vorschau', 'Receipts / PDF preview'), 'ticket'],
        'admin_pricing_rules' => [__t('Preisregeln', 'Pricing rules'), 'ticket'],
        'admin_loyalty'       => [__t('Treuepunkte', 'Loyalty'), 'star'],
        'admin_loyalty_tiers' => [__t('Treue-Stufen & Prämien', 'Loyalty tiers & rewards'), 'star'],
        'admin_scan'          => [__t('Ticket-Scan', 'Ticket scan'), 'ticket'],
    ],
    // Area 4: News / Kommunikation
    __t('Inhalte & Community', 'Content & Community') => [
        'admin_guestbook'    => [__t('Gästebuch / Rezensionen', 'Guestbook / Reviews'), 'mail'],
        'admin_news'         => [__t('News-CMS', 'News CMS'), 'mail'],
        'admin_gallery'      => [__t('Fotogalerie', 'Photo gallery'), 'image'],
    ],
    // Rev. 67 (WP3): accounting — Tagesabschluss & Kassenbuch moved out of the
    // POS; visible only for Admin / Buchhaltung (role-filtered in the shell,
    // server-side guarded by seiten_recht_map()['admin_accounting']).
    __t('Buchhaltung', 'Accounting') => [
        'admin_accounting' => [__t('Buchungen / Rechnungswesen', 'Bookings / Accounting'), 'ticket'],
    ],
    // Rev. 80: employee time tracking moved to "Mein Konto" (account page tab,
    // staff & admins only). The admin_time_tracking route stays reachable for
    // accounting context but has no Management-Interface nav entry anymore.
    // Rev. 60B: external SaaS systems (links gated by group / role).
    __t('Externe Systeme', 'External systems') => [
        'admin_saas_links' => [__t('Externe Systeme', 'External systems'), 'key'],
    ],
];

// Rev. 72 (Slice 2): "Externe Portale" — relocated from the Admin-Interface
// (was the "Nextcloud-Portal (Rev. 33 – ohne Medienbruch)" block). STRICT
// VISIBILITY RULE: the group is shown ONLY for LDAP-authenticated accounts
// (Benutzer.AuthQuelle = 'ldap'); local/non-LDAP users never see the entry.
// The page itself re-checks the rule server-side (controllers/admin_portale.php).
require_once __DIR__ . '/externe_portale.php';
if (ist_ldap_benutzer()) {
    $managementGruppen[__t('Externe Portale', 'External portals')] = [
        'admin_portale' => [__t('Externe Portale', 'External portals'), 'key'],
    ];
}

// Rev. 83 (S20, ADR-04b): shift scheduling re-added — internal management
// (admin_shifts is in management_nav → Management sidebar; staff RBAC).
$managementGruppen[__t('Personal', 'Staff')] = [
    'admin_shifts' => [__t('Schichtplan', 'Shift schedule'), 'calendar'],
    // Rev. 84 (S5d): multi-floor & zone operations board (floors.view).
    'admin_floors' => [__t('Etagen-Board', 'Floor board'), 'map-pin'],
];

// Rev. 84 (S2c): gastronomy & restaurant management (restaurant.manage).
$managementGruppen[__t('Gastronomie', 'Gastronomy')] = [
    'admin_restaurant' => [__t('Restaurant & Menüs', 'Restaurant & menus'), 'drink'],
    // Rev. 84 (S3c): bar & lounge management (bar.manage).
    'admin_bar'        => [__t('Bar & Lounge', 'Bar & Lounge'), 'cocktail'],
];

// Rev. 84 (S6): communication & management AI (talk.use / ai.manage).
$managementGruppen[__t('Kommunikation', 'Communication')] = [
    'admin_talk'    => [__t('Nextcloud Talk', 'Nextcloud Talk'), 'phone'],
    'admin_ai_chat' => [__t('Management-KI', 'Management AI'), 'sparkle'],
];

// Rev. 89: Simulation & Test Containers subpage — strictly restricted to
// super_admin / authorised admin roles (containers.manage; no employee role
// holds the permission, the sidebar filter hides it for everyone else).
$managementGruppen[__t('Entwicklung & Simulation', 'Development & Simulation')] = [
    'admin_sim_containers' => [
        __t('Simulation & Test-Container', 'Simulation & test containers'),
        'menu',
    ],
];
