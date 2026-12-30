<?php

/**
 * Rev. 109: Unified interactive map data — CINEHAUS Frankfurt
 * (Altenhöferallee, 60438 Frankfurt-Nord-West · 4.5 ha / 45,000 m²).
 *
 * Coordinate grid: 250 m × 180 m (viewBox="0 0 250 180", 1 SVG unit = 1 metre).
 * Single source of truth for the visitor map (galerie → Lageplan), the
 * employee facility map (gallery_vector_map / facility_map / admin_site_map)
 * and the public display mode (digital signage).
 *
 * Room keys: f=floor, de/en=names, x/y/w/h=geometry, a=area m², c=capacity,
 * acc=access (public|vip|staff|technical|mgmt), i=icon, cat=filter category.
 */

declare(strict_types=1);

require_once __DIR__ . '/map-data-extra.php';

/** Public floors (visitor map) — basement levels are stripped server-side. */
function imap_public_floors(): array
{
    return [
        'site' => ['de' => 'Außenanlage (4,5 ha)', 'en' => 'Outdoor grounds (4.5 ha)'],
        'gf'   => ['de' => 'EG · Hallen 1–6', 'en' => 'Ground floor · Halls 1–6'],
        'f1'   => ['de' => '1. OG · Hallen 7–12', 'en' => '1st floor · Halls 7–12'],
        'f2'   => ['de' => '2. OG · Hallen 13–16', 'en' => '2nd floor · Halls 13–16'],
        'f3'   => ['de' => '3. OG · VIP & Club', 'en' => '3rd floor · VIP & Club'],
        'f4'   => ['de' => '4. OG · Verwaltung & Dachgarten', 'en' => '4th floor · Admin & roof garden'],
        'f5'   => ['de' => '5. OG · Sky Lounge & Dach', 'en' => '5th floor · Sky Lounge & roof'],
    ];
}

/** Employee floors: full facility (UG -3 … 5. OG + outdoor grounds). */
function imap_employee_floors(): array
{
    return [
        'b3' => ['de' => 'UG -3 · Technik', 'en' => 'UG -3 · Technical'],
        'b2' => ['de' => 'UG -2 · Technik / Garage', 'en' => 'UG -2 · Technical / garage'],
        'b1' => ['de' => 'UG -1 · Logistik / NOC', 'en' => 'UG -1 · Logistics / NOC'],
    ] + imap_public_floors();
}

/** Icon legend (icon key → DE/EN label) rendered under the map. */
function imap_legend(): array
{
    return [
        'film'      => ['Kinosaal', 'Auditorium'],
        'popcorn'   => ['Concessions', 'Concessions'],
        'bar'       => ['Bar & Lounge', 'Bar & lounge'],
        'kitchen'   => ['Gastronomie', 'Gastronomy'],
        'vip'       => ['VIP / Club', 'VIP / club'],
        'ticket'    => ['Kasse', 'Box office'],
        'entrance'  => ['Eingang', 'Entrance'],
        'foyer'     => ['Foyer', 'Foyer'],
        'shop'      => ['Shop', 'Shop'],
        'arcade'    => ['Arcade', 'Arcade'],
        'wc'        => ['WC', 'WC'],
        'firstaid'  => ['Erste Hilfe', 'First aid'],
        'projector' => ['Projektion', 'Projection'],
        'parking'   => ['Parken', 'Parking'],
        'bus'       => ['Bus (ZOB)', 'Bus (ZOB)'],
        'train'     => ['RMV-Anschluss', 'RMV transit'],
        'tree'      => ['Park / Grün', 'Park / green'],
        'staff'     => ['Personal', 'Staff'],
        'storage'   => ['Lager', 'Storage'],
        'tech'      => ['Technik', 'Technology'],
        'hvac'      => ['HLK / Kälte', 'HVAC / chiller'],
        'server'    => ['Server / IT', 'Server / IT'],
        'loading'   => ['Anlieferung', 'Loading'],
        'office'    => ['Büro / Verwaltung', 'Office / admin'],
        'kids'      => ['Spielbereich', 'Play area'],
    ];
}


/**
 * Outdoor grounds room catalogue (`site`).
 * @return list<array<string,mixed>>
 */
function imap_rooms_site(): array
{
    return [
        ['f' => 'site', 'de' => 'CINEHAUS Open-Air Arena', 'en' => 'CINEHAUS Open-Air Arena', 'x' => 8, 'y' => 4, 'w' => 110, 'h' => 50, 'a' => 5500, 'c' => 3800, 'acc' => 'public', 'i' => 'film', 'cat' => 'outdoor'],
        ['f' => 'site', 'de' => 'Outdoor F&B & WC-Pavillon', 'en' => 'Outdoor F&B & WC pavilion', 'x' => 122, 'y' => 8, 'w' => 22, 'h' => 42, 'a' => 924, 'c' => 200, 'acc' => 'public', 'i' => 'popcorn', 'cat' => 'outdoor'],
        ['f' => 'site', 'de' => 'CINEHAUS Cinema Park & Sammelplatz', 'en' => 'CINEHAUS Cinema Park & assembly zone', 'x' => 148, 'y' => 4, 'w' => 64, 'h' => 50, 'a' => 3200, 'c' => 800, 'acc' => 'public', 'i' => 'tree', 'cat' => 'outdoor'],
        ['f' => 'site', 'de' => 'Kinderspielgarten', 'en' => 'Children’s play garden', 'x' => 216, 'y' => 8, 'w' => 26, 'h' => 42, 'a' => 1092, 'c' => 400, 'acc' => 'public', 'i' => 'kids', 'cat' => 'outdoor'],
        ['f' => 'site', 'de' => 'Bus- & Shuttle-Hub (ZOB)', 'en' => 'Bus & shuttle hub (ZOB)', 'x' => 88, 'y' => 146, 'w' => 74, 'h' => 16, 'a' => 1184, 'c' => 400, 'acc' => 'public', 'i' => 'bus', 'cat' => 'mobility'],
        ['f' => 'site', 'de' => 'Taxi & Kiss & Ride', 'en' => 'Taxi & kiss & ride', 'x' => 62, 'y' => 146, 'w' => 24, 'h' => 14, 'a' => 336, 'c' => 60, 'acc' => 'public', 'i' => 'parking', 'cat' => 'mobility'],
        ['f' => 'site', 'de' => 'RMV S-/U-Bahn Unterführung', 'en' => 'RMV S-/U-Bahn underpass', 'x' => 230, 'y' => 64, 'w' => 14, 'h' => 92, 'a' => 1288, 'c' => 500, 'acc' => 'public', 'i' => 'train', 'cat' => 'mobility'],
        ['f' => 'site', 'de' => 'HGV-Apron & 3 Laderampen', 'en' => 'HGV apron & 3 loading docks', 'x' => 8, 'y' => 114, 'w' => 22, 'h' => 46, 'a' => 1012, 'c' => 0, 'acc' => 'staff', 'i' => 'loading', 'cat' => 'mobility'],
    ];
}

/** Ground floor catalogue (`gf` — peak 2,600 visitors, halls 1–6). */
function imap_rooms_gf(): array
{
    return [
        ['f' => 'gf', 'de' => 'Haupteingang & Windfang', 'en' => 'Main entrance & vestibule', 'x' => 104, 'y' => 130, 'w' => 32, 'h' => 12, 'a' => 360, 'c' => 120, 'acc' => 'public', 'i' => 'entrance', 'cat' => 'service'],
        ['f' => 'gf', 'de' => 'Kassen (8) & 16 POS', 'en' => 'Box office (8) & 16 POS', 'x' => 84, 'y' => 130, 'w' => 18, 'h' => 12, 'a' => 200, 'c' => 90, 'acc' => 'public', 'i' => 'ticket', 'cat' => 'service'],
        ['f' => 'gf', 'de' => 'Transit-Foyer & Garderoben', 'en' => 'Transit foyer & cloakrooms', 'x' => 84, 'y' => 112, 'w' => 72, 'h' => 16, 'a' => 975, 'c' => 80, 'acc' => 'public', 'i' => 'foyer', 'cat' => 'service'],
        ['f' => 'gf', 'de' => 'Öffentliche WCs', 'en' => 'Public restrooms', 'x' => 138, 'y' => 130, 'w' => 20, 'h' => 12, 'a' => 240, 'c' => 60, 'acc' => 'public', 'i' => 'wc', 'cat' => 'wc'],
        ['f' => 'gf', 'de' => 'Erste-Hilfe-Station', 'en' => 'First-aid station', 'x' => 160, 'y' => 132, 'w' => 10, 'h' => 10, 'a' => 55, 'c' => 10, 'acc' => 'public', 'i' => 'firstaid', 'cat' => 'service'],
        ['f' => 'gf', 'de' => 'CineHouse Bar & Cocktail Lounge', 'en' => 'CineHouse bar & cocktail lounge', 'x' => 66, 'y' => 102, 'w' => 14, 'h' => 8, 'a' => 60, 'c' => 35, 'acc' => 'public', 'i' => 'bar', 'cat' => 'gastro'],
        ['f' => 'gf', 'de' => 'Restaurant', 'en' => 'Restaurant', 'x' => 66, 'y' => 112, 'w' => 16, 'h' => 10, 'a' => 90, 'c' => 45, 'acc' => 'public', 'i' => 'kitchen', 'cat' => 'gastro'],
        ['f' => 'gf', 'de' => 'Event-Lounge mit Bühne', 'en' => 'Event lounge with stage', 'x' => 66, 'y' => 124, 'w' => 14, 'h' => 8, 'a' => 55, 'c' => 30, 'acc' => 'public', 'i' => 'vip', 'cat' => 'gastro'],
        ['f' => 'gf', 'de' => 'Haupt-Concessions', 'en' => 'Main concessions', 'x' => 106, 'y' => 100, 'w' => 28, 'h' => 10, 'a' => 280, 'c' => 75, 'acc' => 'public', 'i' => 'popcorn', 'cat' => 'gastro'],
        ['f' => 'gf', 'de' => 'Prep-Küche (EG)', 'en' => 'Prep kitchen (EG)', 'x' => 84, 'y' => 100, 'w' => 16, 'h' => 10, 'a' => 60, 'c' => 0, 'acc' => 'staff', 'i' => 'kitchen', 'cat' => 'gastro'],
        ['f' => 'gf', 'de' => 'Merchandise & Fan Shop', 'en' => 'Merchandise & fan shop', 'x' => 138, 'y' => 100, 'w' => 16, 'h' => 10, 'a' => 140, 'c' => 35, 'acc' => 'public', 'i' => 'shop', 'cat' => 'gastro'],
        ['f' => 'gf', 'de' => 'Arcade & VR-Zone', 'en' => 'Arcade & VR zone', 'x' => 156, 'y' => 100, 'w' => 26, 'h' => 12, 'a' => 260, 'c' => 45, 'acc' => 'public', 'i' => 'arcade', 'cat' => 'gastro'],
        ['f' => 'gf', 'de' => 'Saal 1 – Red / IMAX Laser GT', 'en' => 'Hall 1 – Red / IMAX Laser GT', 'x' => 66, 'y' => 66, 'w' => 32, 'h' => 26, 'a' => 680, 'c' => 550, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'gf', 'de' => 'Saal 2 – Blue', 'en' => 'Hall 2 – Blue', 'x' => 102, 'y' => 66, 'w' => 26, 'h' => 24, 'a' => 510, 'c' => 400, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'gf', 'de' => 'Saal 3 – Green', 'en' => 'Hall 3 – Green', 'x' => 132, 'y' => 66, 'w' => 24, 'h' => 24, 'a' => 450, 'c' => 350, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'gf', 'de' => 'Saal 4', 'en' => 'Hall 4', 'x' => 160, 'y' => 66, 'w' => 24, 'h' => 9, 'a' => 350, 'c' => 270, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'gf', 'de' => 'Saal 5', 'en' => 'Hall 5', 'x' => 160, 'y' => 76, 'w' => 24, 'h' => 9, 'a' => 350, 'c' => 265, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'gf', 'de' => 'Saal 6', 'en' => 'Hall 6', 'x' => 160, 'y' => 86, 'w' => 24, 'h' => 10, 'a' => 350, 'c' => 265, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'gf', 'de' => 'DCP-Projektion EG', 'en' => 'DCP projection EG', 'x' => 66, 'y' => 62, 'w' => 118, 'h' => 4, 'a' => 110, 'c' => 0, 'acc' => 'technical', 'i' => 'projector', 'cat' => 'tech'],
        ['f' => 'gf', 'de' => 'Pausenlounge & Selbstküche', 'en' => 'Break lounge & self-kitchen', 'x' => 32, 'y' => 66, 'w' => 24, 'h' => 28, 'a' => 360, 'c' => 150, 'acc' => 'staff', 'i' => 'staff', 'cat' => 'service'],
        ['f' => 'gf', 'de' => 'Trockenlager & 3 HGV-Docks', 'en' => 'Dry warehouse & 3 HGV docks', 'x' => 8, 'y' => 66, 'w' => 22, 'h' => 48, 'a' => 1450, 'c' => 0, 'acc' => 'staff', 'i' => 'storage', 'cat' => 'service'],
        ['f' => 'gf', 'de' => 'Besucher-Parkhaus L1–L5', 'en' => 'Visitor garage L1–L5', 'x' => 192, 'y' => 64, 'w' => 36, 'h' => 80, 'a' => 2880, 'c' => 680, 'acc' => 'public', 'i' => 'parking', 'cat' => 'mobility'],
    ];
}


/** Upper floors catalogue (`f1`, `f2`, `f3` — halls 7–16, IMAX, VIP & Member Club). */
function imap_rooms_upper(): array
{
    return [
        // --- 1. OG (f1) ------------------------------------------------------
        ['f' => 'f1', 'de' => 'Foyer-Galerie 1. OG', 'en' => 'Upper foyer gallery (1st floor)', 'x' => 84, 'y' => 112, 'w' => 72, 'h' => 16, 'a' => 640, 'c' => 220, 'acc' => 'public', 'i' => 'foyer', 'cat' => 'service'],
        ['f' => 'f1', 'de' => 'F&B Satelliten-Theken', 'en' => 'F&B satellite counters', 'x' => 106, 'y' => 100, 'w' => 32, 'h' => 10, 'a' => 180, 'c' => 140, 'acc' => 'public', 'i' => 'popcorn', 'cat' => 'gastro'],
        ['f' => 'f1', 'de' => 'WCs 1. OG', 'en' => 'Restrooms 1st floor', 'x' => 138, 'y' => 130, 'w' => 20, 'h' => 12, 'a' => 200, 'c' => 60, 'acc' => 'public', 'i' => 'wc', 'cat' => 'wc'],
        ['f' => 'f1', 'de' => 'Skybridge zum Parkhaus L1', 'en' => 'Skybridge to garage L1', 'x' => 186, 'y' => 105, 'w' => 6, 'h' => 7, 'a' => 42, 'c' => 50, 'acc' => 'public', 'i' => 'entrance', 'cat' => 'service'],
        ['f' => 'f1', 'de' => 'Säle 7–9 (3 × 280)', 'en' => 'Halls 7–9 (3 × 280)', 'x' => 66, 'y' => 66, 'w' => 56, 'h' => 32, 'a' => 1120, 'c' => 840, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'f1', 'de' => 'Säle 10–12 (3 × 280)', 'en' => 'Halls 10–12 (3 × 280)', 'x' => 126, 'y' => 66, 'w' => 58, 'h' => 32, 'a' => 1120, 'c' => 840, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'f1', 'de' => 'DCP-Projektion 1. OG', 'en' => 'DCP projection 1st floor', 'x' => 66, 'y' => 62, 'w' => 118, 'h' => 4, 'a' => 105, 'c' => 0, 'acc' => 'technical', 'i' => 'projector', 'cat' => 'tech'],
        ['f' => 'f1', 'de' => 'Schulungszentrum (3 Räume)', 'en' => 'Training centre (3 rooms)', 'x' => 32, 'y' => 66, 'w' => 24, 'h' => 28, 'a' => 360, 'c' => 75, 'acc' => 'staff', 'i' => 'office', 'cat' => 'service'],
        ['f' => 'f1', 'de' => 'Parkhaus L1', 'en' => 'Garage L1', 'x' => 192, 'y' => 64, 'w' => 36, 'h' => 80, 'a' => 2880, 'c' => 136, 'acc' => 'public', 'i' => 'parking', 'cat' => 'mobility'],
        // --- 2. OG (f2) ------------------------------------------------------
        ['f' => 'f2', 'de' => 'Foyer, Concessions & WCs 2. OG', 'en' => 'Foyer, concessions & WCs 2nd floor', 'x' => 84, 'y' => 100, 'w' => 74, 'h' => 30, 'a' => 760, 'c' => 230, 'acc' => 'public', 'i' => 'foyer', 'cat' => 'service'],
        ['f' => 'f2', 'de' => 'Säle 13–16 (4 × 260)', 'en' => 'Halls 13–16 (4 × 260)', 'x' => 66, 'y' => 66, 'w' => 54, 'h' => 36, 'a' => 1280, 'c' => 1040, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'f2', 'de' => 'Saal Violet – IMAX 2D/3D', 'en' => 'Hall Violet – IMAX 2D/3D', 'x' => 124, 'y' => 66, 'w' => 30, 'h' => 36, 'a' => 520, 'c' => 380, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'f2', 'de' => 'Saal Emerald – Premiere', 'en' => 'Hall Emerald – Premiere', 'x' => 156, 'y' => 66, 'w' => 28, 'h' => 36, 'a' => 490, 'c' => 350, 'acc' => 'public', 'i' => 'film', 'cat' => 'hall'],
        ['f' => 'f2', 'de' => 'DCP-Projektion 2. OG', 'en' => 'DCP projection 2nd floor', 'x' => 66, 'y' => 62, 'w' => 118, 'h' => 4, 'a' => 100, 'c' => 0, 'acc' => 'technical', 'i' => 'projector', 'cat' => 'tech'],
        ['f' => 'f2', 'de' => 'Verwaltung & Abteilungen', 'en' => 'Management & departments', 'x' => 32, 'y' => 66, 'w' => 24, 'h' => 28, 'a' => 360, 'c' => 55, 'acc' => 'mgmt', 'i' => 'office', 'cat' => 'service'],
        ['f' => 'f2', 'de' => 'Parkhaus L2', 'en' => 'Garage L2', 'x' => 192, 'y' => 64, 'w' => 36, 'h' => 80, 'a' => 2880, 'c' => 136, 'acc' => 'public', 'i' => 'parking', 'cat' => 'mobility'],
        // --- 3. OG (f3) — VIP & Member Club --------------------------------
        ['f' => 'f3', 'de' => 'Member Club (Lounge + 2 Säle)', 'en' => 'Member Club (lounge + 2 halls)', 'x' => 66, 'y' => 66, 'w' => 46, 'h' => 38, 'a' => 580, 'c' => 220, 'acc' => 'vip', 'i' => 'vip', 'cat' => 'hall'],
        ['f' => 'f3', 'de' => 'Luxury Wing: Ruby · Sapphire · Onyx · Champagne', 'en' => 'Luxury wing: Ruby · Sapphire · Onyx · Champagne', 'x' => 116, 'y' => 66, 'w' => 68, 'h' => 38, 'a' => 680, 'c' => 190, 'acc' => 'vip', 'i' => 'vip', 'cat' => 'hall'],
        ['f' => 'f3', 'de' => 'VIP Sky Lounge & Dachterrasse', 'en' => 'VIP Sky Lounge & roof terrace', 'x' => 66, 'y' => 108, 'w' => 118, 'h' => 30, 'a' => 820, 'c' => 490, 'acc' => 'vip', 'i' => 'vip', 'cat' => 'gastro'],
        ['f' => 'f3', 'de' => 'VIP-DCP-Projektion 3. OG', 'en' => 'VIP DCP projection 3rd floor', 'x' => 66, 'y' => 62, 'w' => 118, 'h' => 4, 'a' => 75, 'c' => 0, 'acc' => 'technical', 'i' => 'projector', 'cat' => 'tech'],
        ['f' => 'f3', 'de' => 'Leitstelle BMS/GLT · BMA', 'en' => 'Control room BMS/GLT · BMA', 'x' => 32, 'y' => 66, 'w' => 24, 'h' => 28, 'a' => 380, 'c' => 25, 'acc' => 'mgmt', 'i' => 'server', 'cat' => 'tech'],
        ['f' => 'f3', 'de' => 'Parkhaus L3–L5', 'en' => 'Garage L3–L5', 'x' => 192, 'y' => 64, 'w' => 36, 'h' => 80, 'a' => 2880, 'c' => 408, 'acc' => 'public', 'i' => 'parking', 'cat' => 'mobility'],
    ];
}


/** Basement levels catalogue (`b1`, `b2`, `b3` — employee only). */
function imap_rooms_basement(): array
{
    return [
        // --- UG -1 (b1) — Logistics, NOC, staff ---------------------------------
        ['f' => 'b1', 'de' => 'Server & TMS Media NOC (SRV-001)', 'en' => 'Server & TMS media NOC (SRV-001)', 'x' => 70, 'y' => 72, 'w' => 18, 'h' => 12, 'a' => 140, 'c' => 8, 'acc' => 'technical', 'i' => 'server', 'cat' => 'tech'],
        ['f' => 'b1', 'de' => 'Logistik- & Personaltunnel (T90)', 'en' => 'Logistics & staff tunnel (T90)', 'x' => 48, 'y' => 96, 'w' => 36, 'h' => 10, 'a' => 380, 'c' => 30, 'acc' => 'staff', 'i' => 'tech', 'cat' => 'tech'],
        ['f' => 'b1', 'de' => 'Umkleiden, Duschen & Sanitätsraum', 'en' => 'Lockers, showers & medical outpost', 'x' => 32, 'y' => 66, 'w' => 24, 'h' => 28, 'a' => 290, 'c' => 320, 'acc' => 'staff', 'i' => 'staff', 'cat' => 'service'],
        ['f' => 'b1', 'de' => 'Kühl-, Tiefkühl- & Getränkelager', 'en' => 'Cold, freezer & beverage vaults', 'x' => 8, 'y' => 66, 'w' => 22, 'h' => 48, 'a' => 820, 'c' => 15, 'acc' => 'staff', 'i' => 'storage', 'cat' => 'service'],
        ['f' => 'b1', 'de' => 'Mitarbeiter-Tiefgarage P-B1', 'en' => 'Staff garage deck P-B1', 'x' => 8, 'y' => 118, 'w' => 48, 'h' => 38, 'a' => 1824, 'c' => 70, 'acc' => 'staff', 'i' => 'parking', 'cat' => 'mobility'],
        ['f' => 'b1', 'de' => 'Besucher-Tiefgarage V-UG1', 'en' => 'Visitor underground deck V-UG1', 'x' => 192, 'y' => 64, 'w' => 36, 'h' => 80, 'a' => 2880, 'c' => 120, 'acc' => 'staff', 'i' => 'parking', 'cat' => 'mobility'],
        // --- UG -2 (b2) — Technical plant ---------------------------------------
        ['f' => 'b2', 'de' => 'HVAC & Kältezentrale (HVAC-001)', 'en' => 'HVAC & chiller plant (HVAC-001)', 'x' => 70, 'y' => 72, 'w' => 22, 'h' => 14, 'a' => 210, 'c' => 0, 'acc' => 'technical', 'i' => 'hvac', 'cat' => 'tech'],
        ['f' => 'b2', 'de' => 'Mittelspannung & USV (ELR-001)', 'en' => 'Switchgear & UPS (ELR-001)', 'x' => 96, 'y' => 72, 'w' => 18, 'h' => 12, 'a' => 160, 'c' => 0, 'acc' => 'technical', 'i' => 'tech', 'cat' => 'tech'],
        ['f' => 'b2', 'de' => 'Techniklager (STR-002)', 'en' => 'MEP spare parts (STR-002)', 'x' => 118, 'y' => 72, 'w' => 16, 'h' => 10, 'a' => 110, 'c' => 0, 'acc' => 'technical', 'i' => 'storage', 'cat' => 'tech'],
        ['f' => 'b2', 'de' => 'Hausmeister & Werkstatt (JAN-001)', 'en' => 'Janitor & workshop (JAN-001)', 'x' => 138, 'y' => 72, 'w' => 14, 'h' => 10, 'a' => 80, 'c' => 10, 'acc' => 'staff', 'i' => 'staff', 'cat' => 'tech'],
        ['f' => 'b2', 'de' => 'Mitarbeiter-Tiefgarage P-B2', 'en' => 'Staff garage deck P-B2', 'x' => 8, 'y' => 118, 'w' => 48, 'h' => 38, 'a' => 1824, 'c' => 70, 'acc' => 'staff', 'i' => 'parking', 'cat' => 'mobility'],
        ['f' => 'b2', 'de' => 'Besucher-Tiefgarage V-UG2', 'en' => 'Visitor underground deck V-UG2', 'x' => 192, 'y' => 64, 'w' => 36, 'h' => 80, 'a' => 2880, 'c' => 120, 'acc' => 'public', 'i' => 'parking', 'cat' => 'mobility'],
        // --- UG -3 (b3) — Lower plant & staff garage ----------------------------
        ['f' => 'b3', 'de' => 'Technikzentrale UG -3', 'en' => 'Technical plant UG -3', 'x' => 70, 'y' => 72, 'w' => 40, 'h' => 20, 'a' => 400, 'c' => 0, 'acc' => 'technical', 'i' => 'tech', 'cat' => 'tech'],
        ['f' => 'b3', 'de' => 'Mitarbeiter-Tiefgarage P-B3', 'en' => 'Staff garage deck P-B3', 'x' => 8, 'y' => 118, 'w' => 48, 'h' => 38, 'a' => 1824, 'c' => 70, 'acc' => 'staff', 'i' => 'parking', 'cat' => 'mobility'],
    ];
}


/**
 * Employee-only security & safety layers (gates, locks, vertical cores,
 * escape axes, assembly points) per MVStättV / DIN 14090 / ASR A2.3 —
 * never shipped to visitor mode. Rev. 109 full set: 5 gates, 11 locks,
 * 18 elevators + 18 F90 stairwells, 8 escape polylines, 4 assembly points.
 * @return array<string,list<array<string,mixed>>>
 */
function imap_security_layers(): array
{
    return [
        'gate' => [
            ['x' => 28, 'y' => 162, 'de' => 'Tor West (Logistik)', 'en' => 'Gate West (logistics)'],
            ['x' => 125, 'y' => 162, 'de' => 'Tor ZOB (Signal)', 'en' => 'Gate ZOB (signal)'],
            ['x' => 215, 'y' => 162, 'de' => 'Tor Ost (Parkhaus)', 'en' => 'Gate East (garage)'],
            ['x' => 8, 'y' => 28, 'de' => 'Nord-Fluchttor West', 'en' => 'North emergency gate W'],
            ['x' => 242, 'y' => 28, 'de' => 'Nord-Fluchttor Ost', 'en' => 'North emergency gate E'],
        ],
        'lock' => [
            ['x' => 48, 'y' => 101, 'de' => 'T90 Schleuse Lager/Tunnel', 'en' => 'T90 lock warehouse/tunnel'],
            ['x' => 84, 'y' => 101, 'de' => 'T90 Schleuse Tunnel/Hauptbau', 'en' => 'T90 lock tunnel/main building'],
            ['x' => 56, 'y' => 136, 'de' => 'T90 Schleuse P-B1 Personalgarage', 'en' => 'T90 lock P-B1 staff garage'],
            ['x' => 82, 'y' => 92, 'de' => 'Akustikschleuse Saal 1', 'en' => 'Acoustic lock Hall 1'],
            ['x' => 115, 'y' => 90, 'de' => 'Akustikschleuse Saal 2', 'en' => 'Acoustic lock Hall 2'],
            ['x' => 144, 'y' => 90, 'de' => 'Akustikschleuse Saal 3', 'en' => 'Acoustic lock Hall 3'],
            ['x' => 172, 'y' => 82, 'de' => 'Akustikschleusen Säle 4–6', 'en' => 'Acoustic locks Halls 4–6'],
            ['x' => 139, 'y' => 102, 'de' => 'Akustikschleuse Saal Violet', 'en' => 'Acoustic lock Hall Violet'],
            ['x' => 170, 'y' => 102, 'de' => 'Akustikschleuse Saal Emerald', 'en' => 'Acoustic lock Hall Emerald'],
            ['x' => 89, 'y' => 104, 'de' => 'Akustikschleuse Member Club', 'en' => 'Acoustic lock Member Club'],
            ['x' => 150, 'y' => 104, 'de' => 'Akustikschleuse Luxury Wing', 'en' => 'Acoustic lock Luxury Wing'],
        ],
        'core' => [
            // 18 elevators: public · VIP · freight · garage · RMV · admin · warehouse
            ['x' => 80, 'y' => 128, 'de' => 'Panorama-Aufzug 1 (DIN 18040)', 'en' => 'Panorama lift 1 (DIN 18040)'],
            ['x' => 80, 'y' => 132, 'de' => 'Panorama-Aufzug 2 (DIN 18040)', 'en' => 'Panorama lift 2 (DIN 18040)'],
            ['x' => 156, 'y' => 128, 'de' => 'Foyer-Aufzug 3 (DIN 18040)', 'en' => 'Foyer lift 3 (DIN 18040)'],
            ['x' => 156, 'y' => 132, 'de' => 'Foyer-Aufzug 4 (DIN 18040)', 'en' => 'Foyer lift 4 (DIN 18040)'],
            ['x' => 182, 'y' => 114, 'de' => 'VIP-Aufzug 1 (Badge/QR)', 'en' => 'VIP lift 1 (badge/QR)'],
            ['x' => 182, 'y' => 118, 'de' => 'VIP-Aufzug 2 (Badge/QR)', 'en' => 'VIP lift 2 (badge/QR)'],
            ['x' => 64, 'y' => 96, 'de' => 'Gastro-Lastenaufzug 1 (2.500 kg, T90)', 'en' => 'Gastro freight lift 1 (2,500 kg, T90)'],
            ['x' => 182, 'y' => 96, 'de' => 'Event-Lastenaufzug 2 (2.500 kg, T90)', 'en' => 'Event freight lift 2 (2,500 kg, T90)'],
            ['x' => 194, 'y' => 140, 'de' => 'Parkhaus-Aufzug 1 (DIN 18040)', 'en' => 'Garage lift 1 (DIN 18040)'],
            ['x' => 198, 'y' => 140, 'de' => 'Parkhaus-Aufzug 2 (DIN 18040)', 'en' => 'Garage lift 2 (DIN 18040)'],
            ['x' => 194, 'y' => 68, 'de' => 'Parkhaus-Aufzug 3 (DIN 18040)', 'en' => 'Garage lift 3 (DIN 18040)'],
            ['x' => 198, 'y' => 68, 'de' => 'Parkhaus-Aufzug 4 (DIN 18040)', 'en' => 'Garage lift 4 (DIN 18040)'],
            ['x' => 234, 'y' => 142, 'de' => 'RMV-Aufzug 1 (DIN 18040)', 'en' => 'RMV lift 1 (DIN 18040)'],
            ['x' => 234, 'y' => 72, 'de' => 'RMV-Aufzug 2 (DIN 18040)', 'en' => 'RMV lift 2 (DIN 18040)'],
            ['x' => 34, 'y' => 92, 'de' => 'Verwaltungs-Aufzug 1 (DIN 18040)', 'en' => 'Admin lift 1 (DIN 18040)'],
            ['x' => 52, 'y' => 92, 'de' => 'Verwaltungs-/Personal-Aufzug 2 (T90)', 'en' => 'Admin/staff garage lift 2 (T90)'],
            ['x' => 10, 'y' => 110, 'de' => 'Lager-Schwerlastaufzug 1 (4.000 kg)', 'en' => 'Warehouse heavy lift 1 (4,000 kg)'],
            ['x' => 10, 'y' => 70, 'de' => 'Lager-Schwerlastaufzug 2 (4.000 kg)', 'en' => 'Warehouse heavy lift 2 (4,000 kg)'],
            // 18 F90 fire-rated stairwells
            ['x' => 84, 'y' => 126, 'de' => 'F90 Treppenhaus 1 (SW)', 'en' => 'F90 stairwell 1 (SW)'],
            ['x' => 152, 'y' => 126, 'de' => 'F90 Treppenhaus 2 (SE)', 'en' => 'F90 stairwell 2 (SE)'],
            ['x' => 64, 'y' => 66, 'de' => 'F90 Treppenhaus 3 (NW)', 'en' => 'F90 stairwell 3 (NW)'],
            ['x' => 100, 'y' => 66, 'de' => 'F90 Treppenhaus 4 (Nord)', 'en' => 'F90 stairwell 4 (north)'],
            ['x' => 130, 'y' => 66, 'de' => 'F90 Treppenhaus 5 (Nord)', 'en' => 'F90 stairwell 5 (north)'],
            ['x' => 184, 'y' => 66, 'de' => 'F90 Treppenhaus 6 (NE)', 'en' => 'F90 stairwell 6 (NE)'],
            ['x' => 184, 'y' => 102, 'de' => 'F90 Treppenhaus 7 (Ost)', 'en' => 'F90 stairwell 7 (east)'],
            ['x' => 184, 'y' => 136, 'de' => 'F90 Treppenhaus 8 (SO)', 'en' => 'F90 stairwell 8 (SE)'],
            ['x' => 64, 'y' => 102, 'de' => 'F90 Treppenhaus 9 (West)', 'en' => 'F90 stairwell 9 (west)'],
            ['x' => 64, 'y' => 136, 'de' => 'F90 Treppenhaus 10 (SW)', 'en' => 'F90 stairwell 10 (SW)'],
            ['x' => 192, 'y' => 142, 'de' => 'F90 Parkhaus-Treppe SW', 'en' => 'F90 garage stair SW'],
            ['x' => 192, 'y' => 64, 'de' => 'F90 Parkhaus-Treppe NW', 'en' => 'F90 garage stair NW'],
            ['x' => 226, 'y' => 64, 'de' => 'F90 Parkhaus-Treppe NE', 'en' => 'F90 garage stair NE'],
            ['x' => 226, 'y' => 142, 'de' => 'F90 Parkhaus-Treppe SO', 'en' => 'F90 garage stair SE'],
            ['x' => 32, 'y' => 66, 'de' => 'F90 Verwaltung Nord', 'en' => 'F90 admin north'],
            ['x' => 54, 'y' => 92, 'de' => 'F90 Verwaltung/Personalgarage Süd', 'en' => 'F90 admin/staff garage south'],
            ['x' => 8, 'y' => 66, 'de' => 'F90 Lager Nord', 'en' => 'F90 warehouse north'],
            ['x' => 8, 'y' => 154, 'de' => 'F90 Personalgarage SW', 'en' => 'F90 staff garage SW'],
        ],
        'escape' => [
            ['points' => '4,162 4,58 246,58 246,162', 'de' => 'DIN 14090 Feuerwehrumfahrt (5,50 m)', 'en' => 'DIN 14090 fire service perimeter (5.50 m)'],
            ['points' => '120,115 120,142 120,145', 'de' => 'Fluchtachse Haupt Süd (9,60 m → SP 2)', 'en' => 'Main south escape axis (9.60 m → SP 2)'],
            ['points' => '100,66 100,60 175,60 175,45', 'de' => 'Fluchtachse Haupt Nord (7,20 m → SP 1)', 'en' => 'Main north escape axis (7.20 m → SP 1)'],
            ['points' => '62,105 59,105 59,58 155,58', 'de' => 'Fluchtachse West (4,80 m → SP 1)', 'en' => 'West escape axis (4.80 m → SP 1)'],
            ['points' => '186,95 189,95 189,58 180,45', 'de' => 'Fluchtachse Ost (7,20 m → SP 1)', 'en' => 'East escape axis (7.20 m → SP 1)'],
            ['points' => '118,28 148,28 170,28', 'de' => 'Fluchtachse Arena Ost (7,20 m → SP 1)', 'en' => 'Arena east escape axis (7.20 m → SP 1)'],
            ['points' => '30,4 30,0 75,4 75,0 110,4 110,0', 'de' => 'Arena Nord-Fluchttore (3 × 2,40 m)', 'en' => 'Arena north emergency gates (3 × 2.40 m)'],
            ['points' => '32,66 32,60 150,60', 'de' => 'Fluchtachse Westbetrieb (4,80 m → SP 1)', 'en' => 'West operations escape axis (4.80 m → SP 1)'],
        ],
        'assembly' => [
            ['x' => 152, 'y' => 8, 'w' => 56, 'h' => 45, 'code' => 'SP 1', 'de' => 'Sammelplatz CINEHAUS Cinema Park (2.520 m²)', 'en' => 'Assembly point CINEHAUS Cinema Park (2,520 m²)'],
            ['x' => 64, 'y' => 142, 'w' => 120, 'h' => 4, 'code' => 'SP 2', 'de' => 'Sammelplatz Südplatz (1.450 m²)', 'en' => 'Assembly point South Plaza (1,450 m²)'],
            ['x' => 230, 'y' => 64, 'w' => 14, 'h' => 80, 'code' => 'SP 3', 'de' => 'Sammelplatz Ost-Hub (1.420 m²)', 'en' => 'Assembly point East Hub (1,420 m²)'],
            ['x' => 216, 'y' => 8, 'w' => 26, 'h' => 42, 'code' => 'SP 4', 'de' => 'Sammelplatz Spielgarten (1.092 m²)', 'en' => 'Assembly point Play Garden (1,092 m²)'],
        ],
    ];
}

/**
 * Build the complete map payload for the given mode.
 *
 * Strict server-side visitor redaction: basement levels (b1/b2/b3) are
 * stripped entirely, and staff/technical/mgmt rooms on public floors become
 * black "EMPLOYEE ONLY" blocks without any metadata (no name, icon, capacity,
 * category). Employee mode receives the full facility + 4 security layers.
 *
 * @return array<string,mixed>
 */
function imap_map_data(bool $isEmployee): array
{
    $all = array_merge(
        imap_rooms_site(),
        imap_rooms_gf(),
        imap_rooms_upper(),
        imap_rooms_basement(),
        imap_rooms_extra()
    );

    $rooms = [];
    foreach ($all as $r) {
        if (!$isEmployee && in_array($r['f'], ['b1', 'b2', 'b3'], true)) {
            continue;   // basement levels never reach the visitor payload
        }
        $restricted = in_array($r['acc'], ['staff', 'technical', 'mgmt'], true);
        if (!$isEmployee && $restricted) {
            $rooms[] = [
                'f' => $r['f'], 'x' => $r['x'], 'y' => $r['y'],
                'w' => $r['w'], 'h' => $r['h'], 'acc' => 'redacted',
            ];
            continue;
        }
        $rooms[] = $r;
    }

    return [
        'view'     => $isEmployee ? 'employee' : 'visitor',
        'floors'   => $isEmployee ? imap_employee_floors() : imap_public_floors(),
        'rooms'    => $rooms,
        'legend'   => imap_legend(),
        'security' => $isEmployee ? imap_security_layers() : null,
    ];
}


