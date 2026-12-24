<?php

/**
 * Page "admin_gallery" (Rev. 48, M1 – Fotogalerie): delegiert an Controller + View.
 * Logik: app/controllers/admin_gallery.php · Ausgabe: app/views/admin_gallery.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_gallery.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_gallery.php';
}
