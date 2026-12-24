<?php

/**
 * Page "admin_accounting" (Rev. 67 / WP3): Buchungen / Rechnungswesen.
 * Delegates to controller + view.
 * Logik: app/controllers/admin_accounting.php · Ausgabe: app/views/admin_accounting.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_accounting.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_accounting.php';
}