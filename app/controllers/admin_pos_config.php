<?php

/**
 * Controller: admin_pos_config — Admin-Interface POS configuration (Rev. 60A, T2.7).
 * Settings are a small JSON file (app/cache/pos_config.json) — CSRF + audit on save.
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/pos_payment_client.php';   // Rev. 61: simulator container client

$posConfigPfad = __DIR__ . '/../cache/pos_config.json';
$posConfigStandard = [
    'bon_breite' => '80',
    'bon_kopf' => 'CINEHAUS',
    'bon_fuss' => 'Vielen Dank für Ihren Besuch!',
    'startbestand_default' => '0.00',
    'max_sitze' => 10,
    // Rev. 61: POS payment simulator container settings (Dev/Test only)
    // Rev. 80: normalized values deaktiviert | dev | aktiviert.
    'simulator_mode' => 'deaktiviert',
    'simulator_url' => 'http://127.0.0.1:9090',
    'register_id' => 'KASSE-01',
    'terminal_id' => 'TERM-01',
];
$posConfig = $posConfigStandard;
if (is_file($posConfigPfad)) {
    $roh = @file_get_contents($posConfigPfad);
    $geladen = $roh !== false ? json_decode($roh, true) : null;
    if (is_array($geladen)) {
        $posConfig = array_merge($posConfigStandard, array_intersect_key($geladen, $posConfigStandard));
    }
}
// Rev. 80: migrate legacy simulator_mode values (disabled|dev_simulator|manual_offline)
// to the normalized set deaktiviert|dev|aktiviert.
$legacySimMap = [
    'disabled'       => 'deaktiviert',
    'dev_simulator'  => 'dev',
    'manual_offline' => 'aktiviert',
];
$simAktuell = (string)($posConfig['simulator_mode'] ?? 'deaktiviert');
if (isset($legacySimMap[$simAktuell])) {
    $posConfig['simulator_mode'] = $legacySimMap[$simAktuell];
} elseif (!in_array($simAktuell, ['deaktiviert', 'dev', 'aktiviert'], true)) {
    $posConfig['simulator_mode'] = 'deaktiviert';
}

$posConfigMeldung = '';
$posConfigFehler = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aktion'] ?? '') === 'speichern') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $breite = (string)($_POST['bon_breite'] ?? '80');
    $posConfig['bon_breite'] = in_array($breite, ['58', '80'], true) ? $breite : '80';
    $posConfig['bon_kopf'] = mb_substr(trim((string)($_POST['bon_kopf'] ?? '')), 0, 80);
    $posConfig['bon_fuss'] = mb_substr(trim((string)($_POST['bon_fuss'] ?? '')), 0, 120);
    $start = (float)str_replace(',', '.', (string)($_POST['startbestand_default'] ?? '0'));
    $posConfig['startbestand_default'] = number_format(max(0.0, $start), 2, '.', '');
    $maxSitze = (int)($_POST['max_sitze'] ?? 10);
    $posConfig['max_sitze'] = min(10, max(1, $maxSitze));
    // Rev. 61: simulator container settings
    // Rev. 80: normalized simulator_mode values (deaktiviert | dev | aktiviert).
    $simModus = (string)($_POST['simulator_mode'] ?? 'deaktiviert');
    if (isset($legacySimMap[$simModus])) {
        $simModus = $legacySimMap[$simModus];
    }
    $posConfig['simulator_mode'] = in_array($simModus, ['deaktiviert', 'dev', 'aktiviert'], true)
        ? $simModus : 'deaktiviert';
    $simUrl = trim((string)($_POST['simulator_url'] ?? ''));
    $posConfig['simulator_url'] = preg_match('#^https?://[^\s]+$#i', $simUrl) === 1 ? mb_substr($simUrl, 0, 120) : '';
    $posConfig['register_id'] = mb_substr(trim((string)($_POST['register_id'] ?? 'KASSE-01')), 0, 32);
    $posConfig['terminal_id'] = mb_substr(trim((string)($_POST['terminal_id'] ?? 'TERM-01')), 0, 32);
    // Rev. 80: explicit error handling instead of silent @-suppression.
    // Rev. 81: app/cache ships with the repo (app/cache/.gitkeep) — if the directory
    // is still missing, the web user cannot write into app/ (host LAMP / bind-mount
    // dev stack). Check writability first and log the real path for the operator.
    $dir = dirname($posConfigPfad);
    $dirOk = (is_dir($dir) || @mkdir($dir, 0775, true)) && is_writable($dir);
    $geschrieben = $dirOk
        ? @file_put_contents(
            $posConfigPfad,
            json_encode($posConfig, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        )
        : false;
    if ($geschrieben === false) {
        $posConfigFehler = true;
        error_log('[admin_pos_config] POS configuration not writable: ' . $posConfigPfad);
        $posConfigMeldung = __t(
            'Fehler: POS-Konfiguration konnte nicht gespeichert werden (Schreibrechte für app/cache prüfen).',
            'Error: POS configuration could not be saved (check write permissions for app/cache).'
        );
    } else {
        audit('pos_konfiguration_gespeichert', 'POS-Konfiguration', (string)json_encode($posConfig, JSON_UNESCAPED_UNICODE));
        $posConfigMeldung = __t('POS-Konfiguration gespeichert.', 'POS configuration saved.');
    }
}

// Rev. 61: simulator actions — health probe, 1-cent test payment, preset switch.
$simErgebnis = null;
$simAktion = (string)($_POST['aktion'] ?? '');
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && in_array($simAktion, ['sim_test_health', 'sim_test_payment', 'sim_preset'], true)
) {
    csrf_verify($_POST['csrf_token'] ?? null);
    $simUrl = (string)($posConfig['simulator_url'] ?? '');
    if ($simUrl === '') {
        $simErgebnis = ['fehler' => __t('Keine Simulator-URL konfiguriert.', 'No simulator URL configured.')];
    } else {
        $client = new PosPaymentClient($simUrl, 3000);
        if ($simAktion === 'sim_test_health') {
            $simErgebnis = $client->health();
        } elseif ($simAktion === 'sim_test_payment') {
            $simErgebnis = $client->authorizeCard('ADMIN-TEST-' . date('YmdHis'), 1);
        } else {
            $preset = (string)($_POST['sim_preset'] ?? '');
            $simErgebnis = $preset !== ''
                ? $client->setPreset($preset)
                : ['fehler' => __t('Kein Preset gewählt.', 'No preset selected.')];
        }
        audit('pos_simulator_test', 'POS-Simulation', $simAktion . ' -> ' . (string)json_encode($simErgebnis));
    }
}

$renderView = true;
