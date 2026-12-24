<?php

/**
 * Pilot-Seite "film" (Rev. 45, G8-02): delegiert an Controller + View.
 * Logik: app/controllers/film.php · Ausgabe: app/views/film.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/film.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/film.php';
}
