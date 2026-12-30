<?php

/**
 * Page "pos" (Rev. 114): public, ZERO-AUTH standalone POS terminal entry.
 *
 * Flow:
 *   ?seite=pos                     -> create pending device + redirect ?key=…
 *   ?seite=pos&key=<registration>  -> locked pairing screen (polls approval)
 *   ?seite=pos&device=pos-0001     -> registered: unlock regular POS UI
 *                                     (redirects to admin_pos with device param)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/device_registry.php';

$posDeviceParam = trim((string)($_GET['device'] ?? ''));
$posKeyParam = trim((string)($_GET['key'] ?? ''));

/** Redirect helper (discards any buffered output first). */
$posRedirect = static function (string $url): never {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $url);
    exit;
};

// --- Registered device: unlock the regular POS workspace ---------------------
if ($posDeviceParam !== '') {
    $posDev = device_find_by_id($posDeviceParam);
    if ($posDev !== null
        && (string)$posDev['status'] === 'registered'
        && (string)$posDev['device_type'] === 'POS') {
        // Unlock the regular POS UI (admin_pos standalone workspace).
        $posRedirect('index.php?seite=admin_pos&device=' . rawurlencode($posDeviceParam));
    }
    // Unknown/unregistered device -> restart pairing below.
    $posKeyParam = '';
}

// --- Key param: registered -> jump to device; pending -> show lock screen ----
$posDevice = null;
if ($posKeyParam !== '') {
    $posByKey = device_find_by_key($posKeyParam);
    if ($posByKey !== null && (string)$posByKey['status'] === 'registered') {
        $posRedirect('index.php?seite=pos&device=' . rawurlencode((string)$posByKey['id']));
    }
    if ($posByKey !== null && (string)$posByKey['device_type'] === 'POS') {
        $posDevice = $posByKey;
    }
}

// --- No valid key: create a pending device and redirect with the key ---------
if ($posDevice === null) {
    $posPending = device_register_pending('POS');
    $posRedirect('index.php?seite=pos&key=' . rawurlencode($posPending['registration_key']));
}

$posKey = (string)$posDevice['registration_key'];
$posLang = function_exists('i18n_sprache') ? i18n_sprache() : 'de';
$posLang = $posLang === 'en' ? 'en' : 'de';
$posCssVer = (int)(@filemtime(__DIR__ . '/../assets/css/ch-display.css') ?: 1);
$posJsVer = (int)(@filemtime(__DIR__ . '/../assets/js/device_pairing.js') ?: 1);

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
?><!DOCTYPE html>
<html lang="<?= $posLang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POS-Terminal – CINEHAUS</title>
    <link rel="stylesheet" href="assets/css/ch-display.css?v=<?= $posCssVer ?>">
</head>
<body class="dsp-body dsp-lang-<?= $posLang ?>"
      data-device-root
      data-device-type="POS"
      data-pair-key="<?= htmlspecialchars($posKey, ENT_QUOTES, 'UTF-8') ?>"
      data-target="?seite=pos">
<div id="dsp-app" class="dsp-app">
    <section class="dsp-pair" data-dsp-pair>
        <h1 class="dsp-pair__brand">CINEHAUS <span class="ch-badge">POS</span></h1>
        <p class="dsp-pair__hint">
            <?= $posLang === 'en'
                ? 'New POS terminal – enter this registration key under System &amp; Infrastructure → '
                    . 'Device Registration and approve it.'
                : 'Neues POS-Terminal – diesen Registrierungsschlüssel unter System &amp; Infrastruktur → '
                    . 'Geräte-Registrierung zuordnen und genehmigen.' ?>
        </p>
        <div class="dsp-pair__code" data-dsp-pair-code><?= htmlspecialchars($posKey, ENT_QUOTES, 'UTF-8') ?></div>
        <p class="dsp-pair__status">
            <?= $posLang === 'en'
                ? 'Waiting for admin approval …'
                : 'Warte auf Admin-Genehmigung …' ?>
        </p>
    </section>
</div>
<script src="assets/js/device_pairing.js?v=<?= $posJsVer ?>"></script>
</body>
</html>
