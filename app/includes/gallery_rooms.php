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
    return [
        'entrance' => [
            'de' => 'Haupteingang & Windfang',
            'en' => 'Main entrance & vestibule',
            'layer' => 'foh', 'floor' => 'eg', 'area' => 96, 'capacity' => 80,
            'desc_de' => 'Windfang mit digitalen Trailer- und Programm-Stehlen sowie Einlasskontrolle.',
            'desc_en' => 'Vestibule with digital trailer/programme steles and ticket scanner gates.',
            'staff_roles' => ['usher_guest_service'],
        ],
        'box_office' => [
            'de' => 'Kasse & Self-Service-Terminals',
            'en' => 'Box office & ticket terminals',
            'layer' => 'foh', 'floor' => 'eg', 'area' => 78, 'capacity' => 40,
            'desc_de' => 'Kassenschalter inkl. barrierefreiem Schalter und Self-Service-Terminals.',
            'desc_en' => 'Box office incl. lowered barrier-free counter and self-service terminals.',
            'staff_roles' => ['boxoffice_sales'],
        ],
        'foyer' => [
            'de' => 'Hauptfoyer, Wartezone & Garderobe',
            'en' => 'Main foyer, waiting zone & cloakroom',
            'layer' => 'foh', 'floor' => 'eg', 'area' => 410, 'capacity' => 320,
            'desc_de' => 'Sitzinseln, Ladestationen, Trailer-Screens und Garderobe.',
            'desc_en' => 'Seating islands, charging stations, trailer screens and cloakroom.',
            'staff_roles' => ['usher_guest_service', 'customer_support'],
        ],
        'wc_men' => [
            'de' => 'Herren-WC',
            'en' => 'Men\'s WC',
            'layer' => 'foh', 'floor' => 'eg', 'area' => 38, 'capacity' => 12,
            'desc_de' => 'Öffentliche Sanitäranlagen – Herren.',
            'desc_en' => 'Public restrooms – men.',
            'staff_roles' => ['facility_logistics'],
        ],
        'wc_women' => [
            'de' => 'Damen-WC',
            'en' => 'Women\'s WC',
            'layer' => 'foh', 'floor' => 'eg', 'area' => 42, 'capacity' => 14,
            'desc_de' => 'Öffentliche Sanitäranlagen – Damen.',
            'desc_en' => 'Public restrooms – women.',
            'staff_roles' => ['facility_logistics'],
        ],
        'wc_accessible' => [
            'de' => 'Barrierefreies WC',
            'en' => 'Accessible WC',
            'layer' => 'foh', 'floor' => 'eg', 'area' => 14, 'capacity' => 2,
            'desc_de' => 'Barrierefreie Toilette nach DIN 18040.',
            'desc_en' => 'Barrier-free toilet per DIN 18040.',
            'staff_roles' => ['facility_logistics'],
        ],
        'wc_baby' => [
            'de' => 'Wickelraum',
            'en' => 'Baby changing room',
            'layer' => 'foh', 'floor' => 'eg', 'area' => 12, 'capacity' => 2,
            'desc_de' => 'Wickeltisch und Stillbereich für Familien.',
            'desc_en' => 'Changing table and nursing area for families.',
            'staff_roles' => ['facility_logistics'],
        ],
        'first_aid' => [
            'de' => 'Erste Hilfe',
            'en' => 'First-aid room',
            'layer' => 'safety', 'floor' => 'eg', 'area' => 18, 'capacity' => 4,
            'desc_de' => 'Sanitätsraum mit Notfallausstattung (MVStättV).',
            'desc_en' => 'First-aid room with emergency equipment (MVStättV).',
            'staff_roles' => ['safety_security_haccp'],
        ],
        'concessions' => [
            'de' => 'Concessions, Popcorn & Gastro-Theke',
            'en' => 'Concessions, popcorn & gastro counter',
            'layer' => 'gastro', 'floor' => 'eg', 'area' => 120, 'capacity' => 40,
            'desc_de' => 'Zentrale Theke mit Popcorn, Nachos und Getränken; Durchreiche zur Vorbereitungsküche.',
            'desc_en' => 'Central counter for popcorn, nachos and drinks; pass-through to prep kitchen.',
            'staff_roles' => ['concessions_bar'],
        ],
        'prep_kitchen' => [
            'de' => 'Vorbereitungsküche & Kaltlager',
            'en' => 'Prep kitchen & cold storage',
            'layer' => 'gastro', 'floor' => 'eg', 'area' => 64, 'capacity' => 10,
            'desc_de' => 'Vorbereitung, Kühl- und Trockenlager hinter den Concessions.',
            'desc_en' => 'Preparation, cold and dry storage behind concessions.',
            'staff_roles' => ['kitchen_stewarding'],
        ],
        'bar' => [
            'de' => 'Kino-Bar & Cocktail-Lounge',
            'en' => 'Cinema bar & cocktail lounge',
            'layer' => 'gastro', 'floor' => 'eg', 'area' => 110, 'capacity' => 60,
            'desc_de' => 'Bar-Theke, Lounge-Booths und Cocktail-Service.',
            'desc_en' => 'Bar counter, lounge booths and cocktail service.',
            'staff_roles' => ['concessions_bar'],
        ],
        'vip_lounge' => [
            'de' => 'VIP-Lounge & Premieren-Bar',
            'en' => 'VIP lounge & premiere bar',
            'layer' => 'gastro', 'floor' => 'eg', 'area' => 84, 'capacity' => 30,
            'desc_de' => 'Exklusive Lounge mit Premieren-Bar und direktem Zugang zu Saal 5.',
            'desc_en' => 'Exclusive lounge with premiere bar and direct access to Hall 5.',
            'staff_roles' => ['events_b2b_vip'],
        ],
        'merch_shop' => [
            'de' => 'Kino-Shop & Merchandising',
            'en' => 'Cinema shop & merchandising',
            'layer' => 'gastro', 'floor' => 'eg', 'area' => 70, 'capacity' => 25,
            'desc_de' => 'Film-Poster, Sammlerbecher, Fan-Merch und Geschenkgutscheine.',
            'desc_en' => 'Movie posters, collector cups, fan merch and gift vouchers.',
            'staff_roles' => ['boxoffice_sales'],
        ],
        'arcade' => [
            'de' => 'Arcade, Gaming & Entertainment-Zone',
            'en' => 'Arcade, gaming & entertainment zone',
            'layer' => 'gastro', 'floor' => 'eg', 'area' => 62, 'capacity' => 35,
            'desc_de' => 'Arcade-Automaten, Simulatoren, Fotoboxen und Pre-Show-Unterhaltung.',
            'desc_en' => 'Arcade cabinets, simulators, photo booths and pre-show entertainment.',
            'staff_roles' => ['entertainment_host'],
        ],
        'kids_lounge' => [
            'de' => 'Clown- & Kinder-Lounge (Family-Zone)',
            'en' => 'Clown & kids lounge (family zone)',
            'layer' => 'gastro', 'floor' => 'eg', 'area' => 68, 'capacity' => 30,
            'desc_de' => 'Mini-Bühne, Spielbereich und Kindergeburtstags-Lounge.',
            'desc_en' => 'Mini stage, play corner and kids birthday party lounge.',
            'staff_roles' => ['entertainment_host'],
        ],
        'hall1' => [
            'de' => 'Kinosaal 1 – IMAX Großsaal',
            'en' => 'Hall 1 – IMAX flagship auditorium',
            'layer' => 'halls', 'floor' => 'eg', 'area' => 480, 'capacity' => 420,
            'desc_de' => 'Steil ansteigende Stadionbestuhlung, gekrümmte Akustik-Leinwand, 64-Kanal Dolby Atmos,'
                . 'Rollstuhlplätze.',
            'desc_en' => 'Steep stadium seating, curved acoustically transparent screen, 64-channel Dolby Atmos,'
                . 'wheelchair spaces.',
            'staff_roles' => ['usher_guest_service', 'projection_media_tech'],
        ],
        'hall2' => [
            'de' => 'Kinosaal 2 – Standard-Multiplex',
            'en' => 'Hall 2 – standard multiplex',
            'layer' => 'halls', 'floor' => 'eg', 'area' => 300, 'capacity' => 180,
            'desc_de' => 'Gestufte Sitzreihen, Akustik-Wandpaneele, barrierefreie Sitzreihe.',
            'desc_en' => 'Tiered seating rows, acoustic wall baffles, accessible seating row.',
            'staff_roles' => ['usher_guest_service', 'projection_media_tech'],
        ],
        'hall3' => [
            'de' => 'Kinosaal 3 – Standard-Multiplex',
            'en' => 'Hall 3 – standard multiplex',
            'layer' => 'halls', 'floor' => 'eg', 'area' => 300, 'capacity' => 170,
            'desc_de' => 'Gestufte Sitzreihen, Akustik-Wandpaneele, barrierefreie Sitzreihe.',
            'desc_en' => 'Tiered seating rows, acoustic wall baffles, accessible seating row.',
            'staff_roles' => ['usher_guest_service', 'projection_media_tech'],
        ],
        'hall4' => [
            'de' => 'Kinosaal 4 – Standard-Multiplex',
            'en' => 'Hall 4 – standard multiplex',
            'layer' => 'halls', 'floor' => 'eg', 'area' => 280, 'capacity' => 150,
            'desc_de' => 'Gestufte Sitzreihen, Akustik-Wandpaneele, barrierefreie Sitzreihe.',
            'desc_en' => 'Tiered seating rows, acoustic wall baffles, accessible seating row.',
            'staff_roles' => ['usher_guest_service', 'projection_media_tech'],
        ],
        'hall5' => [
            'de' => 'Kinosaal 5 – VIP Luxury',
            'en' => 'Hall 5 – VIP luxury auditorium',
            'layer' => 'halls', 'floor' => 'eg', 'area' => 230, 'capacity' => 64,
            'desc_de' => 'Breite Luxus-Recliner mit Seitentischen, direkter VIP-Lounge-Zugang.',
            'desc_en' => 'Wide luxury recliners with side tables, direct VIP lounge access.',
            'staff_roles' => ['usher_guest_service', 'events_b2b_vip'],
        ],
        'acoustic_locks' => [
            'de' => 'Akustik- & Lichtschleusen',
            'en' => 'Acoustic & light locks',
            'layer' => 'halls', 'floor' => 'eg', 'area' => 46, 'capacity' => 10,
            'desc_de' => 'Schallgedämmte Doppeltür-Schleusen (Dw ≥ 65 dB) an jedem Saaleingang.',
            'desc_en' => 'Sound-insulated double-door locks (Dw ≥ 65 dB) at every auditorium entrance.',
            'staff_roles' => ['usher_guest_service'],
        ],
        'stairwell_north' => [
            'de' => 'Sicherheitstreppenhaus Nord',
            'en' => 'Fire-rated stairwell north',
            'layer' => 'safety', 'floor' => 'eg', 'area' => 36, 'capacity' => 60,
            'desc_de' => 'Rauchdichtes Treppenhaus mit Direktausgang ins Freie (MVStättV).',
            'desc_en' => 'Smoke-tight stairwell with direct exterior exit (MVStättV).',
            'staff_roles' => ['safety_security_haccp'],
        ],
        'stairwell_south' => [
            'de' => 'Sicherheitstreppenhaus Süd',
            'en' => 'Fire-rated stairwell south',
            'layer' => 'safety', 'floor' => 'eg', 'area' => 36, 'capacity' => 60,
            'desc_de' => 'Rauchdichtes Treppenhaus mit Direktausgang ins Freie (MVStättV).',
            'desc_en' => 'Smoke-tight stairwell with direct exterior exit (MVStättV).',
            'staff_roles' => ['safety_security_haccp'],
        ],
        'loading_bay' => [
            'de' => 'Anlieferung & Laderampe',
            'en' => 'Delivery & loading bay',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 90, 'capacity' => 8,
            'desc_de' => 'Rückwärtige Anlieferung mit Laderampe und Warenkontrolle.',
            'desc_en' => 'Rear delivery with loading dock and goods inspection.',
            'staff_roles' => ['facility_logistics'],
        ],
        'warehouse' => [
            'de' => 'Zentrallager & Kühlräume',
            'en' => 'Dry warehouse & cold rooms',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 110, 'capacity' => 10,
            'desc_de' => 'Trockenlager, Kühl- und Gefrierräume für Gastro und Shop.',
            'desc_en' => 'Dry warehouse, cold and freezer rooms for gastro and shop.',
            'staff_roles' => ['facility_logistics'],
        ],
        'staff_room' => [
            'de' => 'Pausenraum',
            'en' => 'Staff break room',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 40, 'capacity' => 20,
            'desc_de' => 'Pausen- und Sozialraum für alle Mitarbeitenden.',
            'desc_en' => 'Break and social room for all staff.',
            'staff_roles' => ['facility_logistics'],
        ],
        'staff_changing' => [
            'de' => 'Umkleiden',
            'en' => 'Staff changing rooms',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 36, 'capacity' => 15,
            'desc_de' => 'Umkleiden mit Schließfächern und Dienstkleidung.',
            'desc_en' => 'Changing rooms with lockers and uniforms.',
            'staff_roles' => ['facility_logistics'],
        ],
        'staff_wc' => [
            'de' => 'Personal-WC',
            'en' => 'Staff WC',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 16, 'capacity' => 4,
            'desc_de' => 'Getrennte Sanitäranlagen für Mitarbeitende.',
            'desc_en' => 'Separate sanitary facilities for staff.',
            'staff_roles' => ['facility_logistics'],
        ],
        'theatre_office' => [
            'de' => 'Theaterleitung',
            'en' => 'Theatre management',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 34, 'capacity' => 6,
            'desc_de' => 'Büro der Kinoleitung mit Besprechungsecke.',
            'desc_en' => 'Cinema director office with meeting corner.',
            'staff_roles' => ['cinema_management'],
        ],
        'dispatch' => [
            'de' => 'Disposition',
            'en' => 'Dispatch',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 30, 'capacity' => 6,
            'desc_de' => 'Einsatzplanung, Schichtdisposition und Dienstpläne.',
            'desc_en' => 'Staff scheduling and shift dispatch.',
            'staff_roles' => ['cinema_management', 'customer_support'],
        ],
        'accounting_office' => [
            'de' => 'Buchhaltung',
            'en' => 'Accounting',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 30, 'capacity' => 6,
            'desc_de' => 'Buchhaltung, Controlling und Belegprüfung.',
            'desc_en' => 'Accounting, controlling and receipt review.',
            'staff_roles' => ['finance_controlling'],
        ],
        'cash_office' => [
            'de' => 'Kassenbüro',
            'en' => 'Cash office',
            'layer' => 'boh', 'floor' => 'eg', 'area' => 24, 'capacity' => 4,
            'desc_de' => 'Tagesabschluss, Kassenbuch und Bargeldlogistik.',
            'desc_en' => 'Daily close, cash book and cash logistics.',
            'staff_roles' => ['finance_controlling', 'boxoffice_sales'],
        ],
        'projection' => [
            'de' => 'Vorführraum & Bildwerfergang',
            'en' => 'Projection gallery & booth',
            'layer' => 'tech', 'floor' => 'og', 'area' => 210, 'capacity' => 12,
            'desc_de' => 'Laser-Projektoren, Brandschutz-Projektionsfenster, DCP/TMS-Server, Dolby-Audio-Racks.',
            'desc_en' => 'Laser projectors, fire-rated projection portholes, DCP/TMS servers, Dolby audio racks.',
            'staff_roles' => ['projection_media_tech'],
        ],
        'server_room' => [
            'de' => 'Server- & IT-Raum',
            'en' => 'Server & IT room',
            'layer' => 'tech', 'floor' => 'og', 'area' => 60, 'capacity' => 5,
            'desc_de' => 'IT-Infrastruktur, Netzwerktechnik, Kassen- und LDAP-Server.',
            'desc_en' => 'IT infrastructure, networking, POS and LDAP servers.',
            'staff_roles' => ['admin_it_compliance'],
        ],
        'hvac' => [
            'de' => 'HLK & Notstrom (UPS)',
            'en' => 'HVAC & emergency power (UPS)',
            'layer' => 'tech', 'floor' => 'og', 'area' => 70, 'capacity' => 4,
            'desc_de' => 'Lüftungstechnik, Rauchabzug-Zentrale (RWA) und USV-Notstromversorgung.',
            'desc_en' => 'Ventilation, smoke-extraction control (RWA) and UPS emergency power.',
            'staff_roles' => ['facility_logistics'],
        ],
    ];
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
