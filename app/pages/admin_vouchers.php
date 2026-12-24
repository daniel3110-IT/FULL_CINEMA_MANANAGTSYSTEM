<?php

/**
 * Page "admin_vouchers" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_vouchers.php · Ausgabe: app/views/admin_vouchers.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_vouchers.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_vouchers.php';
}
