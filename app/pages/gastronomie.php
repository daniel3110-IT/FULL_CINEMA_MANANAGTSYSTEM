<?php

/**
 * Page "gastronomie" (Rev. 84 S2b): public gastronomy & restaurant page.
 * Delegates to controller + view.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/gastronomie.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/gastronomie.php';
}
