<?php

/**
 * Page "admin_reservations" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_reservations.php · Ausgabe: app/views/admin_reservations.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_reservations.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_reservations.php';
}
