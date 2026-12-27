<?php

/**
 * Controller: gallery_photocraft (Rev. 103) — Management Center Gallery →
 * PhotoCraft (Kino-Impressionen, Säle & Technik).
 *
 * Category filter via ?kat=<foyer|halls|gastro|tech|events> (optional).
 * Output: views/gallery_photocraft.php.
 */

declare(strict_types=1);

requireRolle('mitarbeiter');
requireRecht('gallery.manage');

require_once __DIR__ . '/../includes/gallery_media_registry.php';

$photocraftKategorien = gallery_photocraft_kategorien();
$photocraftKat        = trim((string)($_GET['kat'] ?? ''));
if ($photocraftKat !== '' && !isset($photocraftKategorien[$photocraftKat])) {
    $photocraftKat = '';   // unknown filter → show all
}
$photocraftItems = array_values(array_filter(
    gallery_photocraft_items(),
    static fn(array $it): bool => $photocraftKat === '' || $it['cat'] === $photocraftKat
));

$renderView = true;
