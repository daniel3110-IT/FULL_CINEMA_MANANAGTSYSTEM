<?php

/** Rev. 108: page "admin_template_editor" -> controller + view (RBAC marketing.manage). */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_template_editor.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_template_editor.php';
}