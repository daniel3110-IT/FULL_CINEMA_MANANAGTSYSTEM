<?php

/**
 * Rev. 110: Extended room catalogue — CINEHAUS Frankfurt interactive map.
 *
 * Adds 20 rooms to the Rev. 109 base catalogue (66 → 86 rooms, 8 → 10 floors):
 *   • UG -1 (+2): DCP/media archive, technical workshop
 *   • UG -2 (+3): laundry, chiller distribution, potable water
 *   • UG -3 (+4): water treatment & sprinkler centre, emergency power,
 *                 deep archive, workshop pit
 *   • 4. OG (+6): admin/HR, executive board, ventilation, innovation lab,
 *                 west roof garden, garage deck L4
 *   • 5. OG (+5): sky lounge, rooftop event deck, PV/roof plant,
 *                 executive office, garage deck L5
 *
 * Same room schema as map-data.php: f, de, en, x, y, w, h, a, c, acc, i, cat.
 */

declare(strict_types=1);

/** @return list<array<string,mixed>> */
function imap_rooms_extra(): array
{
    return [
        // --- UG -1 (b1) additions --------------------------------------------
        ['f' => 'b1', 'de' => 'DCP- & Medienarchiv (DCP-001)', 'en' => 'DCP & media archive (DCP-001)', 'x' => 92, 'y' => 72, 'w' => 24, 'h' => 12, 'a' => 220, 'c' => 2, 'acc' => 'technical', 'i' => 'storage', 'cat' => 'tech'],
        ['f' => 'b1', 'de' => 'Technik-Werkstatt & Ersatzteile (WS-001)', 'en' => 'Technical workshop & spare parts (WS-001)', 'x' => 92, 'y' => 86, 'w' => 24, 'h' => 10, 'a' => 240, 'c' => 6, 'acc' => 'staff', 'i' => 'tech', 'cat' => 'tech'],
        // --- UG -2 (b2) additions --------------------------------------------
        ['f' => 'b2', 'de' => 'Wäscherei & Reinigungsdepot (WAS-001)', 'en' => 'Laundry & cleaning depot (WAS-001)', 'x' => 70, 'y' => 90, 'w' => 22, 'h' => 10, 'a' => 220, 'c' => 6, 'acc' => 'staff', 'i' => 'storage', 'cat' => 'service'],
        ['f' => 'b2', 'de' => 'Kältetechnik-Verteiler (KLT-001)', 'en' => 'Chiller distribution (KLT-001)', 'x' => 96, 'y' => 90, 'w' => 18, 'h' => 10, 'a' => 180, 'c' => 0, 'acc' => 'technical', 'i' => 'hvac', 'cat' => 'tech'],
        ['f' => 'b2', 'de' => 'Trinkwasser & Druckhaltung (TW-001)', 'en' => 'Potable water & pressurisation (TW-001)', 'x' => 118, 'y' => 86, 'w' => 18, 'h' => 14, 'a' => 252, 'c' => 0, 'acc' => 'technical', 'i' => 'tech', 'cat' => 'tech'],
        // --- UG -3 (b3) additions --------------------------------------------
        ['f' => 'b3', 'de' => 'Wasseraufbereitung & Sprinklerzentrale (SPR-001)', 'en' => 'Water treatment & sprinkler centre (SPR-001)', 'x' => 114, 'y' => 72, 'w' => 22, 'h' => 12, 'a' => 264, 'c' => 0, 'acc' => 'technical', 'i' => 'tech', 'cat' => 'tech'],
        ['f' => 'b3', 'de' => 'Notstrom & Diesel (NEA-001)', 'en' => 'Emergency power & diesel (NEA-001)', 'x' => 114, 'y' => 88, 'w' => 22, 'h' => 12, 'a' => 264, 'c' => 0, 'acc' => 'technical', 'i' => 'tech', 'cat' => 'tech'],
        ['f' => 'b3', 'de' => 'Tiefenarchiv & Aktenlager (ARCH-001)', 'en' => 'Deep archive & records (ARCH-001)', 'x' => 140, 'y' => 72, 'w' => 22, 'h' => 14, 'a' => 308, 'c' => 2, 'acc' => 'staff', 'i' => 'storage', 'cat' => 'tech'],
        ['f' => 'b3', 'de' => 'Werkstatt & Montagegrube (WERK-001)', 'en' => 'Workshop & assembly pit (WERK-001)', 'x' => 140, 'y' => 90, 'w' => 22, 'h' => 10, 'a' => 220, 'c' => 4, 'acc' => 'staff', 'i' => 'tech', 'cat' => 'tech'],
        // --- 4. OG (f4) — administration & roof garden ------------------------
        ['f' => 'f4', 'de' => 'Verwaltung Finance & HR', 'en' => 'Finance & HR administration', 'x' => 62, 'y' => 62, 'w' => 48, 'h' => 28, 'a' => 1344, 'c' => 40, 'acc' => 'mgmt', 'i' => 'office', 'cat' => 'service'],
        ['f' => 'f4', 'de' => 'Executive Board & Konferenz', 'en' => 'Executive board & conference', 'x' => 114, 'y' => 62, 'w' => 42, 'h' => 24, 'a' => 1008, 'c' => 24, 'acc' => 'mgmt', 'i' => 'office', 'cat' => 'service'],
        ['f' => 'f4', 'de' => 'Lüftungstechnik 4. OG (LUE-001)', 'en' => 'Ventilation plant 4th floor (LUE-001)', 'x' => 156, 'y' => 62, 'w' => 30, 'h' => 24, 'a' => 720, 'c' => 0, 'acc' => 'technical', 'i' => 'hvac', 'cat' => 'tech'],
        ['f' => 'f4', 'de' => 'Innovationslabor & Schulung', 'en' => 'Innovation lab & training', 'x' => 62, 'y' => 94, 'w' => 38, 'h' => 30, 'a' => 1140, 'c' => 60, 'acc' => 'staff', 'i' => 'office', 'cat' => 'service'],
        ['f' => 'f4', 'de' => 'Dachgarten West', 'en' => 'West roof garden', 'x' => 8, 'y' => 64, 'w' => 48, 'h' => 92, 'a' => 4416, 'c' => 180, 'acc' => 'public', 'i' => 'tree', 'cat' => 'outdoor'],
        ['f' => 'f4', 'de' => 'Parkhaus-Ebene L4', 'en' => 'Garage deck L4', 'x' => 192, 'y' => 64, 'w' => 36, 'h' => 80, 'a' => 2880, 'c' => 90, 'acc' => 'public', 'i' => 'parking', 'cat' => 'mobility'],
        // --- 5. OG (f5) — sky lounge & rooftop -------------------------------
        ['f' => 'f5', 'de' => 'Sky Lounge & Rooftop Terrace', 'en' => 'Sky lounge & rooftop terrace', 'x' => 62, 'y' => 62, 'w' => 52, 'h' => 36, 'a' => 1872, 'c' => 220, 'acc' => 'vip', 'i' => 'bar', 'cat' => 'gastro'],
        ['f' => 'f5', 'de' => 'Rooftop Event Deck', 'en' => 'Rooftop event deck', 'x' => 118, 'y' => 62, 'w' => 42, 'h' => 36, 'a' => 1512, 'c' => 350, 'acc' => 'vip', 'i' => 'vip', 'cat' => 'outdoor'],
        ['f' => 'f5', 'de' => 'PV- & Dachtechnik (PV-001)', 'en' => 'PV & roof plant (PV-001)', 'x' => 164, 'y' => 62, 'w' => 22, 'h' => 36, 'a' => 792, 'c' => 0, 'acc' => 'technical', 'i' => 'hvac', 'cat' => 'tech'],
        ['f' => 'f5', 'de' => 'Geschäftsführung & Rückzugsraum', 'en' => 'Executive office & retreat', 'x' => 62, 'y' => 102, 'w' => 40, 'h' => 22, 'a' => 880, 'c' => 12, 'acc' => 'mgmt', 'i' => 'office', 'cat' => 'service'],
        ['f' => 'f5', 'de' => 'Parkhaus-Ebene L5', 'en' => 'Garage deck L5', 'x' => 192, 'y' => 64, 'w' => 36, 'h' => 80, 'a' => 2880, 'c' => 90, 'acc' => 'public', 'i' => 'parking', 'cat' => 'mobility'],
    ];
}
