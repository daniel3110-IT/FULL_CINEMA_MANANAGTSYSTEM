<?php

/**
 * Page "admin_system" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_system.php · Ausgabe: app/views/admin_system.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_system.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_system.php';
}
