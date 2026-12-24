<?php

/**
 * Page "admin_employees" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_employees.php · Ausgabe: app/views/admin_employees.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_employees.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_employees.php';
}
