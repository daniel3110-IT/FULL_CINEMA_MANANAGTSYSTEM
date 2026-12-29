<?php

/** Rev. 108: page "admin_event_marketing" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_event_marketing.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_event_marketing.php';
}