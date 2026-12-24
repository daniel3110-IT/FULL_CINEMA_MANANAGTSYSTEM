<?php

/**
 * Page "admin_bar" (Rev. 84 S3c): bar & lounge management.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_bar.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_bar.php';
}
