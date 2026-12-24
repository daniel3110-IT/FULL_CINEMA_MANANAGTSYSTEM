<?php

/**
 * Page "combo" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/combo.php · Ausgabe: app/views/combo.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/combo.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/combo.php';
}
