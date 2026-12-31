<?php

/**
 * Identity gates — webadmin + member-area access (Phase II S1-006, split from auth.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../db.php';

// ---------------------------------------------------------------------------
// Rev. 83 (ADR-Rev83-02) — Website-Admin identity. The Website-Admin section
// (former Admin-Interface: admin_panel, users, employees, system, integrations)
// is RBAC-gated since Rev. 92: `ist_webadmin()` (optional local account
// `cinewebadmin`, env KINO_WEBADMIN_LOGIN) OR `mgmt` OR the mapped permission
// (`route_guard()`). The dedicated `cinewebadmin` account is no longer required
// (ADR-Rev83-02 revised by Rev. 92).
// ---------------------------------------------------------------------------

/** Configured cinewebadmin login identifier (default: cinewebadmin). */
function webadmin_kennung(): string
{
    $v = trim((string)(getenv('KINO_WEBADMIN_LOGIN') ?: ''));
    return $v !== '' ? $v : 'cinewebadmin';
}

/** Is the current session the dedicated local Website-Admin account? (Rev. 83; optional since Rev. 92) */
function ist_webadmin(): bool
{
    $b = benutzer();
    if ($b === null) {
        return false;
    }
    if ((string)($b['auth_source'] ?? '') !== 'lokal') {
        return false;   // LDAP/SSO identities never hold Website-Admin access
    }
    $kennung = webadmin_kennung();
    foreach (['name', 'email'] as $feld) {
        $wert = trim((string)($b[$feld] ?? ''));
        if ($wert !== '' && strcasecmp($wert, $kennung) === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Rev. 83 (ADR-Rev83-03): Website-Admin route group of the former
 * Admin-Interface (admin_nav.php scope). Everything else in seiten_recht_map()
 * belongs to the Internal Management suite (SSO staff RBAC as before).
 * @return list<string>
 */
function webadmin_seiten(): array
{
    return [
        'admin_panel', 'admin_users', 'admin_employees', 'admin_system',
        'admin_pos_config', 'admin_external_links', 'admin_ai', 'admin_knowledge',
        'admin_api', 'admin_nextcloud', 'admin_sso', 'admin_api_view', 'admin_erp_sync', 'admin_setup',
        'admin_webhooks', 'admin_containers', 'admin_accounting_config',
    ];
}

// ---------------------------------------------------------------------------
// Rev. 65 (OT-002): "Mein CineCube" member center access gate.
// Customers ('kunde') and admins ('mgmt') only — regular staff ('mitarbeiter')
// is explicitly excluded (the hierarchy in hat_rolle() would otherwise admit
// every logged-in role). Server-side truth: enforced in the member controller
// and on the member API v2 endpoints — never only by hiding the nav link.
// ---------------------------------------------------------------------------

/** May the current user use the member center ("Mein CineCube")? (Rev. 65) */
function darf_mitgliederbereich(): bool
{
    $b = benutzer();
    if ($b === null) {
        return false;
    }
    return in_array((string)$b['role'], ['kunde', 'mgmt'], true);
}

/** Guard for the member center: 403 for staff, login link for guests (Rev. 65). */
function requireMitgliederbereich(): void
{
    if (darf_mitgliederbereich()) {
        return;
    }
    http_response_code(403);
    echo '<main class="ch-container ch-stack">'
        . '<h1>Zugriff verweigert (403)</h1>'
        . '<p>Dieser Bereich ist für Mitarbeiter nicht verfügbar.</p>'
        . '<p><a class="ch-btn ch-btn--primary" href="' . e(seite('login')) . '">Anmelden</a> '
        . '<a class="ch-btn" href="' . e(seite('home')) . '">Zur Startseite</a></p>'
        . '</main>';
    exit;
}

// ---------------------------------------------------------------------------
// Rev. 80: strict "Mein CineClub" access — ONLY active members.
// Staff (mgmt/mitarbeiter) are NOT admitted unless they explicitly hold an
// active membership (mitglied_status()['ist'] === true).
// ---------------------------------------------------------------------------

/** Does the user have an active CINEHAUS membership? (Rev. 80) */
function hat_aktive_mitgliedschaft(?int $benutzerId): bool
{
    if ($benutzerId === null || $benutzerId <= 0) {
        return false;
    }
    require_once __DIR__ . '/../../includes/members.php';
    $status = mitglied_status($benutzerId);
    return ($status['ist'] ?? false) === true;
}

/** Guard for "Mein CineClub": login redirect for guests, 403 for non-members (Rev. 80). */
function requireCineClub(): void
{
    $b = benutzer();
    if ($b === null) {
        redirect_nach_login_merken((string)($_SERVER['REQUEST_URI'] ?? ''));
        umleitung(seite('login'));
    }
    if (hat_aktive_mitgliedschaft((int)$b['member_id'])) {
        return;
    }
    http_response_code(403);
    echo '<main class="ch-container ch-stack">'
        . '<h1>' . e(__t('Zugriff verweigert (403)', 'Access denied (403)')) . '</h1>'
        . '<p>' . e(__t(
            'Mein CineClub ist nur für aktive Mitglieder verfügbar.',
            'Mein CineClub is only available to active members.'
        )) . '</p>'
        . '<p><a class="ch-btn ch-btn--primary" href="'
        . e(seite('account') . '&tab=mitgliedschaft') . '">'
        . e(__t('Mitglied werden', 'Become a member')) . '</a> '
        . '<a class="ch-btn" href="' . e(seite('home')) . '">'
        . e(__t('Zur Startseite', 'Back to the home page')) . '</a></p>'
        . '</main>';
    exit;
}
