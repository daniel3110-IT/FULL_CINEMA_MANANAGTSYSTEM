<?php

/**
 * Page "admin_display_registry" (Rev. 112): Management Center -> POS & Display
 * Integrations -> Interactive Display Registry (1:n, kiosk lock, offline fallback).
 * Delegates to controllers + views.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_display_registry.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_display_registry.php';
}
