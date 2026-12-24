<?php

/**
 * Page "admin_panel" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_panel.php · Ausgabe: app/views/admin_panel.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_panel.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_panel.php';
}
