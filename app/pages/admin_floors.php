<?php

/**
 * Page "admin_floors" (Rev. 84 S5d): multi-floor & zone operations board.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_floors.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_floors.php';
}
