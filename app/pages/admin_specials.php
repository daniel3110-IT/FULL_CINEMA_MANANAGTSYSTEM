<?php

/**
 * Page "admin_specials" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_specials.php · Ausgabe: app/views/admin_specials.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_specials.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_specials.php';
}
