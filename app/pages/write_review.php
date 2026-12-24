<?php

/**
 * Page "write_review" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/write_review.php · Ausgabe: app/views/write_review.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/write_review.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/write_review.php';
}
