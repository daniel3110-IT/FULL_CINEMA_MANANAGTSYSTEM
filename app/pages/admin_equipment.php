<?php

/** Rev. 108+: page "admin_equipment" -> controller + view (RBAC equipment.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_equipment.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_equipment.php';
}