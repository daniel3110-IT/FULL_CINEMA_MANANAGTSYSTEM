<?php

/**
 * Pilot-Seite "admin_films" (Rev. 45, G8-02): delegiert an Controller + View.
 * Logik: app/controllers/admin_films.php · Ausgabe: app/views/admin_films.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_films.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_films.php';
}
