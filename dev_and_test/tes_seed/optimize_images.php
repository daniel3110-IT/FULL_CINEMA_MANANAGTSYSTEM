<?php

/**
 * CLI: Bild-Optimierungs-Report & WebP-Sidecars (Rev. 28, Kundenwunsch
 * „alles komprimiert speichern – Speicher-/Ladeplatz, Performance“).
 *
 * Aufruf:   php dev_and_test/tes_seed/optimize_images.php [--apply] [--pfad=Unterordner]
 *
 * - Scans all JPG/PNG/WEBP/SVG under app/assets/ and reports sizes.
 * - --apply: creates WebP sidecars (quality 82) when the host tool `cwebp` is available
 *   next to every JPG/PNG; if the tool is missing → clear report instead of silent failure.
 * - SVGs count as already optimized (vector); notice only.
 * Research/rationale: docs/01_project_requirements/requirement_rev28_*.md
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Nur über die Kommandozeile aufrufbar: php cli/optimize_images.php\n");
}

/** @var list<string> $argv CLI arguments (register_argc_argv=1). */
$argv = $_SERVER['argv'] ?? [];
$anwenden = in_array('--apply', $argv, true);
$wurzel   = __DIR__ . '/../../app/assets';
$medien   = __DIR__ . '/../../app/media';

$iterator = new AppendIterator();
foreach ([$wurzel, $medien] as $ordner) {
    if (is_dir($ordner)) {
        $iterator->append(new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($ordner, FilesystemIterator::SKIP_DOTS)
        ));
    }
}

$statistik = ['jpg' => 0, 'png' => 0, 'webp' => 0, 'svg' => 0];
$bytesGesamt = ['jpg' => 0, 'png' => 0, 'webp' => 0, 'svg' => 0];
$sidecars = 0;

$cwebpVorhanden = false;
exec('command -v cwebp >/dev/null 2>&1 && echo ja', $cwebpPruefung);
$cwebpVorhanden = trim((string)($cwebpPruefung[0] ?? '')) === 'ja';

foreach ($iterator as $datei) {
    if (!$datei instanceof SplFileInfo || !$datei->isFile()) {
        continue;
    }
    $ext = strtolower($datei->getExtension());
    if (!isset($statistik[$ext])) {
        continue;
    }
    $groesse = $datei->getSize();
    $statistik[$ext]++;
    $bytesGesamt[$ext] += $groesse;
    printf("%-58s %6d KB  [%s]\n", str_replace(realpath(__DIR__ . '/..') . '/', '', $datei->getPathname()), (int)round($groesse / 1024), $ext);

    // Create WebP sidecar (only with --apply and cwebp available).
    if ($anwenden && $cwebpVorhanden && in_array($ext, ['jpg', 'png'], true)) {
        $zielWebp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $datei->getPathname());
        if ($zielWebp !== null && !is_file($zielWebp)) {
            $rueckcode = 1;
            exec('cwebp -quiet -q 82 ' . escapeshellarg($datei->getPathname())
                . ' -o ' . escapeshellarg($zielWebp) . ' 2>/dev/null', $verworfen, $rueckcode);
            if ($rueckcode === 0 && is_file($zielWebp)) {
                $sidecars++;
                echo '   ↳ WebP Sidecar: ' . basename($zielWebp)
                    . ' (' . (int)round(filesize($zielWebp) / 1024) . " KB)\n";
            }
        }
    }
}

echo "\n--- Zusammenfassung ---\n";
foreach ($statistik as $ext => $anzahl) {
    if ($anzahl > 0) {
        printf(
            "%s: %d Datei(en), %.1f MB gesamt%s\n",
            strtoupper($ext),
            $anzahl,
            $bytesGesamt[$ext] / 1048576,
            $ext === 'svg' ? ' (Vektor – bereits optimal)' : ''
        );
    }
}
if ($anwenden) {
    echo $cwebpVorhanden
        ? "WebP-Sidecars erzeugt: $sidecars (Qualität 82; Dateien mit fester Endung .webp)\n"
        : "HINWEIS: 'cwebp' nicht gefunden – keine Sidecars erzeugt. Installation z. B. via Paket 'webp'.\n";
} else {
    echo "Trockendurchlauf (ohne Änderungen). Mit --apply WebP-Sidecars erzeugen (benötigt cwebp).\n";
}
echo "optimize_images OK\n";
