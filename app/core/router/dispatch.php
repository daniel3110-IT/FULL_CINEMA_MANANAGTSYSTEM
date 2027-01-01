<?php

/**
 * Front-controller dispatch — Phase II router split (S1-005, extracted from index.php).
 * Expects enum Seite + seite_titel() loaded (see app/index.php bootstrap).
 */

declare(strict_types=1);

$appRoot = dirname(__DIR__, 2);

// Rev. 87: split-stack root landing — a bare "/" (no ?seite=) resolves to the
// container's own entry route instead of 404: admin → admin_panel, pos →
// admin_pos, control → cinema_control; public/monolith keep "home".
$roh     = isset($_GET['seite']) ? (string)$_GET['seite'] : modus_start_route();
// Rev. 30.1: legacy (German) route aliases – old bookmarks/links keep working
// after the English file/route rename (client order: English file names).
$altRouten = [
    'kinoprogramm' => 'program', 'saalplan' => 'seating_chart', 'reservierung' => 'reservation',
    'archiv' => 'archive',
    'auffuehrung' => 'screening', 'sitze' => 'seats', 'reserv_ticket' => 'reservation_ticket',
    'rezension_schreiben' => 'write_review', 'rezension_lesen' => 'reviews',
    'registrieren' => 'register', 'konto' => 'account', 'gutscheine' => 'vouchers',
    'kombi' => 'combo', 'barrierefreiheit' => 'accessibility', 'impressum' => 'imprint',
    'datenschutz' => 'privacy',
    // Rev. 84 (S2): public gastronomy route aliases.
    'restaurant' => 'gastronomie',
    // Rev. 84 (S3): public bar & lounge route alias.
    'lounge-bar' => 'bar',
    // Rev. 105: 'galerie' is now its own unified Gallery route (was an alias to
    // the photo gallery before); the photo gallery keeps its 'gallery' route.
    'admin_galerie' => 'admin_gallery',
    // Rev. 103: Galerie subcategory short aliases (Vector Map / VectorCraft / PhotoCraft).
    'vectormap' => 'gallery_vector_map', 'vectorcraft' => 'gallery_vectorcraft',
    'photocraft' => 'gallery_photocraft',
    'admin_filme_archiv' => 'admin_films_archive',
    'admin_films_archiv' => 'admin_films_archive',   // Rev. 70: legacy alias
    'admin_filme' => 'admin_films', 'admin_kinoplan' => 'admin_schedule',
    'admin_reservierungen' => 'admin_reservations', 'admin_benutzer' => 'admin_users',
    'admin_gaestebuch' => 'admin_guestbook', 'admin_gutscheine' => 'admin_vouchers',
    'admin_statistiken' => 'admin_statistics', 'admin_ki' => 'admin_ai',
    'admin_wissen' => 'admin_knowledge', 'admin_zeitplan' => 'admin_timeline',
    'admin_belege' => 'admin_receipts', 'admin_mitarbeiter' => 'admin_employees',
    // Rev. 48.7: legacy/alias routes for the renamed Admin-Interface dashboard
    // (old bookmarks/links keep working – router resolves them to admin_panel).
    'admin' => 'admin_panel', 'admin_interface' => 'admin_panel',
    'admin-interface' => 'admin_panel', 'management_interface' => 'admin_panel',
    'management-interface' => 'admin_panel',
    // Rev. 63: legacy/alias routes for the member center
    'mitgliederbereich' => 'member', 'cineclub' => 'member',
    // Rev. 101: legacy/alias routes for the employee profile page.
    // "Mein Konto" (my_account) and "Mein Profil" are ONE merged page now —
    // old bookmarks and the self-service forms keep landing on employee_profile.
    'profile' => 'employee_profile', 'mein_profil' => 'employee_profile',
    'my_account' => 'employee_profile', 'mein_konto' => 'employee_profile',
    // Rev. 65 (OT-003): collection/classics public aliases removed together with
    // the public routes — managed exclusively in the Filmarchiv.
];
if (isset($altRouten[$roh])) {
    $roh = $altRouten[$roh];
}
// Rev. 42 (F-COD-01): Required by admin_panel_shell.php – was never assigned
$panelAktiv = $roh;
$seite   = Seite::tryFrom($roh);   // null bei unbekannten Werten → 404
$gueltig = $seite !== null;
// Rev. 83 (ADR-Rev83-01): per-container route allowlist (CINEHAUS_APP_MODE).
// 'all' (default) enforces nothing; public/admin/pos/control serve their scope only.
if ($gueltig && !modus_erlaubt_route($roh)) {
    $gueltig = false;
}
// Rev. 39 (I-02): expose the current route for the RBAC mapping in auth.php.
$GLOBALS['CINEHAUS_SEITE'] = $gueltig ? $seite->value : '';
// Rev. 46 (K-3): central route guard for ALL routes BEFORE any output
// (Single Source of Truth: seiten_recht_map(); unbekannte admin_*-Routen → 403).
if ($gueltig) {
    route_guard($roh);
}
// Rev. 113 (wave refactor_media_data_separation, Slice P5): extension-module
// route gate — routes of a DEACTIVATED module answer 404 (module_registry.php).
// Active only when the `modules` table exists (legacy DBs keep full access).
if ($gueltig && is_file($appRoot . '/modules/module_registry.php')) {
    require_once $appRoot . '/modules/module_registry.php';
    if (module_db_rows() !== [] && !module_route_allowed($roh)) {
        $gueltig = false;
    }
}
// Rev. 41: current route for layout/active states (header, admin panel).
$aktiv = $gueltig ? $seite->value : '';

// Rev. 58 (perf): panel/HTML responses are live data — never cached by the
// browser (static assets use ?v=filemtime instead, Rev. 57).
if ($gueltig && (str_starts_with($roh, 'admin_') || $roh === 'management'
                 || $roh === 'my_account' || $roh === 'employee_profile')) {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}

http_response_code($gueltig ? 200 : 404);
$titel = $gueltig ? seite_titel($seite) : 'Seite nicht gefunden – CINEHAUS';

// Buffer output so pages can redirect via umleitung()/header(),
// even when markup has already been sent.
ob_start();

// Logout runs BEFORE the layout so a real HTTP redirect is possible.
if ($gueltig && $seite === Seite::Logout) {
    include $appRoot . '/pages/logout.php';   // leitet per umleitung() um und exitet
}

// AI chat endpoints (Rev. 9/10, P12): pure JSON without page layout – end the request.
if ($gueltig && ($roh === 'chat_status' || $roh === 'chat_send' || $roh === 'chat_kontakt'
                 || $roh === 'chat_vorschlaege')) {
    include $appRoot . '/pages/chat_endpoint.php';
    exit;
}

// Rev. 84 (S6d): management AI chat endpoints — pure JSON, RBAC-gated inside
// the controller (management-only; zero context for other roles).
if ($gueltig && ($roh === 'chat_mgmt_send' || $roh === 'chat_mgmt_status')) {
    include $appRoot . '/pages/chat_mgmt_endpoint.php';
    exit;
}

// Rev. 72 (Slice 3): LDAP SSO bridge endpoints — pure JSON/redirect, no layout.
if ($gueltig && $roh === 'sso') {
    include $appRoot . '/pages/sso.php';
    exit;
}

// Rev. 82: Authentik OIDC callback — pure redirect/error page, no layout.
if ($gueltig && $roh === 'sso_callback') {
    include $appRoot . '/pages/sso_callback.php';
    exit;
}

// Rev. 68 (Slice 1): Kassensystem JSON API (AJAX: showtimes, seatmap, prices) —
// dispatched BEFORE the layout so the response is pure JSON (no HTML output).
if ($gueltig && $roh === 'admin_pos' && isset($_GET['api'])) {
    include $appRoot . '/pages/admin_pos_api.php';
    exit;
}

// Rev. 68 (Slice 2): accounting CSV export — dispatched BEFORE the layout so
// the response is a pure CSV download (no HTML around it).
// Rev. 72 (Slice 6): + ?export=buchungen (filtered unified bookings CSV).
if ($gueltig && $roh === 'admin_accounting' && (isset($_GET['csv']) || isset($_GET['export']))) {
    include $appRoot . '/pages/admin_accounting.php';
    exit;
}

// Rev. 72 (Slice 5): statistics CSV export — pure CSV before the shell.
if ($gueltig && $roh === 'admin_statistics' && isset($_GET['csv'])) {
    include $appRoot . '/pages/admin_statistics.php';
    exit;
}

// Rev. 102 (Slice 3): "Mein Profil" modal — AJAX body fragment (pure HTML,
// no layout/shell). Same controller + validation as the full profile page.
if ($gueltig && $roh === 'employee_profile' && isset($_GET['modal'])) {
    include $appRoot . '/pages/employee_profile_modal.php';
    exit;
}

// Rev. 102 (Slice 5): Simulation & Test Container JSON API (logs/status) —
// dispatched before the layout so the response is pure JSON. Server-side RBAC
// (containers.manage) is enforced inside the included page.
if ($gueltig && $roh === 'admin_sim_containers' && isset($_GET['api'])) {
    include $appRoot . '/pages/admin_sim_containers_api.php';
    exit;
}

// Rev. 107: public localized RSS feed (raw XML, no layout, no auth).
if ($gueltig && $roh === 'news_rss') {
    include $appRoot . '/pages/news_rss.php';
    exit;
}

// Rev. 107: public unauthenticated Digital Signage API (JSON, no layout).
if ($gueltig && $roh === 'api_public_display') {
    include $appRoot . '/pages/api_public_display.php';
    exit;
}

// Rev. 107: standalone zero-auth kiosk display shell (own HTML document, no
// header/nav/footer) — /display (and ?seite=display).
if ($gueltig && $roh === 'display') {
    include $appRoot . '/pages/display.php';
    exit;
}

// Rev. 114: standalone zero-auth POS terminal pairing shell (/pos).
if ($gueltig && $roh === 'pos') {
    include $appRoot . '/pages/pos.php';
    exit;
}

// Rev. 114: PUBLIC device JSON API (register/status/heartbeat/config) —
// dispatched before the layout so the response is pure JSON, no token.
if ($gueltig && $roh === 'api_device_public') {
    include $appRoot . '/pages/api_device_public.php';
    exit;
}

// Rev. 107: protected signage JSON API (screens/pairing/playlist/live ops).
if ($gueltig && $roh === 'admin_signage' && isset($_GET['api'])) {
    include $appRoot . '/pages/admin_signage_api.php';
    exit;
}

// Rev. 107: protected VectorCraft & PhotoCraft generator JSON API.
if ($gueltig && $roh === 'admin_craft') {
    include $appRoot . '/pages/admin_craft_api.php';
    exit;
}

// Rev. 120 (F-035): Gastronomie Management JSON APIs (KDS / inventory / POS
// handoff) — dispatched before the layout so the responses are pure JSON.
// The RBAC checks (gastro.manage / gastro.admin / pos.use) run inside the
// module controllers.
if ($gueltig && in_array($roh, ['gastro_kds_api', 'gastro_inventory_api', 'gastro_pos_handoff_api'], true)) {
    include $appRoot . '/pages/' . $roh . '.php';
    exit;
}

// Phase II F-158: public health probe — pure JSON, no layout, no auth.
if ($gueltig && $roh === 'health') {
    include $appRoot . '/pages/health.php';
    exit;
}

// Navigation im Header anzeigen; reine Teilseiten brauchen kein eigenes Layout.
$navigation = true;

// Rev. 48.6 / Rev. 60A: the standalone Kassensystem views (sale + receipt print)
// are their own web-app views — no public site navigation, no Admin-Interface shell.
// Rev. 97: + standalone customer kiosk (fullscreen, no admin controls).
if ($roh === 'admin_pos' || $roh === 'admin_pos_bon' || $roh === 'kiosk') {
    $navigation = false;
}

// Rev. 38: admin subpages are embedded in the panel shell.
// Shell wrapper for all panel routes except: admin_panel (the dashboard itself),
// admin_containers (Dev-Separate-Seite), admin_pos (Rev. 48.6: standalone POS
// window) sowie JSON-Endpunkte.
// Rev. 57: admin_timeline, admin_statistics and the management landing page
// (`management`) now also run through the shell — management and
// admin interface thus share layout, sidebar mechanics and routing.
$adminShellRoutes = [
    'admin_films', 'admin_schedule', 'admin_specials',
    'admin_reservations', 'admin_vouchers', 'admin_receipts',
    'admin_snacks', 'admin_employees', 'admin_users',
    'admin_guestbook', 'admin_news',
    'admin_system', 'admin_ai', 'admin_knowledge',
    'admin_api', 'admin_nextcloud', 'admin_api_view',
    'admin_gallery',
    // Rev. 103: Galerie subcategories (Vector Map, VectorCraft, PhotoCraft) in the panel shell.
    'gallery_vector_map', 'gallery_vectorcraft', 'gallery_photocraft',
    'admin_films_archive',
    'admin_pricing_rules',
    'admin_loyalty',
    'admin_loyalty_tiers',
    'admin_collections',
    'admin_webhooks',
    'admin_scan',
    'admin_pos_config',
    'admin_external_links',
    'admin_saas_links',
    'admin_portale',   // Rev. 72 (Slice 2): Externe Portale (Management, LDAP-only)
    'admin_timeline',
    'admin_statistics',
    'management',
    'facility_map',
    'admin_accounting',
    // Rev. 73: time tracking + external accounting config render in the panel shell.
    'admin_time_tracking',
    'admin_accounting_config',
    'admin_sso',   // Rev. 82: SSO / Authentik configuration (mgmt-only)
    'admin_erp_sync',   // Rev. 83 (S17): ERP sync monitor (Website-Admin, webadmin-only)
    'admin_shifts',   // Rev. 83 (S20): shift scheduling (internal management)
    'admin_setup',   // Rev. 83 (S21): operator setup & demo-data wizard (Website-Admin)
    'admin_restaurant',   // Rev. 84 (S2c): gastronomy & restaurant management
    'admin_bar',   // Rev. 84 (S3c): bar & lounge management
    'admin_floors',   // Rev. 84 (S5d): multi-floor & zone operations board
    'admin_gastro_control',   // Rev. 120 (F-035): Gastronomie Management Control Center
    'admin_talk',   // Rev. 84 (S6b): Nextcloud Talk rooms (optional integration)
    'admin_ai_chat',   // Rev. 84 (S6d): embedded management AI chat (mgmt-only)
    // Rev. 89: Management Center modules in the unified panel shell.
    'my_account',            // employee self-service hub (Mein Konto)
    'employee_profile',      // Rev. 101: comprehensive employee profile page
    'admin_launcher',        // unified app launcher (RBAC-filtered deep-links)
    'admin_sim_containers',  // Simulation & Test Containers (admins only)
    // Rev. 94: dark-mode Groups & Roles manager.
    'admin_groups_roles',
    // Rev. 107: Digital Signage admin (screens, pairing, playlist, live ops).
    'admin_signage',
    // Rev. 108: Cinema Marketing System + facility management in the panel shell.
    'admin_marketing', 'admin_campaigns', 'admin_ads', 'admin_social_posts',
    'admin_email_campaigns', 'admin_messenger', 'admin_promo_codes',
    'admin_template_editor', 'admin_sim_marketing', 'admin_event_marketing',
    'admin_facility', 'admin_maintenance', 'admin_equipment', 'admin_parking',
    'admin_site_map', 'admin_floor_plans',
    // Rev. 112: POS & Display 1:n registries.
    'admin_pos_registry', 'admin_display_registry',
    // Rev. 113 (Slice P5): extension modules on/off.
    'admin_module_config',
    // Rev. 114: Device Registration + Display Configurator in the panel shell.
    'admin_device_registration', 'admin_display_config',
    // Rev. F069: dynamic hall & venue management (halls.manage).
    'admin_halls',
    // Rev. 122 (Roadmap 04, F-103..F-136): Integration / IAM / ERP / Mail admin.
    'admin_integrations', 'admin_dolibarr_sync', 'admin_invoiceninja_sync',
    'admin_mail_templates', 'admin_mail_outbox', 'admin_iam_roles',
    'admin_sso_telemetry', 'admin_nc_status', 'admin_fanshop_mirror',
    'admin_invoice_trigger', 'admin_mailbox_lifecycle', 'admin_erp_cache',
    'admin_device_tokens',
];
$inAdminShell = $gueltig && in_array($roh, $adminShellRoutes, true);

if ($inAdminShell) {
    // Rev. 46 (K-3): auth runs centrally via route_guard() (above) – layout only here.
    include $appRoot . '/includes/header.php';
    include $appRoot . '/includes/admin_panel_shell.php';
} else {
    include $appRoot . '/includes/header.php';

    if ($gueltig) {
        include $appRoot . '/pages/' . $roh . '.php';
    } else {
        echo '<section class="ch-stack"><h1 class="ch-title">404 – Seite nicht gefunden</h1>'
           . '<p><a href="' . e(seite('home')) . '">Zurück zur Startseite</a></p></section>';
    }
}

include $appRoot . '/includes/footer.php';

ob_end_flush();
