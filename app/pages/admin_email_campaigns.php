<?php

/** Rev. 108: page "admin_email_campaigns" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_email_campaigns.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_email_campaigns.php';
}