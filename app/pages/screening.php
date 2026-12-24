<?php

/**
 * Page "screening" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/screening.php · Ausgabe: app/views/screening.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/screening.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/screening.php';
}
