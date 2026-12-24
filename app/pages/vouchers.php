<?php

/**
 * Page "vouchers" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/vouchers.php · Ausgabe: app/views/vouchers.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/vouchers.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/vouchers.php';
}
