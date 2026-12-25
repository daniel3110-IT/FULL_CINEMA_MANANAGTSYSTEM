<?php

/**
 * Controller: admin_launcher (Rev. 89) — Management Center → Services & Launcher.
 *
 * Unified app launcher: deep-links to every connected service, filtered by the
 * current session's RBAC permissions (includes/service_launcher.php).
 * Access: route_guard (admin_launcher => launcher.use, mgmt short-circuit) plus
 * requireRolle('mitarbeiter') — staff only.
 */

declare(strict_types=1);

requireRolle('mitarbeiter');

require_once __DIR__ . '/../includes/service_launcher.php';
require_once __DIR__ . '/../includes/externe_portale.php';

$launcherEntries = service_launcher_sichtbar();

// Rev. 89: Management Center ↔ Nextcloud cross-links (Calendar/Plan, Mail,
// Tasks, Docs, Deck, Talk, Contacts) — role-filtered, open in a new window;
// LDAP staff only (same visibility rule as the "Externe Portale" page).
$ncPortale = ist_ldap_benutzer() ? externe_portale() : [];

$renderView = true;
