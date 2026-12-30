<?php

/**
 * Rev. 109/110: Seed script — interactive map data into the database (Dev/Test only).
 *
 * Fills the existing facility tables with the unified-map dataset (single source
 * of truth = app/includes/interactive-map/map-data.php + map-data-extra.php):
 *   - facility_rooms : 86 map rooms (10 floors incl. 4./5. OG) as room numbers
 *                      IM-<FLOOR>-<nn> with coordinates_json
 *                      {"x","y","width","height"} (250×180 m grid)
 *   - parking_spaces : planned zones L1–L5 (680), V-UG1/2 (240), DIS (35),
 *                      EV (25), VIP (20), MC (25), P-B1..P-B3 (210) = 1,235 bars
 *                      with map_coordinates_json {"x","y"}
 *
 * Idempotent: INSERT ... ON DUPLICATE KEY UPDATE on room_number / (zone, number).
 * Run: php dev_and_test/tes_seed/seed_interactive_map.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php dev_and_test/tes_seed/seed_interactive_map.php\n");
}

require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/includes/interactive-map/map-data.php';

/** Floor key → int level (facility_rooms.floor_level: 0=EG, -1=UG, 1+=OG). */
function imap_seed_floor_level(string $floor): int
{
    return match ($floor) {
        'b3' => -3,
        'b2' => -2,
        'b1' => -1,
        'f1' => 1,
        'f2' => 2,
        'f3' => 3,
        'f4' => 4,
        'f5' => 5,
        default => 0,   // gf + site
    };
}

/** Centre point → building_section (north|south|east|west|central|parking|garden). */
function imap_seed_section(array $r): string
{
    $cx = (int)$r['x'] + (int)$r['w'] / 2;
    $cy = (int)$r['y'] + (int)$r['h'] / 2;
    if ($r['f'] === 'site') {
        return $cy < 60 ? 'garden' : 'south';
    }
    if ($cx >= 190) {
        return 'parking';          // east mobility hub incl. visitor garage
    }
    if ($cx < 60) {
        return 'west';             // west operations & logistics wing
    }
    if ($cy >= 130) {
        return 'south';            // entrance / foyer belt
    }
    return 'central';
}

/** Map registry room → facility_rooms.room_type enum value. */
function imap_seed_room_type(array $r): string
{
    $i   = (string)($r['i'] ?? '');
    $cat = (string)($r['cat'] ?? '');
    $acc = (string)($r['acc'] ?? '');

    if ($cat === 'outdoor') {
        return 'landscape';
    }
    if ($cat === 'hall') {
        return 'auditorium';
    }
    $byIcon = [
        'popcorn'   => 'concession',
        'bar'       => 'bar',
        'kitchen'   => $acc === 'staff' ? 'staff_break' : 'restaurant',
        'vip'       => 'vip_lounge',
        'ticket'    => 'ticket_counter',
        'entrance'  => 'entrance',
        'foyer'     => 'lobby',
        'shop'      => 'merchandise',
        'arcade'    => 'arcade',
        'wc'        => 'restroom_male',
        'firstaid'  => 'emergency_exit',
        'projector' => 'projection',
        'server'    => 'server_room',
        'hvac'      => 'hvac',
        'storage'   => 'storage',
        'loading'   => 'drop_off',
        'bus'       => 'drop_off',
        'train'     => 'corridor',
        'parking'   => $r['f'] === 'site' ? 'drop_off' : 'parking_indoor',
        'tree'      => 'landscape',
        'kids'      => 'landscape',
        'tech'      => 'electrical',
    ];
    if ($i === 'office') {
        $de = (string)($r['de'] ?? '');
        if (str_contains($de, 'Pausenlounge')) {
            return 'staff_break';
        }
        if (str_contains($de, 'Schulungszentrum')) {
            return 'meeting';
        }
        return $acc === 'mgmt' ? 'office_mgmt' : 'office_admin';
    }
    return $byIcon[$i] ?? 'corridor';
}

/** Map access (public|vip|staff|technical|mgmt) → facility_rooms.access_level enum. */
function imap_seed_access(string $acc): string
{
    return match ($acc) {
        'staff'     => 'staff',
        'technical' => 'technical',
        'mgmt'      => 'mgmt',
        default     => 'public',   // public + vip
    };
}

$pdo = pdo();
$pdo->beginTransaction();

try {
    // ---- 1) facility_rooms: 86 map rooms (room_number = IM-<FLOOR>-<nn>) ----
    $all = array_merge(
        imap_rooms_site(),
        imap_rooms_gf(),
        imap_rooms_upper(),
        imap_rooms_basement(),
        imap_rooms_extra()
    );

    $insRoom = $pdo->prepare(
        'INSERT INTO facility_rooms
            (room_number, name, name_en, room_type, floor_level, building_section,
             area_sqm, capacity, has_hall, coordinates_json, access_level, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE
            name = VALUES(name), name_en = VALUES(name_en), room_type = VALUES(room_type),
            floor_level = VALUES(floor_level), building_section = VALUES(building_section),
            area_sqm = VALUES(area_sqm), capacity = VALUES(capacity),
            has_hall = VALUES(has_hall), coordinates_json = VALUES(coordinates_json),
            access_level = VALUES(access_level), is_active = 1'
    );

    $seqByFloor = [];
    $roomCount = 0;
    foreach ($all as $r) {
        $floor = (string)$r['f'];
        $seqByFloor[$floor] = ($seqByFloor[$floor] ?? 0) + 1;
        $roomNumber = 'IM-' . strtoupper($floor) . '-' . str_pad((string)$seqByFloor[$floor], 2, '0', STR_PAD_LEFT);
        $coords = json_encode([
            'x' => (int)$r['x'], 'y' => (int)$r['y'],
            'width' => (int)$r['w'], 'height' => (int)$r['h'],
        ], JSON_UNESCAPED_SLASHES);

        $insRoom->execute([
            $roomNumber,
            mb_substr((string)$r['de'], 0, 120),
            mb_substr((string)$r['en'], 0, 120),
            imap_seed_room_type($r),
            imap_seed_floor_level($floor),
            imap_seed_section($r),
            (float)$r['a'],
            (int)$r['c'],
            (($r['cat'] ?? '') === 'hall') ? 1 : 0,
            $coords,
            imap_seed_access((string)$r['acc']),
        ]);
        $roomCount++;
    }

    // ---- 2) parking_spaces: planned zones of the 250 m × 180 m master plan ----
    // [zone, level, type, rate, count, cols, x0, y0, w, h, space prefix]
    $zones = [
        ['L1', 1, 'standard', 2.50, 136, 8, 193.0, 66.0, 33.0, 76.0, 'L1-'],
        ['L2', 2, 'standard', 2.50, 136, 8, 193.0, 66.0, 33.0, 76.0, 'L2-'],
        ['L3', 3, 'standard', 2.50, 136, 8, 193.0, 66.0, 33.0, 76.0, 'L3-'],
        ['L4', 4, 'standard', 2.50, 136, 8, 193.0, 66.0, 33.0, 76.0, 'L4-'],
        ['L5', 5, 'standard', 2.50, 136, 8, 193.0, 66.0, 33.0, 76.0, 'L5-'],
        ['V-UG1', -1, 'standard', 2.50, 120, 8, 193.0, 66.0, 33.0, 76.0, 'VUG1-'],
        ['V-UG2', -2, 'standard', 2.50, 120, 8, 193.0, 66.0, 33.0, 76.0, 'VUG2-'],
        ['DIS', 0, 'disabled', 0.00, 35, 5, 192.0, 146.0, 8.0, 8.0, 'DIS-'],
        ['EV', 0, 'ev_charging', 3.00, 25, 5, 202.0, 146.0, 8.0, 8.0, 'EV-'],
        ['VIP', 0, 'vip', 0.00, 20, 4, 212.0, 146.0, 8.0, 8.0, 'VIP-'],
        ['MC', 0, 'motorcycle', 1.50, 25, 5, 222.0, 146.0, 6.0, 8.0, 'MC-'],
        ['P-B1', -1, 'standard', 0.00, 70, 7, 8.0, 118.0, 48.0, 38.0, 'PB1-'],
        ['P-B2', -2, 'standard', 0.00, 70, 7, 8.0, 118.0, 48.0, 38.0, 'PB2-'],
        ['P-B3', -3, 'standard', 0.00, 70, 7, 8.0, 118.0, 48.0, 38.0, 'PB3-'],
    ];

    $insPark = $pdo->prepare(
        'INSERT INTO parking_spaces
            (zone, space_number, level, space_type, is_occupied, hourly_rate, map_coordinates_json, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE
            level = VALUES(level), space_type = VALUES(space_type),
            hourly_rate = VALUES(hourly_rate), map_coordinates_json = VALUES(map_coordinates_json),
            is_active = 1'
    );

    $parkCount = 0;
    foreach ($zones as [$zone, $level, $type, $rate, $count, $cols, $x0, $y0, $w, $h, $prefix]) {
        $rows = (int)ceil($count / $cols);
        for ($i = 0; $i < $count; $i++) {
            $col = $i % $cols;
            $row = intdiv($i, $cols);
            $x = round($x0 + ($col + 0.5) * ($w / $cols), 1);
            $y = round($y0 + ($row + 0.5) * ($h / $rows), 1);
            $number = $prefix . str_pad((string)($i + 1), 3, '0', STR_PAD_LEFT);
            $insPark->execute([
                $zone,
                $number,
                $level,
                $type,
                ($i % 3 === 0) ? 1 : 0,
                $rate,
                json_encode(['x' => $x, 'y' => $y], JSON_UNESCAPED_SLASHES),
            ]);
            $parkCount++;
        }
    }

    $pdo->commit();
    echo 'seed_interactive_map: facility_rooms=' . $roomCount
        . ' parking_spaces=' . $parkCount . " OK\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_interactive_map failed: ' . $e->getMessage() . "\n");
    exit(1);
}

