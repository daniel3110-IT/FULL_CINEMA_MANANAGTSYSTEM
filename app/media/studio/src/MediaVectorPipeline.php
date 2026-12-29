<?php

/**
 * Rev. 108: SVG export and Inkscape bridge for vector / cartoon / comic art.
 *
 * Uploads and model output are sanitised (no script, no foreignObject, no
 * inline handlers, no external references) and validated as XML before they
 * are written under app/media. Inkscape / potrace commands are built as argv
 * arrays and only run when the binary is present.
 */

declare(strict_types=1);

final class MediaVectorPipeline
{
    public static function looks_like_svg(string $svg): bool
    {
        return stripos(substr($svg, 0, 4096), '<svg') !== false;
    }

    /** Strip active content and external references from an SVG string. */
    public static function sanitize_svg(string $svg): string
    {
        $clean = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $svg) ?? $svg;
        $clean = preg_replace('#<script\b[^>]*/>#i', '', $clean) ?? $clean;
        $clean = preg_replace('#<foreignObject\b[^>]*>.*?</foreignObject>#is', '', $clean) ?? $clean;
        $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $clean) ?? $clean;
        $clean = preg_replace(
            '/\s(href|xlink:href)\s*=\s*(["\'])\s*(https?:|\/\/|data:|javascript:)[^"\']*\2/i',
            '',
            $clean
        ) ?? $clean;
        return trim($clean) . "\n";
    }

    public static function is_valid_svg(string $svg): bool
    {
        if (!function_exists('simplexml_load_string')) {
            return self::looks_like_svg($svg);
        }
        $previous = libxml_use_internal_errors(true);
        $parsed   = simplexml_load_string($svg, 'SimpleXMLElement', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $parsed !== false;
    }

    /**
     * Write a sanitised, validated SVG to a path under app/media/.
     *
     * @return array{ok:bool,data:array{path:string},error:string}
     */
    public static function export_svg(string $svg, string $relativeTarget): array
    {
        $clean = ltrim(str_replace('\\', '/', $relativeTarget), '/');
        if (!str_starts_with($clean, 'media/') || str_contains($clean, '..')) {
            return ['ok' => false, 'data' => ['path' => ''], 'error' => 'target must live under media/'];
        }
        $safe = self::sanitize_svg($svg);
        if (!self::is_valid_svg($safe)) {
            return ['ok' => false, 'data' => ['path' => ''], 'error' => 'SVG is not well-formed XML'];
        }
        $abs = self::app_root() . '/' . $clean;
        $dir = dirname($abs);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'data' => ['path' => ''], 'error' => 'target directory not writable'];
        }
        if (file_put_contents($abs, $safe, LOCK_EX) === false) {
            return ['ok' => false, 'data' => ['path' => ''], 'error' => 'SVG not writable'];
        }
        return ['ok' => true, 'error' => '', 'data' => ['path' => $clean]];
    }

    /**
     * Safe-zone guide sheet for a cinema format (title / billing / margin).
     *
     * @param array<string,mixed> $format
     */
    public static function safe_zone_guides(array $format): string
    {
        $width  = max(64, (int)($format['output_width'] ?? $format['width'] ?? 1024));
        $height = max(64, (int)($format['output_height'] ?? $format['height'] ?? 1024));
        $title  = (string)($format['label'] ?? $format['id'] ?? 'format');
        $font   = max(14, (int)round($width / 46));
        $svg    = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height
            . '" role="img" aria-label="' . self::esc($title) . ' safe zone guides">'
            . '<rect width="' . $width . '" height="' . $height . '" fill="#090a0f"/>';
        foreach ([1, 2] as $step) {
            $x = (int)round($width * $step / 3);
            $y = (int)round($height * $step / 3);
            $svg .= '<line x1="' . $x . '" y1="0" x2="' . $x . '" y2="' . $height
                . '" stroke="#2a2d3a" stroke-width="2"/>';
            $svg .= '<line x1="0" y1="' . $y . '" x2="' . $width . '" y2="' . $y
                . '" stroke="#2a2d3a" stroke-width="2"/>';
        }
        foreach ((array)($format['safe_zones'] ?? []) as $zone) {
            if (!is_array($zone)) {
                continue;
            }
            $zx = (float)($zone['x'] ?? 0) * $width;
            $zy = (float)($zone['y'] ?? 0) * $height;
            $zw = (float)($zone['w'] ?? 0) * $width;
            $zh = (float)($zone['h'] ?? 0) * $height;
            $svg .= '<rect x="' . round($zx, 1) . '" y="' . round($zy, 1) . '" width="' . round($zw, 1)
                . '" height="' . round($zh, 1)
                . '" fill="none" stroke="#d4af37" stroke-width="4" stroke-dasharray="14 10"/>';
            $svg .= '<text x="' . round($zx + 8, 1) . '" y="' . round($zy + $font + 4, 1)
                . '" font-family="system-ui, sans-serif" font-size="' . $font . '" fill="#d4af37">'
                . self::esc((string)($zone['label'] ?? $zone['id'] ?? '')) . '</text>';
        }
        return $svg . '</svg>' . "\n";
    }

    /** Locate an executable on PATH without invoking a shell. */
    public static function binary(string $name): ?string
    {
        $path = getenv('PATH');
        if (!is_string($path) || $path === '' || str_contains($name, '/')) {
            return null;
        }
        foreach (explode(PATH_SEPARATOR, $path) as $dir) {
            $candidate = rtrim($dir, '/') . '/' . $name;
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    /**
     * Inkscape argv for a PNG or plain-SVG export.
     *
     * @param array{kind?:string,dpi?:int,width?:int} $options
     * @return array{ok:bool,data:array{argv:list<string>},error:string}
     */
    public static function inkscape_command(string $input, string $output, array $options = []): array
    {
        $bin = self::binary('inkscape');
        if ($bin === null) {
            return ['ok' => false, 'data' => ['argv' => []], 'error' => 'inkscape not found on PATH'];
        }
        if ((string)($options['kind'] ?? 'png') === 'svg') {
            $argv = [$bin, '--export-plain-svg', '--export-filename=' . $output, $input];
        } else {
            $argv = [$bin, '--batch-process', '--export-type=png', '--export-filename=' . $output, $input];
            if (isset($options['dpi'])) {
                $argv[] = '--export-dpi=' . (int)$options['dpi'];
            }
            if (isset($options['width'])) {
                $argv[] = '--export-width=' . (int)$options['width'];
            }
        }
        return ['ok' => true, 'error' => '', 'data' => ['argv' => $argv]];
    }

    /**
     * Bitmap to vector tracing argv (potrace). Inkscape's Trace Bitmap is a
     * GUI action, so the CLI route is potrace when installed.
     *
     * @return array{ok:bool,data:array{argv:list<string>},error:string}
     */
    public static function trace_command(string $bitmap, string $outputSvg): array
    {
        $bin = self::binary('potrace');
        if ($bin === null) {
            return ['ok' => false, 'data' => ['argv' => []],
                    'error' => 'potrace not found - use the VectorCraft route (ai.storyteller.vectorcraft)'];
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'argv' => [$bin, '-s', '-o', $outputSvg, $bitmap],
        ]];
    }

    /**
     * Run an argv array (no shell) with a hard timeout; never throws.
     *
     * @param list<string> $argv
     * @return array{ok:bool,code:int,stdout:string,stderr:string}
     */
    public static function run_command(array $argv, int $timeout = 15): array
    {
        if (!function_exists('proc_open') || $argv === []) {
            return ['ok' => false, 'code' => -1, 'stdout' => '', 'stderr' => 'proc_open unavailable'];
        }
        $pipes   = [];
        $process = @proc_open($argv, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            return ['ok' => false, 'code' => -1, 'stdout' => '', 'stderr' => 'process start failed'];
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $stdout   = '';
        $stderr   = '';
        $code     = -1;
        $deadline = microtime(true) + max(1, $timeout);
        while (true) {
            $stdout .= (string)stream_get_contents($pipes[1]);
            $stderr .= (string)stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if (!$status['running']) {
                $code = (int)$status['exitcode'];
                break;
            }
            if (microtime(true) > $deadline) {
                proc_terminate($process);
                $code = -2;
                break;
            }
            usleep(50000);
        }
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);
        return ['ok' => $code === 0, 'code' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function app_root(): string
    {
        return rtrim((string)realpath(dirname(__DIR__, 3)), '/');
    }
}
