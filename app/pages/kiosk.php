<?php

/**
 * Page "kiosk" (Rev. 97): standalone customer self-service kiosk.
 * Replaces the former "Self-Service Kiosk" tab inside ?seite=admin_pos.
 * Fullscreen customer flow — no admin controls, no register drawer buttons.
 * Delegates to controllers/kiosk.php · views/kiosk.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/kiosk.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/kiosk.php';
}
