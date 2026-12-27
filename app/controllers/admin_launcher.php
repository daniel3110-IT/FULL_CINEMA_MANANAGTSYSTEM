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
require_once __DIR__ . '/../includes/externe_portale.php';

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

// Rev. 89: Management Center ↔ Nextcloud cross-links (Calendar/Plan, Mail,
// Tasks, Docs, Deck, Talk, Contacts) — role-filtered, open in a new window;
// LDAP staff only (same visibility rule as the "Externe Portale" page).
$ncPortale = ist_ldap_benutzer() ? externe_portale() : [];

// Rev. 103: Admin Overview data for the top of Services & Launcher (Start &
// Übersicht category) — RBAC-gated, null for plain staff.
require_once __DIR__ . '/../includes/admin_overview.php';
$adminUebersicht = admin_overview_darf() ? admin_overview_daten() : null;

$renderView = true;
