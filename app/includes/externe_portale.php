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
        $stmt = pdo()->prepare('SELECT AuthQuelle FROM Benutzer WHERE ID_Benutzer = ?');
        $stmt->execute([$id]);
        $quelle = $stmt->fetchColumn();
        return $cache[$id] = ($quelle !== false && strtolower((string)$quelle) === 'ldap');
    } catch (Throwable) {
        return $cache[$id] = false;
    }
}

/**
 * Extensible portal registry. Each entry: ['label' => [de, en], 'path' =>
 * relative to the base URL, 'icon' => icon() key]. Add new portals here.
 *
 * @return array<string, array{label: array{0: string, 1: string}, path: string, icon: string}>
 */
function externe_portale_katalog(): array
{
    return [
        'nextcloud'   => ['label' => ['Nextcloud', 'Nextcloud'], 'path' => '', 'icon' => 'key'],
        'nc_mail'     => ['label' => ['Mail', 'Mail'], 'path' => '/apps/mail', 'icon' => 'mail'],
        'nc_kalender' => [
            'label' => ['Kalender / Planer', 'Calendar / Planner'],
            'path'  => '/apps/calendar',
            'icon'  => 'calendar',
        ],
        'nc_tasks'    => ['label' => ['Tasks', 'Tasks'], 'path' => '/apps/tasks', 'icon' => 'check'],
        'nc_deck'     => ['label' => ['Deck (Kanban)', 'Deck (Kanban)'], 'path' => '/apps/deck', 'icon' => 'menu'],
        'nc_notes'    => [
            'label' => ['Notes (Markdown)', 'Notes (Markdown)'],
            'path'  => '/apps/text',
            'icon'  => 'edit',
        ],
        // Rev. 84 (S6b): Nextcloud Talk as portal entry (optional integration).
        'nc_talk'     => [
            'label' => ['Talk (Chat & Anrufe)', 'Talk (chat & calls)'],
            'path'  => '/apps/spreed',
            'icon'  => 'phone',
        ],
    ];
}

/**
 * Resolved portal list for the current configuration (absolute URLs).
 *
 * @return list<array{key: string, label: string, url: string, icon: string}>
 */
function externe_portale(): array
{
    $basis = rtrim(trim((string)konfiguration('nextcloud_url', 'http://localhost:8080')), '/');
    $liste = [];
    foreach (externe_portale_katalog() as $key => $p) {
        $liste[] = [
            'key'   => (string)$key,
            'label' => __t($p['label'][0], $p['label'][1]),
            'url'   => $basis . $p['path'],
            'icon'  => (string)$p['icon'],
        ];
    }
    return $liste;
}
