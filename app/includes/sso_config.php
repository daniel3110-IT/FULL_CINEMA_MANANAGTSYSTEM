<?php

/**
 * Rev. 82: Authentik SSO (OIDC) configuration resolution — automatic (container/env)
 * or manual (Admin-UI). Patterned after includes/ldap_config.php.
 *
 * The admin panel ("Externe Services → SSO / Authentik") can store its own
 * configuration in the `Konfiguration` table (client secret encrypted via
 * includes/secrets.php). Resolution order:
 *   1) `sso_manuell_aktiv` = 1  → manual values win (empty field = env default)
 *   2) env / container defaults  (dev stack, host LAMP)
 *
 * Activation is tri-state (`authentik_aktiv`): '' = auto (integration flag /
 * Control Center), '1' = forced on (manual setup), '0' = forced off.
 * NOTE: function names use the `authentik_` prefix to avoid a collision with the
 * Rev. 72 LDAP SSO bridge (`sso_aktiv()` in includes/sso_bridge.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';        // konfiguration()
require_once __DIR__ . '/integrations.php';  // integration_enabled() / integration_source()
require_once __DIR__ . '/secrets.php';       // secret_entschluesseln()

/** Default group → role mapping (Authentik/LDAP groups → CINEHAUS RBAC roles; Rev. 92). */
function authentik_default_role_map(): array
{
    return [
        // global admin (consolidated admin role, replaces legacy admins group)
        'cinema_management'     => 'mgmt',
        'mgmt'                  => 'mgmt',
        'cinehaus-mgmt'         => 'mgmt',
        // 16 consolidated role groups (roles.key_name = LDAP cn under ou=roles)
        'program_booking'       => 'mitarbeiter',
        'finance_controlling'   => 'mitarbeiter',
        'admin_it_compliance'   => 'mitarbeiter',
        'marketing_crm_pr'      => 'mitarbeiter',
        'events_b2b_vip'        => 'mitarbeiter',
        'customer_support'      => 'mitarbeiter',
        'boxoffice_sales'       => 'mitarbeiter',
        'usher_guest_service'   => 'mitarbeiter',
        'concessions_bar'       => 'mitarbeiter',
        'restaurant_catering'   => 'mitarbeiter',
        'kitchen_stewarding'    => 'mitarbeiter',
        'entertainment_host'    => 'mitarbeiter',
        'projection_media_tech' => 'mitarbeiter',
        'facility_logistics'    => 'mitarbeiter',
        'safety_security_haccp' => 'mitarbeiter',
        'mitarbeiter'           => 'mitarbeiter',
        'cinehaus-mitarbeiter'  => 'mitarbeiter',
        // customers
        'kunde'                 => 'kunde',
        'cinehaus-kunde'        => 'kunde',
    ];
}

/** Environment/container defaults. */
function authentik_env_standard(): array
{
    return [
        'issuer'        => rtrim(trim((string)(getenv('CINEHAUS_SSO_ISSUER') ?: '')), '/'),
        // Rev. 101: browser-facing issuer base (e.g. http://localhost:9000). The
        // server-side discovery runs on the docker-internal hostname, while the
        // authorize redirect must target a host the user's browser can resolve.
        'public_issuer' => rtrim(trim((string)(getenv('CINEHAUS_SSO_PUBLIC_ISSUER') ?: '')), '/'),
        'client_id'     => trim((string)(getenv('CINEHAUS_SSO_CLIENT_ID') ?: '')),
        'client_secret' => (string)getenv('CINEHAUS_SSO_CLIENT_SECRET'),
        'redirect_uri'  => trim((string)(getenv('CINEHAUS_SSO_REDIRECT_URI') ?: '')),
        'scopes'        => trim((string)(getenv('CINEHAUS_SSO_SCOPES') ?: 'openid profile email')),
        'auto_redirect' => filter_var(
            (string)(getenv('CINEHAUS_SSO_AUTO_REDIRECT') ?: '0'),
            FILTER_VALIDATE_BOOL
        ),
        'role_map'      => authentik_default_role_map(),
    ];
}

/** Manual values as stored by the Admin-Interface form ('' / 0 = not set). */
function authentik_manuell_werte(): array
{
    $map = konfiguration('sso_role_map', '');
    $decoded = $map !== '' ? json_decode($map, true) : null;
    return [
        'issuer'        => trim(konfiguration('sso_issuer', '')),
        // Rev. 101: optional manual browser-facing issuer base (Admin -> SSO).
        'public_issuer' => trim(konfiguration('sso_public_issuer', '')),
        'client_id'     => trim(konfiguration('sso_client_id', '')),
        'client_secret' => secret_entschluesseln(konfiguration('sso_client_secret', '')),
        'redirect_uri'  => trim(konfiguration('sso_redirect_uri', '')),
        'scopes'        => trim(konfiguration('sso_scopes', '')),
        'auto_redirect' => konfiguration('sso_auto_redirect', '') === '1',
        'role_map'      => is_array($decoded) ? $decoded : null,
    ];
}

/** Effective configuration: manual override (when active) else env defaults. */
function authentik_konfig(): array
{
    $env = authentik_env_standard();
    if (konfiguration('sso_manuell_aktiv', '0') !== '1') {
        return $env + ['manuell_aktiv' => false, 'quelle' => 'env'];
    }
    $manuell = authentik_manuell_werte();
    $effektiv = $env;
    foreach ($manuell as $feld => $wert) {
        if ($feld === 'auto_redirect') {
            $effektiv['auto_redirect'] = (bool)$wert;
            continue;
        }
        if ($feld === 'role_map') {
            if (is_array($wert) && $wert !== []) {
                $effektiv['role_map'] = $wert;
            }
            continue;
        }
        if (is_string($wert) && $wert !== '') {
            $effektiv[$feld] = $wert;
        }
    }
    return $effektiv + ['manuell_aktiv' => true, 'quelle' => 'manuell'];
}

/**
 * Is Authentik SSO active? Tri-state: '' = auto (integration flag), '1' = on, '0' = off.
 * In auto mode the integration flag must be ON and the issuer + client id configured.
 */
function authentik_ist_aktiv(): bool
{
    $wahl = konfiguration('authentik_aktiv', '');
    if ($wahl === '1') {
        return true;
    }
    if ($wahl === '0') {
        return false;
    }
    $k = authentik_konfig();
    return integration_enabled('authentik')
        && $k['issuer'] !== '' && $k['client_id'] !== '';
}

/** Where does the active state come from (admin page / diagnostics)? */
function authentik_aktiv_quelle(): string
{
    $wahl = konfiguration('authentik_aktiv', '');
    if ($wahl === '1' || $wahl === '0') {
        return 'admin';
    }
    return integration_source('authentik')['source'];   // integrations.json | env | default
}

/** Light issuer-URL sanity check (http/https URL). */
function authentik_issuer_gueltig(string $url): bool
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 255) {
        return false;
    }
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && preg_match('~^https?://~i', $url) === 1;
}
