<?php

/**
 * Pilot-Seite "program" (Rev. 45, G8-02): delegiert an Controller + View.
 * Logik: app/controllers/program.php · Ausgabe: app/views/program.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/program.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/program.php';
}
