<?php

/** Rev. 108: page "admin_campaigns" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_campaigns.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_campaigns.php';
}