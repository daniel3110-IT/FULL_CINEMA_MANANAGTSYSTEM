<?php

/**
 * Page "admin_setup" (Rev. 83 S21): operator setup & demo-data wizard (v1).
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_setup.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_setup.php';
}
