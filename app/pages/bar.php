<?php

/**
 * Page "bar" (Rev. 84 S3b): public luxury bar & lounge page.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/bar.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/bar.php';
}
