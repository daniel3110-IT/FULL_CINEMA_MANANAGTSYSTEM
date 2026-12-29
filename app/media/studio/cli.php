#!/usr/bin/env php
<?php

/**
 * Rev. 108: Media Studio CLI (local Dev/Test workstation only).
 *
 *   php app/media/studio/cli.php health
 *   php app/media/studio/cli.php presets [styles|lighting|formats] [--json]
 *   php app/media/studio/cli.php compose --subject="..." --style=luxury_cinema
 *   php app/media/studio/cli.php generate --subject="..." --format=poster_cinema_2x3 [--dry-run]
 *   php app/media/studio/cli.php edit --image=media/gallery/x.png --instruction="..."
 *   php app/media/studio/cli.php inpaint --image=... --prompt="..." --mask=auto|file.json
 *   php app/media/studio/cli.php upscale --image=...
 *   php app/media/studio/cli.php upload --file=/path/pic.png --kind=base
 *   php app/media/studio/cli.php assets [--kind=...]
 *   php app/media/studio/cli.php comic --layout=grid_2x2 [--out=media/studio-exports/x.svg]
 *   php app/media/studio/cli.php open --tool=krita|gimp|inkscape|photocraft --asset=media/... [--run]
 *   php app/media/studio/cli.php reimport
 *   php app/media/studio/cli.php status [--job=ms_...]
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit(1);
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/cli/generate.php';
require_once __DIR__ . '/cli/tools.php';

$rawArgs = is_array($argv ?? null) ? $argv : [];
array_shift($rawArgs);
$command = strtolower((string)($rawArgs[0] ?? 'help'));
$args    = cli_parse_args(array_slice($rawArgs, 1));

$map = [
    'presets'  => 'media_cli_presets',
    'compose'  => 'media_cli_compose',
    'generate' => 'media_cli_generate',
    'edit'     => 'media_cli_edit',
    'inpaint'  => 'media_cli_inpaint',
    'upscale'  => 'media_cli_upscale',
    'status'   => 'media_cli_status',
    'health'   => 'media_cli_health',
    'upload'   => 'media_cli_upload',
    'assets'   => 'media_cli_assets',
    'comic'    => 'media_cli_comic',
    'open'     => 'media_cli_open',
    'reimport' => 'media_cli_reimport',
];

if (!isset($map[$command])) {
    fwrite(STDERR, "Media Studio CLI - unknown command: {$command}\n");
    fwrite(STDERR, "Commands: " . implode(', ', array_keys($map)) . "\n");
    exit(1);
}

exit((int)$map[$command]($args));
