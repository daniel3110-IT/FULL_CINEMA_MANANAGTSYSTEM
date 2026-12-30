<?php

/**
 * Rev. 108+: Seed script — facility demo data (Dev/Test only, idempotent).
 * Rooms, maintenance tasks, equipment, parking spaces.
 * Run: php dev_and_test/tes_seed/seed_facility.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../app/db.php';

$pdo = pdo();
$pdo->beginTransaction();
try {
    // Rooms (25, realistic multiplex layout + areas in sqm)
    $rooms = [
        ['FOY-001', 'Main Foyer', 'lobby', 0, 'central', 600, 0, 'public'],
        ['TCK-001', 'Ticket Counter', 'ticket_counter', 0, 'central', 24, 0, 'public'],
        ['CNC-001', 'Concession Stand', 'concession', 0, 'central', 48, 0, 'public'],
        ['BAR-001', 'Bar & Lounge', 'bar', 0, 'central', 120, 0, 'public'],
        ['RES-001', 'Restaurant', 'restaurant', 0, 'central', 180, 0, 'public'],
        ['RMS-M-001', 'Restroom M', 'restroom_male', 0, 'central', 30, 0, 'public'],
        ['RMS-F-001', 'Restroom W', 'restroom_female', 0, 'central', 30, 0, 'public'],
        ['RMS-A-001', 'Accessible Restroom', 'restroom_accessible', 0, 'central', 15, 0, 'public'],
        ['OFF-MG-001', 'Management Office', 'office_mgmt', 0, 'central', 25, 0, 'mgmt'],
        ['STR-001', 'General Storage', 'storage', 0, 'central', 50, 0, 'staff'],
        ['AUD-01', 'Auditorium 1', 'auditorium', 1, 'central', 450, 150, 'public'],
        ['AUD-02', 'Auditorium 2', 'auditorium', 1, 'central', 450, 150, 'public'],
        ['AUD-03', 'Auditorium 3', 'auditorium', 1, 'central', 450, 140, 'public'],
        ['AUD-04', 'Auditorium 4', 'auditorium', 1, 'central', 450, 140, 'public'],
        ['AUD-05', 'Auditorium 5', 'auditorium', 1, 'central', 450, 130, 'public'],
        ['AUD-06', 'Auditorium 6', 'auditorium', 1, 'central', 450, 130, 'public'],
        ['PRJ-001', 'Projection Room', 'projection', 1, 'central', 48, 0, 'technical'],
        ['SRV-001', 'Server Room', 'server_room', 1, 'central', 16, 0, 'technical'],
        ['AUD-07', 'Auditorium 7 VIP', 'auditorium', 2, 'central', 280, 70, 'public'],
        ['AUD-08', 'Auditorium 8 VIP', 'auditorium', 2, 'central', 280, 70, 'public'],
        ['VIP-001', 'VIP Lounge', 'vip_lounge', 2, 'central', 60, 0, 'public'],
        ['ARC-001', 'Arcade', 'arcade', 2, 'central', 50, 0, 'public'],
        ['ELR-001', 'Electrical Room', 'electrical', -1, 'central', 30, 0, 'technical'],
        ['HVAC-001', 'HVAC Plant', 'hvac', -1, 'central', 48, 0, 'technical'],
        ['PKG-I-001', 'Indoor Parking L1', 'parking_indoor', -1, 'parking', 1200, 0, 'public'],
    ];
    $insRoom = $pdo->prepare(
        'INSERT IGNORE INTO facility_rooms (room_number, name, room_type, floor_level, building_section, area_sqm, capacity, access_level)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($rooms as $r) {
        $insRoom->execute($r);
    }

    // Maintenance tasks (4)
    $insTask = $pdo->prepare(
        "INSERT INTO maintenance_tasks (category, title, priority, frequency, status) VALUES (?, ?, ?, ?, 'open')"
    );
    $insTask->execute(['projector', 'Lamp runtime check hall 1', 'high', 'monthly']);
    $insTask->execute(['hvac', 'Filter replacement', 'medium', 'quarterly']);
    $insTask->execute(['fire_safety', 'Extinguisher inspection', 'urgent', 'monthly']);
    $insTask->execute(['cleaning', 'Deep clean foyer', 'low', 'daily']);

    // Equipment (4)
    $insEq = $pdo->prepare("INSERT INTO facility_equipment (name, category, status) VALUES (?, ?, 'operational')");
    $insEq->execute(['Projector Hall 1', 'projector']);
    $insEq->execute(['Dolby Atmos System', 'sound_system']);
    $insEq->execute(['HVAC Unit A', 'hvac_unit']);
    $insEq->execute(['POS Terminal 1', 'pos_terminal']);

    // Parking spaces (24 across zones)
    $insPark = $pdo->prepare(
        'INSERT IGNORE INTO parking_spaces (zone, space_number, level, space_type, is_occupied, hourly_rate)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $zones = [
        ['A', 0, 'standard', 1.50], ['B', 0, 'standard', 1.50], ['EV', 0, 'ev_charging', 2.00],
        ['VIP', 0, 'vip', 0.00], ['DIS', 0, 'disabled', 0.00], ['MC', 0, 'motorcycle', 1.00],
    ];
    $n = 0;
    foreach ($zones as $z) {
        for ($i = 1; $i <= 4; $i++) {
            $insPark->execute([$z[0], str_pad((string)$i, 3, '0', STR_PAD_LEFT), $z[1], $z[2], ($i % 2), $z[3]]);
            $n++;
        }
    }

    $pdo->commit();
    echo 'seed_facility: rooms=' . count($rooms) . ' tasks=4 equipment=4 parking=' . $n . " OK\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_facility failed: ' . $e->getMessage() . "\n");
    exit(1);
}
