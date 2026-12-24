<?php

/**
 * Page "admin_news" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_news.php · Ausgabe: app/views/admin_news.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_news.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_news.php';
}
