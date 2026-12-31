<?php

/**
 * Page "admin_halls" (Rev. F069): dynamische Säle- & Location-Verwaltung.
 * Delegiert an Controller + View (Rev. 45 MVC split).
 * Logik: app/controllers/admin_halls.php · Ausgabe: app/views/admin_halls.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_halls.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_halls.php';
}
