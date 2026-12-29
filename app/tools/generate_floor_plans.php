<?php

/** Rev. 108+: Deterministic floor-plan generator (SVG, NO AI).
 * Generates basement/ground/floor1/floor2 plans. Run: php app/tools/generate_floor_plans.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$outDir = $root . '/maps/floor-plans';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

/** One room rect + label. @param array<int,mixed> $rooms each: [x,y,w,h,label] */
function fp_svg(string $title, array $rooms, string $note = ''): string
{
    $W = 1000;
    $H = 640;
    $b = "<rect x=\"0\" y=\"0\" width=\"{$W}\" height=\"{$H}\" fill=\"#0f1218\"/>";
    $b .= "<rect x=\"40\" y=\"70\" width=\"" . ($W - 80) . "\" height=\"" . ($H - 110) . "\" fill=\"#14181f\" stroke=\"#888\" stroke-width=\"3\"/>";
    $b .= "<text x=\"40\" y=\"44\" font-family=\"Arial\" font-size=\"20\" font-weight=\"700\" fill=\"#ffd700\">{$title}</text>";
    foreach ($rooms as $r) {
        [$x, $y, $w, $h, $label] = $r;
        $b .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$w}\" height=\"{$h}\" fill=\"#1a2230\" stroke=\"#4a90d9\" stroke-width=\"1.5\"/>";
        $b .= "<text x=\"" . ($x + 6) . "\" y=\"" . ($y + 20) . "\" font-family=\"Arial\" font-size=\"12\" fill=\"#e8e8e8\">{$label}</text>";
    }
    if ($note !== '') {
        $b .= "<text x=\"40\" y=\"" . ($H - 16) . "\" font-family=\"Arial\" font-size=\"11\" fill=\"#9aa0a6\">{$note}</text>";
    }
    $b .= "<g transform=\"translate(950,44)\"><polygon points=\"0,-18 7,7 0,3 -7,7\" fill=\"#ffd700\"/>"
        . "<text x=\"0\" y=\"22\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"11\" fill=\"#fff\">N</text></g>";
    return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
        . "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$W} {$H}\" width=\"{$W}\" height=\"{$H}\" role=\"img\" aria-label=\"{$title}\">\n"
        . "  <!-- Rev.108 deterministic floor plan -->\n{$b}\n</svg>\n";
}

// Basement (-1): parking L1/L2, technical rooms
file_put_contents($outDir . '/floorplan-basement.svg', fp_svg('Untergeschoss (-1) — Parkhaus & Technik', [
    [60, 90, 420, 230, 'Parkhaus L1 (~35)'],
    [60, 330, 420, 230, 'Parkhaus L2 (~35)'],
    [500, 90, 200, 120, 'ELR-001 Elektro'],
    [710, 90, 230, 120, 'HVAC-001 Lueftung'],
    [500, 220, 200, 110, 'STR-002 Techniklager'],
    [710, 220, 230, 110, 'JAN-001 Hausmeister'],
    [500, 340, 200, 100, 'Aufzug / Treppe'],
    [710, 340, 230, 100, 'Notausgang'],
], 'Rampenanbindung 15% · Deckenhöhe >= 2.20 m'));

// Ground (0): foyer, ticket, concession, bar, restaurant, restrooms, mgmt office
file_put_contents($outDir . '/floorplan-ground.svg', fp_svg('Erdgeschoss (0) — Foyer & Service', [
    [60, 90, 360, 240, 'FOY-001 Foyer (600 m2)'],
    [430, 90, 150, 110, 'TCK-001 Kasse'],
    [590, 90, 180, 110, 'CNC-001 Concession'],
    [780, 90, 160, 110, 'BAR-001 Bar/Lounge'],
    [430, 210, 250, 120, 'RES-001 Restaurant'],
    [690, 210, 250, 120, 'RMS M/F/A WC'],
    [60, 340, 200, 120, 'ENT-001 Eingang'],
    [270, 340, 190, 120, 'OFF-MG-001 Buero'],
    [470, 340, 220, 120, 'STR-001 Lager'],
    [700, 340, 240, 120, 'Korridor / Notausgang'],
], 'Barrierefrei nach DIN 18040 · Notausgaenge gruen markiert'));

// Floor 1: auditoriums 1-6 + projection + server + staff
file_put_contents($outDir . '/floorplan-floor1.svg', fp_svg('1. Obergeschoss — Saele 1-6', [
    [60, 90, 280, 180, 'AUD-01 (120-180)'],
    [350, 90, 280, 180, 'AUD-02'],
    [640, 90, 280, 180, 'AUD-03'],
    [60, 290, 280, 180, 'AUD-04'],
    [350, 290, 280, 180, 'AUD-05'],
    [640, 290, 280, 180, 'AUD-06'],
    [60, 480, 260, 90, 'PRJ-001 Projektion'],
    [340, 480, 200, 90, 'SRV-001 Server'],
    [560, 480, 200, 90, 'STB-001 Pause'],
    [780, 480, 160, 90, 'Notausgang'],
], 'Zentrale Projektion fuer Saal 1-6'));

// Floor 2: premium halls 7-10, VIP lounge, arcade, merchandise
file_put_contents($outDir . '/floorplan-floor2.svg', fp_svg('2. Obergeschoss — Premium Saele 7-10', [
    [60, 90, 300, 200, 'AUD-07 (VIP 40-80)'],
    [370, 90, 300, 200, 'AUD-08'],
    [60, 300, 300, 200, 'AUD-09'],
    [370, 300, 300, 200, 'AUD-10'],
    [690, 90, 250, 200, 'VIP-001 Lounge'],
    [690, 300, 250, 200, 'ARC-001 / MER-001'],
], 'Premium-Sitze · breitere Reihen'));

echo "Floor plans written to {$outDir}\n";
