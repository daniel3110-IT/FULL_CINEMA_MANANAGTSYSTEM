<?php

/**
 * Page "admin_external_links" (Rev. 60B): delegiert an Controller + View.
 * Logik: app/controllers/admin_external_links.php · Ausgabe: app/views/admin_external_links.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_external_links.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_external_links.php';
}
