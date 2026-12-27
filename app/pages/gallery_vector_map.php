<?php

/**
 * Page "gallery_vector_map" (Rev. 103): Galerie → Interaktiver Kino-Lageplan.
 * Delegates to controllers/gallery_vector_map.php + views/gallery_vector_map.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/gallery_vector_map.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/gallery_vector_map.php';
}
