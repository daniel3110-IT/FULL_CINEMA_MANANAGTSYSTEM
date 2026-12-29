<?php

/**
 * Page "admin_pos_registry" (Rev. 112): Management Center -> POS & Display
 * Integrations -> POS Terminal Registry (1:n).
 * Delegates to controllers + views.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_pos_registry.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_pos_registry.php';
}
