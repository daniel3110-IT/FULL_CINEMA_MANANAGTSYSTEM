<?php

/**
 * Page "admin_gastro_control" (Rev. 120, F-035): Gastronomie Management
 * Control Center. Delegates to the restaurant module controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../modules/restaurant/controllers/gastro_control.php';
if ($renderView ?? false) {
    require __DIR__ . '/../modules/restaurant/views/gastro_control.php';
}
