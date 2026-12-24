<?php

/**
 * Pilot-Seite "archive" (Rev. 45, G8-02): delegiert an Controller + View.
 * Logik: app/controllers/archive.php · Ausgabe: app/views/archive.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/archive.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/archive.php';
}
