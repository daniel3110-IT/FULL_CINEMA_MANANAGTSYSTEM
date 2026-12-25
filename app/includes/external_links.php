<?php

/**
 * Rev. 60B: External SaaS link helpers — ${ENV} URL resolution + group gating.
 *
 * Group names in ExternerLink.LdapGruppe mirror the roles.key_name keys
 * (boxoffice_sales, usher_guest_service, … — Rev. 92, 16 consolidated roles)
 * which also match the LDAP role CNs under ou=roles. Resolution uses
 * benutzer_rollen() — the same data the RBAC layer uses — so the page keeps
 * working when LDAP is OFF.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';

/**
 * Resolve ${VAR} placeholders — env first, then the admin-managed Konfiguration table.
 * Returns null when any referenced variable is missing/empty.
 *
 * Rev. 81: the dev-docker env often has no NEXTCLOUD_URL variable, so the seeded
 * Nextcloud link stayed "Deaktiviert – Umgebungsvariable fehlt" even though the
 * base URL is configured in Admin-Interface → Externe Services (`nextcloud_url`).
 * The lower-cased variable name is now the fallback Konfiguration key:
 *   ${NEXTCLOUD_URL} → nextcloud_url · ${EXT_BOOKING_URL} → ext_booking_url
 */
function externer_link_url(string $vorlage): ?string
{
    $fehlend = false;
    $url = (string)preg_replace_callback(
        '/\$\{([A-Z_][A-Z0-9_]*)\}/',
        static function (array $m) use (&$fehlend): string {
            $wert = getenv($m[1]);
            if ($wert === false || trim((string)$wert) === '') {
                $wert = konfiguration(strtolower($m[1]), '');
            }
            if ($wert === false || trim((string)$wert) === '') {
                $fehlend = true;
                return '';
            }
            return (string)$wert;
        },
        $vorlage
    );
    if ($fehlend || $url === '' || preg_match('/\$\{[A-Z_][A-Z0-9_]*\}/', $url)) {
        return null;
    }
    return $url;
}

/**
 * Variable names referenced by an URL template (for the "missing" hint in the view).
 * @return list<string>
 */
function externer_link_variablen(string $vorlage): array
{
    preg_match_all('/\$\{([A-Z_][A-Z0-9_]*)\}/', $vorlage, $treffer);
    return array_values(array_unique(array_map('strval', $treffer[1] ?? [])));
}

/** Visible for the current viewer? NULL/'' group = all staff. */
function externer_link_sichtbar(array $link, array $meineGruppen): bool
{
    $gruppe = trim((string)($link['ldap_group'] ?? ''));
    if ($gruppe === '') {
        return true;
    }
    return in_array($gruppe, $meineGruppen, true);
}

/**
 * Groups of the current viewer: RBAC role keys (PersonalRolle.Schluessel) —
 * identical to the LDAP group names. mgmt sees everything.
 * @return list<string>
 */
function meine_ldap_gruppen(): array
{
    $b = benutzer();
    if ($b === null) {
        return [];
    }
    if ((string)$b['role'] === 'mgmt') {
        return ['__mgmt_all__'];
    }
    return benutzer_rollen((int)$b['member_id']);
}

/** All active links (sorted), enriched + filtered for the current viewer. @return list<array> */
function externe_links_fuer_mich(): array
{
    $gruppen = meine_ldap_gruppen();
    $istMgmt = in_array('__mgmt_all__', $gruppen, true);
    $alle = pdo()->query(
        'SELECT * FROM external_links WHERE is_active = 1 ORDER BY sort_order, id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $sichtbar = [];
    foreach ($alle as $link) {
        if ($istMgmt || externer_link_sichtbar($link, $gruppen)) {
            $link['AufgeloesteUrl'] = externer_link_url((string)$link['url_template']);
            $sichtbar[] = $link;
        }
    }
    return $sichtbar;
}

/** Known group names for the admin form (role keys, Rev. 92). @return list<string> */
function externe_link_gruppen_katalog(): array
{
    $katalog = [];
    try {
        foreach (pdo()->query('SELECT key_name FROM roles ORDER BY sort_order')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $katalog[] = (string)$r['key_name'];
        }
    } catch (Throwable) {
        // older DB without roles table → fall back to the documented 16 role keys
        $katalog = [
            'cinema_management', 'program_booking', 'finance_controlling', 'admin_it_compliance',
            'marketing_crm_pr', 'events_b2b_vip', 'customer_support', 'boxoffice_sales',
            'usher_guest_service', 'concessions_bar', 'restaurant_catering', 'kitchen_stewarding',
            'entertainment_host', 'projection_media_tech', 'facility_logistics', 'safety_security_haccp',
        ];
    }
    return array_values(array_unique($katalog));
}
