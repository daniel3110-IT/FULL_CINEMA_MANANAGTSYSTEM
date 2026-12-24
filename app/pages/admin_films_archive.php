<?php

/**
 * Page "admin_films_archive" (Rev. 48.1 / Rev. 66 Slice 4): direct nav entry
 * for the film archive. Delegates to the shared admin_films controller
 * (ansicht=archiv) and renders the dedicated archive view
 * (views/admin_films_archive.php) — search, filter, categorise, collections.
 */

declare(strict_types=1);

$_GET['ansicht'] = 'archiv';
require __DIR__ . '/../controllers/admin_films.php';
if ($renderView ?? false) {
    require __DIR__ . '/../views/admin_films_archive.php';
}
