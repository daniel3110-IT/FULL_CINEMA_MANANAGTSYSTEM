<?php

/**
 * Page "display" (Rev. 107, extended Rev. 114): public, ZERO-AUTH standalone
 * kiosk display shell.
 *
 * Rev. 114 flows (multi-instance device registration):
 *   ?seite=display                 -> create pending device + redirect ?key=…
 *   ?seite=display&key=<key>       -> locked registration screen (polling)
 *   ?seite=display&device=disp-…   -> registered display (heartbeat + scenes
 *                                     from the Display Configurator)
 * Legacy flow (compat): ?seite=display&screen=<slug> -> old signage engine.
 */

declare(strict_types=1);

$displaySlug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['screen'] ?? ''))) ?? '';
$displayLang = function_exists('i18n_sprache') ? i18n_sprache() : 'de';
$displayLang = $displayLang === 'en' ? 'en' : 'de';
$dispCssVer  = (int)(@filemtime(__DIR__ . '/../assets/css/ch-display.css') ?: 1);
$dispJsVer   = (int)(@filemtime(__DIR__ . '/../assets/js/display_engine.js') ?: 1);
$pairJsVer   = (int)(@filemtime(__DIR__ . '/../assets/js/device_pairing.js') ?: 1);
$renderJsVer = (int)(@filemtime(__DIR__ . '/../assets/js/device_display_renderer.js') ?: 1);

/** Redirect helper (discards buffered output first). */
$dispRedirect = static function (string $url): never {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $url);
    exit;
};

/** Build the current display URL with changed query params (null removes). */
$dispWithParam = static function (array $params): string {
    $query = array_merge($_GET, $params);
    foreach ($query as $k => $v) {
        if ($v === null || $v === '') {
            unset($query[$k]);
        }
    }
    return 'index.php?' . http_build_query($query);
};

$dispDeviceParam = trim((string)($_GET['device'] ?? ''));
$dispKeyParam = trim((string)($_GET['key'] ?? ''));
$dispMode = 'legacy';          // legacy | registered | pairing
$dispDevice = null;

try {
    require_once __DIR__ . '/../includes/device_registry.php';

    if ($dispDeviceParam !== '') {
        $candidate = device_find_by_id($dispDeviceParam);
        if ($candidate !== null
            && (string)$candidate['status'] === 'registered'
            && (string)$candidate['device_type'] === 'DISPLAY') {
            $dispDevice = $candidate;
            $dispMode = 'registered';
        } else {
            $dispKeyParam = '';   // invalid device -> restart pairing
            $dispDeviceParam = '';
        }
    }

    if ($dispMode !== 'registered') {
        if ($dispKeyParam !== '') {
            $byKey = device_find_by_key($dispKeyParam);
            if ($byKey !== null && (string)$byKey['status'] === 'registered') {
                $dispRedirect($dispWithParam(['key' => null, 'device' => (string)$byKey['id']]));
            }
            if ($byKey !== null && (string)$byKey['device_type'] === 'DISPLAY'
                && (string)$byKey['status'] === 'pending') {
                $dispDevice = $byKey;
                $dispMode = 'pairing';
            }
        }
        if ($dispDevice === null && $displaySlug === '') {
            // No valid key + no legacy screen slug -> create a new pending device.
            $pending = device_register_pending('DISPLAY');
            $dispRedirect($dispWithParam(['key' => $pending['registration_key'], 'device' => null]));
        }
    }
} catch (Throwable $e) {
    // Pre-migration database (devices table missing) -> keep legacy signage flow.
    error_log('display.php device mode unavailable: ' . $e->getMessage());
    $dispMode = 'legacy';
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

$dispPairKey = $dispMode === 'pairing' ? (string)($dispDevice['registration_key'] ?? '') : '';
$dispRegId = $dispMode === 'registered' ? (string)($dispDevice['id'] ?? '') : '';
?><!DOCTYPE html>
<html lang="<?= $displayLang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kino-Display – CINEHAUS</title>
    <link rel="stylesheet" href="assets/css/ch-display.css?v=<?= $dispCssVer ?>">
</head>
<body class="dsp-body dsp-lang-<?= $displayLang ?>"
      data-display-root
      data-device-root
      data-device-type="DISPLAY"
<?php if ($dispRegId !== '') : ?>
      data-device-id="<?= htmlspecialchars($dispRegId, ENT_QUOTES, 'UTF-8') ?>"
<?php endif; ?>
<?php if ($dispPairKey !== '') : ?>
      data-pair-key="<?= htmlspecialchars($dispPairKey, ENT_QUOTES, 'UTF-8') ?>"
      data-target="?seite=display"
<?php endif; ?>
      data-screen-slug="<?= htmlspecialchars($displaySlug, ENT_QUOTES, 'UTF-8') ?>"
      data-api="?seite=api_public_display"
      data-lang="<?= $displayLang ?>">
<div id="dsp-app" class="dsp-app" data-dsp-app>
<?php if ($dispMode === 'registered') : ?>
    <div class="dsp-device-stage" data-device-stage></div>
<?php elseif ($dispMode === 'pairing') : ?>
    <section class="dsp-pair" data-dsp-pair>
        <h1 class="dsp-pair__brand">CINEHAUS</h1>
        <p class="dsp-pair__hint">
            <?= $displayLang === 'en'
                ? 'New display – enter this registration key under System &amp; Infrastructure → '
                    . 'Device Registration and approve it.'
                : 'Neues Display – diesen Registrierungsschlüssel unter System &amp; Infrastruktur → '
                    . 'Geräte-Registrierung zuordnen und genehmigen.' ?>
        </p>
        <div class="dsp-pair__code" data-dsp-pair-code><?= htmlspecialchars($dispPairKey, ENT_QUOTES, 'UTF-8') ?></div>
        <p class="dsp-pair__status" data-dsp-pair-status>
            <?= $displayLang === 'en' ? 'Waiting for admin approval …' : 'Warte auf Admin-Genehmigung …' ?>
        </p>
    </section>
<?php else : ?>
    <section class="dsp-pair" data-dsp-pair>
        <h1 class="dsp-pair__brand">CINEHAUS</h1>
        <p class="dsp-pair__hint" data-dsp-pair-hint>Kino-Display startet …</p>
        <div class="dsp-pair__code" data-dsp-pair-code>······</div>
        <p class="dsp-pair__status" data-dsp-pair-status>Verbinde …</p>
    </section>
<?php endif; ?>
</div>
<?php if ($dispMode === 'legacy') : ?>
<script type="module" src="assets/js/display_engine.js?v=<?= $dispJsVer ?>"></script>
<?php else : ?>
<script src="assets/js/device_pairing.js?v=<?= $pairJsVer ?>"></script>
<?php if ($dispMode === 'registered') : ?>
<script defer src="assets/js/device_display_renderer.js?v=<?= $renderJsVer ?>"></script>
<?php endif; ?>
<?php endif; ?>
</body>
</html>
