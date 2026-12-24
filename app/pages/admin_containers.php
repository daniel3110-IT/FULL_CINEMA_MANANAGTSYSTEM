<?php

/**
 * Page "admin_containers" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_containers.php · Ausgabe: app/views/admin_containers.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_containers.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_containers.php';
}
