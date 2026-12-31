<?php

/**
 * Controller: admin_module_config (wave refactor_media_data_separation, Slice P5)
 * — extension-module on/off (runtime toggle, works in dev AND prod).
 *
 * Logic/state only; output: app/views/admin_module_config.php.
 * Toggling flips `modules.is_active` only (module_set_active() in
 * app/modules/module_registry.php) — module data is never deleted.
 * Action `ensure_table` creates the `modules` table + seed rows when the app
 * DB user holds DDL rights (dev containers do); otherwise the view keeps the
 * root-import hint.
 * Rights: mgmt OR permission `system.manage` (route_guard in index.php).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../modules/module_registry.php';

$fehler = [];
$okMeldung = '';

/** Is the `modules` table present? (defensive — missing table never breaks the page) */
function module_tabelle_da(): bool
{
    try {
        pdo()->query('SELECT 1 FROM modules LIMIT 1');
        return true;
    } catch (Throwable) {
        return false;
    }
}

$modulTabelleOk = module_tabelle_da();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'ensure_table') {
        try {
            pdo()->exec(
                'CREATE TABLE IF NOT EXISTS `modules` ('
                . ' `module_key` varchar(64) NOT NULL,'
                . ' `display_name` varchar(120) NOT NULL,'
                . ' `description` text NULL,'
                . ' `is_active` tinyint(1) NOT NULL DEFAULT 1,'
                . ' `version` varchar(20) NOT NULL DEFAULT \'1.0.0\','
                . ' `requires` json NULL,'
                . ' `installed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,'
                . ' `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,'
                . ' PRIMARY KEY (`module_key`)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            $ins = pdo()->prepare(
                'INSERT IGNORE INTO `modules` (`module_key`, `display_name`, `description`, `is_active`, `version`) '
                . 'VALUES (?, ?, ?, 1, ?)'
            );
            foreach (module_list_for_admin() as $m) {
                $ins->execute([
                    (string)$m['module_key'],
                    (string)$m['display_name'],
                    (string)$m['description'],
                    (string)$m['version'],
                ]);
            }
            audit('module_table_ensure', 'modules', 'table created/seeded via admin_module_config');
            $okMeldung = 'Tabelle `modules` angelegt und Module eingetragen.';
        } catch (Throwable) {
            $fehler[] = 'Anlegen fehlgeschlagen (DDL-Recht fehlt?) — bitte '
                . 'database/schema/99_modules_table.sql als root einspielen.';
        }
        $modulTabelleOk = module_tabelle_da();
    } elseif ($aktion === 'toggle') {
        if ($modulTabelleOk) {
            $key  = strtolower(trim((string)($_POST['module_key'] ?? '')));
            $ziel = ((string)($_POST['ziel'] ?? '') === 'on');
            $res  = module_set_active($key, $ziel);
            if (!empty($res['ok'])) {
                audit('module_toggle', 'module:' . $key, $ziel ? 'activated' : 'deactivated');
                $okMeldung = sprintf(
                    'Modul "%s" %s.',
                    $key,
                    $ziel ? 'aktiviert' : 'deaktiviert'
                );
            } else {
                $fehler[] = (string)($res['error'] ?? 'Toggle failed.');
            }
        } else {
            $fehler[] = 'Die Tabelle `modules` fehlt — bitte zuerst anlegen (Button) oder '
                . 'database/schema/99_modules_table.sql als root einspielen.';
        }
    }
}

$module = module_list_for_admin();
$renderView = true;
