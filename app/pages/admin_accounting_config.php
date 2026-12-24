<?php

/**
 * Page "admin_accounting_config" (Rev. 73): Admin-Interface → Externe Buchhaltung.
 * Delegates to controller + view.
 * Logik: app/controllers/admin_accounting_config.php · Ausgabe: app/views/admin_accounting_config.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_accounting_config.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_accounting_config.php';
}
