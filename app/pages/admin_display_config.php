<?php

/**
 * Page "admin_display_config" (Rev. 114): Management Center ->
 * Marketing & Events -> Display-Konfigurator (Display Configurator).
 * Delegates to controllers/admin_display_config.php + views/.
 *
 * RBAC: route guard admin_display_config => displays.configure (fail-closed).
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_display_config.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_display_config.php';
}
