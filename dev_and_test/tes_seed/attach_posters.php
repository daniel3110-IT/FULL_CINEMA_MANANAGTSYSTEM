<?php

/**
 * Rev. 109: Attach original film posters from a local folder (e.g. ~/Downloads).
 *
 * Scans image files (jpg/jpeg/png/webp/avif), matches them by film title/slug
 * against the `films` table and stores them in the runtime poster structure:
 *   app/media/movies/poster/<film-slug>_original.<ext>
 * (same naming as the Admin upload and poster_pfad() priority #2). Also sets
 * films.poster_url to the relative path, mirroring the admin upload.
 *
 * Additionally reports films that still have NO original poster (only a
 * generated or placeholder SVG) so the remaining gaps stay visible.
 *
 * Usage (CLI):
 *   php dev_and_test/tes_seed/attach_posters.php                # import from ~/Downloads
 *   php dev_and_test/tes_seed/attach_posters.php --dir=/path    # custom folder (recursive)
 *   php dev_and_test/tes_seed/attach_posters.php --dry-run      # show what would happen only
 *   php dev_and_test/tes_seed/attach_posters.php --overwrite    # replace existing originals
 *   php dev_and_test/tes_seed/attach_posters.php --report       # only list missing originals
 *
 * Idempotent: an existing <slug>_original.<ext> is skipped unless --overwrite.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php dev_and_test/tes_seed/attach_posters.php\n");
}

require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/includes/poster.php';

$argv = $_SERVER['argv'] ?? [];
$dryRun     = in_array('--dry-run', $argv, true);
$overwrite  = in_array('--overwrite', $argv, true);
$reportOnly = in_array('--report', $argv, true);
$dir = getenv('HOME') !== false ? getenv('HOME') . '/Downloads' : '/tmp';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--dir=')) {
        $dir = substr($arg, 6);
    }
}

/** Normalised comparison key: lowercase alnum only (umlauts transliterated). */
function attach_norm(string $value): string
{
    return strtolower(preg_replace('/[^A-Za-z0-9]+/', '', film_slug($value)) ?? '');
}

/** Does the film already own an original poster file? */
function attach_has_original(string $slug): bool
{
    foreach (POSTER_FORMATE as $ext) {
        if (is_file(POSTER_ROOT . '/' . $slug . '_original.' . $ext)) {
            return true;
        }
    }
    return false;
}

/** Image mime → file extension (null when not a supported image). */
function attach_mime_ext(string $path, string $ext): ?string
{
    $info = @getimagesize($path);
    if (is_array($info) && isset($info['mime'])) {
        $map = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
        ];
        return $map[(string)$info['mime']] ?? null;
    }
    return $ext === 'avif' ? 'avif' : null;   // older GD may not detect AVIF
}

try {
    $pdo = pdo();
    $films = $pdo->query('SELECT film_id, title FROM films ORDER BY film_id')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    fwrite(STDERR, 'attach_posters: DB-Fehler: ' . $e->getMessage() . "\n");
    exit(1);
}

$byKey = [];
foreach ($films as $film) {
    $byKey[attach_norm((string)$film['title'])] = $film;
}

/** List of films without an original poster (only generated/placeholder). */
$missing = static function () use ($films): array {
    $out = [];
    foreach ($films as $film) {
        $slug = film_slug((string)$film['title']);
        if (!attach_has_original($slug)) {
            $out[] = ['film_id' => (int)$film['film_id'], 'title' => (string)$film['title'], 'slug' => $slug];
        }
    }
    return $out;
};

if ($reportOnly) {
    $missingNow = $missing();
    echo 'Filme ohne Original-Poster (nur generiert/Platzhalter): ' . count($missingNow) . "\n";
    foreach ($missingNow as $m) {
        printf("  #%-4d %-42s -> poster/%s_original.jpg\n", $m['film_id'], $m['title'], $m['slug']);
    }
    exit(0);
}

if (!is_dir($dir)) {
    fwrite(STDERR, "attach_posters: Ordner nicht gefunden: {$dir}\n");
    exit(1);
}

$allowed = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
$maxBytes = 5 * 1024 * 1024;
$imported = 0;
$skipped = 0;
$unmatched = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
);
foreach ($iterator as $file) {
    if (!$file instanceof SplFileInfo || !$file->isFile()) {
        continue;
    }
    $ext = strtolower($file->getExtension());
    if (!in_array($ext, $allowed, true)) {
        continue;
    }
    $base = (string)pathinfo($file->getFilename(), PATHINFO_FILENAME);

    // Tolerate common download suffixes: "poster", "final", counters, "(1)".
    $candidates = [$base];
    $stripped = preg_replace('/[\s._-]*(poster|final|\d{1,3})$/i', '', $base);
    if (is_string($stripped) && $stripped !== '' && $stripped !== $base) {
        $candidates[] = $stripped;
    }
    $film = null;
    foreach ($candidates as $cand) {
        $key = attach_norm((string)$cand);
        if ($key !== '' && isset($byKey[$key])) {
            $film = $byKey[$key];
            break;
        }
    }
    if ($film === null) {
        $unmatched[] = $file->getFilename();
        continue;
    }

    $path = $file->getPathname();
    if ($file->getSize() <= 0 || $file->getSize() > $maxBytes) {
        $skipped++;
        continue;
    }
    $mimeExt = attach_mime_ext($path, $ext);
    if ($mimeExt === null) {
        $skipped++;
        continue;
    }

    $slug = film_slug((string)$film['title']);
    $targetRel = 'media/movies/poster/' . $slug . '_original.' . $mimeExt;
    $targetAbs = POSTER_ROOT . '/' . $slug . '_original.' . $mimeExt;
    if (is_file($targetAbs) && !$overwrite) {
        $skipped++;
        continue;
    }
    if (!$dryRun) {
        if (!is_dir(POSTER_ROOT) && !mkdir(POSTER_ROOT, 0775, true) && !is_dir(POSTER_ROOT)) {
            $skipped++;
            continue;
        }
        if (!copy($path, $targetAbs)) {
            $skipped++;
            continue;
        }
        try {
            $upd = $pdo->prepare('UPDATE films SET poster_url = ? WHERE film_id = ?');
            $upd->execute([$targetRel, (int)$film['film_id']]);
        } catch (Throwable $e) {
            fwrite(STDERR, 'attach_posters: poster_url update failed: ' . $e->getMessage() . "\n");
        }
    }
    printf("  ok  #%d %s <- %s\n", (int)$film['film_id'], (string)$film['title'], $file->getFilename());
    $imported++;
}

echo "\nattach_posters: imported={$imported} skipped={$skipped} unmatched=" . count($unmatched)
    . ' dir=' . $dir . ($dryRun ? ' (DRY RUN)' : '') . "\n";
if ($unmatched !== []) {
    echo 'Nicht zuordenbar: ' . count($unmatched) . "\n";
    foreach (array_slice($unmatched, 0, 25) as $u) {
        echo '   - ' . $u . "\n";
    }
    if (count($unmatched) > 25) {
        echo '   ... (' . (count($unmatched) - 25) . " weitere)\n";
    }
}

$missingAfter = $missing();
echo 'Noch ohne Original-Poster: ' . count($missingAfter) . "\n";
foreach ($missingAfter as $m) {
    printf("  #%-4d %-42s -> poster/%s_original.jpg\n", $m['film_id'], $m['title'], $m['slug']);
}

