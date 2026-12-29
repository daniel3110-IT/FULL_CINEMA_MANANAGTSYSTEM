<?php

/**
 * Rev. 108: Tier-1 deterministic CineOwl mascot vector generator (NO AI).
 * Writes reference sheets, comic poses and kids variant as SVG.
 * Run: php app/tools/generate_mascot_owl_vectors.php
 * Concept: docs Rev108 01_mascot_concept.md ("Professor Reel").
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$refDir = $root . '/media/marketing/mascots/reference-templates';
$comicDir = $root . '/media/marketing/mascots/comic';
$kidsDir = $root . '/media/marketing/mascots/kids';
foreach ([$refDir, $comicDir, $kidsDir] as $d) {
    if (!is_dir($d)) {
        mkdir($d, 0775, true);
    }
}

/** CineOwl palettes (see concept doc). */
const OWL = [
    'body' => '#8B4513', 'belly' => '#D2691E', 'navy' => '#1A1A2E',
    'gold' => '#FFD700', 'eye' => '#FF8C00', 'lens' => '#E0F7FA',
    'ring' => '#B2EBF2', 'accent' => '#FFB347', 'beak' => '#FFA500',
];
const OWL_KIDS = [
    'body' => '#A0522D', 'belly' => '#DEB887', 'navy' => '#1A1A2E',
    'gold' => '#FFD700', 'eye' => '#FF8C00', 'lens' => '#E0F7FA',
    'ring' => '#B2EBF2', 'accent' => '#FFB347', 'beak' => '#FFA500',
];

/** Draw a sitting owl centered at (cx, cy). @param array<string,string> $p */
function owl_svg(int $cx, int $cy, array $p, string $mood = 'happy', float $scale = 1.0): string
{
    $r = 70;
    $eyeY = $cy - 14;
    $eyeL = $cx - 26;
    $eyeR = $cx + 26;
    $eyeRr = $mood === 'excited' ? 16 : 13;
    $moodAdj = $mood === 'sleepy' ? 'opacity="0.55"' : '';
    $s = "<g transform=\"translate({$cx},{$cy}) scale({$scale}) translate(" . (-$cx) . "," . (-$cy) . ")\">";
    $s .= "<ellipse cx=\"{$cx}\" cy=\"{$cy}\" rx=\"{$r}\" ry=\"" . ($r + 8) . "\" fill=\"{$p['body']}\"/>";
    $s .= "<ellipse cx=\"{$cx}\" cy=\"" . ($cy + 12) . "\" rx=\"44\" ry=\"52\" fill=\"{$p['belly']}\"/>";
    $s .= "<ellipse cx=\"" . ($cx - $r + 6) . "\" cy=\"{$cy}\" rx=\"18\" ry=\"40\" fill=\"{$p['body']}\"/>";
    $s .= "<ellipse cx=\"" . ($cx + $r - 6) . "\" cy=\"{$cy}\" rx=\"18\" ry=\"40\" fill=\"{$p['body']}\"/>";
    $s .= "<circle cx=\"{$eyeL}\" cy=\"{$eyeY}\" r=\"{$eyeRr}\" fill=\"#FFFFFF\" {$moodAdj}/>";
    $s .= "<circle cx=\"{$eyeR}\" cy=\"{$eyeY}\" r=\"{$eyeRr}\" fill=\"#FFFFFF\" {$moodAdj}/>";
    $s .= "<circle cx=\"{$eyeL}\" cy=\"{$eyeY}\" r=\"" . ($eyeRr - 4) . "\" fill=\"{$p['eye']}\"/>";
    $s .= "<circle cx=\"{$eyeR}\" cy=\"{$eyeY}\" r=\"" . ($eyeRr - 4) . "\" fill=\"{$p['eye']}\"/>";
    $s .= "<circle cx=\"{$eyeL}\" cy=\"{$eyeY}\" r=\"4\" fill=\"{$p['navy']}\"/>";
    $s .= "<circle cx=\"{$eyeR}\" cy=\"{$eyeY}\" r=\"4\" fill=\"{$p['navy']}\"/>";
    $s .= "<polygon points=\"{$cx}," . ($cy + 2) . " " . ($cx - 9) . "," . ($cy + 14) . " " . ($cx + 9) . "," . ($cy + 14) . "\" fill=\"{$p['beak']}\"/>";
    $s .= "<ellipse cx=\"{$cx}\" cy=\"" . ($cy - $r + 4) . "\" rx=\"52\" ry=\"20\" fill=\"{$p['navy']}\"/>";
    $s .= "<rect x=\"" . ($cx - 52) . "\" y=\"" . ($cy - $r + 2) . "\" width=\"104\" height=\"6\" fill=\"{$p['gold']}\"/>";
    $s .= "<circle cx=\"{$eyeR}\" cy=\"{$eyeY}\" r=\"" . ($eyeRr + 4) . "\" fill=\"{$p['lens']}\" fill-opacity=\"0.25\" stroke=\"{$p['ring']}\" stroke-width=\"3\"/>";
    $s .= "</g>";
    return $s;
}

/** Wrap body in a full standalone SVG document. */
function svg_doc(int $w, int $h, string $inner, string $title): string
{
    return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
        . "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$w} {$h}\" width=\"{$w}\" height=\"{$h}\" role=\"img\" aria-label=\"{$title}\">\n"
        . "  <!-- CineOwl Professor Reel (fictional mascot) -->\n"
        . "  <rect width=\"{$w}\" height=\"{$h}\" fill=\"#0B0B12\"/>\n"
        . $inner
        . "\n</svg>\n";
}

$written = [];

// 1. Reference front / side / back (turnaround)
$front = owl_svg(150, 160, OWL, 'happy');
$side  = owl_svg(150, 160, OWL, 'happy')
    . "<ellipse cx=\"205\" cy=\"175\" rx=\"26\" ry=\"46\" fill=\"" . OWL['body'] . "\"/>";
$back  = owl_svg(150, 160, OWL, 'happy')
    . "<ellipse cx=\"150\" cy=\"140\" rx=\"64\" ry=\"74\" fill=\"" . OWL['body'] . "\"/>";
file_put_contents($refDir . '/mascot-owl-reference-front.svg', svg_doc(300, 300, $front, 'CineOwl front'));
file_put_contents($refDir . '/mascot-owl-reference-side.svg', svg_doc(300, 300, $side, 'CineOwl side'));
file_put_contents($refDir . '/mascot-owl-reference-back.svg', svg_doc(300, 300, $back, 'CineOwl back'));
$written[] = 'mascot-owl-reference-front.svg';
$written[] = 'mascot-owl-reference-side.svg';
$written[] = 'mascot-owl-reference-back.svg';

// 2. Expression grid (6 moods, 2x3)
$moods = ['neutral', 'happy', 'excited', 'surprised', 'wink', 'sleepy'];
$grid = '';
foreach ($moods as $i => $m) {
    $col = $i % 3;
    $row = intdiv($i, 3);
    $cx = 100 + $col * 200;
    $cy = 110 + $row * 200;
    $grid .= owl_svg($cx, $cy, OWL, $m);
}
file_put_contents($refDir . '/mascot-owl-expressions.svg', svg_doc(600, 400, $grid, 'CineOwl expressions'));
$written[] = 'mascot-owl-expressions.svg';

// 3. Color swatches
$sw = '';
$keys = array_keys(OWL);
foreach ($keys as $i => $k) {
    $x = 20 + ($i % 4) * 90;
    $y = 20 + intdiv($i, 4) * 70;
    $sw .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"70\" height=\"50\" fill=\"" . OWL[$k] . "\" stroke=\"#fff\"/>";
    $sw .= "<text x=\"{$x}\" y=\"" . ($y + 64) . "\" font-family=\"Arial\" font-size=\"10\" fill=\"#fff\">" . OWL[$k] . "</text>";
}
file_put_contents($refDir . '/mascot-owl-color-swatches.svg', svg_doc(380, 240, $sw, 'CineOwl swatches'));
$written[] = 'mascot-owl-color-swatches.svg';

// 4. Comic action poses
$poses = [
    'mascot-owl-comic-action-pose1.svg' => owl_svg(150, 160, OWL, 'excited')
        . "<line x1=\"30\" y1=\"250\" x2=\"100\" y2=\"230\" stroke=\"" . OWL['accent'] . "\" stroke-width=\"4\"/>",
    'mascot-owl-comic-action-pose2.svg' => owl_svg(150, 160, OWL, 'happy')
        . "<rect x=\"90\" y=\"235\" width=\"120\" height=\"45\" fill=\"#FFF8DC\" stroke=\"#DC143C\" stroke-width=\"4\"/>",
    'mascot-owl-comic-action-pose3.svg' => owl_svg(150, 160, OWL, 'neutral')
        . "<circle cx=\"250\" cy=\"150\" r=\"26\" fill=\"none\" stroke=\"" . OWL['gold'] . "\" stroke-width=\"6\"/>",
];
foreach ($poses as $fn => $inner) {
    file_put_contents($comicDir . '/' . $fn, svg_doc(300, 300, $inner, 'CineOwl comic'));
    $written[] = $fn;
}

// 5. Kids-friendly variant (softer palette, larger scale)
$kids1 = owl_svg(150, 160, OWL_KIDS, 'happy', 1.12);
$kids2 = owl_svg(150, 160, OWL_KIDS, 'excited', 1.12)
    . "<circle cx=\"250\" cy=\"220\" r=\"30\" fill=\"none\" stroke=\"" . OWL_KIDS['gold'] . "\" stroke-width=\"6\"/>";
file_put_contents($kidsDir . '/mascot-owl-kids-friendly.svg', svg_doc(300, 300, $kids1, 'CineOwl kids'));
file_put_contents($kidsDir . '/mascot-owl-kids-playing.svg', svg_doc(300, 300, $kids2, 'CineOwl kids playing'));
$written[] = 'mascot-owl-kids-friendly.svg';
$written[] = 'mascot-owl-kids-playing.svg';

echo count($written) . " mascot SVGs written.\n";
foreach ($written as $f) {
    echo "  - {$f}\n";
}
