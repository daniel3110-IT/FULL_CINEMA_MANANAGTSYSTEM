<?php

/**
 * Page "seating_chart" (G8-02 Phase 3): delegiert an Controller + View.
 * Logik: app/controllers/seating_chart.php · Ausgabe: app/views/seating_chart.php
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/seating_chart.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/seating_chart.php';
}
