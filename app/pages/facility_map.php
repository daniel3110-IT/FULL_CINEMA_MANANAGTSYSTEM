<?php

/** Rev. 108+: page "facility_map" — employee-visible site & floor plan (Start & Übersicht). */

declare(strict_types=1);

require __DIR__ . '/../controllers/facility_map.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/facility_map.php';
}
