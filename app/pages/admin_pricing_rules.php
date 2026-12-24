<?php

/**
 * Page "admin_pricing_rules" (Rev. 53): delegates to Controller + View.
 * Logic: app/controllers/admin_pricing_rules.php · Output: app/views/admin_pricing_rules.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_pricing_rules.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_pricing_rules.php';
}
