<?php

/**
 * Page "admin_scan" (Rev. 54): delegates to Controller + View.
 * Logic: app/controllers/admin_scan.php · Output: app/views/admin_scan.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_scan.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_scan.php';
}
