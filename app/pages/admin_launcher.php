<?php

/**
 * Page "admin_launcher" (Rev. 89): Management Center → Services & Launcher.
 * Delegates to controllers/admin_launcher.php + views/admin_launcher.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_launcher.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_launcher.php';
}
