<?php

/** Rev. 108: page "admin_social_posts" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_social_posts.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_social_posts.php';
}