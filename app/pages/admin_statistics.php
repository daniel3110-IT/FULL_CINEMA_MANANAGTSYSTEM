<?php

/**
 * Page "admin_statistics" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_statistics.php · Ausgabe: app/views/admin_statistics.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_statistics.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_statistics.php';
}
