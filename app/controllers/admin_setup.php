<?php

/**
 * Controller: admin_setup (Rev. 83 S21) — operator setup & demo-data wizard v1.
 *
 * READ-ONLY readiness dashboard: DB reachability, demo-data heuristic (film
 * count), schema marker (Schicht table), cinewebadmin presence, integration
 * flags. Mutating actions stay on the canonical operator CLI commands shown in
 * the view (demo.sh / ensure_webadmin.php — never from the web).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/integrations.php';

$setupConn = [
    'db'           => false,
    'film_count'   => 0,
    'user_count'   => 0,
    'shifts_table' => false,
    'webadmin'     => false,
];

try {
    pdo()->query('SELECT 1');
    $setupConn['db'] = true;
    $setupConn['film_count'] = (int)pdo()->query('SELECT COUNT(*) FROM films')->fetchColumn();
    $setupConn['user_count'] = (int)pdo()->query('SELECT COUNT(*) FROM members')->fetchColumn();
    try {
        pdo()->query('SELECT 1 FROM shifts LIMIT 1');
        $setupConn['shifts_table'] = true;
    } catch (Throwable) {
        $setupConn['shifts_table'] = false;
    }
    $kennung = function_exists('webadmin_kennung') ? webadmin_kennung() : 'cinewebadmin';
    $stmt = pdo()->prepare(
        "SELECT COUNT(*) FROM members
          WHERE auth_source = 'lokal' AND (LOWER(name) = LOWER(?) OR LOWER(email) = LOWER(?))"
    );
    $stmt->execute([$kennung, $kennung]);
    $setupConn['webadmin'] = ((int)$stmt->fetchColumn()) > 0;
} catch (Throwable) {
    // DB unreachable → view shows the degraded state with the schema-import hint.
}

$setupFlags = [
    'ldap'         => integration_enabled('ldap'),
    'sso'          => integration_enabled('sso'),
    'erp_dolibarr' => integration_enabled('erp_dolibarr'),
    'nextcloud'    => integration_enabled('nextcloud'),
];

$renderView = true;
