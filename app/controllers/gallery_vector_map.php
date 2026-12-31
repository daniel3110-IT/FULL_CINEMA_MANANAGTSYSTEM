<?php

/**
 * Controller: gallery_vector_map (Rev. 103) — Management Center Gallery →
 * Interaktiver Kino-Lageplan (Vector Map).
 *
 * Data: room registry (includes/gallery_rooms.php), live staff counts per
 * role (best-effort) and the static SVG floor plans (EG/OG) under
 * assets/img/vector/. Output: views/gallery_vector_map.php.
 * Access: Rev. 116 — content/gallery permission (gallery.manage), like its
 * siblings gallery_vectorcraft / gallery_photocraft; the every-employee map is
 * Start & Live → facility_map ("Lageplan & Grundrisse").
 */

declare(strict_types=1);

requireRolle('mitarbeiter');
requireRecht('gallery.manage');

require_once __DIR__ . '/../includes/gallery_rooms.php';

$vectorRooms       = vector_map_rooms();
$vectorStaffCounts = vector_map_staff_counts();

// Pre-compute the headcount per room for the embedded JS payload (inspector +
// live-staffing layer).
$vectorRoomStaff = [];
foreach ($vectorRooms as $roomId => $room) {
    $vectorRoomStaff[$roomId] = vector_map_room_staff($room, $vectorStaffCounts);
}

// Rev. 108+: icon overlay — per-room pictogram name + legend catalogue.
$vectorRoomIcons = [];
foreach ($vectorRooms as $roomId => $room) {
    $vectorRoomIcons[$roomId] = vector_map_icon($roomId, $room);
}
$vectorIconLegend = vector_map_icon_legend();

// Ensure the static SVG assets exist (Tier-1 deterministic assets shipped in repo).
$vectorSvgEg = 'assets/img/vector/cinema_floorplan_eg.svg';
$vectorSvgOg = 'assets/img/vector/cinema_floorplan_og.svg';

$renderView = true;
