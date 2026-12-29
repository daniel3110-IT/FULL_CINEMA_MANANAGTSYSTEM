<?php

/** Rev. 108+: page "admin_maintenance" -> controller + view (RBAC maintenance.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_maintenance.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_maintenance.php';
}