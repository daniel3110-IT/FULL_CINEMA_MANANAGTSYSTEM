<?php

/**
 * Front controller bootstrap: every request goes through index.php?seite=…
 *
 * Phase II router split (S1-005): the route enum, title metadata and dispatch
 * live in app/core/router/{seite_enum,route_metadata,dispatch}.php (≤350
 * lines per file); this bootstrap only wires config, session, locale, includes.
 */

declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/includes/integrations.php';   // Rev. 39: Integration-Flags (§5.2)
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/app_mode.php';   // Rev. 83: container app-mode allowlist (ADR-01)
require __DIR__ . '/includes/i18n.php';   // Rev. 17: language switch DE/EN
require __DIR__ . '/includes/security.php';   // Rev. 29: security headers (early)
sec_heads_anwenden();

// Session hardening (httponly, SameSite, timeout) BEFORE any session use.
session_start_secure();

// Rev. 17: language switch (?sprache=de|en) + PRG redirect (clean URLs).
if (isset($_GET['sprache'])) {
    i18n_sprache_setzen((string)$_GET['sprache']);
    $paramKopie = $_GET;
    unset($paramKopie['sprache']);
    $zielUrl = (string)$_SERVER['SCRIPT_NAME']
        . ($paramKopie !== [] ? '?' . http_build_query($paramKopie) : '');
    header('Location: ' . $zielUrl);
    exit;
}

require __DIR__ . '/core/router/seite_enum.php';
require __DIR__ . '/core/router/route_metadata.php';
require __DIR__ . '/core/router/dispatch.php';
