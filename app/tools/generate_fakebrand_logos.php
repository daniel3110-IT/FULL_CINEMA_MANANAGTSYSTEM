<?php

/**
 * Rev. 108: Tier-1 deterministic fake-brand logo generator (NO AI, no ComfyUI).
 * Writes SVG logos + horizontal banners into app/media/marketing/ads/fake-brands/.
 * Run: php app/tools/generate_fakebrand_logos.php
 * All brands are fictional (see docs Rev108 02_fake_brand_concepts.md).
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$outDir = $root . '/media/marketing/ads/fake-brands';
if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Cannot create output dir: {$outDir}\n");
    exit(1);
}

/** Escape text for SVG. */
function svg_e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/** Build a logo SVG (400x200) with brand text + accent shape. @param array<string,string> $cfg */
function build_logo(array $cfg): string
{
    $name = svg_e($cfg['name']);
    $tag  = svg_e($cfg['tagline']);
    $p    = $cfg['primary'];
    $s    = $cfg['secondary'];
    $bg   = $cfg['bg'];
    $accent = $cfg['accent'] ?? $s;
    $body = '';
    // Optional decorative accent shape (simple geometry per brand).
    $shape = $cfg['shape'] ?? 'dot';
    if ($shape === 'dot') {
        for ($i = 0; $i < 5; $i++) {
            $cx = 60 + $i * 26;
            $cy = 150 - $i * 4;
            $r  = 6 + $i * 2;
            $body .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"{$r}\" fill=\"{$s}\" opacity=\"0.85\"/>";
        }
    } elseif ($shape === 'ring') {
        $body .= "<circle cx=\"80\" cy=\"100\" r=\"46\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"8\"/>";
        $body .= "<line x1=\"80\" y1=\"100\" x2=\"80\" y2=\"70\" stroke=\"{$accent}\" stroke-width=\"5\"/>";
        $body .= "<line x1=\"80\" y1=\"100\" x2=\"104\" y2=\"100\" stroke=\"{$accent}\" stroke-width=\"5\"/>";
    } elseif ($shape === 'kernels') {
        for ($i = 0; $i < 4; $i++) {
            $cx = 55 + $i * 20;
            $body .= "<circle cx=\"{$cx}\" cy=\"" . (150 - $i * 10) . "\" r=\"" . (9 - $i) . "\" fill=\"{$s}\"/>";
        }
    } elseif ($shape === 'crt') {
        $body .= "<rect x=\"40\" y=\"60\" width=\"96\" height=\"72\" rx=\"8\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"6\"/>";
        $body .= "<rect x=\"56\" y=\"76\" width=\"64\" height=\"40\" fill=\"{$s}\" opacity=\"0.5\"/>";
    } elseif ($shape === 'pearl') {
        $body .= "<ellipse cx=\"78\" cy=\"100\" rx=\"40\" ry=\"30\" fill=\"{$s}\" opacity=\"0.9\"/>";
        $body .= "<rect x=\"38\" y=\"132\" width=\"80\" height=\"6\" fill=\"{$accent}\"/>";
    }

    return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
        . "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 400 200\" width=\"400\" height=\"200\" role=\"img\" aria-label=\"{$name}\">\n"
        . "  <!-- editable brand logo: {$name} (fictional) -->\n"
        . "  <rect width=\"400\" height=\"200\" fill=\"{$bg}\"/>\n"
        . "  <g id=\"accent-shape\">{$body}</g>\n"
        . "  <g id=\"brand-text\">\n"
        . "    <text x=\"150\" y=\"105\" font-family=\"Arial, Helvetica, sans-serif\" font-size=\"44\" font-weight=\"800\" fill=\"{$p}\">{$name}</text>\n"
        . "    <text x=\"152\" y=\"140\" font-family=\"Arial, Helvetica, sans-serif\" font-size=\"15\" fill=\"{$s}\">{$tag}</text>\n"
        . "  </g>\n"
        . "</svg>\n";
}

/** Build a horizontal banner SVG (800x100). @param array<string,string> $cfg */
function build_banner(array $cfg): string
{
    $name = svg_e($cfg['name']);
    $tag  = svg_e($cfg['tagline']);
    $p    = $cfg['primary'];
    $s    = $cfg['secondary'];
    $bg   = $cfg['bg'];
    return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
        . "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 800 100\" width=\"800\" height=\"100\" role=\"img\" aria-label=\"{$name}\">\n"
        . "  <!-- editable horizontal banner: {$name} (fictional) -->\n"
        . "  <rect width=\"800\" height=\"100\" fill=\"{$bg}\"/>\n"
        . "  <text x=\"30\" y=\"62\" font-family=\"Arial, Helvetica, sans-serif\" font-size=\"40\" font-weight=\"800\" fill=\"{$p}\">{$name}</text>\n"
        . "  <text x=\"430\" y=\"58\" font-family=\"Arial, Helvetica, sans-serif\" font-size=\"20\" fill=\"{$s}\">{$tag}</text>\n"
        . "</svg>\n";
}

$brands = [
    'fizzpop' => [
        'name' => 'FizzPop', 'tagline' => 'Der Sprudel, der verdoppelt!',
        'primary' => '#0066CC', 'secondary' => '#32CD32', 'bg' => '#FFFFFF',
        'accent' => '#00BFFF', 'shape' => 'dot',
    ],
    'cinecrunch' => [
        'name' => 'CineCrunch', 'tagline' => 'Knusprig wie das erste Bild!',
        'primary' => '#DC143C', 'secondary' => '#FF8C00', 'bg' => '#FFF8DC',
        'accent' => '#FF8C00', 'shape' => 'kernels',
    ],
    'tempuslux' => [
        'name' => 'TempusLux', 'tagline' => 'Jede Sekunde zaehlt. Im Kino mehr.',
        'primary' => '#D4AF37', 'secondary' => '#C0C0C0', 'bg' => '#000000',
        'accent' => '#D4AF37', 'shape' => 'ring',
    ],
    'retrovision' => [
        'name' => 'RetroVision', 'tagline' => 'VHS war gestern. Heute ist Kino.',
        'primary' => '#39FF14', 'secondary' => '#FF1493', 'bg' => '#4B0082',
        'accent' => '#39FF14', 'shape' => 'crt',
    ],
    'kino-perle' => [
        'name' => 'KinoPerle', 'tagline' => 'Wo Nachbarschaft auf Grossbild trifft.',
        'primary' => '#8B7355', 'secondary' => '#BC8F8F', 'bg' => '#F5F5DC',
        'accent' => '#BC8F8F', 'shape' => 'pearl',
    ],
];

$written = [];
foreach ($brands as $slug => $cfg) {
    $logoFile = "logo-{$slug}.svg";
    $bannerFile = "banner-{$slug}-horizontal.svg";
    file_put_contents($outDir . '/' . $logoFile, build_logo($cfg));
    file_put_contents($outDir . '/' . $bannerFile, build_banner($cfg));
    $written[] = $logoFile;
    $written[] = $bannerFile;
}

echo count($written) . " SVG files written to {$outDir}\n";
foreach ($written as $f) {
    echo "  - {$f}\n";
}
