<?php

/**
 * Page "admin_knowledge" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/admin_knowledge.php · Ausgabe: app/views/admin_knowledge.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_knowledge.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_knowledge.php';
}
