<?php

/**
 * Rev. 103: Galerie media registry — VectorCraft technical diagrams and
 * PhotoCraft showcase media for the Management Center Gallery.
 *
 * All assets are local static files under app/assets/img/ (no hotlinks).
 */

declare(strict_types=1);

/**
 * VectorCraft technical diagram registry.
 * @return list<array{id:string,file:string,de:string,en:string,desc_de:string,desc_en:string}>
 */
function gallery_vectorcraft_items(): array
{
    return [
        [
            'id' => 'section', 'file' => 'assets/img/vector/vectorcraft_section.svg',
            'de' => 'Saal-Querschnitt & Blicklinien',
            'en' => 'Auditorium cross-section & sightlines',
            'desc_de' => 'Projektionsstrahlwinkel, Stadion-Bestuhlung und Lautsprecherwand hinter der Leinwand.',
            'desc_en' => 'Projection beam angle, stadium seating sightlines and behind-screen speaker wall.',
        ],
        [
            'id' => 'firesafety', 'file' => 'assets/img/vector/vectorcraft_firesafety.svg',
            'de' => 'Brandschutz- & Evakuierungsplan',
            'en' => 'Fire-safety & evacuation schematic',
            'desc_de' => 'MVStättV-Fluchtwege, Sicherheitstreppenhäuser, RWA und Sammelplätze.',
            'desc_en' => 'MVStättV escape routes, fire-rated stairwells, RWA and assembly points.',
        ],
        [
            'id' => 'signalflow', 'file' => 'assets/img/vector/vectorcraft_signalflow.svg',
            'de' => 'Kinotechnik & Signalfluss (Dolby Atmos)',
            'en' => 'Cinema tech & signal flow (Dolby Atmos)',
            'desc_de' => 'DCP/TMS → Laser-Projektor → 64-Kanal-Atmos-Prozessor → Lautsprecherebenen.',
            'desc_en' => 'DCP/TMS → laser projector → 64-channel Atmos processor → speaker layers.',
        ],
        [
            'id' => 'visitorflow', 'file' => 'assets/img/vector/vectorcraft_visitorflow.svg',
            'de' => 'Besucher-, Gastro- & Warenfluss',
            'en' => 'Visitor, gastro & goods flow',
            'desc_de' => 'Besucherweg Foyer → Saal, Gastro-Durchreiche und Warenanlieferung.',
            'desc_en' => 'Visitor flow foyer → hall, gastro pass-through and goods delivery.',
        ],
    ];
}

/**
 * PhotoCraft showcase registry (category keys: foyer|halls|gastro|tech|events).
 * @return list<array{id:string,file:string,cat:string,de:string,en:string,desc_de:string,desc_en:string}>
 */
function gallery_photocraft_items(): array
{
    return [
        [
            'id' => 'foyer_grand', 'file' => 'assets/img/photocraft/foyer_grand.svg', 'cat' => 'foyer',
            'de' => 'Grand Foyer & Architekturlicht',
            'en' => 'Grand foyer & architectural lighting',
            'desc_de' => 'Weites Foyer mit Sitzinseln und indirekter Architekturbeleuchtung.',
            'desc_en' => 'Spacious foyer with seating islands and indirect architectural lighting.',
        ],
        [
            'id' => 'kiosk_tickets', 'file' => 'assets/img/photocraft/kiosk_tickets.svg', 'cat' => 'foyer',
            'de' => 'Digitale Ticket-Kiosks',
            'en' => 'Digital ticket kiosks',
            'desc_de' => 'Self-Service-Terminals und digitale Programm-Stehlen.',
            'desc_en' => 'Self-service terminals and digital programme steles.',
        ],
        [
            'id' => 'lounge_waiting', 'file' => 'assets/img/photocraft/lounge_waiting.svg', 'cat' => 'foyer',
            'de' => 'Warte-Lounge & Sitzinseln',
            'en' => 'Waiting lounge & seating islands',
            'desc_de' => 'Bequeme Sitzinseln mit Ladestationen vor den Sälen.',
            'desc_en' => 'Comfortable seating islands with charging stations in front of the halls.',
        ],
        [
            'id' => 'imax_atmos', 'file' => 'assets/img/photocraft/imax_atmos.svg', 'cat' => 'halls',
            'de' => 'IMAX / Dolby Atmos Saal',
            'en' => 'IMAX / Dolby Atmos auditorium',
            'desc_de' => 'Riesige Leinwand, steile Stadionbestuhlung und Atmos-Deckenlautsprecher.',
            'desc_en' => 'Giant screen, steep stadium seating and Atmos ceiling speakers.',
        ],
        [
            'id' => 'vip_recliner', 'file' => 'assets/img/photocraft/vip_recliner.svg', 'cat' => 'halls',
            'de' => 'VIP Recliner Lounge',
            'en' => 'VIP recliner lounge',
            'desc_de' => 'Breite Luxus-Recliner mit Seitentischen in Saal 5.',
            'desc_en' => 'Wide luxury recliners with side tables in Hall 5.',
        ],
        [
            'id' => 'concessions_popcorn', 'file' => 'assets/img/photocraft/concessions_popcorn.svg', 'cat' => 'gastro',
            'de' => 'Concessions Popcorn-Bar',
            'en' => 'Concessions popcorn bar',
            'desc_de' => 'Frisches Popcorn, Nachos und Getränke an der zentralen Theke.',
            'desc_en' => 'Fresh popcorn, nachos and drinks at the central counter.',
        ],
        [
            'id' => 'cocktail_bar', 'file' => 'assets/img/photocraft/cocktail_bar.svg', 'cat' => 'gastro',
            'de' => 'Cocktail-Bar & Lounge',
            'en' => 'Cocktail bar & lounge',
            'desc_de' => 'Kino-Bar mit Cocktail-Service und Lounge-Booths.',
            'desc_en' => 'Cinema bar with cocktail service and lounge booths.',
        ],
        [
            'id' => 'merch_shop', 'file' => 'assets/img/photocraft/merch_shop.svg', 'cat' => 'gastro',
            'de' => 'Merch- & Fan-Shop',
            'en' => 'Merch & fan shop',
            'desc_de' => 'Poster, Sammlerbecher und Fan-Merchandising.',
            'desc_en' => 'Posters, collector cups and fan merchandising.',
        ],
        [
            'id' => 'arcade_gaming', 'file' => 'assets/img/photocraft/arcade_gaming.svg', 'cat' => 'gastro',
            'de' => 'Arcade & Gaming-Zone',
            'en' => 'Arcade & gaming zone',
            'desc_de' => 'Arcade-Automaten, Simulatoren und Fotoboxen.',
            'desc_en' => 'Arcade cabinets, simulators and photo booths.',
        ],
        [
            'id' => 'kids_clown', 'file' => 'assets/img/photocraft/kids_clown.svg', 'cat' => 'gastro',
            'de' => 'Clown- & Kinder-Lounge',
            'en' => 'Clown & kids lounge',
            'desc_de' => 'Mini-Bühne und Spielbereich für Familien.',
            'desc_en' => 'Mini stage and play corner for families.',
        ],
        [
            'id' => 'projection_booth', 'file' => 'assets/img/photocraft/projection_booth.svg', 'cat' => 'tech',
            'de' => 'Laser-Vorführraum',
            'en' => 'Laser projection booth',
            'desc_de' => 'Laser-Projektoren hinter Brandschutz-Portlöchern.',
            'desc_en' => 'Laser projectors behind fire-rated portholes.',
        ],
        [
            'id' => 'dcp_server_racks', 'file' => 'assets/img/photocraft/dcp_server_racks.svg', 'cat' => 'tech',
            'de' => 'DCP-Server & Sound-Racks',
            'en' => 'DCP servers & sound racks',
            'desc_de' => 'DCP/TMS-Server und Dolby-Audio-Prozessoren.',
            'desc_en' => 'DCP/TMS servers and Dolby audio processors.',
        ],
        [
            'id' => 'redcarpet_premiere', 'file' => 'assets/img/photocraft/redcarpet_premiere.svg', 'cat' => 'events',
            'de' => 'Red-Carpet-Premiere',
            'en' => 'Red-carpet premiere night',
            'desc_de' => 'Premierenabend mit rotem Teppich und Scheinwerfern.',
            'desc_en' => 'Premiere night with red carpet and spotlights.',
        ],
        [
            'id' => 'staff_operations', 'file' => 'assets/img/photocraft/staff_operations.svg', 'cat' => 'events',
            'de' => 'Staff-Betrieb',
            'en' => 'Staff operations',
            'desc_de' => 'Team hinter den Kulissen im laufenden Betrieb.',
            'desc_en' => 'Team behind the scenes in daily operations.',
        ],
    ];
}

/** PhotoCraft category filter labels. @return array<string,array{0:string,1:string}> */
function gallery_photocraft_kategorien(): array
{
    return [
        'foyer'  => ['Foyer & Empfang', 'Foyer & reception'],
        'halls'  => ['Säle & Bestuhlung', 'Auditoria & seating'],
        'gastro' => ['Gastro, Bar, Shop & Family', 'Gastro, bar, shop & family'],
        'tech'   => ['Technik & Projektion', 'Technology & projection'],
        'events' => ['Premieren & Events', 'Premieres & events'],
    ];
}
