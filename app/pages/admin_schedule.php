<?php

/**
 * Page "admin_schedule" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_schedule.php · Ausgabe: app/views/admin_schedule.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_schedule.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_schedule.php';
}
