<?php

/**
 * Rev. 108: Media Studio bootstrap - explicit require order, no autoloader.
 *
 * Usage: require_once __DIR__ . '/media/studio/bootstrap.php';
 * Every class returns ['ok'=>bool,'data'=>mixed,'error'=>string] from external
 * calls and never throws.
 */

declare(strict_types=1);

if (!defined('MEDIA_STUDIO_ROOT')) {
    define('MEDIA_STUDIO_ROOT', __DIR__);
}

require_once __DIR__ . '/src/MediaPresetLibrary.php';
require_once __DIR__ . '/src/MediaPromptComposer.php';
require_once __DIR__ . '/src/MediaVramProfile.php';
require_once __DIR__ . '/src/MediaComfyGraphs.php';
require_once __DIR__ . '/src/MediaComfyClient.php';
require_once __DIR__ . '/src/MediaJobStore.php';
require_once __DIR__ . '/src/MediaComfyRunner.php';
require_once __DIR__ . '/src/MediaVectorPipeline.php';
require_once __DIR__ . '/src/MediaAssetLibrary.php';
require_once __DIR__ . '/src/MediaMaskCanvas.php';
require_once __DIR__ . '/src/MediaMaskRenderer.php';
require_once __DIR__ . '/src/MediaComicToolkit.php';
require_once __DIR__ . '/src/MediaLayeredExport.php';
require_once __DIR__ . '/src/MediaExternalBridge.php';
require_once __DIR__ . '/src/MediaStudio.php';
require_once __DIR__ . '/src/MediaStudioReferences.php';
