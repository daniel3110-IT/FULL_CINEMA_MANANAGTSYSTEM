<?php

/**
 * Rev. 108+: Controller admin_parking — parking space overview.
 * RBAC: parking.manage. Output: views/admin_parking.php.
 */

declare(strict_types=1);

requireRecht('parking.manage');
require_once __DIR__ . '/../includes/facility_lib.php';

$zoneFilter = isset($_GET['zone']) ? (string)$_GET['zone'] : null;
$spaces = facility_list_parking($zoneFilter);
$occupancy = facility_parking_occupancy();
$renderView = true;
