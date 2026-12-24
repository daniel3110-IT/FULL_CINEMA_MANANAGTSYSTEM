<?php

/**
 * Page "admin_webhooks" (Rev. 53): delegates to Controller + View.
 * Logic: app/controllers/admin_webhooks.php · Output: app/views/admin_webhooks.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_webhooks.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_webhooks.php';
}
