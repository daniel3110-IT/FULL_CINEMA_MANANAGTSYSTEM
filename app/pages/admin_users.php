<?php

/**
 * Page "admin_users" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_users.php · Ausgabe: app/views/admin_users.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_users.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_users.php';
}
