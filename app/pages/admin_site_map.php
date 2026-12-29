<?php

/** Rev. 108+: page "admin_site_map" -> controller + view (RBAC maps.view). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_site_map.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_site_map.php';
}