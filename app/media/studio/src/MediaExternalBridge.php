<?php

/**
 * Rev. 108: external creative tool bridge (Krita, Inkscape, GIMP, Photocraft).
 *
 * Handoff: copies an asset into a session folder under app/media/studio/handoff,
 * writes session.json and returns the launch argv for the local tool.
 * Re-import: the watcher scans open sessions and copies edited files back into
 * app/media as a new version (bump _vNN - a final is never overwritten).
 */

declare(strict_types=1);

final class MediaExternalBridge
{
    /** Tool registry: label, binaries to probe, optional flatpak app id. */
    public const TOOLS = [
        'krita'      => ['label' => 'Krita', 'bins' => ['krita'], 'flatpak' => ''],
        'inkscape'   => ['label' => 'Inkscape', 'bins' => ['inkscape'], 'flatpak' => ''],
        'gimp'       => ['label' => 'GIMP', 'bins' => ['gimp', 'gimp-console', 'gimp-3.0'], 'flatpak' => ''],
        'photocraft' => ['label' => 'PhotoCraft', 'bins' => [], 'flatpak' => 'ai.storyteller.photocraft'],
    ];

    private const EDITABLE_EXT = ['png', 'jpg', 'jpeg', 'webp', 'svg', 'kra', 'ora', 'psd', 'xcf'];
    private const FLAT_EXT     = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
    private const LAYERED_EXT  = ['kra', 'ora', 'psd', 'xcf'];

    public static function root(): string
    {
        return dirname(__DIR__) . '/handoff';
    }

    /**
     * Detect a tool on this machine: PATH binary first, then the flatpak app.
     *
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function detect(string $tool): array
    {
        $spec = self::TOOLS[$tool] ?? null;
        if ($spec === null) {
            return self::fail('unknown tool: ' . $tool . ' (known: ' . implode(', ', array_keys(self::TOOLS)) . ')');
        }
        foreach ((array)$spec['bins'] as $bin) {
            $path = MediaVectorPipeline::binary((string)$bin);
            if ($path !== null) {
                return ['ok' => true, 'error' => '', 'data' => [
                    'tool' => $tool, 'label' => $spec['label'], 'available' => true,
                    'kind' => 'binary', 'argv_base' => [$path],
                ]];
            }
        }
        $flatpak = (string)$spec['flatpak'];
        if ($flatpak !== '' && MediaVectorPipeline::binary('flatpak') !== null) {
            $probe = MediaVectorPipeline::run_command(['flatpak', 'info', $flatpak], 8);
            if ($probe['ok']) {
                return ['ok' => true, 'error' => '', 'data' => [
                    'tool' => $tool, 'label' => $spec['label'], 'available' => true,
                    'kind' => 'flatpak', 'argv_base' => ['flatpak', 'run', $flatpak],
                ]];
            }
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'tool' => $tool, 'label' => $spec['label'], 'available' => false,
            'kind' => 'missing', 'argv_base' => [],
        ]];
    }

    /**
     * ComfyUI connection facts for Krita AI Diffusion - it shares the same
     * loopback server and the same model folder as the Media Studio runner.
     *
     * @return array<string,string>
     */
    public static function krita_ai_diffusion_settings(): array
    {
        return [
            'server_url' => MediaComfyClient::default_base(),
            'checkpoint' => MediaVramProfile::models()['base'],
            'refiner'    => MediaVramProfile::models()['refiner'],
            'note'       => 'Krita AI Diffusion connects to the same ComfyUI endpoint and model root',
        ];
    }

    /**
     * Prepare a handoff session and return the launch argv for the tool.
     *
     * @param array{layered?:bool} $options layered=false skips the .kra wrapper
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function handoff(string $tool, string $assetRelative, array $options = []): array
    {
        $detect = self::detect($tool);
        if (!$detect['ok']) {
            return self::fail($detect['error']);
        }
        if (empty($detect['data']['available'])) {
            return self::fail('tool not available: ' . $tool . ' (' . $detect['data']['kind'] . ')');
        }
        $clean = ltrim(str_replace('\\', '/', $assetRelative), '/');
        if (!str_starts_with($clean, 'media/') || str_contains($clean, '..')) {
            return self::fail('asset path must live under media/: ' . $assetRelative);
        }
        $abs = self::app_root() . '/' . $clean;
        if (!is_file($abs)) {
            return self::fail('asset not found: ' . $clean);
        }
        $sessionId = date('Ymd_His') . '_' . substr(sha1($tool . '|' . $clean . '|' . microtime(true)), 0, 6);
        $dir = self::root() . '/' . $sessionId;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return self::fail('handoff directory not writable');
        }
        $ext    = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $source = $dir . '/source.' . $ext;
        if (!copy($abs, $source)) {
            return self::fail('source copy failed');
        }
        $working = $source;
        if ($tool === 'krita' && ($options['layered'] ?? true) === true) {
            $png = self::to_png_bytes((string)file_get_contents($abs));
            if ($png !== '') {
                $size = @getimagesizefromstring($png);
                $kra  = MediaLayeredExport::krita([
                    'width'      => (int)($size[0] ?? 1024),
                    'height'     => (int)($size[1] ?? 1024),
                    'layers'     => [['name' => 'Base', 'png' => $png]],
                    'merged_png' => $png,
                ]);
                $target = $dir . '/cinehaus.kra';
                if ($kra['ok'] && MediaLayeredExport::save($kra['data']['bytes'], $target)['ok']) {
                    $working = $target;
                }
            }
        }
        $session = [
            'id'         => $sessionId,
            'tool'       => $tool,
            'asset'      => $clean,
            'working'    => basename($working),
            'created'    => time(),
            'last_mtime' => (int)filemtime($working),
            'imported'   => false,
        ];
        $json = json_encode($session, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($dir . '/session.json', (string)$json . "\n", LOCK_EX);
        return ['ok' => true, 'error' => '', 'data' => [
            'session'   => $sessionId,
            'directory' => $dir,
            'working'   => $working,
            'argv'      => array_merge($detect['data']['argv_base'], [$working]),
        ]];
    }

    /**
     * Watch open handoff sessions and copy the newest edited file back into
     * app/media as a new version (<base>_vNN.ext; layered files are kept as
     * <base>_vNN.source.ext). One pass - call repeatedly or from cron.
     *
     * @return array{ok:bool,data:array{checked:int,imported:list<array<string,mixed>>},error:string}
     */
    public static function reimport(int $maxSessions = 20): array
    {
        $dirs = glob(self::root() . '/*', GLOB_ONLYDIR) ?: [];
        rsort($dirs);
        $checked  = 0;
        $imported = [];
        foreach (array_slice($dirs, 0, max(1, $maxSessions)) as $dir) {
            $sessionPath = $dir . '/session.json';
            if (!is_file($sessionPath)) {
                continue;
            }
            $session = json_decode((string)file_get_contents($sessionPath), true);
            if (!is_array($session) || !empty($session['imported'])) {
                continue;
            }
            $checked++;
            $newest      = null;
            $newestMtime = (int)($session['last_mtime'] ?? 0);
            foreach (glob($dir . '/*') ?: [] as $file) {
                $name = basename($file);
                $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if ($name === 'session.json' || str_starts_with($name, 'source.')) {
                    continue;
                }
                if (!in_array($ext, self::EDITABLE_EXT, true)) {
                    continue;
                }
                $mtime = (int)filemtime($file);
                if ($mtime > $newestMtime) {
                    $newestMtime = $mtime;
                    $newest      = $file;
                }
            }
            if ($newest === null) {
                continue;
            }
            $result = self::import_edit($session, $newest);
            if (!$result['ok']) {
                continue;
            }
            $session['imported']    = true;
            $session['imported_at'] = date('c');
            $session['outputs']     = $result['data']['outputs'];
            $json = json_encode($session, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            file_put_contents($sessionPath, (string)$json . "\n", LOCK_EX);
            $imported[] = [
                'session' => (string)($session['id'] ?? ''),
                'outputs' => $result['data']['outputs'],
            ];
        }
        return ['ok' => true, 'error' => '', 'data' => ['checked' => $checked, 'imported' => $imported]];
    }

    /**
     * Feather a truecolour mask PNG produced outside the studio (GIMP, Krita,
     * ComfyUI). Needs GD; without it the input is returned unchanged.
     *
     * @return array{ok:bool,data:array{bytes:string,feathered:bool},error:string}
     */
    public static function feather_mask_png(string $pngBytes, int $radius = 0): array
    {
        if ($radius <= 0 || !function_exists('imagecreatefromstring')) {
            return ['ok' => true, 'error' => '', 'data' => ['bytes' => $pngBytes, 'feathered' => false]];
        }
        $image = @imagecreatefromstring($pngBytes);
        if ($image === false) {
            return ['ok' => false, 'data' => ['bytes' => '', 'feathered' => false],
                    'error' => 'mask PNG could not be decoded'];
        }
        $width  = imagesx($image);
        $height = imagesy($image);
        if ($width * $height > 8000000) {
            return ['ok' => false, 'data' => ['bytes' => '', 'feathered' => false],
                    'error' => 'mask PNG exceeds 8 megapixels'];
        }
        $grid = str_repeat("\0", $width * $height);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba  = (int)imagecolorat($image, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                $grid[$y * $width + $x] = chr((int)round((127 - $alpha) * 255 / 127));
            }
        }
        $grid = MediaMaskRenderer::box_blur($grid, $width, $height, $radius);
        $grid = MediaMaskRenderer::box_blur($grid, $width, $height, $radius);
        $png  = MediaMaskRenderer::encode_rgba_png($grid, $width, $height);
        if ($png === '') {
            return ['ok' => false, 'data' => ['bytes' => '', 'feathered' => false],
                    'error' => 'feathered mask could not be encoded'];
        }
        return ['ok' => true, 'error' => '', 'data' => ['bytes' => $png, 'feathered' => true]];
    }

    /** Convert any raster the GD extension can read to PNG bytes; '' otherwise. */
    public static function to_png_bytes(string $bytes): string
    {
        if (str_starts_with($bytes, "\x89PNG")) {
            return $bytes;
        }
        if (!function_exists('imagecreatefromstring')) {
            return '';
        }
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            return '';
        }
        ob_start();
        imagepng($image);
        $png = (string)ob_get_clean();
        return str_starts_with($png, "\x89PNG") ? $png : '';
    }

    /**
     * @param array<string,mixed> $session
     * @return array{ok:bool,data:array{outputs:list<string>},error:string}
     */
    private static function import_edit(array $session, string $editedFile): array
    {
        $asset = ltrim(str_replace('\\', '/', (string)($session['asset'] ?? '')), '/');
        if ($asset === '' || !str_starts_with($asset, 'media/') || str_contains($asset, '..')) {
            return ['ok' => false, 'data' => ['outputs' => []], 'error' => 'session asset path invalid'];
        }
        $dir     = dirname(self::app_root() . '/' . $asset);
        $base    = pathinfo($asset, PATHINFO_FILENAME);
        $ext     = strtolower(pathinfo($editedFile, PATHINFO_EXTENSION));
        $layered = in_array($ext, self::LAYERED_EXT, true);
        $version = 2;
        while (is_file($dir . '/' . $base . '_v' . $version . '.' . $ext)
            || is_file($dir . '/' . $base . '_v' . $version . '.source.' . $ext)
        ) {
            $version++;
        }
        $copies = [];
        if ($layered) {
            $copies[] = [$editedFile, $dir . '/' . $base . '_v' . $version . '.source.' . $ext];
        } else {
            $copies[] = [$editedFile, $dir . '/' . $base . '_v' . $version . '.' . $ext];
            foreach (self::LAYERED_EXT as $layerExt) {
                foreach (glob(dirname($editedFile) . '/*.' . $layerExt) ?: [] as $layerFile) {
                    $copies[] = [$layerFile, $dir . '/' . $base . '_v' . $version . '.source.' . $layerExt];
                }
            }
        }
        $outputs  = [];
        $flatDest = null;
        foreach ($copies as $pair) {
            if (!copy((string)$pair[0], (string)$pair[1])) {
                return ['ok' => false, 'data' => ['outputs' => []], 'error' => 're-import copy failed'];
            }
            if (!str_contains((string)$pair[1], '.source.')) {
                $flatDest = (string)$pair[1];
            }
            $outputs[] = self::relative((string)$pair[1]);
        }
        if ($flatDest !== null) {
            $lines = [
                'CINEHAUS Media Studio asset - external edit re-import (Rev. 108)',
                'asset:      ' . basename($flatDest),
                'origin:     ' . $asset,
                'tool:       ' . (string)($session['tool'] ?? ''),
                'session:    ' . (string)($session['id'] ?? ''),
                'reimported: ' . date('c'),
            ];
            file_put_contents($flatDest . '.license.txt', implode("\n", $lines) . "\n", LOCK_EX);
        }
        return ['ok' => true, 'error' => '', 'data' => ['outputs' => $outputs]];
    }

    private static function relative(string $abs): string
    {
        $root = self::app_root();
        return str_starts_with($abs, $root . '/') ? substr($abs, strlen($root) + 1) : $abs;
    }

    private static function app_root(): string
    {
        return rtrim((string)realpath(dirname(__DIR__, 3)), '/');
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }
}
