<?php

/**
 * Page "admin_guestbook" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_guestbook.php · Ausgabe: app/views/admin_guestbook.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_guestbook.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_guestbook.php';
}
