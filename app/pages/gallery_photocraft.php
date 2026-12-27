<?php

/**
 * Page "gallery_photocraft" (Rev. 103): Galerie → PhotoCraft.
 * Delegates to controllers/gallery_photocraft.php + views/gallery_photocraft.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/gallery_photocraft.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/gallery_photocraft.php';
}
