<?php

/**
 * Page "admin_pos" (Rev. 48.4): delegiert an Controller + View.
 * Logik: app/controllers/admin_pos.php · Ausgabe: app/views/admin_pos.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_pos.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_pos.php';
}
