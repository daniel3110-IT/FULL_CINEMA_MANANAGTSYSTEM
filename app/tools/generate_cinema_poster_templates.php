<?php

/** Rev. 108: Deterministic poster/banner vector template generator (SVG, NO AI).
 * Base templates with safe zones + text placeholder layers for the text editor.
 * Run: php app/tools/generate_cinema_poster_templates.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$outDir = $root . '/media/templates/vectors';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

/** Build a poster template with safe-zone guides. */
function tpl_poster(string $w, string $h, string $title, string $accent): string
{
    return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
        . "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$w} {$h}\" width=\"{$w}\" height=\"{$h}\" role=\"img\" aria-label=\"{$title}\">\n"
        . "  <!-- editable poster template: {$title} (safe zones dashed) -->\n"
        . "  <rect width=\"{$w}\" height=\"{$h}\" fill=\"#0B0B12\"/>\n"
        . "  <rect x=\"20\" y=\"20\" width=\"" . ($w - 40) . "\" height=\"" . ($h - 40) . "\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"2\"/>\n"
        . "  <!-- safe zone: title (top 25%) -->\n"
        . "  <rect x=\"40\" y=\"" . (int)($h * 0.08) . "\" width=\"" . ($w - 80) . "\" height=\"" . (int)($h * 0.17) . "\" fill=\"none\" stroke=\"#888\" stroke-width=\"1\" stroke-dasharray=\"6 4\"/>\n"
        . "  <!-- safe zone: main visual (middle 50%) -->\n"
        . "  <rect x=\"40\" y=\"" . (int)($h * 0.28) . "\" width=\"" . ($w - 80) . "\" height=\"" . (int)($h * 0.45) . "\" fill=\"none\" stroke=\"#888\" stroke-width=\"1\" stroke-dasharray=\"6 4\"/>\n"
        . "  <!-- safe zone: billing block (bottom 15%) -->\n"
        . "  <rect x=\"40\" y=\"" . (int)($h * 0.82) . "\" width=\"" . ($w - 80) . "\" height=\"" . (int)($h * 0.12) . "\" fill=\"none\" stroke=\"#888\" stroke-width=\"1\" stroke-dasharray=\"6 4\"/>\n"
        . "  <text x=\"60\" y=\"60\" font-family=\"Arial\" font-size=\"22\" font-weight=\"700\" fill=\"{$accent}\">CINEHAUS</text>\n"
        . "  <text x=\"60\" y=\"" . (int)($h * 0.20) . "\" font-family=\"Arial\" font-size=\"48\" font-weight=\"800\" fill=\"#ffffff\" data-overlay=\"title\">TITEL</text>\n"
        . "  <text x=\"" . (int)($w / 2) . "\" y=\"" . (int)($h * 0.90) . "\" text-anchor=\"middle\" font-family=\"Arial\" font-size=\"20\" fill=\"#c0c0c0\" data-overlay=\"billing\">TEXT / DATUM / PREIS</text>\n"
        . "</svg>\n";
}

/** Build a web banner template. */
function tpl_banner(string $w, string $h, string $label): string
{
    return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
        . "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$w} {$h}\" width=\"{$w}\" height=\"{$h}\" role=\"img\" aria-label=\"{$label}\">\n"
        . "  <!-- editable banner template: {$label} -->\n"
        . "  <rect width=\"{$w}\" height=\"{$h}\" fill=\"#12141D\"/>\n"
        . "  <rect width=\"{$w}\" height=\"6\" fill=\"url(#g)\"/>\n"
        . "  <defs><linearGradient id=\"g\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"0\">"
        . "<stop offset=\"0\" stop-color=\"#ff2a5f\"/><stop offset=\"1\" stop-color=\"#ff8c00\"/></linearGradient></defs>\n"
        . "  <text x=\"20\" y=\"" . (int)($h / 2 + 8) . "\" font-family=\"Arial\" font-size=\"" . min(36, (int)($h / 2)) . "\" font-weight=\"700\" fill=\"#ffffff\" data-overlay=\"headline\">{$label}</text>\n"
        . "</svg>\n";
}

$posters = [
    'template-poster-a3-portrait.svg' => tpl_poster(842, 1191, 'A3 Poster Portrait', '#d4af37'),
    'template-event-poster-horror-night.svg' => tpl_poster(832, 1248, 'Horror Night', '#c0392b'),
    'template-event-poster-classics.svg' => tpl_poster(832, 1248, 'Classics', '#d4af37'),
];
foreach ($posters as $fn => $svg) {
    file_put_contents($outDir . '/' . $fn, $svg);
}

$banners = [
    'template-banner-web-leaderboard.svg' => tpl_banner(728, 90, 'Leaderboard'),
    'template-banner-web-sidebar.svg' => tpl_banner(300, 250, 'Sidebar'),
    'template-banner-web-hero.svg' => tpl_banner(1920, 400, 'Hero'),
    'template-social-9x16-story.svg' => tpl_banner(1080, 1920, 'Story 9:16'),
    'template-social-1x1-post.svg' => tpl_banner(1080, 1080, 'Post 1:1'),
    'template-social-4x5-feed.svg' => tpl_banner(1080, 1350, 'Feed 4:5'),
];
foreach ($banners as $fn => $svg) {
    file_put_contents($outDir . '/' . $fn, $svg);
}

echo 'Poster/banner templates written: ' . (count($posters) + count($banners)) . " files in {$outDir}\n";
