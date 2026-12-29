<?php

/**
 * Controller: Galerie (Rev. 105) — public Gallery with 6 subcategories:
 *   1. lageplan    – interactive 2D cinema floor plan / Map (default)
 *   2. kinosaele   – auditoriums & VIP night suites
 *   3. foyer       – foyer & pre-show lounge
 *   4. gastronomie – CineHouse bar & lounge
 *   5. technik     – projection (BWR) & hall technology
 *   6. fotogalerie – photo gallery (Rev. 105b: Unterreiter of the Gallery)
 *
 * Output: views/galerie.php. The floor plan SVG lives at
 * assets/images/floorplan/cinehaus_floorplan.svg (layered, VectorCraft-ready);
 * zone keys below match its data-zone ids (inspector payload).
 */

declare(strict_types=1);

$galerieTabs = [
    'lageplan'    => ['label' => __t('Lageplan (Map)', 'Floor plan (Map)'), 'icon' => 'cin'],
    'kinosaele'   => ['label' => __t('Kinosäle & Lounges', 'Auditoriums & Lounges'), 'icon' => 'seat'],
    'foyer'       => ['label' => __t('Foyer & Pre-Show-Lounge', 'Foyer & Pre-Show Lounge'), 'icon' => 'shop'],
    'gastronomie' => ['label' => __t('Restaurant & Bar & Lounge', 'Restaurant & Bar & Lounge'), 'icon' => 'cocktail'],
    'technik'     => ['label' => __t('Vorführraum & Saaltechnik', 'Projection & Halltech'), 'icon' => 'film'],
    'fotogalerie' => ['label' => __t('Fotogalerie', 'Photo gallery'), 'icon' => 'image'],
    'marketing'   => ['label' => __t('Marketing & Maskottchen', 'Marketing & Mascots'), 'icon' => 'star'],
];

$galerieTab = (string)($_GET['tab'] ?? 'lageplan');
if (!isset($galerieTabs[$galerieTab])) {
    $galerieTab = 'lageplan';
}

/** Floor-plan zone registry — keys = SVG data-zone ids (inspector payload). */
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
        'facts' => [['Lage', 'Location', 'zentral'], ['Zugang', 'Access', 'Club-Mitglieder'], ['Service', 'Service', 'am Platz']],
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

/** Tab 2 — Auditoriums & VIP Night Suites showcase cards. */
$galerieHalls = [
    ['title_de' => 'Saal 1 · Dolby Atmos Großsaal', 'title_en' => 'Hall 1 · Dolby Atmos grand auditorium',
     'desc_de' => 'Der größte Saal des Hauses: 18-m-Leinwand, Dolby Atmos und Laser-4K-Projektion.',
     'desc_en' => 'The house’s largest auditorium: 18 m screen, Dolby Atmos and laser 4K projection.',
     'specs' => [['Leinwand', 'Screen', '18 m'], ['Plätze', 'Seats', '240'], ['Ton', 'Sound', 'Dolby Atmos 7.1.4'], ['Projektion', 'Projection', 'Laser 4K']]],
    ['title_de' => 'Saal 2 · Laser 4K', 'title_en' => 'Hall 2 · Laser 4K',
     'desc_de' => 'Mittlerer Saal mit 14-m-Leinwand und laserbasierter 4K-Projektion.',
     'desc_en' => 'Mid-size auditorium with a 14 m screen and laser 4K projection.',
     'specs' => [['Leinwand', 'Screen', '14 m'], ['Plätze', 'Seats', '180'], ['Ton', 'Sound', '7.1 Surround'], ['Projektion', 'Projection', 'Laser 4K']]],
    ['title_de' => 'Saal 3 · 3D & 2D', 'title_en' => 'Hall 3 · 3D & 2D',
     'desc_de' => 'Intimer Saal für 3D- und 2D-Vorstellungen mit 10-m-Leinwand.',
     'desc_en' => 'Intimate auditorium for 3D and 2D screenings with a 10 m screen.',
     'specs' => [['Leinwand', 'Screen', '10 m'], ['Plätze', 'Seats', '120'], ['Formate', 'Formats', '3D / 2D'], ['Projektion', 'Projection', 'Laser 4K']]],
    ['title_de' => 'Member Club', 'title_en' => 'Member Club',
     'desc_de' => 'Member-Club-Saal mit Recliner-Sitzen – exklusive Vorstellungen für Mitglieder.',
     'desc_en' => 'Member club auditorium with recliner seats – exclusive screenings for members.',
     'specs' => [['Plätze', 'Seats', '25'], ['Bestuhlung', 'Seating', 'Recliner'], ['Zugang', 'Access', 'Club-Mitglieder']]],
];

/** Tab 3 — Foyer & Pre-Show Lounge showcase cards. */
$galerieFoyer = [
    ['title_de' => 'Windfang · Thermik-/Akustikschleuse', 'title_en' => 'Vestibule · thermal/acoustic airlock',
     'desc_de' => 'Doppelte Luftschleuse hält Klima und Saal-Akustik stabil; digitale Programm-Stehlen begrüßen die Gäste.',
     'desc_en' => 'Double airlock keeps climate and auditorium acoustics stable; digital programme steles greet guests.',
     'specs' => [['Fläche', 'Area', '240 m²'], ['Kapazität', 'Capacity', '80 Pers.'], ['Funktion', 'Function', 'Einlasskontrolle']]],
    ['title_de' => 'Kasse & POS-Terminals', 'title_en' => 'Box office & POS terminals',
     'desc_de' => 'Vier Schalter inkl. barrierefreiem Schalter und Self-Service-Terminals für schnellen Einlass.',
     'desc_en' => 'Four counters incl. a lowered accessible desk and self-service terminals for quick entry.',
     'specs' => [['Schalter', 'Counters', '4 + SST'], ['Fläche', 'Area', '78 m²'], ['Barrierefrei', 'Accessible', 'ja']]],
    ['title_de' => 'Foyer & Wartezone', 'title_en' => 'Foyer & waiting zone',
     'desc_de' => 'Sitzinseln, Ladestationen, Trailer-Screens und viel Platz vor der Vorstellung.',
     'desc_en' => 'Seating islands, charging stations, trailer screens and plenty of room before showtime.',
     'specs' => [['Fläche', 'Area', '410 m²'], ['Kapazität', 'Capacity', '320 Pers.'], ['Ausstattung', 'Features', 'Sitzinseln · USB']]],
    ['title_de' => 'Garderobe & Schließfächer', 'title_en' => 'Cloakroom & lockers',
     'desc_de' => 'Bewachte Garderobe und 48 numerierte Schließfächer für Jacken und Taschen.',
     'desc_en' => 'Attended cloakroom and 48 numbered lockers for coats and bags.',
     'specs' => [['Fläche', 'Area', '42 m²'], ['Fächer', 'Lockers', '48'], ['Service', 'Service', 'bewacht']]],
    ['title_de' => 'Merchandising Fanshop', 'title_en' => 'Merchandising fan shop',
     'desc_de' => 'Filmmerchandise, Collector-Figuren, Poster und limitierte Editionen.',
     'desc_en' => 'Film merchandise, collector figures, posters and limited editions.',
     'specs' => [['Fläche', 'Area', '64 m²'], ['Sortiment', 'Range', 'Film & Collector'], ['Ebene', 'Floor', 'EG']]],
    ['title_de' => 'Waste & Cup-Return', 'title_en' => 'Waste & cup-return stations',
     'desc_de' => 'Eingelassene Wertstoff- und Mehrwegbecher-Rückgabestationen neben den Concessions.',
     'desc_en' => 'Recessed recycling and returnable-cup stations beside the concessions.',
     'specs' => [['Stationen', 'Stations', '6'], ['Mehrweg', 'Reusable', 'Cup-Return'], ['Ebene', 'Floor', 'EG']]],
];

/** Tab 4 — Restaurant & Bar & Lounge showcase cards (Rev. 105d: + Restaurant). */
$galerieGastro = [
    ['title_de' => 'Restaurant & Kulinarik', 'title_en' => 'Restaurant & culinary',
     'desc_de' => 'Luxus-Restaurant, Cinema-Dinner und In-Seat-Gourmet – serviert mit Blick auf die große Leinwand.',
     'desc_en' => 'Luxury restaurant, cinema dinners and in-seat gourmet – served with a view of the big screen.',
     'specs' => [['Konzept', 'Concept', 'Cinema-Dinner'], ['Küche', 'Kitchen', 'à la carte'], ['Service', 'Service', 'am Platz']]],
    ['title_de' => 'Cinema-Dinner & Menüs', 'title_en' => 'Cinema dinners & menus',
     'desc_de' => 'Mehrgängige Dinner-Menüs vor der Vorstellung – kombinierbar mit dem Kinoticket.',
     'desc_en' => 'Multi-course dinner menus before the show – combinable with the cinema ticket.',
     'specs' => [['Gänge', 'Courses', '3–5'], ['Reservierung', 'Reservation', 'Tisch'], ['Kombi', 'Combo', 'Ticket + Menü']]],
    ['title_de' => 'CineHouse Bar & Lounge', 'title_en' => 'CineHouse bar & lounge',
     'desc_de' => 'Bar-Theke, Lounge-Booths, Cocktails, Longdrinks und Finger Food – vor dem Film oder in der Pause.',
     'desc_en' => 'Bar counter, lounge booths, cocktails, long drinks and finger food – before the film or during the break.',
     'specs' => [['Fläche', 'Area', '110 m²'], ['Kapazität', 'Capacity', '60 Pers.'], ['Getränke', 'Drinks', 'Cocktails · Longdrinks']]],
    ['title_de' => 'Concessions & Snack-Bar', 'title_en' => 'Concessions & snack bar',
     'desc_de' => 'Popcorn, Nachos und Getränke an drei Theken; rückseitige Durchreiche zur Vorbereitungsküche.',
     'desc_en' => 'Popcorn, nachos and drinks at three counters; rear pass-through to the prep kitchen.',
     'specs' => [['Fläche', 'Area', '120 m²'], ['Theken', 'Counters', '3'], ['Lager', 'Storage', 'rückseitig']]],
    ['title_de' => 'VIP-Lounge & Premieren-Bar', 'title_en' => 'VIP lounge & premiere bar',
     'desc_de' => 'Exklusive Lounge mit Premieren-Bar und direktem Zugang zur VIP Night Suite.',
     'desc_en' => 'Exclusive lounge with a premiere bar and direct access to the VIP Night Suite.',
     'specs' => [['Fläche', 'Area', '84 m²'], ['Kapazität', 'Capacity', '30 Pers.'], ['Zugang', 'Access', 'VIP Suite']]],
    ['title_de' => 'Trocken- & Kühllager', 'title_en' => 'Dry & cold storage',
     'desc_de' => 'Rückseitiger Lagerzugang für die Concessions mit getrennten Trocken- und Kühlzonen.',
     'desc_en' => 'Rear storage access for the concessions with separate dry and cold zones.',
     'specs' => [['Fläche', 'Area', '52 m²'], ['Zonen', 'Zones', 'Trocken / Kühl'], ['Zugang', 'Access', 'rückseitig']]],
];

/** Tab 5 — Projection (BWR) & Halltech showcase cards. */
$galerieTech = [
    ['title_de' => 'Vorführraum / BWR', 'title_en' => 'Projection room (BWR)',
     'desc_de' => 'Laser-Projektoren 1–4, DCP-Server und zentrale Vorführsteuerung für alle Säle.',
     'desc_en' => 'Laser projectors 1–4, DCP servers and central booth control for all halls.',
     'specs' => [['Projektoren', 'Projectors', '4'], ['Server', 'Servers', 'DCP'], ['Steuerung', 'Control', 'zentral']]],
    ['title_de' => 'Dolby Atmos & Saaltechnik', 'title_en' => 'Dolby Atmos & halltech',
     'desc_de' => 'Dolby-Atmos-Prozessoren, DSP-Racks, Verstärker und ADA-Technik in sechs Racks.',
     'desc_en' => 'Dolby Atmos processors, DSP racks, amplifiers and ADA gear in six racks.',
     'specs' => [['Racks', 'Racks', '6'], ['Atmos', 'Atmos', '7.1.4'], ['Kanäle', 'Channels', '64']]],
    ['title_de' => 'IT & Netzwerk', 'title_en' => 'IT & network',
     'desc_de' => 'Kassen-Server, POS-Terminals, WLAN und 10-GbE-Netzwerkverteilung.',
     'desc_en' => 'Box-office servers, POS terminals, WLAN and 10 GbE network distribution.',
     'specs' => [['Server', 'Servers', 'Kasse / POS'], ['Netz', 'Network', '10 GbE'], ['WLAN', 'WLAN', 'Gäste + Betrieb']]],
    ['title_de' => 'Laser-Projektion & Leinwände', 'title_en' => 'Laser projection & screens',
     'desc_de' => 'Hochkontrast-Leinwände von 10 bis 18 Meter mit laserbasierter 4K-Projektion.',
     'desc_en' => 'High-contrast screens from 10 to 18 metres with laser-based 4K projection.',
     'specs' => [['Leinwände', 'Screens', '10–18 m'], ['Auflösung', 'Resolution', '4K'], ['Kontrast', 'Contrast', 'HDR']]],
    ['title_de' => 'Digital Cinema (DCP) & Ton', 'title_en' => 'Digital cinema (DCP) & sound',
     'desc_de' => 'DCI-konforme DCP-Wiedergabe mit 7.1- und Dolby-Atmos-Tonspuren.',
     'desc_en' => 'DCI-compliant DCP playback with 7.1 and Dolby Atmos audio tracks.',
     'specs' => [['Format', 'Format', 'DCP · DCI'], ['Ton', 'Sound', 'Atmos / 7.1'], ['Sprachen', 'Languages', 'DE · OV · OmU']]],
];

// Rev. 105b: Fotogalerie sub-tab — active local photos (same source as the
// ?seite=gallery page; no hotlinks, inactive/missing files are skipped).
require_once __DIR__ . '/../includes/gallery.php';
$galerieFotos = [];
foreach (galerie_eintraege_lesen() as $fotoEintrag) {
    if (!$fotoEintrag['aktiv']) {
        continue;
    }
    if (!is_file(GALERIE_ORDNER . '/' . $fotoEintrag['datei'])) {
        continue;
    }
    $fotoEintrag['webp'] = galerie_webp_sidecar($fotoEintrag['datei']);
    $galerieFotos[] = $fotoEintrag;
}

// Rev. 105d: Kinosäle & Night-Suiten — the REAL halls from the database (same
// source as ?seite=seating_chart: Rot/Blau/Grün/Gelb/Orange/Türkis/Violett/
// Gold/Platin) incl. seat counts and the generated seat-plan SVGs. Falls back
// to the static showcase cards when the DB is not reachable.
$galerieSaele = [];
try {
    $kapByHall = [];
    $kapRes = pdo()->query('SELECT hall_id, COUNT(*) AS kap FROM seats GROUP BY hall_id');
    while ($kk = $kapRes->fetch(PDO::FETCH_ASSOC)) {
        $kapByHall[(int)$kk['hall_id']] = (int)$kk['kap'];
    }
    $saeleRes = pdo()->query('SELECT hall_id, name, type, formats FROM halls ORDER BY hall_id');
    while ($saal = $saeleRes->fetch(PDO::FETCH_ASSOC)) {
        $hallId = (int)$saal['hall_id'];
        $typ = (string)($saal['type'] ?? 'klein');
        $typLabel = match ($typ) {
            'gross'  => __t('großer Saal', 'large auditorium'),
            'imax'   => 'IMAX-' . __t('Saal', 'auditorium'),
            'lounge' => __t('Luxus-Lounge', 'luxury lounge'),
            'club'   => 'Member Club',
            default  => __t('kleiner Saal', 'small auditorium'),
        };
        $typDesc = match ($typ) {
            'gross'  => __t('Großer Saal für Blockbuster und Premieren.', 'Large auditorium for blockbusters and premieres.'),
            'imax'   => __t('IMAX-Saal mit 2D- und 3D-Vorstellungen.', 'IMAX auditorium with 2D and 3D screenings.'),
            'lounge' => __t('Luxus-Lounge mit Recliner-Sitzen – Special-Events vorbehalten.', 'Luxury lounge with recliner seats – reserved for special events.'),
            'club'   => __t('Member-Club-Saal für exklusive Vorstellungen.', 'Member club auditorium for exclusive screenings.'),
            default  => __t('Kleiner Saal für intime Vorstellungen.', 'Small auditorium for intimate screenings.'),
        };
        $galerieSaele[] = [
            'hall_id'   => $hallId,
            'name'      => (string)$saal['name'],
            'typ_label' => $typLabel,
            'desc'      => $typDesc,
            'formats'   => ((string)($saal['formats'] ?? '2D')) === '2D+3D' ? '2D + 3D' : '2D',
            'capacity'  => $kapByHall[$hallId] ?? 0,
            'plan'      => 'assets/img/cinema_assets/halls/hall_' . $hallId . '.svg',
            'is_club'   => $typ === 'club',
            'lage'      => '',
        ];
    }
} catch (Throwable) {
    $galerieSaele = [];
}

// Rev. 105e: showcase entry "Member Club Lounge" — placed directly BEFORE the
// Member Club hall (club lounge in the heart of the house, centrally located;
// showcase card only, no DB row / no seat plan).
// Rev. 106b (client order): the Member Club Lounge showcase entry was REMOVED
// from the Kinosäle & Lounges tab — only real halls from the database remain.
// The seat-class legend (Standard · Komfort · Loge · Lounge · Pärchensitz
// +4,00 € Zuschlag) now lives directly in the Kinosäle & Lounges tab (the
// separate Saalplan entry in the Info menu was removed).

// Rev. 106b: seat-class legend for the Kinosäle & Lounges tab — same source
// as the Saalplan (seat_classes + paar_zuschlag from the configurations):
// Standard · Komfort · Loge · Lounge · Pärchensitz +4,00 € Zuschlag.
$galerieSitzklassen = [];
$galeriePaarZuschlag = null;
try {
    $galerieSitzklassen = pdo()->query(
        'SELECT name, color_hex, price FROM seat_classes ORDER BY price ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $galeriePaarZuschlag = (float)konfiguration('paar_zuschlag', '4.00');
} catch (Throwable) {
    $galerieSitzklassen = [];
    $galeriePaarZuschlag = null;
}

// Rev. 108+: Marketing & Mascot gallery tab — auto-discovers the generated
// marketing assets (fake brands, mascots, poster/vector templates). No DB,
// no hotlinks; only existing local files under app/media/ are listed.
$galerieMarketing = [];
$mkRoots = [
    'media/marketing/ads/fake-brands' => __t('Fake-Brand Logos & Banner', 'Fake-brand logos & banners'),
    'media/marketing/mascots'         => __t('CineOwl Maskottchen', 'CineOwl mascot'),
    'media/templates/vectors'         => __t('Poster- & Banner-Vorlagen', 'Poster & banner templates'),
    'media/marketing/posters'         => __t('Poster', 'Posters'),
    'media/marketing/vectors'         => __t('Vektor-Assets', 'Vector assets'),
    'media/marketing/events'          => __t('Event-Artwork', 'Event artwork'),
];
$mkBase = dirname(__DIR__);
foreach ($mkRoots as $mkRel => $mkCat) {
    $absDir = $mkBase . '/' . $mkRel;
    if (!is_dir($absDir)) {
        continue;
    }
    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($absDir, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $mkFile) {
            if (!$mkFile instanceof SplFileInfo || !$mkFile->isFile()) {
                continue;
            }
            $ext = strtolower($mkFile->getExtension());
            if (!in_array($ext, ['svg', 'png', 'jpg', 'jpeg'], true)) {
                continue;
            }
            $rel = ltrim(str_replace($mkBase . '/', '', $mkFile->getPathname()), '/');
            $galerieMarketing[] = [
                'file'  => $rel,
                'title' => ucwords(str_replace('-', ' ', $mkFile->getFilenameWithoutExtension())),
                'cat'   => $mkCat,
            ];
        }
    } catch (Throwable) {
        // skip unreadable directory
    }
}
usort($galerieMarketing, static fn(array $a, array $b): int => strcmp($a['file'], $b['file']));

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
