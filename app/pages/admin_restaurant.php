<?php

/**
 * Page "admin_restaurant" (Rev. 84 S2c): gastronomy & restaurant management.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_restaurant.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_restaurant.php';
}
