<?php

/**
 * Rev. 112: Catalog poster backfill (current, published, upcoming & archived films).
 *
 * For every film that has no valid original poster in app/media/movies/poster/,
 * generate a titled placeholder poster in app/media/movies/placeholderposter/
 * and update the film's poster_url reference to it.
 *
 * Usage:
 *   php dev_and_test/tes_seed/backfill_posters.php            # run backfill
 *   php dev_and_test/tes_seed/backfill_posters.php --dry-run  # preview only
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php dev_and_test/tes_seed/backfill_posters.php [--dry-run]\n");
}

define('CINEHAUS_POSTER_GENERATOR_NO_MAIN', true);
require_once __DIR__ . '/../../app/tools/generate_posters.php';   // poster_svg(), film_slug(), poster_cli_films()
require_once __DIR__ . '/../../app/includes/media_paths.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$base = __DIR__ . '/../../app/';
$placeholderDir = $base . MEDIA_MOVIES_PLACEHOLDERPOSTER_WEB;
$posterDir = $base . MEDIA_MOVIES_POSTER_WEB;

if (!is_dir($placeholderDir) && !@mkdir($placeholderDir, 0775, true) && !is_dir($placeholderDir)) {
    fwrite(STDERR, "Cannot create placeholder poster folder: {$placeholderDir}\n");
    exit(1);
}

$films = poster_cli_films(false);
$total = count($films);
$withPoster = 0;
$generated = 0;
$skipped = 0;

$pdo = null;
try {
    require_once __DIR__ . '/../../app/db.php';
    $pdo = pdo();
} catch (Throwable) {
    $pdo = null;
}

foreach ($films as $film) {
    $id = (int)($film['id'] ?? 0);
    $slug = film_slug((string)($film['title'] ?? ''));

    // 1) Deterministic original-poster candidates in app/media/movies/poster/.
    $hasOriginal = false;
    $candidates = [
        $posterDir . '/' . $id . '_' . $slug . '.jpg',
        $posterDir . '/' . $id . '_' . $slug . '.jpeg',
        $posterDir . '/' . $id . '_' . $slug . '.png',
        $posterDir . '/' . $id . '_' . $slug . '.webp',
        $posterDir . '/' . $slug . '_original.jpg',
        $posterDir . '/' . $slug . '_original.jpeg',
        $posterDir . '/' . $slug . '_original.png',
        $posterDir . '/' . $slug . '_original.webp',
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            $hasOriginal = true;
            break;
        }
    }
    if ($hasOriginal) {
        $withPoster++;
        continue;
    }

    // 2) Generate titled placeholder (idempotent deterministic SVG).
    $rel = MEDIA_MOVIES_PLACEHOLDERPOSTER_WEB . '/' . $slug . '_poster.svg';
    $file = $base . $rel;
    if ($dryRun) {
        echo "  [dry-run] would generate {$rel} for film #{$id} ({$film['title']})\n";
        $generated++;
        continue;
    }
    if (@file_put_contents($file, poster_svg($film)) === false) {
        $skipped++;
        continue;
    }
    // Optional raster fallback via rsvg-convert/convert (best effort).
    foreach (['rsvg-convert', 'convert'] as $tool) {
        $found = trim((string)@shell_exec('command -v ' . $tool . ' 2>/dev/null'));
        if ($found === '') {
            continue;
        }
        $png = $placeholderDir . '/' . $slug . '_poster.png';
        $cmd = $tool === 'rsvg-convert'
            ? escapeshellarg($tool) . ' -w 800 -h 1200 ' . escapeshellarg($file) . ' -o ' . escapeshellarg($png)
            : escapeshellarg($tool) . ' ' . escapeshellarg($file) . ' ' . escapeshellarg($png);
        @shell_exec($cmd . ' 2>/dev/null');
        break;
    }
    // 3) Update DB poster path.
    if ($pdo !== null && $id > 0) {
        try {
            $stmt = $pdo->prepare('UPDATE films SET poster_url = ? WHERE film_id = ?');
            $stmt->execute([$rel, $id]);
        } catch (Throwable) {
            $skipped++;
            continue;
        }
    }
    $generated++;
}

printf(
    "Backfill complete%s: %d films total, %d already have a poster, %d placeholder(s) generated, %d skipped.\n",
    $dryRun ? ' (dry-run)' : '',
    $total,
    $withPoster,
    $generated,
    $skipped
);
