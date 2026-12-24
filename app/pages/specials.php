<?php

/**
 * Page "specials" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/specials.php · Ausgabe: app/views/specials.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/specials.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/specials.php';
}
