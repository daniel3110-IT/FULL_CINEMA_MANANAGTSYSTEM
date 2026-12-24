<?php

/**
 * Page "admin_time_tracking" (Rev. 73): Zeiterfassung (Management-Interface).
 * Delegates to controller + view.
 * Logik: app/controllers/admin_time_tracking.php · Ausgabe: app/views/admin_time_tracking.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_time_tracking.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_time_tracking.php';
}
