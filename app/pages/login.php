<?php

/**
 * Page "login" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/login.php · Ausgabe: app/views/login.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/login.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/login.php';
}
