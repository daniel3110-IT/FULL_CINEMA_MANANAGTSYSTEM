<?php

/**
 * Page "accessibility" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/accessibility.php · Ausgabe: app/views/accessibility.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/accessibility.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/accessibility.php';
}
