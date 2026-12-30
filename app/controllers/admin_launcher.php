<?php

/**
 * Controller: admin_launcher (Rev. 89) — Management Center → Services & Launcher.
 *
 * Unified app launcher: deep-links to every connected service, filtered by the
 * current session's RBAC permissions (includes/service_launcher.php).
 * Access: route_guard (admin_launcher => launcher.use, mgmt short-circuit) plus
 * requireRolle('mitarbeiter') — staff only.
 *
 * Rev. 92: entries are split into the two view sections — internal services
 * (Cinema Website, POS Kiosk, CinemaControlSystem Center) and external
 * systems & portals (Nextcloud, Dolibarr, Invoice Ninja + Nextcloud apps).
 */

declare(strict_types=1);

requireRolle('mitarbeiter');

require_once __DIR__ . '/../includes/service_launcher.php';

$launcherEntries = service_launcher_sichtbar();
// Rev. 92: split for the Internal / External card sections of the launcher view.
$launcherIntern  = array_values(array_filter(
    $launcherEntries,
    static fn(array $e): bool => ($e['gruppe'] ?? '') === 'internal'
));
$launcherExtern  = array_values(array_filter(
    $launcherEntries,
    static fn(array $e): bool => ($e['gruppe'] ?? '') === 'external'
));

// Rev. 114 (follow-up): the separate "Nextcloud Apps (rollenbasiert)" launcher
// group was removed — Nextcloud access lives exclusively in the external
// systems & portals section (admin_portale / service_launcher external entries).

// Rev. 103: Admin Overview data for the top of Services & Launcher (Start &
// Übersicht category) — RBAC-gated, null for plain staff.
require_once __DIR__ . '/../includes/admin_overview.php';
$adminUebersicht = admin_overview_darf() ? admin_overview_daten() : null;

// Rev. 114: Registered & active devices for launcher Section 2 (direct launch
// links for all registered POS terminals and displays with live status).
$registeredDevices = [];
try {
    require_once __DIR__ . '/../includes/device_registry.php';
    $registeredDevices = device_list_registered();
} catch (Throwable) {
    $registeredDevices = [];   // pre-migration DB -> empty list, launcher intact
}

$renderView = true;
