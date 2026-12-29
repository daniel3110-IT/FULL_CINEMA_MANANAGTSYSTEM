<?php

/**
 * Rev. 108+: Controller admin_site_map — realistic site plan viewer.
 * RBAC: maps.view. Output: views/admin_site_map.php.
 */

declare(strict_types=1);

requireRecht('maps.view');

// Available site-plan SVGs under app/maps/site-plan/.
$mapDir = dirname(__DIR__) . '/maps/site-plan';
$maps = [];
if (is_dir($mapDir)) {
    foreach ((scandir($mapDir) ?: []) as $f) {
        if (str_ends_with(strtolower($f), '.svg')) {
            $maps[] = $f;
        }
    }
}
sort($maps);
$renderView = true;
