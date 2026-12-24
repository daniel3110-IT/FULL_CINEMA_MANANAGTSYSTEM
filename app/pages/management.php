<?php

/**
 * Page "management" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/management.php · Ausgabe: app/views/management.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/management.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/management.php';
}
