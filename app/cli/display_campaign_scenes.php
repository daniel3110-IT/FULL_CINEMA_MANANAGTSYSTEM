<?php

/**
 * Display campaign scenes (Rev. 108) — 10 compositions for the "Kimni und Falk"
 * brand + CINEHAUS self-promotion display ads. Each function returns the SVG
 * body (1920×1080) including its own footer; defs/wrapper live in the seeder.
 * Style spectrum: cartoon → comic/pop-art → hybrid → semi-realistic → lifelike.
 */

declare(strict_types=1);

/** 01 — Pure Cartoon (Brand): Kimni & Falk, sunny flat classic. */
function dca_scene_01(): string
{
    $s = '<rect width="1920" height="1080" fill="#ffd94d"/>';
    $s .= dca_speedlines(960, 430, 22, '#ffffff', 0.4);
    $s .= '<circle cx="960" cy="545" r="430" fill="#fff3c4" stroke="' . DCA_INK . '" stroke-width="12"/>';
    $stars = [[180, 300, 26], [340, 720, 18], [1660, 300, 24], [1560, 700, 16],
        [1540, 220, 12], [240, 520, 14]];
    foreach ($stars as [$x, $y, $r]) {
        $s .= '<polygon points="' . dca_star_path($x, $y, $r, $r / 2.2) . '" fill="' . DCA_AMBER
            . '" stroke="' . DCA_INK . '" stroke-width="5"/>';
    }
    $s .= dca_kimni(700, 520, 1.15, true);
    $s .= dca_falk(1230, 530, 1.15, true);
    $s .= dca_speech(200, 420, 300, 96, 'Hallo Kino!', '#ffffff', DCA_INK, 40, 1);
    $s .= dca_title(960, 178, 'KIMNI UND FALK', 120, '#ffffff', 'middle');
    $s .= dca_badge(760, 218, 'DAS KINO-DUO', DCA_CRIMSON, '#ffffff', 34, 62);
    $s .= dca_filmstrip(892, 56);
    $s .= '<rect x="0" y="948" width="1920" height="132" fill="#0c0e15"/>';
    $s .= dca_footer('Kimni und Falk – Das Kino-Duo', 'CARTOON');
    return $s;
}

/** 02 — Pure Cartoon (Self-Promo): popcorn, drinks & snack bar. */
function dca_scene_02(): string
{
    $s = '<defs>' . dca_halftone('dcaDots02', '#ffd94d', 34, 6.5) . '</defs>';
    $s .= '<rect width="1920" height="1080" fill="' . DCA_CRIMSON . '"/>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaBrand)" opacity="0.8"/>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaDots02)" opacity="0.35"/>';
    $s .= '<circle cx="960" cy="610" r="420" fill="#ffe9a8" stroke="' . DCA_INK . '" stroke-width="14"/>';
    $s .= dca_popcorn(770, 640, 1.5, true);
    $s .= dca_cup(1230, 660, 1.3);
    $s .= dca_badge(300, 420, 'SÜSS', '#ffffff', DCA_INK, 30, 56);
    $s .= dca_badge(300, 500, 'SALZIG', '#ffffff', DCA_INK, 30, 56);
    $s .= dca_badge(1570, 420, 'KNUSPRIG', '#ffffff', DCA_INK, 30, 56);
    $s .= dca_badge(1560, 500, 'EISKALT', '#ffffff', DCA_INK, 30, 56);
    $s .= dca_title(960, 168, 'FRISCHES POPCORN & SNACKS', 96, '#ffffff', 'middle');
    $s .= dca_badge(668, 214, 'KOMBI-DEALS AB 5,90 €', '#ffd94d', DCA_INK, 34, 62);
    $s .= '<rect x="0" y="948" width="1920" height="132" fill="#0c0e15"/>';
    $s .= dca_footer('Popcorn · Getränke · Snack-Bar', 'SNACKS');
    return $s;
}

/** 03 — Bold Comic / Pop-Art (Brand): halftone, ink lines, action burst. */
function dca_scene_03(): string
{
    $s = '<defs>' . dca_halftone('dcaDots03', '#ff2a8f', 30, 7)
        . dca_halftone('dcaDots03b', '#ffd52f', 22, 4) . '</defs>';
    $s .= '<rect width="1920" height="1080" fill="#ffd52f"/>';
    $s .= '<rect x="0" y="0" width="620" height="1080" fill="url(#dcaDots03)" opacity="0.85"/>';
    $s .= '<polygon points="1500,0 1920,0 1920,1080 1660,1080" fill="#111118"/>';
    $s .= '<polygon points="1500,0 1620,0 1780,1080 1660,1080" fill="url(#dcaDots03b)"/>';
    $s .= dca_speedlines(960, 270, 26, '#ffffff', 0.3);
    $s .= '<polygon points="' . dca_star_path(960, 268, 430, 250, 16)
        . '" fill="#ffffff" stroke="#111118" stroke-width="14"/>';
    $s .= dca_title(960, 258, 'KIMNI UND FALK', 112, '#111118', 'middle');
    $s .= '<text x="960" y="330" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-weight="800" font-size="36" letter-spacing="8" fill="' . DCA_CRIMSON . '">KINO-COMIC #1</text>';
    $s .= '<rect x="380" y="430" width="1160" height="470" fill="#ffffff" stroke="#111118" stroke-width="12"/>';
    $s .= dca_kimni(760, 610, 0.98, true);
    $s .= dca_falk(1180, 620, 0.98, true);
    $s .= '<polygon points="' . dca_star_path(1420, 500, 120, 62, 10)
        . '" fill="#ffd52f" stroke="#111118" stroke-width="8"/>';
    $s .= '<text x="1420" y="516" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-weight="900" font-size="52" fill="#111118">POW!</text>';
    $s .= '<rect x="392" y="446" width="380" height="54" fill="#ffffff" stroke="#111118" stroke-width="6"/>';
    $s .= '<text x="410" y="482" font-family="DejaVu Sans, Arial, sans-serif" font-weight="700" '
        . 'font-size="28" fill="#111118">Issued in CINEHAUS</text>';
    $s .= '<rect x="0" y="948" width="1920" height="132" fill="#0c0e15"/>';
    $s .= dca_footer('Kimni und Falk – Comic Edition', 'POP-ART');
    return $s;
}

/** 04 — Dynamic Comic / Graphic Novel (Self-Promo): blockbuster nights & sound. */
function dca_scene_04(): string
{
    $s = '<defs>' . dca_halftone('dcaDots04', '#3fd0ff', 30, 5) . '</defs>';
    $s .= '<rect width="1920" height="1080" fill="#0d1226"/>';
    $s .= '<polygon points="0,0 760,0 430,1080 0,1080" fill="#141b3a"/>';
    $s .= '<polygon points="1920,0 1420,0 1720,1080 1920,1080" fill="url(#dcaDots04)" opacity="0.5"/>';
    $s .= dca_beam(960, 300, 220, '#bcd9ff', 0.3);
    $s .= dca_screen(560, 110, 800, 330);
    $s .= dca_speedlines(960, 280, 24, '#3fd0ff', 0.22);
    $s .= '<polygon points="' . dca_star_path(1430, 640, 285, 188, 14)
        . '" fill="#ffd52f" stroke="#111118" stroke-width="12"/>';
    $s .= '<text x="1430" y="628" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-weight="900" font-size="48" fill="#111118">BLOCKBUSTER</text>';
    $s .= '<text x="1430" y="682" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-weight="800" font-size="30" letter-spacing="3" fill="#111118">MOVIE NIGHTS</text>';
    $s .= dca_title(96, 600, 'GROSSE LEINWAND.', 78, '#ffffff', 'start');
    $s .= dca_title(96, 686, 'GROSSES GEFÜHL.', 78, '#ffd52f', 'start');
    $s .= '<text x="98" y="742" font-family="DejaVu Sans, Arial, sans-serif" font-size="30" '
        . 'letter-spacing="1" fill="#c9d4f2">4K-Laser · Dolby Atmos · Sesselkomfort</text>';
    $s .= dca_seats('#1a2140', 1, 838, 160, 112);
    $s .= dca_footer('Blockbuster Movie Nights & Sound Experience', 'COMIC');
    return $s;
}

/** 05 — Mixed-Media Hybrid (Brand + Cinema): cartoon duo inside a real lobby. */
function dca_scene_05(): string
{
    $s = '<defs>'
        . '<linearGradient id="dcaLobby" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#171a24"/><stop offset="55%" stop-color="#0c0e15"/>'
        . '<stop offset="100%" stop-color="#05060a"/></linearGradient>'
        . '<linearGradient id="dcaFloor" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#1c2030" stop-opacity="0.9"/>'
        . '<stop offset="100%" stop-color="#05060a" stop-opacity="0"/></linearGradient></defs>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaLobby)"/>';
    $s .= '<rect x="1180" y="130" width="560" height="120" rx="18" fill="#1d2333" stroke="#d4af37" stroke-width="4"/>';
    $s .= '<text x="1460" y="212" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-weight="800" font-size="64" letter-spacing="10" fill="#ffd98a">CINEHAUS</text>';
    $s .= '<ellipse cx="340" cy="300" rx="300" ry="200" fill="#ff8c00" opacity="0.16" filter="url(#dcaBlur28)"/>';
    $s .= '<ellipse cx="1640" cy="640" rx="330" ry="230" fill="#ff2a5f" opacity="0.13" filter="url(#dcaBlur28)"/>';
    $s .= dca_bokeh(55, 26, '#ffd98a', 0.22, 10, 42);
    $s .= '<rect x="0" y="760" width="1920" height="320" fill="url(#dcaFloor)"/>';
    $s .= '<ellipse cx="960" cy="790" rx="620" ry="60" fill="#20263a" opacity="0.5" filter="url(#dcaBlur14)"/>';
    $s .= dca_speech(110, 520, 340, 96, 'Wir sind im Kino!', '#ffffff', DCA_INK, 34, 1);
    $s .= '<polygon points="' . dca_star_path(1520, 390, 130, 70, 10)
        . '" fill="#ffd52f" stroke="#111118" stroke-width="8"/>';
    $s .= '<text x="1520" y="406" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-weight="900" font-size="54" fill="#111118">KINO!</text>';
    $s .= '<circle cx="700" cy="560" r="205" fill="#ffffff"/>';
    $s .= '<circle cx="1210" cy="580" r="195" fill="#ffffff"/>';
    $s .= dca_kimni(700, 540, 1.05, true);
    $s .= dca_falk(1210, 560, 1.05, true);
    $s .= '<rect x="96" y="110" width="660" height="170" rx="20" '
        . 'fill="rgba(9,10,15,0.72)" stroke="#d4af37" stroke-width="3"/>';
    $s .= '<text x="132" y="186" font-family="DejaVu Sans, Arial, sans-serif" font-weight="800" '
        . 'font-size="52" letter-spacing="2" fill="#ffffff">KIMNI UND FALK</text>';
    $s .= '<text x="134" y="240" font-family="DejaVu Sans, Arial, sans-serif" font-size="28" '
        . 'letter-spacing="2" fill="#ffd98a">LIVE AUS DEM FOYER</text>';
    $s .= dca_footer('Mixed-Media Hybrid – Cartoon trifft Kino-Realität', 'HYBRID');
    return $s;
}

/** 06 — Mixed-Media Hybrid (Self-Promo): real audience scene + comic FX overlays. */
function dca_scene_06(): string
{
    $s = '<defs>'
        . '<linearGradient id="dcaAud" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#0e1526"/><stop offset="60%" stop-color="#080a12"/>'
        . '<stop offset="100%" stop-color="#04050a"/></linearGradient>'
        . dca_halftone('dcaDots06', '#3fd0ff', 26, 5) . '</defs>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaAud)"/>';
    $s .= '<ellipse cx="960" cy="260" rx="720" ry="300" fill="#7fb6ff" opacity="0.18" filter="url(#dcaBlur28)"/>';
    $s .= dca_screen(560, 70, 800, 310);
    $s .= dca_beam(960, 380, 260, '#bcd9ff', 0.22);
    mt_srand(66);
    for ($i = 0; $i < 12; $i++) {
        $x = 90 + $i * 155 + mt_rand(-18, 18);
        $y = 690 + ($i % 3) * 70 + mt_rand(-10, 10);
        $r = 58 + mt_rand(0, 14);
        $s .= '<path d="M ' . ($x - $r) . ' ' . ($y + 210) . ' Q ' . $x . ' ' . ($y + 40) . ' ' . $x . ' '
            . ($y + 10) . ' Q ' . ($x + $r) . ' ' . ($y + 40) . ' ' . ($x + $r) . ' ' . ($y + 210)
            . ' Z" fill="#0a0d16"/>';
        $s .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . $r . '" fill="#0a0d16"/>';
        $s .= '<path d="M ' . ($x - $r + 10) . ' ' . ($y - 16) . ' Q ' . $x . ' ' . ($y - $r - 8) . ' '
            . ($x + $r - 10) . ' ' . ($y - 16) . '" fill="none" stroke="#ffd98a" stroke-width="6" opacity="0.65"/>';
    }
    $s .= dca_speedlines(960, 240, 26, '#3fd0ff', 0.3);
    $s .= '<rect x="1420" y="60" width="420" height="420" fill="url(#dcaDots06)" opacity="0.45"/>';
    $s .= dca_badge(96, 560, 'JETZT IM KINO', DCA_CRIMSON, '#ffffff', 36, 66);
    $s .= dca_badge(96, 646, 'SOUND ERLEBEN', '#ffd52f', DCA_INK, 36, 66);
    $s .= dca_badge(96, 732, '4K-LASER', '#ffffff', DCA_INK, 36, 66);
    $s .= dca_title(96, 470, 'GROSSES KINO.', 84, '#ffffff', 'start');
    $s .= dca_title(96, 500, '', 10, '#ffffff', 'start');
    $s .= '<text x="98" y="520" font-family="DejaVu Sans, Arial, sans-serif" font-weight="800" '
        . 'font-size="60" fill="#ffd52f">GANZ NAH.</text>';
    $s .= dca_footer('Kino-Erlebnis – Sound, Bild, Atmosphäre', 'HYBRID');
    return $s;
}

/** 07 — Semi-Realistic Cinematic (Brand): volumetric beams, studio-lit duo. */
function dca_scene_07(): string
{
    $s = '<defs>'
        . '<linearGradient id="dcaCine" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#15161f"/><stop offset="58%" stop-color="#0a0b11"/>'
        . '<stop offset="100%" stop-color="#04050a"/></linearGradient>'
        . '<radialGradient id="dcaWarm" cx="50%" cy="60%" r="55%">'
        . '<stop offset="0%" stop-color="#ffb347" stop-opacity="0.38"/>'
        . '<stop offset="100%" stop-color="#ffb347" stop-opacity="0"/></radialGradient></defs>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaCine)"/>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaWarm)"/>';
    $s .= dca_beam(0, 840, 300, '#ffd98a', 0.26);
    $s .= dca_beam(0, 800, 190, '#fff0c8', 0.18);
    $s .= dca_bokeh(71, 40, '#ffd98a', 0.28, 2, 8);
    $s .= dca_screen(1340, 120, 480, 270, false);
    $s .= '<g opacity="0.96">' . dca_kimni(650, 480, 1.0, true) . dca_falk(1020, 490, 1.0, true) . '</g>';
    $s .= '<ellipse cx="820" cy="770" rx="420" ry="46" fill="#000000" opacity="0.55" filter="url(#dcaBlur14)"/>';
    $s .= '<text x="96" y="300" font-family="Georgia, DejaVu Serif, serif" font-weight="700" '
        . 'font-size="96" letter-spacing="4" fill="#f6e7c1">KIMNI UND FALK</text>';
    $s .= '<text x="100" y="360" font-family="DejaVu Sans, Arial, sans-serif" font-size="32" '
        . 'letter-spacing="6" fill="url(#dcaGold)">EIN FILMABEND DER EXTRAKLASSE</text>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaVignette)"/>';
    $s .= dca_footer('Semi-Realistic Cinematic – Licht, Tiefe, Atmosphäre', 'CINEMATIC');
    return $s;
}

/** 08 — Ultrarealistic (Self-Promo): VIP lounge with plush recliners & snacks. */
function dca_scene_08(): string
{
    $s = '<defs>'
        . '<linearGradient id="dcaVipRoom" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#1a1216"/><stop offset="55%" stop-color="#0d0a0e"/>'
        . '<stop offset="100%" stop-color="#050406"/></linearGradient>'
        . '<linearGradient id="dcaVelvet" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#c0304a"/><stop offset="55%" stop-color="#8a1730"/>'
        . '<stop offset="100%" stop-color="#3d0a16"/></linearGradient>'
        . '<linearGradient id="dcaVelvet2" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#d84362"/><stop offset="55%" stop-color="#96193a"/>'
        . '<stop offset="100%" stop-color="#43101e"/></linearGradient></defs>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaVipRoom)"/>';
    $s .= '<ellipse cx="1240" cy="180" rx="520" ry="220" fill="#8fb4ff" opacity="0.16" filter="url(#dcaBlur28)"/>';
    $s .= dca_screen(930, 70, 640, 250);
    $s .= '<ellipse cx="200" cy="330" rx="140" ry="160" fill="#ff8c00" opacity="0.2" filter="url(#dcaBlur28)"/>';
    $s .= '<ellipse cx="1730" cy="330" rx="140" ry="160" fill="#ff2a5f" opacity="0.18" filter="url(#dcaBlur28)"/>';
    $s .= dca_bokeh(82, 20, '#ffd98a', 0.2, 8, 30);
    // two plush recliners: tall rounded backs + armrests + seat cushions + sheen
    foreach ([[560, 'dcaVelvet'], [1080, 'dcaVelvet2']] as [$x, $grad]) {
        $s .= '<g>'
            . '<rect x="' . ($x - 150) . '" y="430" width="300" height="230" rx="56" fill="url(#' . $grad . ')"/>'
            . '<rect x="' . ($x - 124) . '" y="452" width="248" height="18" rx="9" fill="#ffb3c0" opacity="0.35"/>'
            . '<rect x="' . ($x - 170) . '" y="600" width="340" height="96" rx="42" fill="url(#' . $grad . ')"/>'
            . '<rect x="' . ($x - 170) . '" y="658" width="340" height="32" rx="16" fill="#000000" opacity="0.3"/>'
            . '<rect x="' . ($x - 196) . '" y="556" width="56" height="136" rx="28" fill="url(#' . $grad . ')"/>'
            . '<rect x="' . ($x + 140) . '" y="556" width="56" height="136" rx="28" fill="url(#' . $grad . ')"/>'
            . '<rect x="' . ($x - 112) . '" y="688" width="224" height="26" rx="13" fill="#24070f"/>'
            . '</g>';
    }
    // gourmet snack table foreground with crisp highlights
    $s .= '<ellipse cx="960" cy="920" rx="520" ry="120" fill="#0b0a0d"/>'
        . '<ellipse cx="960" cy="908" rx="500" ry="104" fill="#17151b"/>';
    $s .= '<ellipse cx="820" cy="880" rx="110" ry="44" fill="#2a2530"/>'
        . '<ellipse cx="820" cy="868" rx="98" ry="34" fill="#ffe9a8"/>';
    mt_srand(88);
    for ($i = 0; $i < 13; $i++) {
        $s .= '<circle cx="' . (732 + $i * 14 + mt_rand(-4, 4)) . '" cy="' . (852 - mt_rand(0, 26))
            . '" r="' . mt_rand(13, 19) . '" fill="#fff3c4"/>';
    }
    $s .= '<ellipse cx="1090" cy="866" rx="58" ry="18" fill="#3a1220"/>'
        . '<path d="M 1042 860 L 1138 860 L 1122 760 L 1058 760 Z" fill="#c9782a" opacity="0.92"/>'
        . '<rect x="1052" y="742" width="76" height="18" rx="9" fill="#f2d6a5"/>'
        . '<rect x="1062" y="772" width="14" height="70" rx="7" fill="#ffe9c4" opacity="0.35"/>';
    $s .= '<text x="96" y="190" font-family="DejaVu Sans, Arial, sans-serif" font-weight="800" '
        . 'font-size="88" letter-spacing="6" fill="#ffd98a">VIP LOUNGE</text>';
    $s .= '<text x="98" y="250" font-family="DejaVu Sans, Arial, sans-serif" font-size="32" '
        . 'letter-spacing="3" fill="#e8d9c4">RECLINER-SITZE · TISCH-SERVICE · BAR</text>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaVignette)"/>';
    $s .= dca_footer('Ultrarealistische Lounge-Inszenierung', 'LIFELIKE');
    return $s;
}

/** 09 — Ultrarealistic 35mm Cinema Scene (Brand): shallow depth, film grain. */
function dca_scene_09(): string
{
    $s = '<defs>'
        . '<linearGradient id="dca35" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#241a10"/><stop offset="48%" stop-color="#100c08"/>'
        . '<stop offset="100%" stop-color="#060403"/></linearGradient>'
        . dca_grain('dcaGrain09', 0.07) . '</defs>';
    $s .= '<rect width="1920" height="1080" fill="url(#dca35)"/>';
    $s .= '<ellipse cx="640" cy="330" rx="560" ry="300" fill="#ffb85c" opacity="0.2" filter="url(#dcaBlur28)"/>';
    $s .= dca_screen(120, 96, 760, 380, false);
    $s .= dca_beam(880, 300, 240, '#ffcf9e', 0.2);
    $s .= dca_bokeh(99, 30, '#ffd98a', 0.22, 6, 34);
    $s .= '<g filter="url(#dcaBlur6)" opacity="0.9">' . dca_kimni(1280, 560, 1.15, false)
        . dca_falk(1620, 570, 1.15, true) . '</g>';
    $s .= dca_seats('#0c0907', 1, 880, 190, 150, 20, 0.92);
    $s .= '<rect width="1920" height="1080" fill="url(#dcaGrain09)"/>';
    $s .= '<text x="100" y="640" font-family="Georgia, DejaVu Serif, serif" font-weight="700" '
        . 'font-size="104" letter-spacing="8" fill="#f2e2c4">KIMNI UND FALK</text>';
    $s .= '<text x="104" y="700" font-family="DejaVu Sans, Arial, sans-serif" font-size="30" '
        . 'letter-spacing="8" fill="#c9a86a">EIN ABEND IM KINO · 35MM</text>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaVignette)"/>';
    $s .= dca_footer('35mm Kino-Szene – authentisch & echt', '35MM');
    return $s;
}

/** 10 — Co-Branded Ultrarealistic Flagship: Kimni und Falk × CINEHAUS. */
function dca_scene_10(): string
{
    $s = '<defs>'
        . '<linearGradient id="dcaFlag" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#101218"/><stop offset="58%" stop-color="#0a0b10"/>'
        . '<stop offset="100%" stop-color="#04050a"/></linearGradient>'
        . '<radialGradient id="dcaFlagGold" cx="50%" cy="42%" r="56%">'
        . '<stop offset="0%" stop-color="#ffbf5e" stop-opacity="0.34"/>'
        . '<stop offset="100%" stop-color="#ffbf5e" stop-opacity="0"/></radialGradient>'
        . dca_grain('dcaGrain10', 0.05) . '</defs>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaFlag)"/>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaFlagGold)"/>';
    $s .= dca_beam(960, 500, 320, '#ffd98a', 0.2);
    $s .= dca_screen(660, 120, 600, 240);
    $s .= dca_seats('#150f14', 2, 830, 170, 130, 24, 0.95);
    $s .= dca_bokeh(101, 26, '#ffd98a', 0.2, 6, 26);
    $s .= '<rect x="60" y="60" width="1800" height="856" fill="none" '
        . 'stroke="#d4af37" stroke-width="3" opacity="0.85"/>';
    $s .= '<rect x="74" y="74" width="1772" height="828" fill="none" stroke="#d4af37" stroke-width="1" opacity="0.5"/>';
    $s .= dca_badge(855, 88, 'FLAGSHIP', '#ffd52f', DCA_INK, 26, 48);
    $s .= '<text x="960" y="470" text-anchor="middle" font-family="Georgia, DejaVu Serif, serif" '
        . 'font-weight="700" font-size="128" letter-spacing="6" fill="url(#dcaGold)">KIMNI UND FALK</text>';
    $s .= '<text x="960" y="556" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-weight="800" font-size="46" letter-spacing="10" fill="#c9a86a">× CINEHAUS</text>';
    $s .= '<rect x="700" y="602" width="520" height="3" fill="url(#dcaBrand)"/>';
    $s .= '<text x="960" y="672" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-size="34" letter-spacing="6" fill="#efe3c8">GEMEINSAM GROSSES KINO</text>';
    $s .= '<text x="960" y="742" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-size="26" letter-spacing="2" fill="#9aa3b5">4K-Laser · Dolby Atmos · VIP-Lounge · CineClub</text>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaGrain10)"/>';
    $s .= '<rect width="1920" height="1080" fill="url(#dcaVignette)"/>';
    $s .= dca_footer('Co-Branded Ultrarealistic Flagship', '8K');
    return $s;
}
