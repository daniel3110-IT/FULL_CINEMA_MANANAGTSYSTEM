<?php

/**
 * Deterministic cinema poster generator (Rev. 105).
 *
 * Writes a unique, genre-themed 2:3 SVG poster for EVERY film without a real
 * poster (`<slug>_original.*`): media/movies/placeholderposter/<slug>_poster.svg —
 * exact path read by includes/poster.php::poster_pfad() (step 2b).
 *
 * Deterministic: palette/motifs derive from genre + film id + title only
 * (no RNG, no clock) → identical bytes on re-run (idempotent). Optional raster
 * fallback via rsvg-convert/convert when present (best effort, never required).
 *
 * Usage:  php app/tools/generate_posters.php [--offline]
 *         --offline: skip the DB and read the seed films from app/sql/cinehausdb.sql
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php app/tools/generate_posters.php\n");
}

require_once __DIR__ . '/../includes/poster.php';

/** @return list<array{id:int,title:string,genre:string,year:string}> */
function poster_cli_films(bool $offline): array
{
    $films = [];
    if (!$offline) {
        try {
            require_once __DIR__ . '/../db.php';
            $res = pdo()->query(
                'SELECT film_id, title, genre, premiere_date FROM films ORDER BY film_id'
            );
            while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
                $films[] = [
                    'id'    => (int)$row['film_id'],
                    'title' => (string)$row['title'],
                    'genre' => (string)$row['genre'],
                    'year'  => substr((string)($row['premiere_date'] ?? ''), 0, 4),
                ];
            }
        } catch (Throwable) {
            $films = [];
        }
    }
    if ($films !== []) {
        return $films;
    }
    // Offline fallback: seed tuples from the schema file (id, 'title', 'genre').
    $sql = (string)@file_get_contents(__DIR__ . '/../sql/cinehausdb.sql');
    if (preg_match_all("/^\\((\\d+),\\s*'((?:[^'\\\\]|\\\\.)*)',\\s*'((?:[^'\\\\]|\\\\.)*)'/m", $sql, $m, PREG_SET_ORDER)) {
        foreach ($m as $row) {
            $films[] = [
                'id'    => (int)$row[1],
                'title' => stripslashes($row[2]),
                'genre' => stripslashes($row[3]),
                'year'  => '',
            ];
        }
    }
    return $films;
}

/** @return array{bg1:string,bg2:string,accent:string,ink:string,family:string} */
function poster_palette(string $genre): array
{
    $g = mb_strtolower($genre);
    $families = [
        'horror'    => ['#0a0506', '#2a0508', '#e11d48', '#ffe9ee', 'horror'],
        'sci-fi'    => ['#05081c', '#15265e', '#7fb2ff', '#eaf2ff', 'scifi'],
        'thriller'  => ['#0b0b0f', '#2a1d2e', '#ff5d73', '#f3eef5', 'thriller'],
        'action'    => ['#1a0c02', '#5a2408', '#ffb02e', '#fff4e0', 'action'],
        'krimi'     => ['#101014', '#2b2b3a', '#ffb02e', '#f3f1ea', 'thriller'],
        'komödie'   => ['#241318', '#5b2740', '#ffc857', '#fff2df', 'family'],
        'animation' => ['#101a3c', '#3a2a6c', '#7cf2c4', '#f4fbff', 'family'],
        'familie'   => ['#10223c', '#27406c', '#ffd166', '#f7fbff', 'family'],
        'fantasy'   => ['#120a22', '#3d1b46', '#e8c15a', '#fff5e2', 'classic'],
        'abenteuer' => ['#0c1a18', '#1e4a3c', '#e8c15a', '#f3fff8', 'scifi'],
        'drama'     => ['#1a120b', '#4a2f18', '#e8c15a', '#fff4e4', 'drama'],
        'klassiker' => ['#1b1408', '#4a370f', '#e8c15a', '#fff3d6', 'classic'],
        'classic'   => ['#1b1408', '#4a370f', '#e8c15a', '#fff3d6', 'classic'],
    ];
    foreach ($families as $needle => $pal) {
        if (str_contains($g, $needle)) {
            return [
                'bg1' => $pal[0], 'bg2' => $pal[1], 'accent' => $pal[2],
                'ink' => $pal[3], 'family' => $pal[4],
            ];
        }
    }
    return [
        'bg1' => '#0b0a10', 'bg2' => '#2b0f18', 'accent' => '#ffb02e',
        'ink' => '#fff7ea', 'family' => 'brand',
    ];
}

/** Deterministic vector composition per genre family (400×600 safe area). */
function poster_art(string $family, string $accent, int $seedId): string
{
    $s = $seedId % 7;
    switch ($family) {
        case 'scifi':
            return '<circle cx="200" cy="230" r="120" fill="' . $accent . '" opacity="0.28"/>'
                . '<ellipse cx="200" cy="238" rx="168" ry="40" fill="none" stroke="#eaf2ff" stroke-width="5" opacity="0.6"/>'
                . '<circle cx="' . (90 + $s * 12) . '" cy="90" r="3" fill="#eaf2ff"/>'
                . '<circle cx="320" cy="130" r="2.5" fill="#eaf2ff"/>'
                . '<circle cx="140" cy="60" r="2" fill="#eaf2ff"/><circle cx="350" cy="300" r="3" fill="#eaf2ff"/>'
                . '<path d="M 40 420 L 360 360" stroke="' . $accent . '" stroke-width="4" opacity="0.5"/>';
        case 'horror':
            return '<circle cx="200" cy="200" r="95" fill="' . $accent . '" opacity="0.35"/>'
                . '<path d="M 40 100 L 160 450 L 110 460 Z" fill="' . $accent . '" opacity="0.55"/>'
                . '<path d="M 360 80 L 250 460 L 300 470 Z" fill="#000000" opacity="0.55"/>'
                . '<path d="M 60 470 L 340 430" stroke="' . $accent . '" stroke-width="5" opacity="0.7"/>';
        case 'thriller':
            return '<path d="M 40 420 L 230 70 L 300 80 L 120 440 Z" fill="' . $accent . '" opacity="0.4"/>'
                . '<path d="M 200 460 L 380 120 L 420 130 L 260 470 Z" fill="' . $accent . '" opacity="0.22"/>'
                . '<rect x="40" y="60" width="320" height="3" fill="' . $accent . '" opacity="0.6"/>';
        case 'action':
            return '<polygon points="40,460 210,60 250,60 120,460" fill="' . $accent . '" opacity="0.5"/>'
                . '<polygon points="230,460 360,120 396,140 300,460" fill="' . $accent . '" opacity="0.3"/>'
                . '<circle cx="' . (300 - $s * 10) . '" cy="120" r="40" fill="' . $accent . '" opacity="0.5"/>';
        case 'drama':
            return '<circle cx="200" cy="330" r="130" fill="' . $accent . '" opacity="0.35"/>'
                . '<path d="M 40 380 Q 200 300 360 380 L 360 460 L 40 460 Z" fill="#ffffff" opacity="0.08"/>'
                . '<path d="M 40 400 Q 200 330 360 400" fill="none" stroke="' . $accent . '" stroke-width="3" opacity="0.6"/>';
        case 'family':
            return '<circle cx="120" cy="140" r="46" fill="' . $accent . '" opacity="0.55"/>'
                . '<circle cx="290" cy="110" r="34" fill="#7cf2c4" opacity="0.55"/>'
                . '<circle cx="210" cy="250" r="70" fill="' . $accent . '" opacity="0.3"/>'
                . '<circle cx="320" cy="330" r="28" fill="#ff6f91" opacity="0.5"/>'
                . '<path d="M 70 400 Q 200 340 330 400" fill="none" stroke="#ffffff" stroke-width="4" opacity="0.25"/>';
        case 'classic':
            return '<path d="M 60 460 L 60 220 Q 200 80 340 220 L 340 460" fill="none" stroke="'
                . $accent . '" stroke-width="6" opacity="0.7"/>'
                . '<path d="M 100 460 L 100 250 Q 200 150 300 250 L 300 460" fill="' . $accent . '" opacity="0.18"/>'
                . '<circle cx="200" cy="210" r="34" fill="' . $accent . '" opacity="0.6"/>';
        default:
            return '<rect x="30" y="60" width="340" height="410" fill="none" stroke="'
                . $accent . '" stroke-width="4" opacity="0.5"/>'
                . '<rect x="48" y="60" width="10" height="410" fill="' . $accent . '" opacity="0.35"/>'
                . '<rect x="342" y="60" width="10" height="410" fill="' . $accent . '" opacity="0.35"/>'
                . '<circle cx="200" cy="230" r="105" fill="' . $accent . '" opacity="0.25"/>';
    }
}

/** Auto-fit title typography (max 2 lines, shrinks as the title grows). */
function poster_title_svg(string $title, string $ink): string
{
    $clean = trim($title);
    if (mb_strlen($clean) <= 22) {
        $lines = [$clean];
        $size = 35;
    } else {
        $words = preg_split('/\s+/', $clean) ?: [];
        $lineA = '';
        $lineB = '';
        foreach ($words as $w) {
            if ($lineB === '' && mb_strlen(trim($lineA . ' ' . $w)) <= 20) {
                $lineA = trim($lineA . ' ' . $w);
            } else {
                $lineB = trim($lineB . ' ' . $w);
            }
        }
        $lines = $lineB === '' ? [$lineA] : [$lineA, mb_strimwidth($lineB, 0, 26, '…')];
        $size = $lines === [$lineA] ? 30 : 26;
    }
    $y = count($lines) === 1 ? 478 : 452;
    $svg = '';
    foreach ($lines as $i => $line) {
        $svg .= '<text x="200" y="' . ($y + $i * ($size + 8)) . '" text-anchor="middle" '
            . 'font-family="Georgia, \'Times New Roman\', serif" font-weight="700" font-size="'
            . $size . '" fill="' . $ink . '" letter-spacing="1">'
            . htmlspecialchars($line, ENT_XML1) . '</text>';
    }
    return $svg;
}

/** Full 2:3 poster SVG (400×600 viewBox) for one film. */
function poster_svg(array $film): string
{
    $pal = poster_palette($film['genre']);
    $title = (string)$film['title'];
    $shortGenre = trim(explode(',', (string)$film['genre'])[0] ?? '');
    $meta = strtoupper(trim($shortGenre . ' ' . ($film['year'] !== '' ? '· ' . $film['year'] : '')));
    $meta = preg_replace('/\s+/', ' ', $meta) ?? $meta;
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 600" width="400" height="600" '
        . 'role="img" aria-label="Poster: ' . htmlspecialchars($title, ENT_XML1) . '">' . "\n"
        . '  <defs><linearGradient id="bg" x1="0" y1="0" x2="0.6" y2="1">'
        . '<stop offset="0" stop-color="' . $pal['bg2'] . '"/>'
        . '<stop offset="1" stop-color="' . $pal['bg1'] . '"/>'
        . '</linearGradient></defs>' . "\n"
        . '  <rect width="400" height="600" fill="url(#bg)"/>' . "\n"
        . '  <rect x="14" y="14" width="372" height="572" rx="10" fill="none" stroke="'
        . $pal['accent'] . '" stroke-width="1.5" opacity="0.55"/>' . "\n"
        . '  <g>' . poster_art($pal['family'], $pal['accent'], (int)$film['id']) . '</g>' . "\n"
        . '  <rect x="14" y="430" width="372" height="156" fill="' . $pal['bg1'] . '" opacity="0.78"/>' . "\n"
        . '  ' . poster_title_svg($title, $pal['ink']) . "\n"
        . '  <text x="200" y="536" text-anchor="middle" font-family="Verdana, Arial, sans-serif" '
        . 'font-size="13" letter-spacing="3" fill="' . $pal['accent'] . '">'
        . htmlspecialchars($meta, ENT_XML1) . '</text>' . "\n"
        . '  <text x="200" y="572" text-anchor="middle" font-family="Verdana, Arial, sans-serif" '
        . 'font-size="10" letter-spacing="5" fill="#9aa4b8">CINEHAUS · ORIGINAL POSTER</text>' . "\n"
        . '</svg>' . "\n";
}

/* ---- CLI main -------------------------------------------------------------- */
// Rev. 112: include as a library (backfill_posters.php) without running the CLI.
if (defined('CINEHAUS_POSTER_GENERATOR_NO_MAIN')) {
    return;
}
$offline = in_array('--offline', $argv ?? [], true);
$films = poster_cli_films($offline);
$target = __DIR__ . '/../media/movies/placeholderposter';
if (!is_dir($target) && !mkdir($target, 0775, true) && !is_dir($target)) {
    fwrite(STDERR, "Cannot create poster folder: {$target}\n");
    exit(1);
}

$written = 0;
$skipped = 0;
foreach ($films as $film) {
    $slug = film_slug($film['title']);
    $hasOriginal = false;
    foreach (POSTER_FORMATE as $ext) {
        if (is_file(__DIR__ . '/../media/movies/poster/' . $slug . '_original.' . $ext)) {
            $hasOriginal = true;
            break;
        }
    }
    if ($hasOriginal) {
        $skipped++;
        continue;
    }
    $file = $target . '/' . $slug . '_poster.svg';
    file_put_contents($file, poster_svg($film));
    // Optional raster fallback (PNG) when a rasteriser is installed.
    foreach (['rsvg-convert', 'convert'] as $tool) {
        $found = trim((string)@shell_exec('command -v ' . $tool . ' 2>/dev/null'));
        if ($found === '') {
            continue;
        }
        $png = $target . '/' . $slug . '_poster.png';
        $cmd = $tool === 'rsvg-convert'
            ? escapeshellarg($tool) . ' -w 800 -h 1200 ' . escapeshellarg($file) . ' -o ' . escapeshellarg($png)
            : escapeshellarg($tool) . ' ' . escapeshellarg($file) . ' ' . escapeshellarg($png);
        @shell_exec($cmd . ' 2>/dev/null');
        break;
    }
    $written++;
}

printf(
    "Poster generator: %d written to media/movies/placeholderposter/, %d skipped (real poster present), %d films scanned%s.\n",
    $written,
    $skipped,
    count($films),
    $offline ? ' (offline mode)' : ''
);
