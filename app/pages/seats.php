<?php

/**
 * Pilot-Seite "seats" (Rev. 45, G8-02): delegiert an Controller + View.
 * Logik: app/controllers/seats.php · Ausgabe: app/views/seats.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/seats.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/seats.php';
}
