<?php

/**
 * Controller: admin_integrations (Rev. 122, F-119) — safe editor for
 * dev_and_test/docker_containers/integrations.json.
 *
 * Features: live schema validation (integrations_schema_validate), pre-save
 * diff viewer (integrations_schema_diff), backup before every write, restore
 * from backup. Never throws; read-only mounts surface a clear notice.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/integrations_schema.php';

$intDatei      = integrations_flag_datei();
$intSchreibbar = $intDatei !== '' && is_writable($intDatei);
$intAktuell    = ['ok' => false, 'errors' => [], 'flags' => []];
$intRoh        = '';
if ($intDatei !== '' && is_readable($intDatei)) {
    $intRoh     = (string)file_get_contents($intDatei);
    $intAktuell = integrations_schema_validate(json_decode($intRoh, true));
}
$intDiff     = [];
$intFehler   = [];
$intBackups  = $intDatei !== '' ? integrations_backups_listen($intDatei) : [];
$gespeichert = isset($_GET['gespeichert']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    // Proposed flags from the checkbox form (every known flag gets a value).
    $vorschlag = [];
    foreach (array_keys($intAktuell['flags']) as $name) {
        $vorschlag[$name] = isset($_POST['flags'][$name]) && (string)$_POST['flags'][$name] === '1';
    }

    if ($aktion === 'preview') {
        $intDiff = integrations_schema_diff($intAktuell['flags'], $vorschlag);
    } elseif ($aktion === 'save') {
        $check = integrations_schema_validate(['version' => 1, 'flags' => $vorschlag]);
        if (!$check['ok']) {
            $intFehler = $check['errors'];
        } elseif (!$intSchreibbar) {
            $intFehler = ['integrations.json is not writable (read-only mount in the web container?).'];
        } else {
            @copy($intDatei, dirname($intDatei) . '/integrations.backup.' . date('Ymd-His') . '.json');
            $tmp = $intDatei . '.tmp';
            if (@file_put_contents($tmp, integrations_schema_encode($check['flags'])) !== false
                && @rename($tmp, $intDatei)) {
                $changed = count(integrations_schema_diff($intAktuell['flags'], $check['flags']));
                audit('integrations_updated', 'integrations.json', 'changed_flags=' . $changed);
                umleitung(seite('admin_integrations') . '&gespeichert=1');
            }
            $intFehler = ['Writing integrations.json failed.'];
        }
    } elseif ($aktion === 'restore') {
        $bak     = basename((string)($_POST['backup'] ?? ''));
        $bakPfad = $intDatei !== '' ? dirname($intDatei) . '/' . $bak : '';
        if (preg_match('/^integrations\.backup\.[0-9\-]+\.json$/', $bak) !== 1) {
            $intFehler = ['Invalid backup name.'];
        } elseif (!is_file($bakPfad)) {
            $intFehler = ['Backup not found.'];
        } else {
            $check = integrations_schema_validate(json_decode((string)file_get_contents($bakPfad), true));
            if (!$check['ok']) {
                $intFehler = $check['errors'];
            } elseif (!$intSchreibbar) {
                $intFehler = ['integrations.json is not writable (read-only mount in the web container?).'];
            } else {
                $tmp = $intDatei . '.tmp';
                if (@file_put_contents($tmp, integrations_schema_encode($check['flags'])) !== false
                    && @rename($tmp, $intDatei)) {
                    audit('integrations_restored', 'integrations.json', 'backup=' . $bak);
                    umleitung(seite('admin_integrations') . '&gespeichert=1');
                }
                $intFehler = ['Restoring the backup failed.'];
            }
        }
    }
}

$renderView = true;
