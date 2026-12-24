<?php

/**
 * Page "reviews" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/reviews.php · Ausgabe: app/views/reviews.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/reviews.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/reviews.php';
}
