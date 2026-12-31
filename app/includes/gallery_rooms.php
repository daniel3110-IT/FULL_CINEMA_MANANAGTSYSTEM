<?php

/**
 * Rev. 103: Vector Map room registry — cinema floor-plan rooms/zones with
 * live staff mapping (member_roles → roles), for the Management Center
 * Galerie → Interaktiver Kino-Lageplan (Vector Map).
 *
 * Keys = SVG `data-room` ids; layer = foh|gastro|halls|tech|boh|safety;
 * floor = eg|og; staff_roles = seeded role keys (roles.key_name).
 * UNIC Cinema Design Guidelines + German MVStättV room programme.
 */

declare(strict_types=1);

/**
 * Room registry (full multiplex programme).
 * @return array<string,array{de:string,en:string,layer:string,floor:string,
 *   area:int,capacity:int,desc_de:string,desc_en:string,staff_roles:list<string>}>
 */
function vector_map_rooms(): array
{
    $rooms = require __DIR__ . '/gallery_rooms_data.php';
    return is_array($rooms) ? $rooms : [];
}

/** Best-effort live staff counts per role key (member_roles → roles). @return array<string,int> */
function vector_map_staff_counts(): array
{
    try {
        $stmt = pdo()->query(
            'SELECT r.key_name, COUNT(DISTINCT mr.member_id) AS n
               FROM member_roles mr JOIN roles r ON r.role_id = mr.role_id
              GROUP BY r.key_name'
        );
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(string)$row['key_name']] = (int)$row['n'];
        }
        return $out;
    } catch (Throwable) {
        return [];   // older schema / tables absent → zero staffing badges
    }
}

/** Staff headcount for a room from the role counts (sum of its staff_roles). */
function vector_map_room_staff(array $room, array $counts): int
{
    $n = 0;
    foreach (($room['staff_roles'] ?? []) as $role) {
        $n += (int)($counts[(string)$role] ?? 0);
    }
    return $n;
}

/**
 * Rev. 108+: Room -> pictogram icon name for the interactive map icon overlay.
 * The JS holds the 24x24 glyph paths keyed by these names.
 * @param array<string,mixed> $room
 */
function vector_map_icon(string $roomId, array $room = []): string
{
    static $map = [
        'entrance'         => 'entrance', 'box_office'      => 'ticket',
        'foyer'            => 'foyer',    'wc_men'          => 'wc',
        'wc_women'         => 'wc',       'wc_accessible'   => 'accessible',
        'wc_baby'          => 'baby',     'first_aid'       => 'firstaid',
        'concessions'      => 'popcorn',  'prep_kitchen'    => 'kitchen',
        'bar'              => 'bar',      'vip_lounge'      => 'vip',
        'merch_shop'       => 'shop',     'arcade'          => 'arcade',
        'kids_lounge'      => 'kids',     'hall1'           => 'film',
        'hall2'            => 'film',     'hall3'           => 'film',
        'hall4'            => 'film',     'hall5'           => 'film',
        'acoustic_locks'   => 'acoustic', 'stairwell_north' => 'exit',
        'stairwell_south'  => 'exit',     'loading_bay'     => 'loading',
        'warehouse'        => 'storage',  'staff_room'      => 'staff',
        'staff_changing'   => 'changing', 'staff_wc'        => 'wc',
        'theatre_office'   => 'office',   'dispatch'        => 'meeting',
        'accounting_office' => 'office',  'cash_office'     => 'cash',
        'projection'       => 'projector', 'server_room'    => 'server',
        'hvac'             => 'hvac',
    ];
    if (isset($map[$roomId])) {
        return $map[$roomId];
    }
    // Fallback by layer (foh|gastro|halls|tech|boh|safety).
    $layer = (string)($room['layer'] ?? '');
    return match ($layer) {
        'halls'  => 'film',
        'gastro' => 'popcorn',
        'tech'   => 'tech',
        'safety' => 'firstaid',
        'boh'    => 'office',
        default  => 'foyer',
    };
}

/**
 * Rev. 108+: Two-mode visibility — 'public' (visitor view) or 'employee_only'
 * (back-of-house, admin building, warehouse, technical/basement, staff garage).
 * @param array<string,mixed> $room
 */
function vector_map_room_visibility(string $roomId, array $room = []): string
{
    static $employeeOnly = [
        'loading_bay', 'warehouse', 'staff_room', 'staff_changing', 'staff_wc',
        'theatre_office', 'dispatch', 'accounting_office', 'cash_office',
        'projection', 'server_room', 'hvac',
        'admin_building', 'security_control', 'training_rooms', 'staff_break',
        'staff_kitchen', 'staff_lockers', 'warehouse_hall', 'staff_garage',
        'tech_plant', 'staff_tunnel', 'freight_lift',
    ];
    if (in_array($roomId, $employeeOnly, true)) {
        return 'employee_only';
    }
    $layer = (string)($room['layer'] ?? '');
    return in_array($layer, ['boh', 'tech'], true) ? 'employee_only' : 'public';
}

/**
 * Rev. 108+ extra rooms from the site & facility master plan
 * (docs/project/topics/02_Architecture_and_SystemDesign/site_and_facility_plan).
 * @return array<string,array<string,mixed>>
 */
function vector_map_extra_rooms(): array
{
    return [
        'event_lounge' => ['de' => 'Event-Lounge mit Bühne', 'en' => 'Event lounge with stage', 'layer' => 'gastro', 'floor' => 'eg', 'area' => 160, 'capacity' => 120, 'desc_de' => 'Eventlocation mit Bühne für Premieren, Launches und Panels.', 'desc_en' => 'Event venue with stage for premieres, launches and panels.', 'staff_roles' => ['events_b2b_vip']],
        'restaurant' => ['de' => 'Großes Restaurant', 'en' => 'Large restaurant', 'layer' => 'gastro', 'floor' => 'eg', 'area' => 540, 'capacity' => 240, 'desc_de' => 'Restaurant direkt neben der Bar, mit Küchenanbindung und Terrasse.', 'desc_en' => 'Restaurant right next to the bar, with kitchen link and terrace.', 'staff_roles' => ['restaurant_catering']],
        'member_club_lounge' => ['de' => 'Member Club Lounge', 'en' => 'Member Club Lounge', 'layer' => 'gastro', 'floor' => 'og', 'area' => 90, 'capacity' => 40, 'desc_de' => 'Eigener zugangskontrollierter Club-Bereich.', 'desc_en' => 'Separate access-controlled club area.', 'staff_roles' => ['events_b2b_vip']],
        'lounge_ruby' => ['de' => 'Lounge Ruby', 'en' => 'Lounge Ruby', 'layer' => 'halls', 'floor' => 'og', 'area' => 70, 'capacity' => 40, 'desc_de' => 'Luxus-Lounge, akustisch entkoppelt.', 'desc_en' => 'Luxury lounge, acoustically decoupled.', 'staff_roles' => ['usher_guest_service']],
        'lounge_sapphire' => ['de' => 'Lounge Sapphire', 'en' => 'Lounge Sapphire', 'layer' => 'halls', 'floor' => 'og', 'area' => 70, 'capacity' => 40, 'desc_de' => 'Luxus-Lounge, akustisch entkoppelt.', 'desc_en' => 'Luxury lounge, acoustically decoupled.', 'staff_roles' => ['usher_guest_service']],
        'lounge_onyx' => ['de' => 'Lounge Onyx', 'en' => 'Lounge Onyx', 'layer' => 'halls', 'floor' => 'og', 'area' => 60, 'capacity' => 30, 'desc_de' => 'Luxus-Lounge, akustisch entkoppelt.', 'desc_en' => 'Luxury lounge, acoustically decoupled.', 'staff_roles' => ['usher_guest_service']],
        'lounge_champagne' => ['de' => 'Lounge Champagne', 'en' => 'Lounge Champagne', 'layer' => 'halls', 'floor' => 'og', 'area' => 90, 'capacity' => 64, 'desc_de' => 'Luxus-Lounge, akustisch entkoppelt.', 'desc_en' => 'Luxury lounge, acoustically decoupled.', 'staff_roles' => ['usher_guest_service']],
        'bus_terminal' => ['de' => 'Busbahnhof / ZOB', 'en' => 'Bus terminal (ZOB)', 'layer' => 'foh', 'floor' => 'eg', 'area' => 600, 'capacity' => 200, 'desc_de' => 'Überdachte Bussteige, Taxi, Drop-off, ÖPNV-Anschluss.', 'desc_en' => 'Covered bus bays, taxi, drop-off, public transit.', 'staff_roles' => ['usher_guest_service']],
        'parking_garage' => ['de' => 'Parkhaus (5 Ebenen, L1–L5)', 'en' => 'Parking garage (5 levels, L1–L5)', 'layer' => 'foh', 'floor' => 'eg', 'area' => 6000, 'capacity' => 1200, 'desc_de' => '5 Parkdecks + Außenparkzonen A–F.', 'desc_en' => '5 parking decks + exterior zones A–F.', 'staff_roles' => ['facility_logistics']],
        'gardens' => ['de' => 'Parks & Gärten', 'en' => 'Parks & gardens', 'layer' => 'foh', 'floor' => 'eg', 'area' => 12000, 'capacity' => 2000, 'desc_de' => 'Grünflächen, Wege, Ruhegärten, Außenterrasse.', 'desc_en' => 'Green spaces, paths, quiet gardens, outdoor terrace.', 'staff_roles' => ['grounds_landscaping']],
        'outdoor_arena' => ['de' => 'Open-Air-Bühne & Kino', 'en' => 'Open-air stage & cinema', 'layer' => 'foh', 'floor' => 'eg', 'area' => 3000, 'capacity' => 5000, 'desc_de' => 'Eventwiese, Bühne und Open-Air-Leinwand.', 'desc_en' => 'Event lawn, stage and open-air screen.', 'staff_roles' => ['events_b2b_vip']],
        'playground' => ['de' => 'Spielplatz', 'en' => 'Children playground', 'layer' => 'foh', 'floor' => 'eg', 'area' => 800, 'capacity' => 80, 'desc_de' => 'Familienfreundlicher Spielbereich im Park.', 'desc_en' => 'Family-friendly play area in the park.', 'staff_roles' => ['entertainment_host']],
        // --- Employee-only areas (hidden in visitor view) ---
        'admin_building' => ['de' => 'Verwaltungsgebäude (4 Ebenen)', 'en' => 'Administration building (4 levels)', 'layer' => 'boh', 'floor' => 'eg', 'area' => 1400, 'capacity' => 300, 'desc_de' => 'Büros, Sicherheitszentrale, Schulungen, Pausenraum, Umkleiden.', 'desc_en' => 'Offices, security control, training, break room, lockers.', 'staff_roles' => ['cinema_management'], 'visibility' => 'employee_only'],
        'security_control' => ['de' => 'Sicherheits- & Leitstelle', 'en' => 'Security & control centre', 'layer' => 'boh', 'floor' => 'og', 'area' => 40, 'capacity' => 6, 'desc_de' => 'Videowand (CCTV), Zutrittskontrolle, BMA, GLT/BMS.', 'desc_en' => 'Video wall (CCTV), access control, fire alarm, BMS.', 'staff_roles' => ['safety_security_haccp'], 'visibility' => 'employee_only'],
        'training_rooms' => ['de' => 'Schulungszentrum (3×20)', 'en' => 'Training centre (3×20)', 'layer' => 'boh', 'floor' => 'og', 'area' => 120, 'capacity' => 60, 'desc_de' => '3 Schulungsräume für je 20 Personen.', 'desc_en' => '3 training rooms for 20 people each.', 'staff_roles' => ['admin_it_compliance'], 'visibility' => 'employee_only'],
        'staff_break' => ['de' => 'Pausenraum (300+ MA)', 'en' => 'Staff break room (300+)', 'layer' => 'boh', 'floor' => 'eg', 'area' => 300, 'capacity' => 300, 'desc_de' => 'Großer Pausen- und Aufenthaltsbereich.', 'desc_en' => 'Large break and lounge area.', 'staff_roles' => ['facility_logistics'], 'visibility' => 'employee_only'],
        'staff_kitchen' => ['de' => 'Teeküche (Selbstversorgung)', 'en' => 'Self-catering kitchen', 'layer' => 'boh', 'floor' => 'eg', 'area' => 80, 'capacity' => 30, 'desc_de' => 'Kochfelder, Öfen, Mikrowellen, Kühlschränke.', 'desc_en' => 'Cooktops, ovens, microwaves, fridges.', 'staff_roles' => ['facility_logistics'], 'visibility' => 'employee_only'],
        'staff_lockers' => ['de' => 'Umkleiden & Spinde', 'en' => 'Lockers & changing', 'layer' => 'boh', 'floor' => 'ug', 'area' => 120, 'capacity' => 60, 'desc_de' => 'Getrennte Umkleiden, Spinde, Duschen, WC.', 'desc_en' => 'Separate changing rooms, lockers, showers, WC.', 'staff_roles' => ['facility_logistics'], 'visibility' => 'employee_only'],
        'warehouse_hall' => ['de' => 'Lager- & Eventlogistik-Halle', 'en' => 'Warehouse & event logistics hall', 'layer' => 'boh', 'floor' => 'eg', 'area' => 900, 'capacity' => 20, 'desc_de' => 'Trocken-, Kühl-, Gefrierlager, Event-Technik, LKW-Laderampen.', 'desc_en' => 'Dry, chilled, frozen storage, event tech, HGV docks.', 'staff_roles' => ['warehouse_logistics'], 'visibility' => 'employee_only'],
        'staff_garage' => ['de' => 'Mitarbeiter-Tiefgarage (3 Ebenen)', 'en' => 'Staff underground garage (3 levels)', 'layer' => 'boh', 'floor' => 'ug', 'area' => 2400, 'capacity' => 150, 'desc_de' => '3 Tiefgaragen-Ebenen, eigener Zugang, Tunnel zur Verwaltung.', 'desc_en' => '3 underground decks, own entrance, tunnel to admin.', 'staff_roles' => ['facility_logistics'], 'visibility' => 'employee_only'],
        'tech_plant' => ['de' => 'Technikzentrale (B1/B2)', 'en' => 'Technical plant (B1/B2)', 'layer' => 'tech', 'floor' => 'ug', 'area' => 420, 'capacity' => 8, 'desc_de' => 'Server, DCP-Projektionssteuerung, Elektro/USV, HLK/Kälte.', 'desc_en' => 'Servers, DCP projection control, electrical/UPS, HVAC/chiller.', 'staff_roles' => ['projection_media_tech'], 'visibility' => 'employee_only'],
    ];
}

/**
 * Rev. 108+: Legend catalogue (icon -> DE/EN label) for the map legend strip.
 * @return array<string,array{de:string,en:string}>
 */
function vector_map_icon_legend(): array
{
    return [
        'ticket'     => ['de' => 'Kasse', 'en' => 'Box office'],
        'popcorn'    => ['de' => 'Concessions', 'en' => 'Concessions'],
        'bar'        => ['de' => 'Bar & Lounge', 'en' => 'Bar & lounge'],
        'vip'        => ['de' => 'VIP', 'en' => 'VIP'],
        'film'       => ['de' => 'Kinosaal', 'en' => 'Auditorium'],
        'arcade'     => ['de' => 'Arcade', 'en' => 'Arcade'],
        'kids'       => ['de' => 'Kinder', 'en' => 'Kids'],
        'shop'       => ['de' => 'Shop', 'en' => 'Shop'],
        'wc'         => ['de' => 'WC', 'en' => 'WC'],
        'accessible' => ['de' => 'Barrierefrei', 'en' => 'Accessible'],
        'baby'       => ['de' => 'Wickelraum', 'en' => 'Baby care'],
        'firstaid'   => ['de' => 'Erste Hilfe', 'en' => 'First aid'],
        'exit'       => ['de' => 'Notausgang', 'en' => 'Emergency exit'],
        'projector'  => ['de' => 'Projektion', 'en' => 'Projection'],
        'server'     => ['de' => 'Server/IT', 'en' => 'Server/IT'],
        'hvac'       => ['de' => 'HLK/Technik', 'en' => 'HVAC/tech'],
        'storage'    => ['de' => 'Lager', 'en' => 'Storage'],
        'loading'    => ['de' => 'Anlieferung', 'en' => 'Loading'],
        'office'     => ['de' => 'Büro', 'en' => 'Office'],
        'staff'      => ['de' => 'Personal', 'en' => 'Staff'],
        'cash'       => ['de' => 'Kassenbüro', 'en' => 'Cash office'],
    ];
}
