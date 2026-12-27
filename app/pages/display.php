<?php

/**
 * Page "display" (Rev. 107): public, ZERO-AUTH standalone kiosk display shell.
 *
 * Dispatched before the layout by index.php — renders its own full HTML
 * document (no header nav, no admin shell, no login redirect). The JS engine
 * (assets/js/display_engine.js) fetches the public display API, shows a
 * pairing code until claimed, then renders the layout for the screen.
 *
 * URL:  ?seite=display                → pairing view (new/unpaired screen)
 *       ?seite=display&screen=<slug>  → bound display for that screen
 */

declare(strict_types=1);

$displaySlug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['screen'] ?? ''))) ?? '';
$displayLang = function_exists('i18n_sprache') ? i18n_sprache() : 'de';
$displayLang = $displayLang === 'en' ? 'en' : 'de';
$dispCssVer  = (int)(@filemtime(__DIR__ . '/../assets/css/ch-display.css') ?: 1);
$dispJsVer   = (int)(@filemtime(__DIR__ . '/../assets/js/display_engine.js') ?: 1);

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
?><!DOCTYPE html>
<html lang="<?= $displayLang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kino-Display – CINEHAUS</title>
    <link rel="stylesheet" href="assets/css/ch-display.css?v=<?= $dispCssVer ?>">
</head>
<body class="dsp-body dsp-lang-<?= $displayLang ?>" data-display-root
      data-screen-slug="<?= htmlspecialchars($displaySlug, ENT_QUOTES, 'UTF-8') ?>"
      data-api="?seite=api_public_display"
      data-lang="<?= $displayLang ?>">
<div id="dsp-app" class="dsp-app" data-dsp-app>
    <section class="dsp-pair" data-dsp-pair>
        <h1 class="dsp-pair__brand">CINEHAUS</h1>
        <p class="dsp-pair__hint" data-dsp-pair-hint>Kino-Display startet …</p>
        <div class="dsp-pair__code" data-dsp-pair-code>······</div>
        <p class="dsp-pair__status" data-dsp-pair-status>Verbinde …</p>
    </section>
</div>
<script type="module" src="assets/js/display_engine.js?v=<?= $dispJsVer ?>"></script>
</body>
</html>
