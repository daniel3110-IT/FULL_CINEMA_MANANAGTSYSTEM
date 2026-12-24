<?php

/**
 * Page "admin_ai_chat" (Rev. 84 S6d): embedded management AI chat.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_ai_chat.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_ai_chat.php';
}
