<?php

/**
 * Page "admin_snacks" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_snacks.php · Ausgabe: app/views/admin_snacks.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_snacks.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_snacks.php';
}
