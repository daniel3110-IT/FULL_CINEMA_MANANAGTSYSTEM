<?php

/**
 * Page "galerie" (Rev. 105): public Gallery with 5 subcategories
 * (interactive 2D floor plan, auditoriums/VIP, foyer, bar & lounge, halltech).
 * Delegates to controllers/GalerieController.php + views/galerie.php.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/GalerieController.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/galerie.php';
}
