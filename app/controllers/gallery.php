<?php

/**
 * Controller: gallery (Rev. 48, M1 – Fotogalerie) – Logik/State; Ausgabe: app/views/gallery.php.
 *
 * Public photo gallery: only active, locally stored images from
 * app/media/gallery/ are listed (no external hotlinks). An unknown deep
 * link (`?seite=gallery&bild=<id>`) is answered with HTTP 404.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gallery.php';

$eintraege = [];
foreach (galerie_eintraege_lesen() as $e) {
    if (!$e['aktiv']) {
        continue;                               // inactive images are hidden
    }
    if (!is_file(GALERIE_ORDNER . '/' . $e['datei'])) {
        continue;
    }
    $e['webp'] = galerie_webp_sidecar($e['datei']);
    $eintraege[] = $e;
}

// Optional deep link to a single photo: ?seite=gallery&bild=<id> → 404 if unknown/inactive
$bildId = trim((string)($_GET['bild'] ?? ''));
$detail = null;
if ($bildId !== '') {
    foreach ($eintraege as $e) {
        if ($e['id'] === $bildId) {
            $detail = $e;
            break;
        }
    }
    if ($detail === null) {
        http_response_code(404);
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
