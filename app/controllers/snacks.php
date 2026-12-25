<?php

/**
 * Controller: snacks (Rev. 88) – public "Snacks & Drinks" page.
 *
 * Unified gastronomy catalog: Dolibarr REST (cached) first, the legacy Snack
 * table as graceful fallback. The former "current week" empty-state blocker
 * is removed — the full catalog always renders when data exists.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gastro_catalog.php';

$gastroKatalog   = gastro_catalog_load('snacks');
$gastroPills     = gastro_scope_pills('snacks');
$snackThekeOffen = konfiguration('gastro_snacks_counter_open', '1') === '1';

// Rev. 88: render the view only when the controller did not abort early.
$renderView = true;
