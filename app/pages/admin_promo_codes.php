<?php

/** Rev. 108: page "admin_promo_codes" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_promo_codes.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_promo_codes.php';
}