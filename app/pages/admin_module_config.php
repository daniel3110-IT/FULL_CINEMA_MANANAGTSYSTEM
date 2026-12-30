<?php

/**
 * Page "admin_module_config" (wave refactor_media_data_separation, Slice P5):
 * extension-module on/off (runtime toggle). Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_module_config.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_module_config.php';
}
