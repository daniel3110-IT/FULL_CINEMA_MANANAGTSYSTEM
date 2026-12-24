<?php

/**
 * Page "admin_nextcloud" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_nextcloud.php · Ausgabe: app/views/admin_nextcloud.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_nextcloud.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_nextcloud.php';
}
