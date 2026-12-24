<?php

/**
 * Page "register" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/register.php · Ausgabe: app/views/register.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/register.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/register.php';
}
