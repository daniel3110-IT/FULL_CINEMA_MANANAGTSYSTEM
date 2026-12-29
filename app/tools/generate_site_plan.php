<?php

/** Rev. 108+: Deterministic site plan generator (SVG, NO AI).
 * Multi-zone cinema site: building, parking, multi-story garage, drop-off,
 * landscaping, pedestrian paths, roads. Run: php app/tools/generate_site_plan.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$outDir = $root . '/maps/site-plan';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

/** Rectangular parking zone with stalls + label. */
function sp_parking_zone(int $x, int $y, int $stalls, string $fill, string $label): string
{
    $sw = 22;
    $w = $stalls * $sw + 8;
    $h = 70;
    $s = "<g><rect x=\"{$x}\" y=\"{$y}\" width=\"{$w}\" height=\"{$h}\" fill=\"{$fill}\" stroke=\"#d4af37\" stroke-width=\"1\"/>";
    for ($i = 0; $i < $stalls; $i++) {
        $sx = $x + 4 + $i * $sw;
        $s .= "<line x1=\"{$sx}\" y1=\"{$y}\" x2=\"{$sx}\" y2=\"" . ($y + $h) . "\" stroke=\"#cccccc\" stroke-width=\"1\"/>";
    }
    $s .= "<text x=\"" . ($x + 6) . "\" y=\"" . ($y + $h + 16) . "\" font-family=\"Arial\" font-size=\"13\" fill=\"#ffffff\">{$label}</text></g>";
    return $s;
}

/** Tree symbol. */
function sp_tree(int $x, int $y): string
{
    return "<g><circle cx=\"{$x}\" cy=\"{$y}\" r=\"14\" fill=\"#2E7D32\"/>"
        . "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"9\" fill=\"#388E3C\"/>"
        . "<rect x=\"" . ($x - 3) . "\" y=\"" . ($y + 12) . "\" width=\"6\" height=\"12\" fill=\"#5D4037\"/></g>";
}

$W = 1200;
$H = 900;
$b = "<rect x=\"0\" y=\"0\" width=\"{$W}\" height=\"{$H}\" fill=\"#101218\"/>";
$b .= "<rect x=\"0\" y=\"820\" width=\"{$W}\" height=\"80\" fill=\"#2b2b2b\"/>";
for ($x = 20; $x < $W; $x += 70) {
    $b .= "<rect x=\"{$x}\" y=\"856\" width=\"40\" height=\"6\" fill=\"#f1f1f1\"/>";
}
$b .= "<text x=\"20\" y=\"812\" font-family=\"Arial\" font-size=\"12\" fill=\"#9aa0a6\">Strasse / Road</text>";
$b .= "<rect x=\"40\" y=\"40\" width=\"" . ($W - 80) . "\" height=\"740\" rx=\"18\" fill=\"#13241a\" stroke=\"#2E7D32\" stroke-width=\"2\"/>";
for ($i = 0; $i < 12; $i++) {
    $b .= sp_tree(80 + $i * 95, 70);
}
$b .= "<g><rect x=\"250\" y=\"300\" width=\"700\" height=\"300\" fill=\"#161a24\" stroke=\"#d4af37\" stroke-width=\"3\"/>"
    . "<rect x=\"470\" y=\"300\" width=\"260\" height=\"60\" fill=\"#c0392b\"/>"
    . "<text x=\"600\" y=\"336\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"22\" font-weight=\"700\" fill=\"#fff\">CINEHAUS</text>"
    . "<text x=\"600\" y=\"470\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"18\" fill=\"#ffd700\">Multiplex - 10 Saele</text>"
    . "<text x=\"600\" y=\"500\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"13\" fill=\"#c0c0c0\">Foyer - Bar - Restaurant - VIP - Arcade</text>"
    . "<rect x=\"250\" y=\"560\" width=\"700\" height=\"10\" fill=\"#d4af37\"/></g>";
$b .= "<rect x=\"420\" y=\"600\" width=\"360\" height=\"90\" fill=\"#1c2530\" stroke=\"#4a90d9\" stroke-width=\"1\"/>"
    . "<text x=\"600\" y=\"650\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"13\" fill=\"#4a90d9\">Eingangsplatz - Drop-off (4 Buchten)</text>";
$b .= sp_parking_zone(260, 140, 25, '#1b2a3a', 'Parkplatz Zone A (50)');
$b .= sp_parking_zone(260, 230, 25, '#1b2a3a', 'Parkplatz Zone A (50)');
$b .= sp_parking_zone(970, 300, 18, '#1b2a3a', 'Zone B (50)');
$b .= sp_parking_zone(90, 640, 6, '#2a1b3a', 'Behindertenparkplaetze (8)');
$b .= sp_parking_zone(90, 560, 6, '#1b3a2a', 'E-Ladestationen (6)');
$b .= sp_parking_zone(90, 480, 8, '#3a2a1b', 'VIP (10)');
$b .= sp_parking_zone(90, 400, 10, '#2a2a2a', 'Motorrad (12)');
$b .= "<g><rect x=\"980\" y=\"420\" width=\"180\" height=\"140\" fill=\"#20242e\" stroke=\"#d4af37\" stroke-width=\"2\"/>"
    . "<line x1=\"980\" y1=\"490\" x2=\"1160\" y2=\"490\" stroke=\"#d4af37\" stroke-width=\"1\"/>"
    . "<text x=\"1070\" y=\"470\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"13\" fill=\"#ffd700\">Parkhaus L1</text>"
    . "<text x=\"1070\" y=\"560\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"13\" fill=\"#ffd700\">Parkhaus L2</text>"
    . "<rect x=\"980\" y=\"420\" width=\"18\" height=\"140\" fill=\"#4a90d9\"/>"
    . "<text x=\"1070\" y=\"590\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"11\" fill=\"#c0c0c0\">~70 Stellplaetze - Rampe</text></g>";
$b .= sp_parking_zone(760, 640, 10, '#20303a', 'Fahrraeder (30)');
$b .= "<polyline points=\"600,690 600,760 300,760 300,820\" fill=\"none\" stroke=\"#4a90d9\" stroke-width=\"2\" stroke-dasharray=\"6 4\"/>";
$b .= "<polyline points=\"600,690 600,760 900,760 900,820\" fill=\"none\" stroke=\"#4a90d9\" stroke-width=\"2\" stroke-dasharray=\"6 4\"/>";
$b .= "<text x=\"40\" y=\"34\" font-family=\"Arial\" font-size=\"18\" font-weight=\"700\" fill=\"#ffd700\">CINEHAUS - Geländeplan (Site Plan)</text>";
$b .= "<g transform=\"translate(1140,60)\"><polygon points=\"0,-26 10,10 0,4 -10,10\" fill=\"#ffd700\"/>"
    . "<text x=\"0\" y=\"30\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"12\" fill=\"#fff\">N</text></g>";
$b .= "<g transform=\"translate(60,860)\"><line x1=\"0\" y1=\"0\" x2=\"200\" y2=\"0\" stroke=\"#fff\" stroke-width=\"3\"/>"
    . "<text x=\"0\" y=\"-6\" font-family=\"Arial\" font-size=\"11\" fill=\"#fff\">0</text>"
    . "<text x=\"200\" y=\"-6\" text-anchor=\"end\" font-family=\"Arial\" font-size=\"11\" fill=\"#fff\">50 m</text></g>";

$doc = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
    . "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$W} {$H}\" width=\"{$W}\" height=\"{$H}\" role=\"img\" aria-label=\"Cinehaus Site Plan\">\n"
    . "  <!-- Rev.108 deterministic site plan (multi-zone, multi-story garage) -->\n"
    . $b . "\n</svg>\n";

file_put_contents($outDir . '/site-plan-overview.svg', $doc);
echo "Site plan written: {$outDir}/site-plan-overview.svg\n";
