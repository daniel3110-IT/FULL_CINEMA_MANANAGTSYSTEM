<?php

/**
 * Pilot-Seite "home" (Rev. 45, G8-02): delegiert an Controller + View.
 * Logik: app/controllers/home.php · Ausgabe: app/views/home.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/home.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/home.php';
}
