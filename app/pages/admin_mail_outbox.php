<?php

/**
 * Page "admin_mail_outbox" (Rev. 122, F-116): delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_mail_outbox.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_mail_outbox.php';
}
