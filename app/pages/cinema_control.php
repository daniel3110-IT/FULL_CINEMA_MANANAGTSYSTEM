<?php

/**
 * Page "cinema_control" (Rev. 71): delegates to Controller + View.
 * Logic: app/controllers/cinema_control.php · Output: app/views/cinema_control.php
 * Spec: docs/01_project_topics/00_OPEN_TOPICS/SPEC_cinema_control_center.md
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/cinema_control.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/cinema_control.php';
}
