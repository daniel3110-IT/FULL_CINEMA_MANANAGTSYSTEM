<?php

/**
 * Controller: gallery_vectorcraft (Rev. 103) — Management Center Gallery →
 * VectorCraft (Architektur- & Technik-Vektorgrafiken).
 * Output: views/gallery_vectorcraft.php.
 */

declare(strict_types=1);

requireRolle('mitarbeiter');
requireRecht('gallery.manage');

require_once __DIR__ . '/../includes/gallery_media_registry.php';

$vectorcraftItems = gallery_vectorcraft_items();

$renderView = true;
