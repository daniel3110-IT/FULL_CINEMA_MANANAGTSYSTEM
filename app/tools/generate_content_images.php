<?php

/**
 * CLI: Content-Bilder generieren (Rev. 28, Kundenwunsch „passende Bilder lokal ablegen“).
 *
 * Aufruf: php app/tools/generate_content_images.php [--verzeichnis=Pfad]
 *
 * Erzeugt einheitliche SVG-Illustrationen (nach Projekt-Design-Sprache: keine externen
 * Dateien/CDNs, Eigenwerk → keinerlei Dritterrechte) lokal unter
 *   app/assets/img/cinema_assets/content/
 * Idempotent: same output on each run (fixed version comment instead of date).
 * Research rationale (licensed stock/AI alternatives): see
 *   docs/01_project_requirements/requirement_rev28_bilder_performance_i18n.md
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php tools/generate_content_images.php\n");
}

$zielVerz = __DIR__ . '/../assets/img/cinema_assets/content';
/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
foreach ($argv as $arg) {
    if (preg_match('/^--verzeichnis=(.+)$/', $arg, $m)) {
        $zielVerz = rtrim($m[1], '/');
    }
}
if (!is_dir($zielVerz) && !mkdir($zielVerz, 0o775, true) && !is_dir($zielVerz)) {
    fwrite(STDERR, "Zielverzeichnis nicht anlegbar: $zielVerz\n");
    exit(1);
}

/** Header comment of every file (own-work notice, fixed version → idempotent). */
function kopf(): string
{
    return "<!-- CINEHAUS Content-Grafik · Generator: tools/generate_content_images.php (Rev. 28)\n"
         . "     Eigenwerk – keine Drittenrechte · Lizenz: MIT (Projekt-Rahmen) -->\n";
}

/** Gemeinsame Farbpalette (dunkles Kino-Design wie ch-* System). */
const PALETTE = [
    'nacht'   => '#14161a',
    'vorhang' => '#7a1024',
    'gold'    => '#f2b705',
    'licht'   => '#fff8e1',
    'akzent'  => '#1f6feb',
];

function svg_kopf(int $breite, int $hoehe): string
{
    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" role="img">',
        $breite,
        $hoehe,
        $breite,
        $hoehe
    );
}

/* --------------------------- Motiv-Bausteine --------------------------- */

function motiv_hero(): string
{
    $p = PALETTE;
    $laternen = '';
    for ($i = 0; $i < 12; $i++) {
        $x = 300 + $i * 55;
        $laternen .= sprintf('<circle cx="%d" cy="196" r="7" fill="%s"/>', $x, $i % 2 === 0 ? $p['gold'] : $p['licht']);
    }
    return svg_kopf(1200, 400)
        . '<defs><linearGradient id="himmel" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0" stop-color="#0b1026"/><stop offset="1" stop-color="' . $p['nacht'] . '"/></linearGradient></defs>'
        . '<rect width="1200" height="400" fill="url(#himmel)"/>'
        . '<circle cx="1050" cy="80" r="34" fill="' . $p['licht'] . '" opacity="0.9"/>'
        // Building silhouette with illuminated sign
        . '<rect x="260" y="150" width="680" height="250" rx="10" fill="#1d2027"/>'
        . '<rect x="290" y="120" width="620" height="60" rx="12" fill="' . $p['vorhang'] . '"/>'
        . '<text x="600" y="162" font-family="Arial, sans-serif" font-size="40" font-weight="bold" fill="' . $p['licht'] . '" text-anchor="middle">CINEHAUS</text>'
        . $laternen
        . '<rect x="470" y="250" width="260" height="150" rx="8" fill="#2a2e37"/>'
        . '<rect x="500" y="270" width="200" height="90" rx="6" fill="' . $p['gold'] . '" opacity="0.25"/>'
        . '<text x="600" y="330" font-family="Arial, sans-serif" font-size="22" fill="' . $p['licht'] . '" text-anchor="middle">KINO · BAR · LOUNGE</text>'
        . '</svg>' . "\n";
}

function motiv_bar(): string
{
    $p = PALETTE;
    $flaschen = '';
    foreach ([['#8bc34a', 60], ['#e91e63', 90], ['#ff9800', 70], ['#3f51b5', 100], ['#009688', 80]] as $i => [$farbe, $hoehe]) {
        $x = 120 + $i * 70;
        $flaschen .= sprintf(
            '<rect x="%d" y="%d" width="26" height="%d" rx="6" fill="%s"/>',
            $x,
            250 - $hoehe,
            $hoehe,
            $farbe
        );
    }
    return svg_kopf(800, 450)
        . '<rect width="800" height="450" fill="#191410"/>'
        . '<rect x="60" y="120" width="680" height="16" rx="4" fill="#3e2c1e"/>'
        . $flaschen
        . '<rect x="40" y="290" width="720" height="34" rx="8" fill="#5d4037"/>'
        . '<rect x="40" y="324" width="720" height="90" fill="#3e2723"/>'
        . '<path d="M156 246 L204 246 L180 288 Z" fill="' . $p['licht'] . '" opacity="0.9"/>'
        . '<rect x="176" y="288" width="8" height="26" fill="' . $p['licht'] . '"/>'
        . '<circle cx="180" cy="270" r="24" fill="' . $p['gold'] . '" opacity="0.35"/>'
        . '<text x="400" y="440" font-family="Arial, sans-serif" font-size="26" fill="' . $p['licht'] . '" text-anchor="middle">CINEHAUS Bar – Cocktails &amp; Finger Food</text>'
        . '</svg>' . "\n";
}

function motiv_fingerfood(): string
{
    $p = PALETTE;
    return svg_kopf(800, 450)
        . '<rect width="800" height="450" fill="#1c1917"/>'
        . '<ellipse cx="400" cy="260" rx="280" ry="120" fill="#efebe9"/>'
        . '<ellipse cx="400" cy="260" rx="230" ry="95" fill="#fffde7"/>'
        . '<circle cx="300" cy="240" r="26" fill="#d84315"/>'
        . '<rect x="350" y="220" width="70" height="34" rx="8" fill="#a1887f"/>'
        . '<rect x="352" y="234" width="66" height="8" fill="#7cb342"/>'
        . '<polygon points="470,215 505,255 435,255" fill="#ffe0b2"/>'
        . '<rect x="500" y="270" width="90" height="16" rx="8" fill="#ffab40"/>'
        . '<circle cx="330" cy="300" r="14" fill="#ffb300"/>'
        . '<circle cx="360" cy="312" r="12" fill="#ffc107"/>'
        . '<text x="400" y="440" font-family="Arial, sans-serif" font-size="26" fill="' . $p['licht'] . '" text-anchor="middle">Finger Food aus der Bar</text>'
        . '</svg>' . "\n";
}

function motiv_lounge(): string
{
    $p = PALETTE;
    return svg_kopf(800, 450)
        . '<rect width="800" height="450" fill="#17131f"/>'
        . '<rect x="90" y="250" width="280" height="90" rx="24" fill="#4a148c"/>'
        . '<rect x="430" y="250" width="280" height="90" rx="24" fill="#4a148c"/>'
        . '<rect x="90" y="220" width="280" height="46" rx="20" fill="#6a1b9a"/>'
        . '<rect x="430" y="220" width="280" height="46" rx="20" fill="#6a1b9a"/>'
        . '<line x1="400" y1="40" x2="400" y2="116" stroke="#8d6e63" stroke-width="4"/>'
        . '<circle cx="400" cy="150" r="34" fill="' . $p['gold'] . '"/>'
        . '<path d="M620 170 l10 22 24 3 -18 17 5 24 -21 -12 -21 12 5 -24 -18 -17 24 -3 z" fill="' . $p['gold'] . '"/>'
        . '<text x="400" y="440" font-family="Arial, sans-serif" font-size="26" fill="' . $p['licht'] . '" text-anchor="middle">Luxury Lounge – Pakete &amp; Events</text>'
        . '</svg>' . "\n";
}

function motiv_mitglieder(): string
{
    $p = PALETTE;
    return svg_kopf(800, 450)
        . '<rect width="800" height="450" fill="#101418"/>'
        . '<rect x="140" y="110" width="520" height="260" rx="22" fill="' . $p['akzent'] . '"/>'
        . '<rect x="140" y="110" width="520" height="70" rx="22" fill="#0d3c8f"/>'
        . '<path d="M205 250 l14 30 33 4 -24 23 6 33 -29 -16 -29 16 6 -33 -24 -23 33 -4 z" fill="' . $p['gold'] . '"/>'
        . '<rect x="300" y="250" width="300" height="16" rx="8" fill="' . $p['licht'] . '" opacity="0.9"/>'
        . '<rect x="300" y="285" width="220" height="14" rx="7" fill="' . $p['licht'] . '" opacity="0.6"/>'
        . '<text x="400" y="165" font-family="Arial, sans-serif" font-size="30" font-weight="bold" fill="' . $p['licht'] . '" text-anchor="middle">CINEHAUS Mitglieder</text>'
        . '<text x="400" y="440" font-family="Arial, sans-serif" font-size="24" fill="' . $p['licht'] . '" text-anchor="middle">freiwillig · jederzeit kündbar</text>'
        . '</svg>' . "\n";
}

/* ------------------------------- Hauptlauf ------------------------------ */

$dateien = [
    'cinehaus_hero.svg'      => motiv_hero(),
    'bar_counter.svg'          => motiv_bar(),
    'fingerfood_plate.svg'  => motiv_fingerfood(),
    'lounge_package.svg'       => motiv_lounge(),
    'members_card.svg'   => motiv_mitglieder(),
];

$geschrieben = 0;
foreach ($dateien as $name => $inhalt) {
    $pfad = $zielVerz . '/' . $name;
    $erwartet = kopf() . $inhalt;
    $bestehend = is_file($pfad) ? (string)file_get_contents($pfad) : null;
    if ($bestehend !== $erwartet) {   // nur bei Abweichung schreiben (echte Idempotenz)
        file_put_contents($pfad, $erwartet);
        echo 'geschrieben: ' . $name . "\n";
        $geschrieben++;
    } else {
        echo 'unverändert: ' . $name . "\n";
    }
}
echo "generate_content_images OK — $geschrieben Datei(en) neu geschrieben nach: $zielVerz\n";
