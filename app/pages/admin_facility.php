<?php

/** Rev. 108+: page "admin_facility" -> controller + view (RBAC facility.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_facility.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_facility.php';
}