<?php

/**
 * Page "admin_collections" (Rev. 63): delegiert an Controller + View.
 * Logik: app/controllers/admin_collections.php · Ausgabe: views/admin_collections.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_collections.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_collections.php';
}
