<?php

/**
 * Page "reservation" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/reservation.php · Ausgabe: app/views/reservation.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/reservation.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/reservation.php';
}
