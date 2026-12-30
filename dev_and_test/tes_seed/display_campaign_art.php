<?php

/**
 * Display campaign art library (Rev. 108) — deterministic SVG primitives for the
 * 10 "Kimni und Falk" + cinema self-promotion display ads (1920×1080, 16:9).
 *
 * Used by dev_and_test/tes_seed/display_campaign_scenes.php + seed_display_campaign.php.
 * All functions return SVG fragments; output must be deterministic (fixed seeds).
 */

declare(strict_types=1);

const DCA_W = 1920;
const DCA_H = 1080;
const DCA_INK = '#111118';
const DCA_GOLD = '#d4af37';
const DCA_CRIMSON = '#ff2a5f';
const DCA_AMBER = '#ff8c00';

/** XML-escape a text value. */
function dca_esc(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/** Star/burst path (5+ points) around a centre. */
function dca_star_path(float $cx, float $cy, float $rOuter, float $rInner, int $points = 5, float $rot = -90): string
{
    $pts = [];
    $n = $points * 2;
    for ($i = 0; $i < $n; $i++) {
        $r = $i % 2 === 0 ? $rOuter : $rInner;
        $a = deg2rad($rot + $i * (360 / $n));
        $pts[] = round($cx + $r * cos($a), 1) . ',' . round($cy + $r * sin($a), 1);
    }
    return implode(' ', $pts);
}

/** Halftone-dot pattern definition (userSpaceOnUse). */
function dca_halftone(string $id, string $color, int $step = 26, float $r = 5.5): string
{
    return '<pattern id="' . $id . '" width="' . $step . '" height="' . $step . '" patternUnits="userSpaceOnUse">'
        . '<circle cx="' . ($step / 2) . '" cy="' . ($step / 2) . '" r="' . $r . '" fill="' . $color . '"/></pattern>';
}

/** Film-grain noise pattern (deterministic tiny dots). */
function dca_grain(string $id = 'grain', float $op = 0.08): string
{
    mt_srand(108);
    $dots = '';
    for ($i = 0; $i < 140; $i++) {
        $x = mt_rand(0, 190); $y = mt_rand(0, 190); $r = mt_rand(0, 100) / 160;
        $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . round($r, 2) . '" fill="#ffffff" opacity="'
            . round($op + mt_rand(0, 40) / 400, 3) . '"/>';
    }
    return '<pattern id="' . $id . '" width="190" height="190" patternUnits="userSpaceOnUse">' . $dots . '</pattern>';
}

/** Common defs: brand gradients + soft blur filters. */
function dca_defs(string $extra = ''): string
{
    return '<defs>'
        . '<linearGradient id="dcaBrand" x1="0" y1="0" x2="1" y2="0">'
        . '<stop offset="0%" stop-color="' . DCA_CRIMSON . '"/><stop offset="100%" stop-color="' . DCA_AMBER . '"/>'
        . '</linearGradient>'
        . '<linearGradient id="dcaGold" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#ffe9a8"/><stop offset="55%" stop-color="' . DCA_GOLD . '"/>'
        . '<stop offset="100%" stop-color="#8a6a1c"/></linearGradient>'
        . '<linearGradient id="dcaScrim" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="#000000" stop-opacity="0.42"/>'
        . '<stop offset="42%" stop-color="#000000" stop-opacity="0"/>'
        . '<stop offset="78%" stop-color="#000000" stop-opacity="0"/>'
        . '<stop offset="100%" stop-color="#000000" stop-opacity="0.58"/></linearGradient>'
        . '<radialGradient id="dcaVignette" cx="50%" cy="46%" r="72%">'
        . '<stop offset="62%" stop-color="#000000" stop-opacity="0"/>'
        . '<stop offset="100%" stop-color="#000000" stop-opacity="0.52"/></radialGradient>'
        . '<filter id="dcaBlur6"><feGaussianBlur stdDeviation="6"/></filter>'
        . '<filter id="dcaBlur14"><feGaussianBlur stdDeviation="14"/></filter>'
        . '<filter id="dcaBlur28"><feGaussianBlur stdDeviation="28"/></filter>'
        . $extra . '</defs>';
}

/** Rounded badge pill with centered text (width grows with text length). */
function dca_badge(float $x, float $y, string $text, string $bg = DCA_CRIMSON, string $fg = '#ffffff',
    float $fs = 30, float $h = 58): string
{
    $w = 44 + mb_strlen($text) * $fs * 0.80;
    return '<g transform="translate(' . $x . ',' . $y . ')">'
        . '<rect width="' . round($w) . '" height="' . $h . '" rx="' . round($h / 2) . '" fill="' . $bg . '"/>'
        . '<text x="' . round($w / 2) . '" y="' . round($h / 2 + $fs * 0.36) . '" text-anchor="middle" '
        . 'font-family="DejaVu Sans, Arial, sans-serif" font-weight="700" font-size="' . $fs . '" '
        . 'letter-spacing="2" fill="' . $fg . '">' . dca_esc($text) . '</text></g>';
}

/** Speech bubble with tail (comic style). */
function dca_speech(float $x, float $y, float $w, float $h, string $text, string $bg = '#ffffff',
    string $fg = DCA_INK, float $fs = 34, float $tail = 1): string
{
    $tx = $tail >= 0 ? $x + $w * 0.28 : $x + $w * 0.72;
    $tailSvg = $tail >= 0
        ? $tx . ',' . ($y + $h - 2) . ' ' . ($tx + 44) . ',' . ($y + $h + 36) . ' ' . ($tx + 58) . ',' . ($y + $h - 2)
        : $tx . ',' . ($y + $h - 2) . ' ' . ($tx - 44) . ',' . ($y + $h + 36) . ' ' . ($tx - 58) . ',' . ($y + $h - 2);
    return '<g><rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="30" fill="' . $bg
        . '" stroke="' . DCA_INK . '" stroke-width="6"/>'
        . '<polygon points="' . $tailSvg . '" fill="' . $bg . '" stroke="' . DCA_INK . '" stroke-width="6"/>'
        . '<text x="' . ($x + $w / 2) . '" y="' . ($y + $h / 2 + $fs * 0.36) . '" text-anchor="middle" '
        . 'font-family="DejaVu Sans, Arial, sans-serif" font-weight="800" font-size="' . $fs . '" fill="' . $fg
        . '">' . dca_esc($text) . '</text></g>';
}

/** Radiating speed lines around a centre. */
function dca_speedlines(float $cx, float $cy, int $n, string $color, float $op = 0.35, float $rOut = 1600): string
{
    $out = '<g opacity="' . $op . '">';
    for ($i = 0; $i < $n; $i++) {
        $a = deg2rad($i * (360 / $n) + 7);
        $w = deg2rad(1.1);
        $x1 = $cx + 240 * cos($a - $w); $y1 = $cy + 240 * sin($a - $w);
        $x2 = $cx + $rOut * cos($a); $y2 = $cy + $rOut * sin($a);
        $x3 = $cx + 240 * cos($a + $w); $y3 = $cy + 240 * sin($a + $w);
        $out .= '<polygon points="' . round($x1) . ',' . round($y1) . ' ' . round($x2) . ',' . round($y2) . ' '
            . round($x3) . ',' . round($y3) . '" fill="' . $color . '"/>';
    }
    return $out . '</g>';
}

/** Soft bokeh circles (deterministic). */
function dca_bokeh(int $seed, int $count, string $color, float $op = 0.18, int $minR = 8, int $maxR = 46): string
{
    mt_srand($seed);
    $out = '<g filter="url(#dcaBlur6)">';
    for ($i = 0; $i < $count; $i++) {
        $out .= '<circle cx="' . mt_rand(0, DCA_W) . '" cy="' . mt_rand(0, DCA_H) . '" r="'
            . mt_rand($minR, $maxR) . '" fill="' . $color . '" opacity="' . round($op * mt_rand(5, 10) / 10, 2) . '"/>';
    }
    return $out . '</g>';
}

/** Bottom brand footer strip: wordmark + claim + gold hairline. */
function dca_footer(string $claim, string $badge = ''): string
{
    $svg = '<rect x="96" y="962" width="1728" height="4" fill="url(#dcaBrand)"/>'
        . '<text x="96" y="1032" font-family="DejaVu Sans, Arial, sans-serif" font-weight="800" '
        . 'font-size="42" letter-spacing="6" fill="' . DCA_GOLD . '">CINEHAUS</text>'
        . '<text x="410" y="1030" font-family="DejaVu Sans, Arial, sans-serif" font-size="26" '
        . 'letter-spacing="1" fill="#c9cfdd">' . dca_esc($claim) . '</text>';
    if ($badge !== '') {
        $svg .= dca_badge(1520, 986, $badge, 'rgba(212,175,55,0.18)', DCA_GOLD, 22, 44);
    }
    return $svg;
}

/** Title text with soft drop shadow. */
function dca_title(float $x, float $y, string $text, float $fs, string $fill = '#ffffff',
    string $anchor = 'start', string $family = 'DejaVu Sans, Arial, sans-serif', float $ls = 2): string
{
    return '<text x="' . $x . '" y="' . $y . '" text-anchor="' . $anchor . '" font-family="' . $family
        . '" font-weight="800" font-size="' . $fs . '" letter-spacing="' . $ls . '" fill="' . $fill
        . '" stroke="' . DCA_INK . '" stroke-width="' . round($fs / 9, 1) . '" paint-order="stroke">'
        . dca_esc($text) . '</text>';
}

/** Cartoon mascot KIMNI (girl with pink buns + bow). Local head centre (0,0), ~260 tall. */
function dca_kimni(float $cx, float $cy, float $s = 1.0, bool $wave = true): string
{
    $ink = DCA_INK;
    $skin = '#ffd9b8';
    $hair = '#ff5a8a';
    $dress = '#ff8c42';
    $armL = $wave
        ? '<path d="M -46 86 Q -104 52 -98 -10" fill="none" stroke="' . $ink . '" stroke-width="12" '
            . 'stroke-linecap="round"/>'
        : '';
    $waveHand = $wave
        ? '<circle cx="-98" cy="-16" r="17" fill="' . $skin . '" stroke="' . $ink . '" stroke-width="7"/>'
        : '';
    return '<g transform="translate(' . $cx . ',' . $cy . ') scale(' . $s . ')">'
        . '<line x1="-20" y1="150" x2="-24" y2="208" stroke="' . $ink . '" stroke-width="16" stroke-linecap="round"/>'
        . '<line x1="20" y1="150" x2="24" y2="208" stroke="' . $ink . '" stroke-width="16" stroke-linecap="round"/>'
        . '<ellipse cx="-30" cy="216" rx="26" ry="13" fill="' . DCA_CRIMSON . '" stroke="' . $ink
        . '" stroke-width="7"/>'
        . '<ellipse cx="30" cy="216" rx="26" ry="13" fill="' . DCA_CRIMSON . '" stroke="' . $ink
        . '" stroke-width="7"/>'
        . '<path d="M -44 62 Q 0 46 44 62 L 66 152 Q 0 176 -66 152 Z" fill="' . $dress
        . '" stroke="' . $ink . '" stroke-width="8" stroke-linejoin="round"/>'
        . '<path d="M -10 84 L 10 84 L 16 110 L -16 110 Z" fill="#ffe9a8" stroke="' . $ink . '" stroke-width="5"/>'
        . $armL
        . '<path d="M 46 86 Q 92 78 100 44" fill="none" stroke="' . $ink . '" stroke-width="12" '
        . 'stroke-linecap="round"/>'
        . '<circle cx="102" cy="38" r="16" fill="' . $skin . '" stroke="' . $ink . '" stroke-width="7"/>'
        . $waveHand
        . '<circle cx="0" cy="0" r="54" fill="' . $skin . '" stroke="' . $ink . '" stroke-width="8"/>'
        . '<circle cx="-52" cy="-54" r="23" fill="' . $hair . '" stroke="' . $ink . '" stroke-width="8"/>'
        . '<circle cx="52" cy="-54" r="23" fill="' . $hair . '" stroke="' . $ink . '" stroke-width="8"/>'
        . '<path d="M -50 -22 Q 0 -66 50 -22 Q 40 -2 0 -14 Q -40 -2 -50 -22 Z" fill="' . $hair
        . '" stroke="' . $ink . '" stroke-width="8" stroke-linejoin="round"/>'
        . '<polygon points="0,-62 -26,-78 -26,-46" fill="#ffd23f" stroke="' . $ink . '" stroke-width="6"/>'
        . '<polygon points="0,-62 26,-78 26,-46" fill="#ffd23f" stroke="' . $ink . '" stroke-width="6"/>'
        . '<circle cx="0" cy="-62" r="9" fill="#ffe98a" stroke="' . $ink . '" stroke-width="5"/>'
        . '<circle cx="-20" cy="-2" r="7.5" fill="' . $ink . '"/><circle cx="20" cy="-2" r="7.5" fill="' . $ink . '"/>'
        . '<circle cx="-17.5" cy="-4.5" r="2.6" fill="#ffffff"/><circle cx="22.5" cy="-4.5" r="2.6" fill="#ffffff"/>'
        . '<path d="M -15 18 Q 0 36 15 18" fill="none" stroke="' . $ink . '" stroke-width="6" stroke-linecap="round"/>'
        . '<ellipse cx="-33" cy="14" rx="9" ry="5.5" fill="#ff9aa2" opacity="0.85"/>'
        . '<ellipse cx="33" cy="14" rx="9" ry="5.5" fill="#ff9aa2" opacity="0.85"/>'
        . '</g>';
}

/** Cartoon mascot FALK (boy with teal cap). Local head centre (0,0), ~260 tall. */
function dca_falk(float $cx, float $cy, float $s = 1.0, bool $popcorn = false): string
{
    $ink = DCA_INK;
    $skin = '#f2c9a0';
    $shirt = '#2f9fe0';
    $prop = $popcorn
        ? '<g transform="translate(96,84) scale(0.42)">' . dca_popcorn(0, -18, 1.0, false) . '</g>'
        : '';
    return '<g transform="translate(' . $cx . ',' . $cy . ') scale(' . $s . ')">'
        . '<line x1="-20" y1="150" x2="-24" y2="208" stroke="' . $ink . '" stroke-width="16" stroke-linecap="round"/>'
        . '<line x1="20" y1="150" x2="24" y2="208" stroke="' . $ink . '" stroke-width="16" stroke-linecap="round"/>'
        . '<ellipse cx="-30" cy="216" rx="26" ry="13" fill="#2f9fe0" stroke="' . $ink . '" stroke-width="7"/>'
        . '<ellipse cx="30" cy="216" rx="26" ry="13" fill="#2f9fe0" stroke="' . $ink . '" stroke-width="7"/>'
        . '<path d="M -46 60 Q 0 44 46 60 L 52 150 Q 0 168 -52 150 Z" fill="' . $shirt
        . '" stroke="' . $ink . '" stroke-width="8" stroke-linejoin="round"/>'
        . '<text x="0" y="122" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" '
        . 'font-weight="800" font-size="30" fill="#ffffff">K&amp;F</text>'
        . '<path d="M -46 82 Q -92 96 -100 60" fill="none" stroke="' . $ink . '" stroke-width="12" '
        . 'stroke-linecap="round"/>'
        . '<circle cx="-102" cy="54" r="15" fill="' . $skin . '" stroke="' . $ink . '" stroke-width="7"/>'
        . '<path d="M 46 84 Q 94 84 100 60" fill="none" stroke="' . $ink . '" stroke-width="12" '
        . 'stroke-linecap="round"/>'
        . $prop
        . '<circle cx="0" cy="0" r="52" fill="' . $skin . '" stroke="' . $ink . '" stroke-width="8"/>'
        . '<path d="M -52 -16 Q -50 -62 0 -64 Q 50 -62 52 -16 Q 0 -34 -52 -16 Z" fill="' . $shirt
        . '" stroke="' . $ink . '" stroke-width="8" stroke-linejoin="round"/>'
        . '<path d="M 30 -32 Q 84 -36 96 -16 Q 70 -8 34 -14 Z" fill="' . $shirt . '" stroke="' . $ink
        . '" stroke-width="7" stroke-linejoin="round"/>'
        . '<circle cx="0" cy="-62" r="8" fill="#ffd23f" stroke="' . $ink . '" stroke-width="5"/>'
        . '<circle cx="-20" cy="2" r="7.5" fill="' . $ink . '"/><circle cx="20" cy="2" r="7.5" fill="' . $ink . '"/>'
        . '<circle cx="-17.5" cy="-0.5" r="2.6" fill="#ffffff"/><circle cx="22.5" cy="-0.5" r="2.6" fill="#ffffff"/>'
        . '<path d="M -16 24 Q 0 46 16 24 Q 0 32 -16 24 Z" fill="#7a1f2b" stroke="' . $ink . '" stroke-width="5"/>'
        . '<ellipse cx="-33" cy="18" rx="8" ry="5" fill="#ff9aa2" opacity="0.7"/>'
        . '<ellipse cx="33" cy="18" rx="8" ry="5" fill="#ff9aa2" opacity="0.7"/>'
        . '</g>';
}

/** Cartoon popcorn bucket, local origin at bucket centre. */
function dca_popcorn(float $cx, float $cy, float $s = 1.0, bool $face = false): string
{
    $ink = DCA_INK;
    $bumps = '';
    mt_srand(42);
    for ($i = 0; $i < 11; $i++) {
        $bx = -66 + $i * 13 + mt_rand(-3, 3);
        $by = -78 - mt_rand(0, 26);
        $bumps .= '<circle cx="' . $bx . '" cy="' . $by . '" r="17" fill="#fff3c4" stroke="' . $ink
            . '" stroke-width="6"/>';
    }
    $f = $face
        ? '<circle cx="-20" cy="6" r="6.5" fill="' . $ink . '"/><circle cx="20" cy="6" r="6.5" fill="' . $ink . '"/>'
            . '<path d="M -14 28 Q 0 42 14 28" fill="none" stroke="' . $ink
            . '" stroke-width="5" stroke-linecap="round"/>'
        : '';
    return '<g transform="translate(' . $cx . ',' . $cy . ') scale(' . $s . ')">'
        . $bumps
        . '<path d="M -74 -50 L 74 -50 L 52 78 Q 0 88 -52 78 Z" fill="#ffffff" stroke="' . $ink
        . '" stroke-width="8" stroke-linejoin="round"/>'
        . '<path d="M -64 -48 L -42 -48 L -30 78 L -50 76 Z" fill="' . DCA_CRIMSON . '"/>'
        . '<path d="M -14 -48 L 8 -48 L 10 82 L -12 82 Z" fill="' . DCA_CRIMSON . '"/>'
        . '<path d="M 36 -48 L 58 -48 L 42 78 L 20 82 Z" fill="' . DCA_CRIMSON . '"/>'
        . '<path d="M -74 -50 L 74 -50 L 52 78 Q 0 88 -52 78 Z" fill="none" stroke="' . $ink
        . '" stroke-width="8" stroke-linejoin="round"/>'
        . '<rect x="-80" y="-58" width="160" height="16" rx="8" fill="#ffe9a8" stroke="' . $ink . '" stroke-width="6"/>'
        . $f . '</g>';
}

/** Cartoon drink cup with straw. */
function dca_cup(float $cx, float $cy, float $s = 1.0): string
{
    $ink = DCA_INK;
    return '<g transform="translate(' . $cx . ',' . $cy . ') scale(' . $s . ')">'
        . '<line x1="18" y1="-84" x2="34" y2="-152" stroke="' . $ink . '" stroke-width="12" stroke-linecap="round"/>'
        . '<path d="M -56 -68 L 56 -68 L 40 72 Q 0 82 -40 72 Z" fill="url(#dcaBrand)" stroke="' . $ink
        . '" stroke-width="8" stroke-linejoin="round"/>'
        . '<rect x="-62" y="-84" width="124" height="18" rx="9" fill="#ffffff" stroke="' . $ink . '" stroke-width="6"/>'
        . '<circle cx="-24" cy="54" r="7" fill="#ffffff" opacity="0.5"/>'
        . '<circle cx="-10" cy="40" r="5" fill="#ffffff" opacity="0.5"/>'
        . '</g>';
}

/** Film-strip band across the full width. */
function dca_filmstrip(float $y, float $h = 64, string $fill = '#0b0c12'): string
{
    $holes = '';
    for ($x = 14; $x < DCA_W; $x += 56) {
        $holes .= '<rect x="' . $x . '" y="' . ($y + 10)
            . '" width="26" height="14" rx="4" fill="#f4f4f4" opacity="0.9"/>'
            . '<rect x="' . $x . '" y="' . ($y + $h - 24)
            . '" width="26" height="14" rx="4" fill="#f4f4f4" opacity="0.9"/>';
    }
    return '<g><rect x="0" y="' . $y . '" width="' . DCA_W . '" height="' . $h . '" fill="' . $fill . '"/>'
        . $holes . '</g>';
}

/** Row(s) of cinema seat silhouettes (rounded backs). */
function dca_seats(string $color, int $rows = 2, float $y0 = 850, float $w = 150, float $h = 130,
    float $gap = 26, float $op = 1.0): string
{
    $out = '<g fill="' . $color . '" opacity="' . $op . '">';
    $perRow = (int)ceil((DCA_W + $w) / ($w + $gap));
    for ($r = 0; $r < $rows; $r++) {
        $yy = $y0 + $r * ($h * 0.62);
        $off = $r % 2 === 0 ? -$w * 0.45 : -$w * 0.9;
        for ($i = 0; $i < $perRow; $i++) {
            $x = $off + $i * ($w + $gap);
            $out .= '<path d="M ' . round($x) . ' ' . round($yy + $h) . ' L ' . round($x) . ' ' . round($yy + 34)
                . ' Q ' . round($x) . ' ' . round($yy) . ' ' . round($x + 34) . ' ' . round($yy)
                . ' L ' . round($x + $w - 34) . ' ' . round($yy) . ' Q ' . round($x + $w) . ' ' . round($yy)
                . ' ' . round($x + $w) . ' ' . round($yy + 34) . ' L ' . round($x + $w) . ' ' . round($yy + $h)
                . ' Z"/>';
        }
    }
    return $out . '</g>';
}

/** Cinema screen with luminous gradient + halo. */
function dca_screen(float $x, float $y, float $w, float $h, bool $glow = true): string
{
    $svg = $glow
        ? '<rect x="' . ($x - 26) . '" y="' . ($y - 20) . '" width="' . ($w + 52) . '" height="' . ($h + 44)
            . '" rx="26" fill="#cfe6ff" opacity="0.22" filter="url(#dcaBlur14)"/>'
        : '';
    return $svg . '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="12" '
        . 'fill="#eaf4ff"/>'
        . '<rect x="' . ($x + 12) . '" y="' . ($y + 12) . '" width="' . ($w - 24) . '" height="' . ($h - 24)
        . '" rx="6" fill="#bfe0ff" opacity="0.55"/>';
}

/** Projector light beam from point (x,y) to the right side (narrow -> wide fan). */
function dca_beam(float $x, float $y, float $spread, string $color = '#ffd98a', float $op = 0.22): string
{
    return '<g opacity="' . $op . '" filter="url(#dcaBlur14)">'
        . '<polygon points="' . $x . ',' . $y . ' ' . ($x + 1400) . ',' . ($y - $spread) . ' '
        . ($x + 1400) . ',' . ($y + $spread) . '" fill="' . $color . '"/>'
        . '</g>';
}
