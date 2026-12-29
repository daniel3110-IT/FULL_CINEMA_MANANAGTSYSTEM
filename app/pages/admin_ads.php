<?php

/** Rev. 108: page "admin_ads" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_ads.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_ads.php';
}