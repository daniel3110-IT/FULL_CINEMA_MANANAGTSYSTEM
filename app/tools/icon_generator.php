<?php

/**
 * Icon generator (Phase U4): generates the complete icon system via code.
 *
 * Aufruf:  php tools/icon_generator.php
 *
 * Output to assets/img/icons/:
 *   sprite.svg    – <symbol id="icon-*">-Stapel (Einbind via <use href="…#icon-name">)
 *   <name>.svg    – Einzel-Dateien je Icon (Fallback/Download)
 *   icons.json     – metadata (name, viewBox, stroke width, geometry)
 *
 * Alle Icons: 24×24-Raster, stroke-basiert, currentColor – Farbe erbt
 * from the CSS, size scales with the font (em).
 * New icon = one entry in $icons; re-run the script (reproducibility).
 */

declare(strict_types=1);

/** Name => Pfangrundgeometrie (24×24, stroke, currentColor) */
$icons = [
    // Navigation & Bereich
    'home'     => 'M3 11l9-8 9 8 M5 10v10h14V10 M10 20v-6h4v6',
    'film'     => 'M4 4h16v16H4z M4 8h16 M4 16h16 M8 4v16 M16 4v16',
    'clapper'  => 'M3 8h18v12H3z M3 8l3-4 3 4 M9 8l3-4 3 4 M15 8l3-4 3 4',
    // Rev. 109: single unified cinema icon ("cin") for every map / cinema-map
    // route and navigation entry across public, employee and display domains.
    'cin'      => 'M4 5h16v11H4z M10 8.5l4.5 2.5-4.5 2.5z M8 20h8 M12 16v3',
    'ticket'   => 'M3 9a2 2 0 1 1 0 6v3h18v-3a2 2 0 1 1 0-6V6H3z M14 6v3 M14 11v2 M14 16v2',
    'seat'     => 'M6 10V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4 M4 10h16v6H4z M6 16v4 M18 16v4',
    'calendar' => 'M4 6h16v14H4z M4 10h16 M8 3v4 M16 3v4',
    'clock'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 7v5l3 3',
    // Benutzer & Zugriff
    'user'     => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 20c0-4 4-6 8-6s8 2 8 6',
    'users'    => 'M9 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M2 20c0-4 3-6 7-6s7 2 7 6 M16 4.5a4 4 0 0 1 0 7.5 M17.5 14c2.8.6 4.5 2.4 4.5 6',
    'lock'     => 'M6 11h12v9H6z M8 11V7a4 4 0 0 1 8 0v4',
    'logout'   => 'M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4 M10 16l-4-4 4-4 M6 12h10',
    'search'   => 'M10 4a6 6 0 1 0 0 12 6 6 0 0 0 0-12z M15 15l5 5',
    // Kommunikation & Inhalte
    'star'     => 'M12 3l2.7 5.6 6.1.8-4.5 4.3 1.1 6-5.4-3-5.4 3 1.1-6L3.2 9.4l6.1-.8z',
    'heart'    => 'M12 20s-7-4.6-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.4-9 9-9 9z',
    'mail'     => 'M3 6h18v12H3z M3 7l9 6 9-6',
    'phone'    => 'M5 4h4l2 5-3 2a12 12 0 0 0 5 5l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z',
    'map-pin'  => 'M12 21s-6-5.3-6-10a6 6 0 0 1 12 0c0 4.7-6 10-6 10z M12 9.5a1.5 1.5 0 1 0 .01 0',
    // Rev. 29: security/performance/media/access (icon audit + generation)
    'shield'   => 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z M9 12l2 2 4-4',
    'gauge'    => 'M12 21a9 9 0 1 0-9-9 M12 12l5-4 M3 12h2 M19 12h2',
    'image'    => 'M4 5h16v14H4z M4 15l5-5 4 4 3-3 4 4 M9.5 8.5a1 1 0 1 0 .01 0',
    'key'      => 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z M12 11v9 M12 17h3',
    // Aktionen & Status
    'close'    => 'M6 6l12 12 M18 6L6 18',
    'menu'     => 'M4 7h16 M4 12h16 M4 17h16',
    'check'    => 'M4 12l5 5L20 6',
    'plus'     => 'M12 5v14 M5 12h14',
    'edit'     => 'M4 20l1-4L16 5l3 3L8 19l-4 1z M14 7l3 3',
    'trash'    => 'M5 7h14 M9 7V4h6v3 M7 7l1 13h8l1-13 M10 10v7 M14 10v7',
    'info'     => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 8h.01 M12 11v5',
    'warning'  => 'M12 3l10 18H2z M12 9v5 M12 17h.01',
    // Menu (for later snack/bar feature)
    'drink'    => 'M7 4h10l-1.2 16H8.2z M6.5 8h11 M9 4v16',
    'popcorn'  => 'M8 9l1 11h6l1-11z M8 9a2 2 0 1 1 1.5-3.3 2 2 0 1 1 2.5-1 2 2 0 1 1 2.5 1A2 2 0 1 1 16 9z',
    'gift'     => 'M20 12v9H4v-9 M2 7h20v5H2z M12 7v14 M12 7c-1.5-3-6-3-6 0 M12 7c1.5-3 6-3 6 0',
    // Rev. 72 (Slice 4): luxury accents (crown · sparkle · gem).
    'crown'    => 'M4 17h16 M4 17L3 7l5.5 4L12 5l3.5 6L21 7l-1 10',
    'sparkle'  => 'M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z',
    'gem'      => 'M6 4h12l3 5-9 11L3 9z M3 9h18 M9 4l-1 5 4 11 4-11-1-5',
    // Rev. 84 (D1): CineHouse brand mark — house roof + film perforations + play.
    'cinehouse' => 'M3 11l9-7 9 7 M5 10v10h14V10 M7 13h1 M7 17h1 M17 13h1 M17 17h1 M10 12.5l4.5 2.7-4.5 2.7z',
    // Rev. 84 (S3): bar & lounge accents — cocktail glass icon.
    'cocktail' => 'M4 4h16l-8 9z M12 13v6 M8 19h8 M6.5 7h11',
    // Rev. 84 (S3 remainder): Rev. 83 S3 icon wave — weather, QR, LED status.
    'weather'  => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M12 3v2 M12 19v2 M3 12h2 M19 12h2 M5.5 5.5l1.4 1.4 M17.1 17.1l1.4 1.4 M18.5 5.5l-1.4 1.4 M6.9 17.1l-1.4 1.4',
    'qr'       => 'M4 4h6v6H4z M14 4h6v6h-6z M4 14h6v6H4z M14 14h2v2h-2z M18 14h2v2h-2z M14 18h2v2h-2z M18 18h2v2h-2z',
    'led'      => 'M12 20a8 8 0 1 0 0-16 8 8 0 0 0 0 16z M12 13.5a1.5 1.5 0 1 0 .01 0',
    // Rev. 98: Gastronomie & Shop module — shopping bag, apparel, tech chip.
    'shop'     => 'M6 8h12l1.2 12H4.8z M9 8V6a3 3 0 0 1 6 0v2',
    'shirt'    => 'M8 4l4 2 4-2 4 4-2 2-2-1v11H8V9l-2 1-2-2z',
    'chip'     => 'M7 7h10v10H7z M10 3v4 M14 3v4 M10 17v4 M14 17v4 M3 10h4 M3 14h4 M17 10h4 M17 14h4',
    // Rev. 116: luxury gastronomy icons for the merged snack/bar categories —
    // bottle (softdrinks & water), beer mug (beer & cider), champagne flute
    // (wine & champagne) and ice cream cone (sweets & ice cream). Each carries a
    // four-point sparkle accent for the CineHouse lux scope (.ch-scope-lux).
    'bottle'   => 'M10.5 3h3v2.5l1.5 3V20a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1V8.5l1.5-3z M9 10.5h6 M12 12.3l1.7 2.2L12 16.8l-1.7-2.3z M19 3.5l.5 1.4 1.4.5-1.4.5-.5 1.4-.5-1.4-1.4-.5 1.4-.5z',
    'beer'     => 'M5.5 9.5h9V20a1 1 0 0 1-1 1h-7a1 1 0 0 1-1-1z M14.5 11.5h2a1.5 1.5 0 0 1 1.5 1.5v3.5a1.5 1.5 0 0 1-1.5 1.5h-2 M5.5 9.5a2 2 0 0 1 .5-3.9 2.6 2.6 0 0 1 4.2-1.2 2.3 2.3 0 0 1 3.6 .3 2.5 2.5 0 0 1 .7 4.8z M8.5 12.5v6 M11.5 12.5v6 M19.5 4l.5 1.4 1.4.5-1.4.5-.5 1.4-.5-1.4-1.4-.5 1.4-.5z',
    'wine'     => 'M9 3h6l-.7 7.2a2.3 2.3 0 0 1-4.6 0z M12 12.5V20 M8.5 20.5h7 M11 6h.01 M13 8.2h.01 M19 3.5l.5 1.4 1.4.5-1.4.5-.5 1.4-.5-1.4-1.4-.5 1.4-.5z',
    'icecream' => 'M12 3.6a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6z M7.8 10.8a4.2 4.2 0 0 1 8.4 0z M8.3 10.8h7.4L12 21z M10.4 12.4l1.7 3.4 M12.4 12.4l-1.7 3.4 M19 5l.5 1.4 1.4.5-1.4.5-.5 1.4-.5-1.4-1.4-.5 1.4-.5z',
    // Rev. 116: management portal icons — ERP dashboard panel (Dolibarr) and
    // invoice file (Invoice Ninja), used by the Externe Portale catalog and the
    // launcher tiles (admin_portale / admin_launcher). Previously missing from
    // the sprite, so those menu/tile icons rendered empty.
    'dashboard' => 'M4 4.5h16v15H4z M4 9.5h16 M9.5 9.5v10 M12.5 17v-3.5 M15 17v-5 M17.4 17v-2.2',
    'file'      => 'M6 3.5h7.5l4 4V20.5H6z M13.5 3.5v4h4 M9 12h5.5 M9 15.5h4',
];

$ziel = __DIR__ . '/../assets/img/icons';
if (!is_dir($ziel) && !mkdir($ziel, 0755, true) && !is_dir($ziel)) {
    fwrite(STDERR, "Verzeichnis konnte nicht angelegt werden: $ziel\n");
    exit(1);
}

// Rev. 72 (Slice 4): refined hairline stroke (1.8 -> 1.6) for the luxury look.
$strokeWidth = '1.6';
$symbols = '';
$einzel = [];
$meta = [];

foreach ($icons as $name => $path) {
    $pfadHtml = sprintf(
        '<path d="%s" fill="none" stroke="currentColor" stroke-width="%s" stroke-linecap="round" stroke-linejoin="round"/>',
        htmlspecialchars($path, ENT_XML1),
        $strokeWidth
    );
    $symbols .= sprintf(
        "  <symbol id=\"icon-%s\" viewBox=\"0 0 24 24\">%s</symbol>\n",
        htmlspecialchars($name, ENT_XML1),
        $pfadHtml
    );

    // Single file (fallback/download), currentColor does not inherit from CSS –
    // therefore a fixed dark/light variant is not possible; currentColor stays.
    $einzelSvg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
<!-- Automatisch erzeugt von tools/icon_generator.php – nicht von Hand editieren. -->
$pfadHtml</svg>

SVG;
    file_put_contents($ziel . '/' . $name . '.svg', $einzelSvg);
    $einzel[] = $name . '.svg';
    $meta[$name] = ['viewBox' => '0 0 24 24', 'strokeWidth' => (float)$strokeWidth, 'd' => $path];
}

$spriteSvg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
<!-- Automatisch erzeugt von tools/icon_generator.php – nicht von Hand editieren. -->
$symbols</svg>

SVG;
file_put_contents($ziel . '/sprite.svg', $spriteSvg);

file_put_contents(
    $ziel . '/icons.json',
    json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
);

printf(
    "Icon-System erzeugt: %d Icons in %s (sprite.svg + Einzel-Dateien + icons.json)\n",
    count($icons),
    $ziel
);
