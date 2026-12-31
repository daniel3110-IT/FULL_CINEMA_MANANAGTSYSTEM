<?php

/**
 * Partial: Galerie floor-plan zone registry ($galerieZones — keys = SVG
 * data-zone ids for the inspector payload). Extracted from
 * GalerieController.php (Phase II S3-005 split).
 */

declare(strict_types=1);
$galerieZones = [
    'entrance' => [
        'de' => 'Windfang & Haupteingang', 'en' => 'Vestibule & main entrance',
        'desc_de' => 'Thermik-/Akustikschleuse mit digitalen Programm-Stehlen und Einlasskontrolle.',
        'desc_en' => 'Thermal/acoustic airlock with digital programme steles and ticket control.',
        'facts' => [['Fläche', 'Area', '240 m²'], ['Kapazität', 'Capacity', '80 Pers.'], ['Ebene', 'Floor', 'EG']],
    ],
    'box-office' => [
        'de' => 'Kasse & POS-Terminals', 'en' => 'Box office & POS terminals',
        'desc_de' => 'Vier Kassenschalter inkl. barrierefreiem Schalter und Self-Service-Terminals.',
        'desc_en' => 'Four box-office counters incl. a lowered accessible desk and self-service terminals.',
        'facts' => [['Fläche', 'Area', '78 m²'], ['Schalter', 'Counters', '4 + SST'], ['Ebene', 'Floor', 'EG']],
    ],
    'foyer' => [
        'de' => 'Foyer & Pre-Show-Lounge', 'en' => 'Foyer & pre-show lounge',
        'desc_de' => 'Sitzinseln, Ladestationen, Trailer-Screens und großzügige Wartezonen.',
        'desc_en' => 'Seating islands, charging stations, trailer screens and generous waiting zones.',
        'facts' => [['Fläche', 'Area', '410 m²'], ['Kapazität', 'Capacity', '320 Pers.'], ['Ebene', 'Floor', 'EG']],
    ],
    'concessions' => [
        'de' => 'Concessions & Snack-Bar', 'en' => 'Concessions & snack bar',
        'desc_de' => 'Zentrale Theke mit Popcorn, Nachos und Getränken; rückseitiger Zugang zu Trocken-/Kühllager.',
        'desc_en' => 'Central counter for popcorn, nachos and drinks; rear access to dry/cold storage.',
        'facts' => [['Fläche', 'Area', '120 m²'], ['Theken', 'Counters', '3'], ['Lager', 'Storage', 'rückseitig']],
    ],
    'fan-shop' => [
        'de' => 'Merchandising Fanshop', 'en' => 'Merchandising fan shop',
        'desc_de' => 'Filmmerchandise, Collector-Figuren, Poster und limitierte Editionen.',
        'desc_en' => 'Film merchandise, collector figures, posters and limited editions.',
        'facts' => [['Fläche', 'Area', '64 m²'], ['Sortiment', 'Range', 'Film & Collector'], ['Ebene', 'Floor', 'EG']],
    ],
    'cloakroom' => [
        'de' => 'Garderobe & Schließfächer', 'en' => 'Cloakroom & lockers',
        'desc_de' => 'Bewachte Garderobe sowie numerierte Schließfächer für Gäste.',
        'desc_en' => 'Attended cloakroom plus numbered lockers for guests.',
        'facts' => [['Fläche', 'Area', '42 m²'], ['Fächer', 'Lockers', '48'], ['Ebene', 'Floor', 'EG']],
    ],
    'wc-women' => [
        'de' => 'Damen-WC', 'en' => "Women's WC",
        'desc_de' => 'Öffentliche Sanitäranlagen – Damen.',
        'desc_en' => 'Public restrooms – women.',
        'facts' => [['Fläche', 'Area', '38 m²'], ['Plätze', 'Fixtures', '12'], ['Ebene', 'Floor', 'EG']],
    ],
    'wc-men' => [
        'de' => 'Herren-WC', 'en' => "Men's WC",
        'desc_de' => 'Öffentliche Sanitäranlagen – Herren.',
        'desc_en' => 'Public restrooms – men.',
        'facts' => [['Fläche', 'Area', '34 m²'], ['Plätze', 'Fixtures', '10'], ['Ebene', 'Floor', 'EG']],
    ],
    'wc-accessible' => [
        'de' => 'Barrierefreies WC & Wickelraum', 'en' => 'Accessible WC & baby changing',
        'desc_de' => 'Barrierefreie Toilette nach DIN 18040 mit Wickeltisch.',
        'desc_en' => 'Barrier-free toilet per DIN 18040 with changing table.',
        'facts' => [['Fläche', 'Area', '28 m²'], ['Norm', 'Standard', 'DIN 18040'], ['Ebene', 'Floor', 'EG']],
    ],
    'waste-return' => [
        'de' => 'Waste & Cup-Return', 'en' => 'Waste & cup-return stations',
        'desc_de' => 'Eingelassene Wertstoff- und Mehrwegbecher-Rückgabestationen neben den Concessions.',
        'desc_en' => 'Recessed recycling and returnable-cup stations beside the concessions.',
        'facts' => [['Stationen', 'Stations', '6'], ['Mehrweg', 'Reusable', 'Cup-Return'], ['Ebene', 'Floor', 'EG']],
    ],
    'bar-lounge' => [
        'de' => 'CineHouse Bar & Lounge', 'en' => 'CineHouse bar & lounge',
        'desc_de' => 'Bar-Theke, Lounge-Booths, Cocktails, Longdrinks und Finger Food.',
        'desc_en' => 'Bar counter, lounge booths, cocktails, long drinks and finger food.',
        'facts' => [['Fläche', 'Area', '110 m²'], ['Kapazität', 'Capacity', '60 Pers.'], ['Ebene', 'Floor', 'EG']],
    ],
    'hall-1' => [
        'de' => 'Saal 1 – Dolby Atmos Großsaal', 'en' => 'Hall 1 – Dolby Atmos grand auditorium',
        'desc_de' => 'Größter Saal mit 18-m-Leinwand, Dolby Atmos und Laser-4K-Projektion.',
        'desc_en' => 'Largest auditorium with an 18 m screen, Dolby Atmos and laser 4K projection.',
        'facts' => [['Plätze', 'Seats', '240'], ['Leinwand', 'Screen', '18 m'], ['Ton', 'Sound', 'Dolby Atmos']],
    ],
    'hall-2' => [
        'de' => 'Saal 2 – Laser 4K', 'en' => 'Hall 2 – Laser 4K',
        'desc_de' => 'Mittlerer Saal mit 14-m-Leinwand und Laser-4K-Projektor.',
        'desc_en' => 'Mid-size auditorium with a 14 m screen and laser 4K projector.',
        'facts' => [['Plätze', 'Seats', '180'], ['Leinwand', 'Screen', '14 m'], ['Ton', 'Sound', '7.1 Surround']],
    ],
    'hall-3' => [
        'de' => 'Saal 3 – 3D & 2D', 'en' => 'Hall 3 – 3D & 2D',
        'desc_de' => 'Intimer Saal für 3D- und 2D-Vorstellungen.',
        'desc_en' => 'Intimate auditorium for 3D and 2D screenings.',
        'facts' => [['Plätze', 'Seats', '120'], ['Leinwand', 'Screen', '10 m'], ['Formate', 'Formats', '3D / 2D']],
    ],
    'vip-suite' => [
        'de' => 'Member Club Lounge', 'en' => 'Member Club Lounge',
        'desc_de' => 'Exklusive Club-Lounge mitten im Haus – zentral gelegen, nur für Club-Mitglieder.',
        'desc_en' => 'Exclusive club lounge in the middle of the house – centrally located, for club members only.',
        'facts' => [
            ['Lage', 'Location', 'zentral'], ['Zugang', 'Access', 'Club-Mitglieder'],
            ['Service', 'Service', 'am Platz'],
        ],
    ],
    'bwr' => [
        'de' => 'Vorführraum / BWR', 'en' => 'Projection room (BWR)',
        'desc_de' => 'Laser-Projektoren 1–4, DCP-Server und zentrale Vorführsteuerung.',
        'desc_en' => 'Laser projectors 1–4, DCP servers and central booth control.',
        'facts' => [['Projektoren', 'Projectors', '4'], ['Server', 'Servers', 'DCP'], ['Ebene', 'Floor', 'EG']],
    ],
    'halltech' => [
        'de' => 'Saaltechnik & Dolby-Atmos-Racks', 'en' => 'Halltech & Dolby Atmos racks',
        'desc_de' => 'Dolby-Atmos-Prozessoren, DSP-Racks, Verstärker und ADA-Technik.',
        'desc_en' => 'Dolby Atmos processors, DSP racks, amplifiers and ADA gear.',
        'facts' => [['Racks', 'Racks', '6'], ['Atmos', 'Atmos', '7.1.4'], ['Ebene', 'Floor', 'EG']],
    ],
    'it-rack' => [
        'de' => 'IT & Netzwerk', 'en' => 'IT & network',
        'desc_de' => 'Kassen-Server, POS-Terminals, WLAN und Netzwerk-Verteilung.',
        'desc_en' => 'Box-office servers, POS terminals, WLAN and network distribution.',
        'facts' => [['Server', 'Servers', 'Kasse / POS'], ['Netz', 'Network', '10 GbE'], ['Ebene', 'Floor', 'EG']],
    ],
    'storage' => [
        'de' => 'Trocken- & Kühllager', 'en' => 'Dry & cold storage',
        'desc_de' => 'Rückseitiger Lagerzugang für die Concessions (Trockenware, Kühlung).',
        'desc_en' => 'Rear storage access for the concessions (dry goods, cold storage).',
        'facts' => [['Fläche', 'Area', '52 m²'], ['Zonen', 'Zones', 'Trocken / Kühl'], ['Ebene', 'Floor', 'EG']],
    ],
    'staff' => [
        'de' => 'Betriebsraum & Team', 'en' => 'Staff room & team',
        'desc_de' => 'Pausenraum, Schließfächer und Dienstplan-Board für das Team.',
        'desc_en' => 'Break room, lockers and the staff rota board.',
        'facts' => [['Fläche', 'Area', '48 m²'], ['Plätze', 'Capacity', '16 Pers.'], ['Ebene', 'Floor', 'EG']],
    ],
];
