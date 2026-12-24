<?php

/**
 * Controller: admin_panel (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_panel.php.
 * Admin interface (Rev. 25, client request "classic admin page with
 * link navigation"): two-column layout — on the left a persistent, grouped
 * Navigation ALLER Administratorfunktionen, rechts Schnellzugriff + Suchfeld.
 * Rev. 48.9: KPIs (live), statistics and the screening schedule moved into the
 * Management-Interface (controllers/views/management.php) gewandert.
 * Dependency-free (no JS framework); every previous admin_* page stays
 * preserved and reachable from here. Planning:
 * docs/02_architecture_and_design/admin_panel_planning.md.
 */

declare(strict_types=1);

requireRolle('mgmt');

// Rev. 41: shared admin navigation (replaces the former bottom bar in the header).
require_once __DIR__ . '/../includes/admin_nav.php';

// Rev. 48 (FR-6): quick links for the most frequent admin tasks.
$schnellzugriff = [
    ['label' => __t('Neuen Film anlegen', 'Create new film'), 'link' => 'admin_films', 'icon' => 'film'],
    ['label' => __t('Neue Vorstellung planen', 'Plan new screening'), 'link' => 'admin_schedule', 'icon' => 'calendar'],
    ['label' => __t('Gutschein generieren', 'Generate voucher'), 'link' => 'admin_vouchers', 'icon' => 'gift'],
    // Rev. 57: statistics and screening schedule moved to the Management-Interface
    // (management_nav.php) — removed from the Admin-Interface quick links.
    ['label' => __t('Belege / PDF-Vorschau', 'Receipts / PDF preview'), 'link' => 'admin_receipts', 'icon' => 'ticket'],
];

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
