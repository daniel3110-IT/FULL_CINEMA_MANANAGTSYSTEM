<?php

/**
 * Rev. 108+: Controller admin_equipment — equipment inventory.
 * RBAC: equipment.manage. Output: views/admin_equipment.php.
 */

declare(strict_types=1);

requireRecht('equipment.manage');
require_once __DIR__ . '/../includes/facility_lib.php';

$categoryFilter = isset($_GET['category']) ? (string)$_GET['category'] : null;
$statusFilter = isset($_GET['status']) ? (string)$_GET['status'] : null;
$equipment = facility_list_equipment($categoryFilter, $statusFilter);
$renderView = true;
