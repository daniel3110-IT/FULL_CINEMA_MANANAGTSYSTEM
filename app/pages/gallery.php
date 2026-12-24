<?php

/**
 * Page "gallery" (Rev. 48, M1 – Fotogalerie): delegiert an Controller + View.
 * Logik: app/controllers/gallery.php · Ausgabe: app/views/gallery.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/gallery.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/gallery.php';
}
