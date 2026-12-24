<?php

/**
 * Page "admin_talk" (Rev. 84 S6b): Nextcloud Talk management page.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_talk.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_talk.php';
}
