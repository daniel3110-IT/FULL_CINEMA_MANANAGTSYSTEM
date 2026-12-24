<?php

/**
 * Page "admin_ai" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_ai.php · Ausgabe: app/views/admin_ai.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_ai.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_ai.php';
}
