<?php

/** Rev. 108+: page "admin_floor_plans" -> controller + view (RBAC maps.view). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_floor_plans.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_floor_plans.php';
}