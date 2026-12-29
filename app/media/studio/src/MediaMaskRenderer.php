<?php

/**
 * Rev. 108: mask rasterizer - turns a MediaMaskCanvas document into a ComfyUI
 * ready mask PNG (white RGB + alpha = coverage) without any image extension.
 *
 * Pure PHP: disc stamps for brush strokes, scanline rectangles/ellipses,
 * two-pass box blur for feathering and a minimal zlib PNG encoder.
 */

declare(strict_types=1);

final class MediaMaskRenderer
{
    private const MAX_PIXELS = 8000000;

    /** @return array{ok:bool,data:array{grid:string,width:int,height:int},error:string} */
    public static function alphamap(array $doc): array
    {
        $width  = max(1, (int)($doc['width'] ?? 0));
        $height = max(1, (int)($doc['height'] ?? 0));
        if ($width * $height > self::MAX_PIXELS) {
            return self::fail('mask canvas exceeds 8 megapixels');
        }
        $grid = str_repeat("\0", $width * $height);
        foreach ((array)($doc['shapes'] ?? []) as $shape) {
            if (!is_array($shape)) {
                continue;
            }
            $value = (string)($shape['mode'] ?? 'paint') === MediaMaskCanvas::MODE_ERASE ? "\0" : "\xFF";
            $grid  = match ((string)($shape['type'] ?? '')) {
                'stroke'  => self::paint_stroke($grid, $width, $height, $shape, $value),
                'rect'    => self::paint_rect($grid, $width, $height, $shape, $value),
                'ellipse' => self::paint_ellipse($grid, $width, $height, $shape, $value),
                default   => $grid,
            };
        }
        $feather = max(0, (int)($doc['feather'] ?? 0));
        if ($feather > 0) {
            $grid = self::box_blur($grid, $width, $height, $feather);
            $grid = self::box_blur($grid, $width, $height, $feather);
        }
        if ((bool)($doc['invert'] ?? false)) {
            $grid = self::invert_grid($grid);
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'grid' => $grid, 'width' => $width, 'height' => $height,
        ]];
    }

    /** @param array<string,mixed> $shape */
    private static function paint_stroke(
        string $grid,
        int $width,
        int $height,
        array $shape,
        string $value
    ): string {
        $points = (array)($shape['points'] ?? []);
        $radius = max(1.0, (float)($shape['radius'] ?? 1.0));
        if ($points === []) {
            return $grid;
        }
        $count = count($points);
        for ($i = 0; $i < $count; $i++) {
            $cx = (float)($points[$i][0] ?? 0);
            $cy = (float)($points[$i][1] ?? 0);
            if ($i === 0) {
                $grid = self::stamp($grid, $width, $height, $cx, $cy, $radius, $value);
                continue;
            }
            $px    = (float)($points[$i - 1][0] ?? 0);
            $py    = (float)($points[$i - 1][1] ?? 0);
            $steps = (int)max(1, ceil(hypot($cx - $px, $cy - $py) / max(1.0, $radius / 2)));
            for ($step = 1; $step <= $steps; $step++) {
                $t = $step / $steps;
                $grid = self::stamp(
                    $grid,
                    $width,
                    $height,
                    $px + ($cx - $px) * $t,
                    $py + ($cy - $py) * $t,
                    $radius,
                    $value
                );
            }
        }
        return $grid;
    }

    private static function stamp(
        string $grid,
        int $width,
        int $height,
        float $cx,
        float $cy,
        float $radius,
        string $value
    ): string {
        $minX = max(0, (int)floor($cx - $radius));
        $maxX = min($width - 1, (int)ceil($cx + $radius));
        $minY = max(0, (int)floor($cy - $radius));
        $maxY = min($height - 1, (int)ceil($cy + $radius));
        $r2   = $radius * $radius;
        for ($y = $minY; $y <= $maxY; $y++) {
            $dy      = $y + 0.5 - $cy;
            $rowBase = $y * $width;
            for ($x = $minX; $x <= $maxX; $x++) {
                $dx = $x + 0.5 - $cx;
                if ($dx * $dx + $dy * $dy <= $r2) {
                    $grid[$rowBase + $x] = $value;
                }
            }
        }
        return $grid;
    }

    /** @param array<string,mixed> $shape */
    private static function paint_rect(
        string $grid,
        int $width,
        int $height,
        array $shape,
        string $value
    ): string {
        $x0 = max(0, (int)floor((float)($shape['x'] ?? 0)));
        $y0 = max(0, (int)floor((float)($shape['y'] ?? 0)));
        $x1 = min($width - 1, (int)ceil((float)($shape['x'] ?? 0) + (float)($shape['w'] ?? 0)));
        $y1 = min($height - 1, (int)ceil((float)($shape['y'] ?? 0) + (float)($shape['h'] ?? 0)));
        for ($y = $y0; $y <= $y1; $y++) {
            $rowBase = $y * $width;
            for ($x = $x0; $x <= $x1; $x++) {
                $grid[$rowBase + $x] = $value;
            }
        }
        return $grid;
    }

    /** @param array<string,mixed> $shape */
    private static function paint_ellipse(
        string $grid,
        int $width,
        int $height,
        array $shape,
        string $value
    ): string {
        $cx = (float)($shape['cx'] ?? 0);
        $cy = (float)($shape['cy'] ?? 0);
        $rx = max(1.0, (float)($shape['rx'] ?? 1.0));
        $ry = max(1.0, (float)($shape['ry'] ?? 1.0));
        $minX = max(0, (int)floor($cx - $rx));
        $maxX = min($width - 1, (int)ceil($cx + $rx));
        $minY = max(0, (int)floor($cy - $ry));
        $maxY = min($height - 1, (int)ceil($cy + $ry));
        for ($y = $minY; $y <= $maxY; $y++) {
            $dy      = ($y + 0.5 - $cy) / $ry;
            $rowBase = $y * $width;
            for ($x = $minX; $x <= $maxX; $x++) {
                $dx = ($x + 0.5 - $cx) / $rx;
                if ($dx * $dx + $dy * $dy <= 1.0) {
                    $grid[$rowBase + $x] = $value;
                }
            }
        }
        return $grid;
    }

    /** Separable box blur over the alpha grid (feathering). */
    public static function box_blur(string $grid, int $width, int $height, int $radius): string
    {
        $r      = max(1, $radius);
        $window = 2 * $r + 1;
        $temp   = str_repeat("\0", $width * $height);
        for ($y = 0; $y < $height; $y++) {
            $base = $y * $width;
            $sum  = 0;
            for ($x = -$r; $x <= $r; $x++) {
                if ($x >= 0 && $x < $width) {
                    $sum += ord($grid[$base + $x]);
                }
            }
            for ($x = 0; $x < $width; $x++) {
                $temp[$base + $x] = chr((int)round($sum / $window));
                if ($x - $r >= 0) {
                    $sum -= ord($grid[$base + $x - $r]);
                }
                if ($x + $r + 1 < $width) {
                    $sum += ord($grid[$base + $x + $r + 1]);
                }
            }
        }
        $out = str_repeat("\0", $width * $height);
        for ($x = 0; $x < $width; $x++) {
            $sum = 0;
            for ($y = -$r; $y <= $r; $y++) {
                if ($y >= 0 && $y < $height) {
                    $sum += ord($temp[$y * $width + $x]);
                }
            }
            for ($y = 0; $y < $height; $y++) {
                $out[$y * $width + $x] = chr((int)round($sum / $window));
                if ($y - $r >= 0) {
                    $sum -= ord($temp[($y - $r) * $width + $x]);
                }
                if ($y + $r + 1 < $height) {
                    $sum += ord($temp[($y + $r + 1) * $width + $x]);
                }
            }
        }
        return $out;
    }

    private static function invert_grid(string $grid): string
    {
        $length = strlen($grid);
        for ($i = 0; $i < $length; $i++) {
            $grid[$i] = chr(255 - ord($grid[$i]));
        }
        return $grid;
    }

    /** Binary RGBA PNG (white RGB + alpha coverage) for ComfyUI LoadImageMask. */
    public static function png(array $doc): string
    {
        $alpha = self::alphamap($doc);
        if (!$alpha['ok']) {
            return '';
        }
        return self::encode_rgba_png($alpha['data']['grid'], $alpha['data']['width'], $alpha['data']['height']);
    }

    /** @return array{ok:bool,data:array{path:string,bytes:int},error:string} */
    public static function save_png(array $doc, string $path): array
    {
        $png = self::png($doc);
        if ($png === '') {
            return self::fail('mask could not be rasterised');
        }
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return self::fail('mask directory not writable');
        }
        if (file_put_contents($path, $png, LOCK_EX) === false) {
            return self::fail('mask file not writable');
        }
        return ['ok' => true, 'error' => '', 'data' => ['path' => $path, 'bytes' => strlen($png)]];
    }

    /** SVG preview of the mask (feather blur + optional inversion filter). */
    public static function svg(array $doc): string
    {
        $width   = max(1, (int)($doc['width'] ?? 1));
        $height  = max(1, (int)($doc['height'] ?? 1));
        $feather = max(0, (int)($doc['feather'] ?? 0));
        $tables  = (bool)($doc['invert'] ?? false) ? '1 0' : '0 1';
        $filter  = '<filter id="ch-mask" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">'
            . ($feather > 0 ? '<feGaussianBlur stdDeviation="' . $feather . '"/>' : '')
            . '<feComponentTransfer>'
            . '<feFuncR type="table" tableValues="' . $tables . '"/>'
            . '<feFuncG type="table" tableValues="' . $tables . '"/>'
            . '<feFuncB type="table" tableValues="' . $tables . '"/>'
            . '</feComponentTransfer></filter>';
        $shapes = '';
        foreach ((array)($doc['shapes'] ?? []) as $shape) {
            if (is_array($shape)) {
                $shapes .= self::svg_shape($shape);
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height
            . '" role="img" aria-label="Inpainting mask preview"><defs>' . $filter . '</defs>'
            . '<g filter="url(#ch-mask)"><rect width="' . $width . '" height="' . $height
            . '" fill="#000"/>' . $shapes . '</g></svg>' . "\n";
    }

    private static function svg_shape(array $shape): string
    {
        $erase  = (string)($shape['mode'] ?? 'paint') === MediaMaskCanvas::MODE_ERASE;
        $colour = $erase ? '#000' : '#fff';
        $type   = (string)($shape['type'] ?? '');
        if ($type === 'stroke') {
            $points = [];
            foreach ((array)($shape['points'] ?? []) as $point) {
                $points[] = round((float)($point[0] ?? 0), 1) . ',' . round((float)($point[1] ?? 0), 1);
            }
            if ($points === []) {
                return '';
            }
            $stroke = 2 * max(1.0, (float)($shape['radius'] ?? 1.0));
            return '<polyline points="' . implode(' ', $points) . '" fill="none" stroke="' . $colour
                . '" stroke-width="' . round($stroke, 1)
                . '" stroke-linecap="round" stroke-linejoin="round"/>';
        }
        if ($type === 'rect') {
            return '<rect x="' . round((float)($shape['x'] ?? 0), 1) . '" y="'
                . round((float)($shape['y'] ?? 0), 1) . '" width="' . round((float)($shape['w'] ?? 0), 1)
                . '" height="' . round((float)($shape['h'] ?? 0), 1) . '" fill="' . $colour . '"/>';
        }
        if ($type === 'ellipse') {
            return '<ellipse cx="' . round((float)($shape['cx'] ?? 0), 1) . '" cy="'
                . round((float)($shape['cy'] ?? 0), 1) . '" rx="' . round((float)($shape['rx'] ?? 0), 1)
                . '" ry="' . round((float)($shape['ry'] ?? 0), 1) . '" fill="' . $colour . '"/>';
        }
        return '';
    }

    /** Minimal RGBA PNG encoder: 8-bit, colour type 6, filter 0 scanlines. */
    public static function encode_rgba_png(string $grid, int $width, int $height): string
    {
        if ($width < 1 || $height < 1 || strlen($grid) !== $width * $height) {
            return '';
        }
        $raw = '';
        for ($y = 0; $y < $height; $y++) {
            $base = $y * $width;
            $line = '';
            for ($x = 0; $x < $width; $x++) {
                $line .= "\xFF\xFF\xFF" . $grid[$base + $x];
            }
            $raw .= "\0" . $line;
        }
        $compressed = gzcompress($raw, 6);
        if ($compressed === false) {
            return '';
        }
        $ihdr = pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0);
        return "\x89PNG\r\n\x1a\n" . self::chunk('IHDR', $ihdr)
            . self::chunk('IDAT', $compressed) . self::chunk('IEND', '');
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data)) . '';
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }
}
