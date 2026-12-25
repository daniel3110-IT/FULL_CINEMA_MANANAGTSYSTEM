<?php

/**
 * Rev. 72 (Slice 2): "Externe Portale" registry + LDAP-visibility helper.
 *
 * The Management-Interface page "Externe Portale" (admin_portale) lists direct
 * links into external portals (Nextcloud suite today, more later). The list is
 * an EXTENSIBLE REGISTRY: add a new portal by appending one entry to
 * externe_portale_katalog() — label pair [de, en], path relative to the base
 * URL, icon key. Entries are rendered by views/admin_portale.php.
 *
 * Visibility rule (client requirement): "Externe Portale" is shown ONLY when
 * the active user is logged in via an LDAP account (Benutzer.AuthQuelle =
 * 'ldap', set by includes/auth_ldap.php). Local/non-LDAP accounts never see it.
 *
 * Base URL comes from Konfiguration `nextcloud_url` (Admin-Interface →
 * Externe Services). No secrets are stored or read here.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/service_urls.php'; // Rev. 90: env-portable service URLs

/**
 * Is the given (or current) user an LDAP account? AuthQuelle='ldap' is set by
 * includes/auth_ldap.php on LDAP login; local accounts stay 'lokal'. A legacy
 * schema without the AuthQuelle column degrades to false (treated as local).
 */
function ist_ldap_benutzer(?int $benutzerId = null): bool
{
    static $cache = [];
    $id = $benutzerId ?? (int)(function_exists('benutzer_id') ? (benutzer_id() ?? 0) : 0);
    if ($id < 1) {
        return false;
    }
    if (array_key_exists($id, $cache)) {
        return $cache[$id];
    }
    try {
        $stmt = pdo()->prepare('SELECT auth_source FROM members WHERE member_id = ?');
        $stmt->execute([$id]);
        $quelle = $stmt->fetchColumn();
        return $cache[$id] = ($quelle !== false && strtolower((string)$quelle) === 'ldap');
    } catch (Throwable) {
        return $cache[$id] = false;
    }
}

/**
 * Extensible portal registry (Rev. 72; RBAC gates Rev. 89).
 * Each entry: ['label' => [de, en], 'path' => relative to the base URL,
 * 'icon' => icon() key, 'permission' => string|null].
 *
 * `permission` = role-based visibility gate for the Management Center ↔
 * Nextcloud cross-links: null = every LDAP staff account; otherwise mgmt
 * short-circuit OR hat_recht(permission) (fail-closed). Add new portals here.
 *
 * @return array<string, array{label: array{0: string, 1: string}, path: string, icon: string, permission: ?string}>
 */
function externe_portale_katalog(): array
{
    return [
        'nextcloud'   => ['label' => ['Nextcloud', 'Nextcloud'], 'path' => '',
                          'icon' => 'key', 'permission' => null],
        'nc_mail'     => ['label' => ['mail', 'mail'], 'path' => '/apps/mail',
                          'icon' => 'mail', 'permission' => null],
        'nc_kalender' => [
            'label' => ['Kalender / Planer', 'Calendar / Planner'],
            'path'  => '/apps/calendar',
            'icon'  => 'calendar',
            'permission' => null,
        ],
        'nc_tasks'    => ['label' => ['Tasks', 'Tasks'], 'path' => '/apps/tasks',
                          'icon' => 'check', 'permission' => null],
        // Rev. 89: role-gated — planning boards for management roles.
        'nc_deck'     => ['label' => ['Deck (Kanban)', 'Deck (Kanban)'], 'path' => '/apps/deck',
                          'icon' => 'menu', 'permission' => 'management.view'],
        'nc_notes'    => [
            'label' => ['Notes / Docs (Markdown)', 'Notes / Docs (Markdown)'],
            'path'  => '/apps/text',
            'icon'  => 'edit',
            'permission' => null,
        ],
        // Rev. 84 (S6b): Nextcloud Talk as portal entry (optional integration).
        'nc_talk'     => [
            'label' => ['Talk (Chat & Anrufe)', 'Talk (chat & calls)'],
            'path'  => '/apps/spreed',
            'icon'  => 'phone',
            'permission' => 'talk.use',
        ],
        // Rev. 89: groupware contacts (all LDAP staff).
        'nc_contacts' => ['label' => ['Kontakte', 'Contacts'], 'path' => '/apps/contacts',
                          'icon' => 'users', 'permission' => null],
    ];
}

/**
 * Resolved portal list for the current configuration (absolute URLs),
 * filtered by the current session's role-based visibility gates (Rev. 89).
 *
 * @return list<array{key: string, label: string, url: string, icon: string}>
 */
function externe_portale(): array
{
    $basis = rtrim(trim((string)konfiguration('nextcloud_url', service_url('nextcloud'))), '/');
    $liste = [];
    foreach (externe_portale_katalog() as $key => $p) {
        $permission = $p['permission'] ?? null;
        // Rev. 89: role-based visibility — mgmt sees everything; staff only the
        // entries without a gate or holding the mapped permission.
        $erlaubt = $permission === null
            || !function_exists('hat_recht')
            || (function_exists('hat_rolle') && hat_rolle('mgmt'))
            || hat_recht((string)$permission);
        if (!$erlaubt) {
            continue;
        }
        $liste[] = [
            'key'   => (string)$key,
            'label' => __t($p['label'][0], $p['label'][1]),
            'url'   => $basis . $p['path'],
            'icon'  => (string)$p['icon'],
        ];
    }
    return $liste;
}
