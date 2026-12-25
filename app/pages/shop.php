<?php

/**
 * Page "shop" (Rev. 98): public cinema merchandise & gift shop.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/shop.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/shop.php';
}
