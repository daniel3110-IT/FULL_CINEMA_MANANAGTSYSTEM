<?php

/**
 * Page "admin_timeline" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_timeline.php · Ausgabe: app/views/admin_timeline.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_timeline.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_timeline.php';
}
