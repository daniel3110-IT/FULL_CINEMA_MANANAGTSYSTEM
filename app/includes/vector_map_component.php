<?php

/**
 * Rev. 108+: Reusable unified interactive vector-map component.
 *
 * Rev. 109: rendering delegates to the modular interactive map
 * (app/includes/interactive-map/map-renderer.php + app/assets/interactive-map/)
 * so gallery_vector_map, facility_map, admin_site_map and admin_facility embed
 * ONE consistent map (visitor or employee mode).
 */

declare(strict_types=1);

require_once __DIR__ . '/gallery_rooms.php';

/**
 * Legacy JS payload of the former vector_map.js component (kept for backward
 * compatibility; the unified map ships its own #imap-data payload).
 *
 * @param array{svg_eg?:string,svg_og?:string,mode?:string} $opts
 * @return array<string,mixed>
 */
function vector_map_payload(array $opts = []): array
{
    $rooms = vector_map_rooms() + vector_map_extra_rooms();
    $counts = vector_map_staff_counts();
    $roomStaff = [];
    $roomIcons = [];
    $roomVis = [];
    foreach ($rooms as $id => $room) {
        $roomStaff[$id] = vector_map_room_staff($room, $counts);
        $roomIcons[$id] = vector_map_icon($id, $room);
        $roomVis[$id] = (string)($room['visibility'] ?? vector_map_room_visibility($id, $room));
    }
    $view = (($opts['mode'] ?? 'visitor') === 'employee') ? 'employee' : 'visitor';
    return [
        'rooms'      => $rooms,
        'staff'      => $roomStaff,
        'icons'      => $roomIcons,
        'visibility' => $roomVis,
        'view'       => $view,
        'legend'     => vector_map_icon_legend(),
        'svg'        => [
            'eg' => $opts['svg_eg'] ?? 'assets/img/vector/cinema_floorplan_eg.svg',
            'og' => $opts['svg_og'] ?? 'assets/img/vector/cinema_floorplan_og.svg',
        ],
    ];
}

/** Render the unified interactive map (visitor or employee mode). */
function vector_map_render(array $opts = []): void
{
    require_once __DIR__ . '/interactive-map/map-renderer.php';
    $mode = (($opts['mode'] ?? 'visitor') === 'employee') ? 'employee' : 'visitor';
    imap_render(['mode' => $mode]);
}
