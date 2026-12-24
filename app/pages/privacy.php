<?php

/**
 * Page "privacy" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/privacy.php · Ausgabe: app/views/privacy.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/privacy.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/privacy.php';
}
