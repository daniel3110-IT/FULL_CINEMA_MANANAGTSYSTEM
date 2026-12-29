<?php

/** Rev. 108: page "admin_messenger" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_messenger.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_messenger.php';
}