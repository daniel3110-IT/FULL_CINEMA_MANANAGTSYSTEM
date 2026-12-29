<?php

/** Rev. 108: page "admin_sim_marketing" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_sim_marketing.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_sim_marketing.php';
}