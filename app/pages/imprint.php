<?php

/**
 * Page "imprint" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/imprint.php · Ausgabe: app/views/imprint.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/imprint.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/imprint.php';
}
