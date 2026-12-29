<?php

/**
 * Rev. 108: comic production toolkit.
 *
 * Deterministic SVG building blocks for comic/graphic-novel output:
 *   - halftone dot pattern and ink-outline filter definitions
 *   - multi-panel / storyboard framing layouts
 *   - speech bubbles, thought bubbles, shout bursts, whisper and caption boxes
 * Every string is XML-escaped and free of external references.
 */

declare(strict_types=1);

final class MediaComicToolkit
{
    /** Normalised panel cells per layout: [x, y, w, h] in 0..1. */
    private const LAYOUTS = [
        'grid_2x2'   => [[0, 0, 0.5, 0.5], [0.5, 0, 0.5, 0.5], [0, 0.5, 0.5, 0.5], [0.5, 0.5, 0.5, 0.5]],
        'strip_3'    => [[0, 0, 1, 0.3333], [0, 0.3333, 1, 0.3334], [0, 0.6667, 1, 0.3333]],
        'columns_3'  => [[0, 0, 0.3333, 1], [0.3333, 0, 0.3334, 1], [0.6667, 0, 0.3333, 1]],
        'hero_left'  => [[0, 0, 0.5, 1], [0.5, 0, 0.5, 0.5], [0.5, 0.5, 0.5, 0.5]],
        'hero_top'   => [[0, 0, 1, 0.55], [0, 0.55, 0.5, 0.45], [0.5, 0.55, 0.5, 0.45]],
        'wide_pair'  => [[0, 0, 1, 0.5], [0, 0.5, 1, 0.5]],
        'manga_page' => [
            [0, 0, 0.62, 0.34], [0.62, 0, 0.38, 0.34], [0, 0.34, 0.38, 0.33],
            [0.38, 0.34, 0.62, 0.33], [0, 0.67, 0.5, 0.33], [0.5, 0.67, 0.5, 0.33],
        ],
    ];

    /** Halftone dot pattern definition (embed inside <defs>). */
    public static function halftone_pattern(
        string $id = 'ch-halftone',
        float $cell = 8.0,
        float $dotRatio = 0.45,
        string $colour = '#111111'
    ): string {
        $cell = max(2.0, $cell);
        $dot  = round($cell * max(0.05, min(0.9, $dotRatio)) / 2, 2);
        $mid  = round($cell / 2, 2);
        return '<pattern id="' . self::attr($id) . '" width="' . self::n($cell) . '" height="' . self::n($cell)
            . '" patternUnits="userSpaceOnUse"><circle cx="' . self::n($mid) . '" cy="' . self::n($mid)
            . '" r="' . self::n($dot) . '" fill="' . self::attr($colour) . '"/></pattern>';
    }

    /** Ink outline enhancement filter: dilate the alpha edge and merge it back. */
    public static function ink_outline_filter(string $id = 'ch-ink-outline', float $strength = 1.2): string
    {
        $radius = self::n(max(0.2, $strength));
        return '<filter id="' . self::attr($id) . '" x="-6%" y="-6%" width="112%" height="112%">'
            . '<feMorphology in="SourceAlpha" operator="dilate" radius="' . $radius . '" result="ch-dilate"/>'
            . '<feComposite in="ch-dilate" in2="SourceAlpha" operator="out" result="ch-edge"/>'
            . '<feFlood flood-color="#0a0a0a" flood-opacity="1" result="ch-ink"/>'
            . '<feComposite in="ch-ink" in2="ch-edge" operator="in" result="ch-outline"/>'
            . '<feMerge><feMergeNode in="SourceGraphic"/><feMergeNode in="ch-outline"/></feMerge>'
            . '</filter>';
    }

    /**
     * Multi-panel framing: returns pixel frames plus a panel-guide SVG.
     *
     * @return array{ok:bool,data:array{frames:list<array{x:float,y:float,w:float,h:float}>,svg:string},error:string}
     */
    public static function panel_layout(
        string $layout,
        int $width = 1200,
        int $height = 1800,
        float $gutter = 24.0
    ): array {
        $cells = self::LAYOUTS[$layout] ?? null;
        if ($cells === null) {
            return ['ok' => false, 'data' => ['frames' => [], 'svg' => ''],
                    'error' => 'unknown comic layout: ' . $layout . ' (available: '
                        . implode(', ', array_keys(self::LAYOUTS)) . ')'];
        }
        $half  = max(0.0, $gutter) / 2;
        $width = max(120, $width);
        $height = max(120, $height);
        $frames = [];
        foreach ($cells as $cell) {
            $frames[] = [
                'x' => $cell[0] * $width + $half,
                'y' => $cell[1] * $height + $half,
                'w' => $cell[2] * $width - 2 * $half,
                'h' => $cell[3] * $height - 2 * $half,
            ];
        }
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height
            . '" role="img" aria-label="Comic panel layout ' . self::attr($layout) . '">'
            . '<rect width="' . $width . '" height="' . $height . '" fill="#ffffff"/>';
        foreach ($frames as $frame) {
            $svg .= '<rect x="' . self::n($frame['x']) . '" y="' . self::n($frame['y'])
                . '" width="' . self::n($frame['w']) . '" height="' . self::n($frame['h'])
                . '" fill="none" stroke="#111111" stroke-width="4"/>';
        }
        $svg .= '</svg>' . "\n";
        return ['ok' => true, 'error' => '', 'data' => ['frames' => $frames, 'svg' => $svg]];
    }

    /**
     * Storyboard contact sheet with numbered cells and caption strips.
     *
     * @param list<string|array<string,mixed>> $frames
     * @return array{ok:bool,data:array{svg:string,rows:int},error:string}
     */
    public static function storyboard_sheet(
        array $frames,
        int $width = 1920,
        int $height = 1080,
        int $cols = 3
    ): array {
        if ($frames === []) {
            return ['ok' => false, 'data' => ['svg' => '', 'rows' => 0],
                    'error' => 'storyboard needs at least one frame'];
        }
        $cols  = max(1, min(6, $cols));
        $rows  = (int)ceil(count($frames) / $cols);
        $cellW = $width / $cols;
        $cellH = $height / $rows;
        $svg   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $width . ' ' . $height
            . '" role="img" aria-label="Storyboard sheet">'
            . '<rect width="' . $width . '" height="' . $height . '" fill="#ffffff"/>';
        foreach (array_values($frames) as $index => $frame) {
            $x = ($index % $cols) * $cellW + 12;
            $y = (int)floor($index / $cols) * $cellH + 12;
            $w = $cellW - 24;
            $h = $cellH - 24;
            $caption = is_array($frame)
                ? (string)($frame['caption'] ?? $frame['note'] ?? '') : (string)$frame;
            $svg .= '<rect x="' . self::n($x) . '" y="' . self::n($y) . '" width="' . self::n($w)
                . '" height="' . self::n($h) . '" fill="none" stroke="#111111" stroke-width="3"/>';
            $svg .= '<text x="' . self::n($x + 10) . '" y="' . self::n($y + 26)
                . '" font-family="system-ui, sans-serif" font-size="20" font-weight="700" fill="#111111">'
                . ($index + 1) . '</text>';
            if ($caption !== '') {
                $lines = array_slice(self::wrap_text($caption, max(12, (int)floor($w / 11))), 0, 3);
                foreach ($lines as $lineNo => $line) {
                    $lineY = $y + $h - 16 - (count($lines) - 1 - $lineNo) * 22;
                    $svg .= '<text x="' . self::n($x + 10) . '" y="' . self::n($lineY)
                        . '" font-family="system-ui, sans-serif" font-size="16" fill="#333333">'
                        . self::attr($line) . '</text>';
                }
            }
        }
        $svg .= '</svg>' . "\n";
        return ['ok' => true, 'error' => '', 'data' => ['svg' => $svg, 'rows' => $rows]];
    }

    /**
     * Speech / thought / shout / whisper bubble overlay as an SVG group.
     *
     * @param array<string,mixed> $spec text, x, y, w, h, tail, style, font_size, fill, ink
     */
    public static function speech_bubble(array $spec): string
    {
        $text = trim((string)($spec['text'] ?? ''));
        if ($text === '') {
            return '';
        }
        $style = (string)($spec['style'] ?? 'speech');
        if ($style === 'caption') {
            return self::caption_box($spec);
        }
        $x    = (float)($spec['x'] ?? 0);
        $y    = (float)($spec['y'] ?? 0);
        $w    = max(40.0, (float)($spec['w'] ?? 240));
        $h    = max(30.0, (float)($spec['h'] ?? 110));
        $ink  = (string)($spec['ink'] ?? '#111111');
        $fill = (string)($spec['fill'] ?? '#ffffff');
        $font = max(10.0, (float)($spec['font_size'] ?? 20));
        $tail = is_string($spec['tail'] ?? null) ? (string)$spec['tail'] : '';
        $svg  = '<g class="ch-bubble" data-style="' . self::attr($style) . '">';
        if ($style === 'shout') {
            $svg .= self::burst_path($x, $y, $w, $h, $fill, $ink);
        } elseif ($style === 'thought') {
            $svg .= '<ellipse cx="' . self::n($x + $w / 2) . '" cy="' . self::n($y + $h / 2)
                . '" rx="' . self::n($w / 2) . '" ry="' . self::n($h / 2) . '" fill="' . self::attr($fill)
                . '" stroke="' . self::attr($ink) . '" stroke-width="3"/>';
            if ($tail !== '') {
                $svg .= self::thought_dots($x, $y, $w, $h, $tail, $fill, $ink);
            }
        } else {
            $dash   = $style === 'whisper' ? ' stroke-dasharray="10 6"' : '';
            $radius = $style === 'whisper' ? 18.0 : min($w, $h) * 0.28;
            $svg .= '<rect x="' . self::n($x) . '" y="' . self::n($y) . '" width="' . self::n($w)
                . '" height="' . self::n($h) . '" rx="' . self::n($radius) . '" fill="' . self::attr($fill)
                . '" stroke="' . self::attr($ink) . '" stroke-width="3"' . $dash . '/>';
            if ($style === 'speech' && $tail !== '') {
                $svg .= self::speech_tail($x, $y, $w, $h, $tail, $fill, $ink);
            }
        }
        $svg .= self::bubble_text($text, $x, $y, $w, $h, $font, $ink);
        return $svg . '</g>';
    }

    /**
     * Rectangular narration caption box with wrapped text.
     *
     * @param array<string,mixed> $spec
     */
    public static function caption_box(array $spec): string
    {
        $text = trim((string)($spec['text'] ?? ''));
        if ($text === '') {
            return '';
        }
        $x    = (float)($spec['x'] ?? 0);
        $y    = (float)($spec['y'] ?? 0);
        $w    = max(60.0, (float)($spec['w'] ?? 300));
        $h    = max(30.0, (float)($spec['h'] ?? 80));
        $ink  = (string)($spec['ink'] ?? '#111111');
        $fill = (string)($spec['fill'] ?? '#f4e7c5');
        $font = max(10.0, (float)($spec['font_size'] ?? 18));
        return '<g class="ch-bubble" data-style="caption">'
            . '<rect x="' . self::n($x) . '" y="' . self::n($y) . '" width="' . self::n($w)
            . '" height="' . self::n($h) . '" fill="' . self::attr($fill) . '" stroke="' . self::attr($ink)
            . '" stroke-width="3"/>'
            . self::bubble_text($text, $x, $y, $w, $h, $font, $ink) . '</g>';
    }

    /** Tail triangle for a speech bubble, anchored to one of four corners. */
    private static function speech_tail(
        float $x,
        float $y,
        float $w,
        float $h,
        string $tail,
        string $fill,
        string $ink
    ): string {
        $bottom = str_starts_with($tail, 'bottom');
        $right  = str_ends_with($tail, 'right');
        $baseY  = $bottom ? $y + $h : $y;
        $tipY   = $bottom ? $y + $h + 34 : $y - 34;
        $edge   = $right ? $x + $w : $x;
        $dir    = $right ? -1.0 : 1.0;
        return '<path d="M ' . self::n($edge + $dir * $w * 0.30) . ' ' . self::n($baseY)
            . ' L ' . self::n($edge + $dir * $w * 0.06) . ' ' . self::n($tipY)
            . ' L ' . self::n($edge + $dir * $w * 0.12) . ' ' . self::n($baseY)
            . ' Z" fill="' . self::attr($fill) . '" stroke="' . self::attr($ink) . '" stroke-width="3"/>';
    }

    private static function thought_dots(
        float $x,
        float $y,
        float $w,
        float $h,
        string $tail,
        string $fill,
        string $ink
    ): string {
        $bottom = str_starts_with($tail, 'bottom');
        $right  = str_ends_with($tail, 'right');
        $cx    = $right ? $x + $w : $x;
        $cy    = $bottom ? $y + $h : $y;
        $dirX  = $right ? 1.0 : -1.0;
        $dirY  = $bottom ? 1.0 : -1.0;
        $svg   = '';
        foreach ([10.0, 7.0, 4.0] as $index => $radius) {
            $offset = 12.0 + $index * 14.0;
            $svg .= '<circle cx="' . self::n($cx + $dirX * $offset) . '" cy="' . self::n($cy + $dirY * $offset)
                . '" r="' . self::n($radius) . '" fill="' . self::attr($fill) . '" stroke="' . self::attr($ink)
                . '" stroke-width="2"/>';
        }
        return $svg;
    }

    private static function burst_path(float $x, float $y, float $w, float $h, string $fill, string $ink): string
    {
        $cx     = $x + $w / 2;
        $cy     = $y + $h / 2;
        $rx     = $w / 2;
        $ry     = $h / 2;
        $spikes = 14;
        $points = [];
        for ($i = 0; $i < $spikes * 2; $i++) {
            $angle   = M_PI * $i / $spikes;
            $scale   = $i % 2 === 0 ? 1.0 : 0.78;
            $points[] = self::n($cx + cos($angle) * $rx * $scale) . ' '
                . self::n($cy + sin($angle) * $ry * $scale);
        }
        return '<polygon points="' . implode(' ', $points) . '" fill="' . self::attr($fill)
            . '" stroke="' . self::attr($ink) . '" stroke-width="3"/>';
    }

    private static function bubble_text(
        string $text,
        float $x,
        float $y,
        float $w,
        float $h,
        float $font,
        string $ink
    ): string {
        $perLine    = max(8, (int)floor(($w - 24) / max(1.0, $font * 0.55)));
        $lines      = array_slice(self::wrap_text($text, $perLine), 0, 6);
        $lineHeight = $font * 1.25;
        $startY     = $y + ($h - count($lines) * $lineHeight) / 2 + $font;
        $svg        = '';
        foreach ($lines as $index => $line) {
            $svg .= '<text x="' . self::n($x + $w / 2) . '" y="' . self::n($startY + $index * $lineHeight)
                . '" text-anchor="middle" font-family="system-ui, sans-serif" font-size="' . self::n($font)
                . '" fill="' . self::attr($ink) . '">' . self::attr($line) . '</text>';
        }
        return $svg;
    }

    /** @return list<string> */
    public static function wrap_text(string $text, int $perLine): array
    {
        $perLine = max(4, $perLine);
        $words   = preg_split('/\s+/', trim($text)) ?: [];
        $lines   = [];
        $current = '';
        foreach ($words as $word) {
            $word = (string)$word;
            if ($word === '') {
                continue;
            }
            if ($current === '') {
                $current = $word;
                continue;
            }
            if (strlen($current) + 1 + strlen($word) <= $perLine) {
                $current .= ' ' . $word;
                continue;
            }
            $lines[] = $current;
            $current = $word;
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines;
    }

    private static function attr(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function n(float $value): string
    {
        return rtrim(rtrim(number_format(round($value, 1), 1, '.', ''), '0'), '.');
    }
}
