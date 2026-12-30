<?php

/**
 * Legacy shim: the retired CineOwl vector generator was replaced by the
 * CINEHAUS lynx mascot pipeline. The authoritative reference lives in
 * app/media/marketing/mascots/new_reference/ and all runtime icons plus the
 * legacy-named SVG wrappers are produced by:
 *
 *     python3 scripts/generate_mascot_icons.py
 *
 * Run: php app/tools/generate_mascot_owl_vectors.php
 */

declare(strict_types=1);

$repoRoot = dirname(__DIR__, 2);
$script = $repoRoot . '/scripts/generate_mascot_icons.py';
if (!is_file($script)) {
    fwrite(STDERR, "Mascot generator not found: {$script}\n");
    exit(1);
}
passthru('python3 ' . escapeshellarg($script), $rc);
exit((int) $rc);
