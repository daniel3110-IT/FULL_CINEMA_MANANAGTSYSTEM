<?php

/**
 * Rev. 108: inpainting mask document model.
 *
 * A mask is a small JSON document: canvas size, a list of shapes (brush
 * strokes, rectangles, ellipses, each paint or erase) plus feather radius and
 * an invert flag. The document is renderer-agnostic - MediaMaskRenderer turns
 * it into a ComfyUI-ready PNG and into an SVG preview.
 */

declare(strict_types=1);

final class MediaMaskCanvas
{
    public const MODE_PAINT = 'paint';
    public const MODE_ERASE = 'erase';

    /**
     * @param list<array<string,mixed>> $shapes
     * @return array{width:int,height:int,shapes:list<array<string,mixed>>,feather:int,invert:bool}
     */
    public static function document(int $width, int $height, array $shapes = [], int $feather = 0): array
    {
        return [
            'width'   => max(8, $width),
            'height'  => max(8, $height),
            'shapes'  => array_values($shapes),
            'feather' => max(0, $feather),
            'invert'  => false,
        ];
    }

    /**
     * Brush stroke (round cap) through the given canvas points.
     *
     * @param array<string,mixed> $doc
     * @param list<array{0:float|int,1:float|int}> $points
     * @return array<string,mixed>
     */
    public static function add_stroke(array $doc, array $points, float $radius, string $mode = self::MODE_PAINT): array
    {
        $clean = [];
        foreach ($points as $point) {
            if (is_array($point) && count($point) >= 2) {
                $clean[] = [(float)$point[0], (float)$point[1]];
            }
        }
        if ($clean === []) {
            return $doc;
        }
        $doc['shapes'][] = [
            'type'   => 'stroke',
            'mode'   => self::mode($mode),
            'radius' => max(1.0, $radius),
            'points' => $clean,
        ];
        return $doc;
    }

    /**
     * @param array<string,mixed> $doc
     * @return array<string,mixed>
     */
    public static function add_rect(
        array $doc,
        float $x,
        float $y,
        float $w,
        float $h,
        string $mode = self::MODE_PAINT
    ): array {
        $doc['shapes'][] = [
            'type' => 'rect', 'mode' => self::mode($mode),
            'x' => $x, 'y' => $y, 'w' => max(1.0, $w), 'h' => max(1.0, $h),
        ];
        return $doc;
    }

    /**
     * @param array<string,mixed> $doc
     * @return array<string,mixed>
     */
    public static function add_ellipse(
        array $doc,
        float $cx,
        float $cy,
        float $rx,
        float $ry,
        string $mode = self::MODE_PAINT
    ): array {
        $doc['shapes'][] = [
            'type' => 'ellipse', 'mode' => self::mode($mode),
            'cx' => $cx, 'cy' => $cy, 'rx' => max(1.0, $rx), 'ry' => max(1.0, $ry),
        ];
        return $doc;
    }

    /**
     * @param array<string,mixed> $doc
     * @return array<string,mixed>
     */
    public static function set_feather(array $doc, int $px): array
    {
        $doc['feather'] = max(0, $px);
        return $doc;
    }

    /**
     * @param array<string,mixed> $doc
     * @return array<string,mixed>
     */
    public static function invert(array $doc): array
    {
        $doc['invert'] = !(bool)($doc['invert'] ?? false);
        return $doc;
    }

    /**
     * Automated segmentation baseline: one soft subject ellipse in the upper
     * two thirds of the frame (the area a cinema poster keeps free of title
     * copy). External segmentation PNGs enter through MediaMaskRenderer.
     *
     * @param array<string,mixed>|null $format
     * @return array<string,mixed>|null
     */
    public static function auto_subject(?array $format, int $width, int $height): ?array
    {
        if ($width < 8 || $height < 8) {
            return null;
        }
        $doc = self::document($width, $height);
        $doc = self::add_ellipse($doc, $width / 2, $height * 0.42, $width * 0.40, $height * 0.34);
        return self::set_feather($doc, (int)max(1, round(min($width, $height) * 0.02)));
    }

    /**
     * Mask that covers one named safe zone of a format preset.
     *
     * @param array<string,mixed>|null $format
     * @return array<string,mixed>|null
     */
    public static function auto_zone(?array $format, string $zoneId, int $width, int $height): ?array
    {
        if ($format === null || $width < 8 || $height < 8) {
            return null;
        }
        foreach ((array)($format['safe_zones'] ?? []) as $zone) {
            if (!is_array($zone) || (string)($zone['id'] ?? '') !== $zoneId) {
                continue;
            }
            return self::add_rect(
                self::document($width, $height),
                (float)$zone['x'] * $width,
                (float)$zone['y'] * $height,
                (float)$zone['w'] * $width,
                (float)$zone['h'] * $height
            );
        }
        return null;
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    public static function from_json(string $json): array
    {
        $doc = json_decode($json, true);
        if (!is_array($doc)) {
            return ['ok' => false, 'data' => [], 'error' => 'mask document is not valid JSON'];
        }
        $width  = (int)($doc['width'] ?? 0);
        $height = (int)($doc['height'] ?? 0);
        if ($width < 8 || $height < 8) {
            return ['ok' => false, 'data' => [], 'error' => 'mask document needs width and height >= 8'];
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'width'   => $width,
            'height'  => $height,
            'shapes'  => is_array($doc['shapes'] ?? null) ? array_values($doc['shapes']) : [],
            'feather' => max(0, (int)($doc['feather'] ?? 0)),
            'invert'  => (bool)($doc['invert'] ?? false),
        ]];
    }

    /** @param array<string,mixed> $doc */
    public static function shape_count(array $doc): int
    {
        return is_array($doc['shapes'] ?? null) ? count($doc['shapes']) : 0;
    }

    private static function mode(string $mode): string
    {
        return $mode === self::MODE_ERASE ? self::MODE_ERASE : self::MODE_PAINT;
    }
}
