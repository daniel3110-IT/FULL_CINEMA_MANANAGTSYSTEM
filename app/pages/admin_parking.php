<?php

/** Rev. 108+: page "admin_parking" -> controller + view (RBAC parking.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_parking.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_parking.php';
}