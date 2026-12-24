<?php

/**
 * Page "admin_portale" (Rev. 72 / Slice 2): Management-Interface → Externe Portale.
 * Delegates to controllers/admin_portale.php + views/admin_portale.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_portale.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_portale.php';
}
