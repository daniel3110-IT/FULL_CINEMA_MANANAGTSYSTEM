<?php

/**
 * RBAC permission map + checks (Phase II S1-006, split from auth.php).
 * Single source of truth: seiten_recht_map() — fail-closed default-deny.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Rev. 39 (§6.2/§6.4, T-403): RBAC – global admin + 8 roles (1..n per employee)
//
// R-1: Rolle 'mgmt' = global admin → every permission (short-circuit).
// R-2: an employee holds 1..n roles; permissions are the UNION.
// R-3: customers ('kunde') never get roles.
// R-4: legacy enum stays: mgmt ⇔ admin, mitarbeiter ⇔ ≥ 1 role.
// ---------------------------------------------------------------------------

/**
 * Page → permission map (single source of truth, Rev. 46 K-3).
 * Enforced centrally by route_guard() in the front controller BEFORE any
 * output: mapped admin routes need role 'mgmt' OR the mapped permission;
 * admin_* routes NOT listed here are denied by default (fail-closed).
 * @return array<string,string>
 */
function seiten_recht_map(): array
{
    return [
        'admin_panel'        => 'dashboard.view',
        // Rev. 60A: standalone Kassensystem – the boxoffice_sales role holds pos.use.
        'admin_pos'          => 'pos.use',
        'admin_pos_bon'      => 'pos.use',
        'kiosk'              => 'pos.use',
        'admin_pos_config'   => 'pos.manage',
        // Rev. 60B: external SaaS links (admin CRUD + management view).
        'admin_external_links' => 'links.manage',
        'admin_saas_links'     => 'links.use',
        // Rev. 72 (Slice 2): "Externe Portale" (Management; additionally gated
        // to LDAP accounts in controllers/admin_portale.php + management_nav.php).
        'admin_portale'        => 'links.use',
        // Rev. 67 (WP3): accounting subpage (Tagesabschluss + Kassenbuch) —
        // reachable for Admin (mgmt short-circuit) or Buchhaltung (accounting.view).
        'admin_accounting'     => 'accounting.view',
        // Rev. 73: employee time tracking (Management-Interface, self + manage)
        // and external accounting configuration (Admin, mgmt-only).
        'admin_time_tracking'     => 'timetracking.view',
        'admin_accounting_config' => 'accounting.manage',
        'management'         => 'management.view',
        'admin_statistics'   => 'stats.view',
        'admin_employees'    => 'employees.manage',
        'admin_users'        => 'employees.view',
        'admin_guestbook'    => 'guestbook.moderate',
        'admin_films'        => 'films.manage',
        'admin_schedule'     => 'screenings.manage',
        'admin_timeline'     => 'planner.gantt',
        'admin_reservations' => 'bookings.view',
        'admin_news'         => 'news.manage',
        'admin_specials'     => 'specials.manage',
        'admin_snacks'       => 'snacks.manage',
        'admin_vouchers'     => 'vouchers.redeem',
        'admin_receipts'     => 'receipts.preview',
        // G5-02 (C-04): previously missing admin routes
        'admin_system'       => 'system.manage',
        'admin_ai'           => 'ai.manage',
        'admin_knowledge'    => 'knowledge.manage',
        'admin_api'          => 'api.manage',
        'admin_api_view'     => 'api.manage',
        'admin_nextcloud'    => 'nextcloud.manage',
        // Rev. 58: admin_containers is DEPRECATED (route kept for compatibility;
        // no navigation entry in admin_nav.php / management_nav.php anymore).
        'admin_containers'   => 'containers.view',
        // Rev. 48 (M1): photo gallery CRUD (mgmt) – new permission key, fail-closed
        'admin_gallery'      => 'gallery.manage',
        // Rev. 103: Galerie subcategories (Vector Map, VectorCraft, PhotoCraft).
        // Rev. 108+: gallery_vector_map was the unified staff map (no mapping).
        // Rev. 116: it is the "Marketing → Inhalte → Galerie: Lageplan" route
        // again (gallery.manage); the every-employee map is Start & Live →
        // facility_map (unmapped here, controller guard requireRolle('mitarbeiter')).
        'gallery_vector_map'   => 'gallery.manage',
        'gallery_vectorcraft'  => 'gallery.manage',
        'gallery_photocraft'   => 'gallery.manage',
        'admin_films_archive' => 'films.manage',
        // Rev. 53: SaaS extension admin pages (mgmt-only rights, fail-closed)
        'admin_pricing_rules' => 'pricing.manage',
        'admin_loyalty'       => 'loyalty.manage',
        'admin_loyalty_tiers' => 'loyalty.manage',
        'admin_collections'   => 'films.manage',
        'admin_webhooks'      => 'webhooks.manage',
        'admin_scan'          => 'tickets.scan',
        // Rev. 82: SSO / Authentik configuration (mgmt-only; global-admin short-circuit).
        'admin_sso'           => 'sso.manage',
        'admin_erp_sync'      => 'erp.manage',   // Rev. 83 (S17): ERP sync monitor
        'admin_shifts'        => 'employees.manage',   // Rev. 83 (S20): shift scheduling (internal mgmt)
        'admin_restaurant'    => 'restaurant.manage',  // Rev. 84 (S2c): gastronomy & restaurant mgmt
        'admin_bar'           => 'bar.manage',         // Rev. 84 (S3c): bar & lounge management
        'admin_floors'        => 'floors.view',        // Rev. 84 (S5d): operations board
        // Rev. 120 (F-035): Gastronomie Management Control Center extension.
        'admin_gastro_control'   => 'gastro.manage',   // floor / KDS / pickup control center
        'gastro_kds_api'         => 'gastro.manage',   // KDS-lite JSON queue
        'gastro_inventory_api'   => 'gastro.admin',    // recipes, stock & costing master data
        'gastro_pos_handoff_api' => 'pos.use',         // table -> POS quick-basket handover
        'admin_talk'          => 'talk.use',           // Rev. 84 (S6b): Nextcloud Talk rooms
        'admin_ai_chat'       => 'ai.manage',          // Rev. 84 (S6d): management AI (mgmt only)
        'admin_setup'         => 'system.manage',   // Rev. 83 (S21): operator setup wizard
        'admin_module_config' => 'system.manage',   // Rev. 113 (Slice P5): extension modules on/off
        // Rev. 71: standalone Cinema Control Center — mgmt-only by design
        // (no employee role holds 'cinema_control'; global-admin short-circuit).
        'cinema_control'      => 'cinema_control',
        // Rev. 85 (S3/S9): new management modules (fail-closed; permissions seeded to roles).
        'admin_iam'           => 'iam.manage',
        'admin_services'      => 'services.manage',
        'admin_fanshop'       => 'fanshop.manage',
        'admin_templates'     => 'templates.manage',
        'admin_halltech'      => 'halltech.manage',
        'admin_imdb'          => 'imdb.manage',
        'admin_organizations' => 'organization.manage',
        // Rev. 89: Management Center modules — "Mein Konto" self-service hub,
        // unified app launcher and the Simulation & Test Containers subpage.
        // (Fail-closed: mgmt short-circuits; employees need the permission.)
        'my_account'           => 'account.self',
        // Rev. 101: dedicated employee profile page (staff self-service; the
        // controller pins non-mgmt users to their own member_id).
        'employee_profile'     => 'account.self',
        'admin_launcher'       => 'launcher.use',
        'admin_sim_containers' => 'containers.manage',
        // Rev. 94: dark-mode Groups & Roles manager (IAM permission, mgmt short-circuit).
        'admin_groups_roles'   => 'iam.manage',
        // Rev. 107: Digital Signage admin + VectorCraft/PhotoCraft generator API.
        'admin_signage'        => 'signage.manage',
        'admin_craft'          => 'craft.generate',
        // Rev. 108: Cinema Marketing System routes (fail-closed, marketing.manage).
        'admin_marketing'        => 'marketing.manage',
        'admin_campaigns'        => 'marketing.manage',
        'admin_ads'              => 'marketing.manage',
        'admin_social_posts'     => 'marketing.manage',
        'admin_email_campaigns'  => 'marketing.manage',
        'admin_messenger'        => 'marketing.manage',
        'admin_promo_codes'      => 'marketing.manage',
        'admin_template_editor'  => 'marketing.manage',
        'admin_sim_marketing'    => 'marketing.manage',
        'admin_event_marketing'  => 'marketing.manage',
        // Rev. 108+: facility management routes.
        'admin_facility'         => 'facility.manage',
        'admin_maintenance'      => 'maintenance.manage',
        'admin_equipment'        => 'equipment.manage',
        'admin_parking'          => 'parking.manage',
        'admin_site_map'         => 'maps.view',
        'admin_floor_plans'      => 'maps.view',
        // Rev. 112: POS & Display 1:n registries (fail-closed, containers.manage).
        'admin_pos_registry'     => 'containers.manage',
        'admin_display_registry' => 'containers.manage',
        // Rev. 114: Device Registration + Display Configurator (fail-closed).
        'admin_device_registration' => 'devices.manage',
        'admin_display_config'      => 'displays.configure',
        // Rev. F069: dynamic hall & venue management (fail-closed, halls.manage).
        'admin_halls'               => 'halls.manage',
        // Rev. 122 (Roadmap 04, F-103..F-136): Integration / IAM / ERP / Mail admin.
        'admin_integrations'        => 'system.manage',   // F-119
        'admin_dolibarr_sync'       => 'erp.manage',      // F-110
        'admin_invoiceninja_sync'   => 'erp.manage',      // F-112
        'admin_mail_templates'      => 'mail.manage',     // F-115
        'admin_mail_outbox'         => 'mail.manage',     // F-116
        'admin_iam_roles'           => 'iam.manage',      // F-103
        'admin_sso_telemetry'       => 'sso.manage',      // F-106
        'admin_nc_status'           => 'nextcloud.manage',// F-107
        'admin_fanshop_mirror'      => 'erp.manage',      // F-111
        'admin_invoice_trigger'     => 'erp.manage',      // F-113
        'admin_mailbox_lifecycle'   => 'mail.manage',     // F-114
        'admin_erp_cache'           => 'erp.manage',      // F-118
        'admin_device_tokens'       => 'api.manage',      // F-131
    ];
}

/**
 * Permission set of an employee (JOIN MitarbeiterRolle → RolleRecht).
 * @return array<string,true>
 */
function rechte_laden(int $benutzerId): array
{
    static $cache = [];
    if (isset($cache[$benutzerId])) {
        return $cache[$benutzerId];
    }
    $rechte = [];
    try {
        // Rev. 85 (S5): permission union = role permissions UNION inherited
        // department permissions (roles ∪ departments, D-85-05).
        $stmt = pdo()->prepare(
            'SELECT DISTINCT rr.permission
             FROM member_roles mr
             JOIN role_permissions rr ON rr.role_id = mr.role_id
             WHERE mr.member_id = ?
             UNION
             SELECT DISTINCT dr.permission
             FROM member_roles mr
             JOIN roles pr ON pr.role_id = mr.role_id
             JOIN department_permissions dr ON dr.department_id = pr.department_id
             WHERE mr.member_id = ?'
        );
        $stmt->execute([$benutzerId, $benutzerId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
            $rechte[(string)$zeile['permission']] = true;
        }
    } catch (Throwable) {
        // Table missing (older DB) → empty set; core stays usable.
    }
    return $cache[$benutzerId] = $rechte;
}

/** Does the current user have the permission? (R-1 short-circuit for mgmt) */
function hat_recht(string $recht): bool
{
    $b = benutzer();
    if ($b === null) {
        return false;
    }
    if ((string)$b['role'] === 'mgmt') {
        return true;
    }
    return isset(rechte_laden((int)$b['member_id'])[$recht]);
}

/**
 * Rev. 71: may the current user write? External auditors (`auditor.readonly`,
 * accounting role 8) get render-only pages — write handlers check this helper
 * in addition to their own permission and reject POSTs with 403.
 */
function darf_schreiben(): bool
{
    if (hat_rolle('mgmt')) {
        return true;
    }
    return !hat_recht('auditor.readonly');
}

/** Role(s) of the user as a key list (for admin_employees). @return list<string> */
function benutzer_rollen(int $benutzerId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT pr.key_name FROM member_roles mr
             JOIN roles pr ON pr.role_id = mr.role_id
             WHERE mr.member_id = ? ORDER BY pr.sort_order'
        );
        $stmt->execute([$benutzerId]);
        return array_map(
            static fn(array $z): string => (string)$z['key_name'],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    } catch (Throwable) {
        return [];
    }
}

/** Permission of the CURRENT route (via $GLOBALS['CINEHAUS_SEITE']). */
function seiten_recht_aktuell(): ?string
{
    $seite = (string)($GLOBALS['CINEHAUS_SEITE'] ?? '');
    return $seite !== '' ? (seiten_recht_map()[$seite] ?? null) : null;
}

/** 403 UX like requireRolle(), but for a single permission. */
function requireRecht(string $recht): void
{
    if (hat_recht($recht)) {
        return;
    }
    http_response_code(403);
    // Rev. 94: ch-forbidden centers the authenticated 403 notice in the viewport.
    echo '<main class="ch-container ch-stack ch-forbidden">'
       . '<h1>Zugriff verweigert (403)</h1>'
       . '<p>Diese Seite benötigt das Recht <strong>' . e($recht) . '</strong>.</p>'
       . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('login')) . '">Anmelden</a> '
       . '<a class="ch-btn" href="' . e(seite('home')) . '">Zur Startseite</a></p>'
       . '</main>';
    exit;
}

/**
 * Gatekeeper for protected pages: without a matching role → 403 + notice.
 * Call at the top of the page; aborts execution.
 */
function requireRolle(string $rolle): void
{
    if (hat_rolle($rolle)) {
        return;
    }
    // Rev. 39 (I-02): pages with RBAC mapping may be accessed via
    // ihr Recht erreichbar sein (z. B. Kasse → admin_reservations).
    if ($rolle === 'mgmt') {
        $recht = seiten_recht_aktuell();
        if ($recht !== null && hat_recht($recht)) {
            return;
        }
    }
    http_response_code(403);
    // Rev. 52 (Q-1): toter Ternary – beide Zweige waren identisch.
    // Rev. 94: ch-forbidden centers the authenticated 403 notice in the viewport.
    $ziel = seite('login');
    echo '<main class="ch-container ch-stack ch-forbidden">'
       . '<h1>Zugriff verweigert (403)</h1>'
       . '<p>Diese Seite benötigt die Rolle <strong>' . e($rolle) . '</strong>.</p>'
       . '<p><a class="ch-btn ch-btn--primary" href="' . e($ziel) . '">Anmelden</a> '
       . '<a class="ch-btn" href="' . e(seite('home')) . '">Zur Startseite</a></p>'
       . '</main>';
    exit;
}
