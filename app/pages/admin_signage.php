<?php

/**
 * Page "admin_signage" (Rev. 107): Management Center → Kino-Display (Signage).
 * Delegates to controllers/admin_signage.php + views/admin_signage.php.
 * RBAC: route guard admin_signage => signage.manage (fail-closed).
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_signage.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_signage.php';
}
