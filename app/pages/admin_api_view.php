<?php

/**
 * Page "admin_api_view" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_api_view.php · Ausgabe: app/views/admin_api_view.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_api_view.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_api_view.php';
}
