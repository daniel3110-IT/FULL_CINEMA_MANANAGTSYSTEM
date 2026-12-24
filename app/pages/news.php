<?php

/**
 * Page "news" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/news.php · Ausgabe: app/views/news.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/news.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/news.php';
}
