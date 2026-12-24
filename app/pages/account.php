<?php

/**
 * Page "account" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/account.php · Ausgabe: app/views/account.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/account.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/account.php';
}
