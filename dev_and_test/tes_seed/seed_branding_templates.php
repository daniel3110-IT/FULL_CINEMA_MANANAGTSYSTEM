<?php

/**
 * CLI: Test-/Deko-/Fake-Seed — 20 Chehaus-Branding-Templates (Master-Plan Phase 1).
 *
 * Aufruf:  php dev_and_test/tes_seed/seed_branding_templates.php
 *
 * Schreibt 20 deterministische Branding-Dateien (Test-/Deko-/Fake-Seed) nach
 * app/media/marketing/branding_template/:
 *   VectorCraft_Icons/        8 SVG-Symbole (Abteilungen + Gastro/Bar/Snacks/Shop)
 *   VectorCraft_Maskottchen/  4 Maskottchen-Posen (SVG)
 *   PhotoCraft_Layouts/       4 Layout-Vorlagen (SVG)
 *   PDFCraft_Vorlagen/        4 PDF-Vorlagen (Minimal-PDF, Helvetica/WinAnsi)
 * Dateinamen: kebab-case (siehe app/media/marketing/README.md, bindend).
 * Master-Quelle: 00_AI_PROJECT_TEMPLATES/01_Chehaus_Branding/.
 * Idempotent: erneutes Ausführen überschreibt die Dateien.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/tes_seed/seed_branding_templates.php\n");
}

const BRAND_COLORS = [
    'marketing' => '#e50914', 'events' => '#f5c518', 'technik' => '#1f9bd1',
    'verwaltung' => '#8e44ad', 'gastronomie' => '#2ea36b', 'bar' => '#d35400',
    'snacks' => '#c0392b', 'shop' => '#16a085',
];

const ICON_SHAPES = [
    'marketing' => '<polygon points="40,52 70,40 70,88 40,76" fill="#fff"/>'
        . '<rect x="78" y="44" width="10" height="40" rx="3" fill="#fff"/>',
    'events' => '<rect x="38" y="38" width="84" height="68" rx="8" fill="#fff"/>'
        . '<rect x="38" y="38" width="84" height="18" rx="8" fill="#0b0e14"/>'
        . '<circle cx="58" cy="72" r="7" fill="#0b0e14"/>'
        . '<circle cx="80" cy="72" r="7" fill="#0b0e14"/>',
    'technik' => '<rect x="40" y="52" width="80" height="40" rx="6" fill="#fff"/>'
        . '<circle cx="60" cy="72" r="9" fill="#0b0e14"/>'
        . '<circle cx="100" cy="72" r="9" fill="#0b0e14"/>',
    'verwaltung' => '<path d="M38 48 h36 l10 12 h38 v44 h-84 z" fill="#fff"/>',
    'gastronomie' => '<rect x="46" y="36" width="8" height="60" rx="4" fill="#fff"/>'
        . '<circle cx="90" cy="60" r="20" fill="#fff"/>'
        . '<circle cx="90" cy="60" r="10" fill="#0b0e14"/>',
    'bar' => '<polygon points="44,36 96,36 78,64 78,92 92,92 92,100 48,100 '
        . '48,92 66,92 66,64" fill="#fff"/>',
    'snacks' => '<rect x="44" y="50" width="52" height="46" rx="6" fill="#fff"/>'
        . '<circle cx="58" cy="40" r="10" fill="#fff"/>'
        . '<circle cx="76" cy="34" r="9" fill="#fff"/>',
    'shop' => '<rect x="42" y="54" width="76" height="44" rx="6" fill="#fff"/>'
        . '<path d="M56 54 q24 -26 48 0" stroke="#fff" stroke-width="6" '
        . 'fill="none"/>',
];

const MASCOT_POSES = [
    'basis' => '<circle cx="80" cy="100" r="22" fill="#fff" opacity="0.9"/>',
    'winken' => '<path d="M112 84 q22 -12 18 -34" stroke="#fff" stroke-width="8" '
        . 'fill="none" stroke-linecap="round"/>',
    'popcorn' => '<circle cx="52" cy="40" r="12" fill="#f5c518"/>'
        . '<circle cx="72" cy="30" r="12" fill="#f5c518"/>'
        . '<circle cx="92" cy="36" r="12" fill="#f5c518"/>',
    'feiern' => '<circle cx="40" cy="30" r="5" fill="#f5c518"/>'
        . '<circle cx="120" cy="34" r="5" fill="#e50914"/>',
];

const LAYOUTS = [
    'social-media-banner' => [1000, 500,
        'Sondervorstellung – Jetzt Tickets sichern'],
    'menue-board' => [800, 1200,
        'CINEHAUS Speisekarte – Gastronomie · Bar · Snacks'],
    'event-header' => [1440, 400,
        'Filmpremiere im CINEHAUS – Einladung'],
    'plakat-a2' => [600, 850,
        'Sommeropenair – Klassiker unter Sternen'],
];

const PDF_VORLAGEN = [
    'briefkopf-vorlage.pdf' => ['CINEHAUS – Briefkopf', [
        'CINEHAUS, Große Bergstraße 242, 22767 Hamburg',
        'info@cinehaus.de · +49 40 123 456 78 · www.cinehaus.de']],
    'event-flyer-vorlage.pdf' => ['Filmpremiere im CINEHAUS', [
        'Datum: 20.03.2026 · Einlass 18:30 Uhr',
        'Saal 1 (IMAX) · Karten an der Kinokasse']],
    'checkliste-vorlage.pdf' => ['Veranstaltungs-Checkliste', [
        'Saal vorbereiten', 'Technik prüfen', 'Catering bereitstellen',
        'Einlass organisieren']],
    'gastro-speisekarte-vorlage.pdf' => ['CINEHAUS Speisekarte', [
        'Chehaus Burger Menü – 13,90 €', 'Flammkuchen Elsässer Art – 11,50 €',
        'Popcorn Süß Groß – 5,90 €']],
];

/** Branded SVG icon (160x144). */
function bt_icon_svg(string $name, string $color, string $shape): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 144">'
        . '<title>CINEHAUS Symbol ' . ucfirst($name) . '</title>'
        . '<rect x="8" y="8" width="144" height="128" rx="20" fill="' . $color . '"/>'
        . '<circle cx="80" cy="72" r="50" fill="#0b0e14" opacity="0.28"/>'
        . $shape . '</svg>';
}

/** Chehaus mascot pose SVG (160x160). */
function bt_mascot_svg(string $pose, string $extra): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 160">'
        . '<title>Chehaus Maskottchen – ' . $pose . '</title>'
        . '<rect x="44" y="64" width="72" height="72" rx="10" fill="#e50914"/>'
        . '<path d="M44 78 l72 -14 v14 z" fill="#f5f8fa" opacity="0.85"/>'
        . '<text x="80" y="112" text-anchor="middle" font-family="Arial" '
        . 'font-size="20" font-weight="bold" fill="#fff">C</text>'
        . $extra . '</svg>';
}

/** PhotoCraft layout template SVG (social banner, menu board, …). */
function bt_layout_svg(int $w, int $h, string $headline): string
{
    $size = max(26, (int)floor($w / 22));
    $sub = max(18, (int)floor($w / 40));
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $h . '">'
        . '<title>' . $headline . '</title>'
        . '<rect width="' . $w . '" height="' . $h . '" fill="#0b0e14"/>'
        . '<rect x="24" y="24" width="10" height="' . ($h - 48) . '" rx="5" '
        . 'fill="#e50914"/>'
        . '<text x="56" y="' . intdiv($h, 2) . '" font-family="Arial, sans-serif" '
        . 'font-size="' . $size . '" font-weight="bold" fill="#eef1f8">'
        . $headline . '</text>'
        . '<text x="56" y="' . (intdiv($h, 2) + $size + 16) . '" font-family="Arial" '
        . 'font-size="' . $sub . '" fill="#9aa3b5">CINEHAUS · Hamburg-Altona</text>'
        . '<circle cx="' . ($w - 90) . '" cy="90" r="40" fill="none" '
        . 'stroke="#f5c518" stroke-width="10"/></svg>';
}

/** Minimal one-page PDF (Helvetica/WinAnsi) with a title and text lines. */
function bt_pdf(string $title, array $lines): string
{
    $esc = static function (string $value): string {
        $value = mb_convert_encoding($value, 'Windows-1252', 'UTF-8');
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    };
    $content = "BT /F1 18 Tf 60 780 Td (" . $esc($title) . ") Tj ET\n";
    $y = 745;
    foreach ($lines as $line) {
        $content .= "BT /F1 11 Tf 60 " . $y . " Td (" . $esc((string)$line)
            . ") Tj ET\n";
        $y -= 20;
    }
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] '
            . '/Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica '
            . '/Encoding /WinAnsiEncoding >>',
        '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . 'endstream',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }
    $pdf .= 'trailer' . "\n<< /Size " . (count($objects) + 1)
        . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    return $pdf;
}

// --------------------------------------------------------------------- build
$files = [];
foreach (BRAND_COLORS as $key => $color) {
    $files['VectorCraft_Icons/symbol-' . $key . '.svg']
        = bt_icon_svg($key, $color, ICON_SHAPES[$key]);
}
foreach (MASCOT_POSES as $pose => $extra) {
    $files['VectorCraft_Maskottchen/maskottchen-' . $pose . '.svg']
        = bt_mascot_svg($pose, $extra);
}
foreach (LAYOUTS as $slug => [$width, $height, $headline]) {
    $files['PhotoCraft_Layouts/' . $slug . '.svg']
        = bt_layout_svg($width, $height, $headline);
}
foreach (PDF_VORLAGEN as $filename => [$title, $lines]) {
    $files['PDFCraft_Vorlagen/' . $filename] = bt_pdf($title, $lines);
}

// --------------------------------------------------------------------- write
$base = dirname(__DIR__, 2) . '/app' . '/media/marketing/branding_template';
$written = 0;
foreach ($files as $rel => $data) {
    $path = $base . '/' . $rel;
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    file_put_contents($path, $data);
    $written++;
}
echo "BRANDING_TEMPLATES " . $written . " Dateien -> " . $base . "\n";

echo "SEED_BRANDING_TEMPLATES_DONE\n";

