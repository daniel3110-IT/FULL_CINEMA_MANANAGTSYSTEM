<?php

/**
 * Rev. 108+: Controller admin_facility — facility/room overview.
 * RBAC: facility.manage. Output: views/admin_facility.php.
 */

declare(strict_types=1);

requireRecht('facility.manage');
require_once __DIR__ . '/../includes/facility_lib.php';

$stats = facility_count_stats();
$typeFilter = isset($_GET['type']) ? (string)$_GET['type'] : null;
$floorFilter = isset($_GET['floor']) ? (int)$_GET['floor'] : null;
$rooms = facility_list_rooms($typeFilter, $floorFilter);
$renderView = true;
