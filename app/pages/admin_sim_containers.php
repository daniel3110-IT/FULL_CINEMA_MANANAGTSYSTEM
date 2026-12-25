<?php

/**
 * Page "admin_sim_containers" (Rev. 89): Management Center → Simulation & Test
 * Containers. Delegates to controllers/admin_sim_containers.php + views.
 */

declare(strict_types=1);

require __DIR__ . '/../controllers/admin_sim_containers.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_sim_containers.php';
}
