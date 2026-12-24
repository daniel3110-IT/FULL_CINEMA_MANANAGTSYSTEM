<?php

/**
 * Page "deals" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/deals.php · Ausgabe: app/views/deals.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/deals.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/deals.php';
}
