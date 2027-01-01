<?php

/**
 * Controller: admin_iam_roles (Rev. 122, F-103) — LDAP role sync dashboard.
 * ou=roles <-> RBAC mapping status, drift detection, last sync timestamp,
 * STRICTLY read-only LDAP pull (never writes to LDAP).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRecht('iam.manage');   // defense in depth: direct file access is denied
require_once __DIR__ . '/../includes/ldap_client.php';

$iamAktiv   = integration_enabled('ldap');
$iamLdap    = [];
$iamFehler  = '';
$iamLetzter = (string)konfiguration('iam_role_sync_last', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if ((string)($_POST['aktion'] ?? '') === 'pull' && $iamAktiv) {
        $g = (new LdapClient())->gruppen();   // READ ONLY (ou=roles + ou=departments)
        if ($g['ok']) {
            $iamLdap = is_array($g['data']) ? $g['data'] : [];
            $ts = date('Y-m-d H:i:s');
            $stmtC = pdo()->prepare(
                'INSERT INTO configurations (key_name, value, description) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value)'
            );
            $stmtC->execute(['iam_role_sync_last', $ts,
                'Rev. 122 (F-103): last read-only LDAP role pull']);
            $iamLetzter = $ts;
            audit('iam_role_pull', 'ou=roles', 'groups=' . count($iamLdap));
        } else {
            $iamFehler = (string)($g['error'] ?? 'LDAP pull failed');
        }
    }
}
if ($iamLdap === [] && $iamAktiv && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $g = (new LdapClient())->gruppen();
    $iamLdap = $g['ok'] ? (is_array($g['data']) ? $g['data'] : []) : [];
    if (!$g['ok']) {
        $iamFehler = (string)($g['error'] ?? '');
    }
}

// Local RBAC roles (single source: roles table).
$iamLokal = [];
try {
    foreach (pdo()->query('SELECT role_id, key_name, label FROM roles ORDER BY role_id')
             ->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $iamLokal[(string)$r['key_name']] = $r;
    }
} catch (Throwable) {
    $iamLokal = [];
}

$iamLdapSet = [];
foreach ($iamLdap as $gr) {
    $cn = (string)($gr['cn'] ?? '');
    if ($cn !== '') {
        $iamLdapSet[$cn] = $gr;
    }
}
$iamMapping = [];
$iamDrift   = [];
foreach ($iamLokal as $key => $r) {
    $inLdap = isset($iamLdapSet[$key]);
    $iamMapping[] = [
        'key'        => $key,
        'label'      => (string)$r['label'],
        'in_ldap'    => $inLdap,
        'mitglieder' => (int)($iamLdapSet[$key]['mitglieder'] ?? 0),
    ];
    if (!$inLdap) {
        $iamDrift[] = 'Local role without LDAP group: ' . $key;
    }
}
foreach (array_keys($iamLdapSet) as $cn) {
    if (!isset($iamLokal[$cn])) {
        $iamDrift[] = 'LDAP group without local role: ' . $cn;
    }
}
$renderView = true;
