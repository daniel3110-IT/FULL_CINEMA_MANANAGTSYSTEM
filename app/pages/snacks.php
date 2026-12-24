<?php

/**
 * Page "snacks" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/snacks.php · Ausgabe: app/views/snacks.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/snacks.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/snacks.php';
}
