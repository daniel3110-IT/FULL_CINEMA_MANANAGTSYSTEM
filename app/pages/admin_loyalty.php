<?php

/**
 * Page "admin_loyalty" (Rev. 53): delegates to Controller + View.
 * Logic: app/controllers/admin_loyalty.php · Output: app/views/admin_loyalty.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_loyalty.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_loyalty.php';
}
