<?php

/**
 * Rev. 81: LDAP configuration resolution — automatic (container/env) or manual (Admin-UI).
 *
 * Until Rev. 80 every LDAP value came exclusively from environment variables, which the
 * dev Docker stack provides automatically (LDAP_HOST=ldap, LDAP_PORT=389, LDAP_BASE_DN,
 * LDAP_BIND_DN, LDAP_BIND_PASS, LDAP_MAIL_DOMAIN). That stays the default ("auto").
 *
 * The Admin-Interface → Externe Services → LDAP form can now store its own
 * configuration in the `Konfiguration` table (bind password encrypted via
 * includes/secrets.php). Resolution order:
 *   1) `ldap_manuell_aktiv` = 1  → manual values win (empty field = env default)
 *   2) env / container defaults  (dev stack, host LAMP)
 *
 * Activation is tri-state (`ldap_aktiv`): '' = auto (integration flag / Control Center),
 * '1' = forced on (manual setup without the Control Center), '0' = forced off.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';        // konfiguration()
require_once __DIR__ . '/integrations.php';  // integration_enabled() / integration_source()
require_once __DIR__ . '/secrets.php';       // secret_entschluesseln()

/** Environment/container defaults (the behaviour before Rev. 81). */
function ldap_env_standard(): array
{
    $base = trim((string)(getenv('LDAP_BASE_DN') ?: 'dc=cinehaus,dc=local'));
    return [
        'host'        => trim((string)(getenv('LDAP_HOST') ?: 'ldap')),
        'port'        => max(1, (int)(getenv('LDAP_PORT') ?: '389')),
        'base_dn'     => $base,
        'bind_dn'     => trim((string)(getenv('LDAP_BIND_DN') ?: 'cn=svc_webapp,ou=services,' . $base)),
        'bind_pass'   => (string)getenv('LDAP_BIND_PASS'),
        'mail_domain' => trim((string)(getenv('LDAP_MAIL_DOMAIN') ?: 'cinehaus.local')),
    ];
}

/** Manual values as stored by the Admin-Interface form ('' / 0 = not set). */
function ldap_manuell_werte(): array
{
    return [
        'host'        => trim(konfiguration('ldap_host', '')),
        'port'        => (int)konfiguration('ldap_port', '0'),
        'base_dn'     => trim(konfiguration('ldap_base_dn', '')),
        'bind_dn'     => trim(konfiguration('ldap_bind_dn', '')),
        'bind_pass'   => secret_entschluesseln(konfiguration('ldap_bind_pass', '')),
        'mail_domain' => trim(konfiguration('ldap_mail_domain', '')),
    ];
}

/** Effective configuration: manual override (when active) else env/container defaults. */
function ldap_konfig(): array
{
    $env = ldap_env_standard();
    if (konfiguration('ldap_manuell_aktiv', '0') !== '1') {
        return $env + ['manuell_aktiv' => false, 'quelle' => 'env'];
    }
    $manuell = ldap_manuell_werte();
    if ($manuell['bind_dn'] === '' && $manuell['base_dn'] !== '') {
        // Same convention as the env default: service account under the base DN.
        $manuell['bind_dn'] = 'cn=svc_webapp,ou=services,' . $manuell['base_dn'];
    }
    $effektiv = $env;
    foreach ($manuell as $feld => $wert) {
        if ($feld === 'port') {
            if ($wert > 0) {
                $effektiv['port'] = $wert;
            }
            continue;
        }
        if ($wert !== '') {
            $effektiv[$feld] = $wert;
        }
    }
    return $effektiv + ['manuell_aktiv' => true, 'quelle' => 'manuell'];
}

/** Is LDAP active? Tri-state: '' = auto (integration flag), '1' = on, '0' = off. */
function ldap_ist_aktiv(): bool
{
    $wahl = konfiguration('ldap_aktiv', '');
    if ($wahl === '1') {
        return true;
    }
    if ($wahl === '0') {
        return false;
    }
    return integration_enabled('ldap');
}

/** Where does the active state come from (admin page / CLI probe)? */
function ldap_aktiv_quelle(): string
{
    $wahl = konfiguration('ldap_aktiv', '');
    if ($wahl === '1' || $wahl === '0') {
        return 'admin';
    }
    return integration_source('ldap')['source'];   // integrations.json | env | default
}

/** Light LDAP DN sanity check (dc=cinehaus,dc=local · cn=svc,ou=services,dc=…). */
function ldap_dn_gueltig(string $dn): bool
{
    $dn = trim($dn);
    if ($dn === '' || strlen($dn) > 255) {
        return false;
    }
    foreach (explode(',', $dn) as $teil) {
        if (preg_match('/^\s*[A-Za-z][A-Za-z0-9-]*\s*=\s*\S/', $teil) !== 1) {
            return false;
        }
    }
    return true;
}
