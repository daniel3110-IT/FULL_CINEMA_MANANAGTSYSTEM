<?php

/**
 * Page "gallery_vectorcraft" (Rev. 103): Galerie → VectorCraft.
 * Delegates to controllers/gallery_vectorcraft.php + views/gallery_vectorcraft.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/gallery_vectorcraft.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/gallery_vectorcraft.php';
}
