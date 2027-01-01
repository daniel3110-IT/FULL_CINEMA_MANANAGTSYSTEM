<?php

/**
 * Central application bootstrap (Phase II F-137, slice S1-A).
 *
 * Wires the shared layers in a fixed order: database shims, integration
 * flags, auth, app-mode allowlist, i18n, security headers and session.
 * Loaded by the front controller (app/index.php) before the router files.
 */

declare(strict_types=1);

require __DIR__ . '/../db.php';
require __DIR__ . '/../includes/integrations.php';   // Rev. 39: integration flags
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/app_mode.php';       // Rev. 83: container app-mode allowlist
require __DIR__ . '/../includes/i18n.php';           // Rev. 17: language switch DE/EN
require __DIR__ . '/../includes/security.php';       // Rev. 29: security headers (early)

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
