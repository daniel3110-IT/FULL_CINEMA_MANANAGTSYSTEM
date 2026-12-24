<?php

/**
 * Page "admin_shifts" (Rev. 83 S20, ADR-04b): shift scheduling.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_shifts.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_shifts.php';
}
