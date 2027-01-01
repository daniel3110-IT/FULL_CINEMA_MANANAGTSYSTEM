<?php

/**
 * Page "admin_nc_status" (Rev. 122, F-107): delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_nc_status.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_nc_status.php';
}
