<?php

/**
 * Page "gruppenkino" (Rev. 80): delegiert an Controller + View.
 * Logik: app/controllers/gruppenkino.php · Ausgabe: app/views/gruppenkino.php
 * Public route — accessible for guests, logged-in users and POS (no auth required).
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/gruppenkino.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/gruppenkino.php';
}
