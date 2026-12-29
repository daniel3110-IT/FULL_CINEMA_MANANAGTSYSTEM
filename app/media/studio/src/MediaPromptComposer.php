<?php

/**
 * Rev. 108: Media Studio prompt composer.
 *
 * Composes generation prompts in the fixed field order the
 * photocraft-prompt-engineering skill requires:
 *   subject -> lighting -> lens -> composition -> mood -> background -> rendering
 * Exactly one style band is used per prompt (never mix photoreal and comic).
 */

declare(strict_types=1);

final class MediaPromptComposer
{
    public const FIELD_ORDER = [
        'subject', 'lighting', 'lens', 'composition', 'mood', 'background', 'rendering',
    ];

    /** Master guard - raster output never carries readable text or logos. */
    public const GUARD_NEGATIVE = 'text, words, letters, watermark, logo, signature, extra limbs, deformed hands';

    private const INTENT_SUFFIX = [
        'generate' => '',
        'edit'     => ', refine the existing picture, keep composition and identity, lift lighting and material detail',
        'inpaint'  => ', change only the masked region, seamless blend along the mask edge, keep the frame untouched',
    ];

    /**
     * @param array<string,mixed> $brief subject, style, lighting, format, aspect,
     *                                  intent, mood, lens, background, composition, negative
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function compose(array $brief): array
    {
        $subject = trim((string)($brief['subject'] ?? ''));
        if ($subject === '') {
            return self::fail('subject is required');
        }
        $style    = self::resolve_style($brief);
        $lighting = self::resolve_lighting($brief);
        if ($style === null) {
            return self::fail('unknown style preset: ' . (string)($brief['style'] ?? ''));
        }
        if ($lighting === null) {
            return self::fail('unknown lighting preset: ' . (string)($brief['lighting'] ?? ''));
        }
        $format = null;
        if (trim((string)($brief['format'] ?? '')) !== '') {
            $format = MediaPresetLibrary::format((string)$brief['format']);
            if ($format === null) {
                return self::fail('unknown format preset: ' . (string)$brief['format']);
            }
        }
        $intent = (string)($brief['intent'] ?? 'generate');
        if (!isset(self::INTENT_SUFFIX[$intent])) {
            $intent = 'generate';
        }
        $size   = self::dimensions($brief, $format);
        $fields = self::fields($brief, $style, $lighting, $format);
        return [
            'ok'    => true,
            'error' => '',
            'data'  => [
                'prompt'        => self::prompt($fields, $intent),
                'negative'      => self::negative($brief, $style, $lighting),
                'width'         => $size['width'],
                'height'        => $size['height'],
                'aspect'        => $size['aspect'],
                'style'         => (string)$style['id'],
                'style_family'  => (string)($style['family'] ?? ''),
                'style_band'    => (string)($style['band'] ?? ''),
                'lighting'      => (string)$lighting['id'],
                'format'        => $format !== null ? (string)$format['id'] : null,
                'format_use'    => $format !== null ? (string)($format['use'] ?? '') : '',
                'target_dir'    => $format !== null
                    ? (string)($format['target_dir'] ?? '') : 'app/media/gallery',
                'output_width'  => (int)($format['output_width'] ?? $size['width']),
                'output_height' => (int)($format['output_height'] ?? $size['height']),
                'safe_zones'    => is_array($format['safe_zones'] ?? null) ? $format['safe_zones'] : [],
                'controlnet'    => self::controlnet($style, $lighting),
                'denoise_hint'  => self::denoise($brief, $style, $intent),
                'intent'        => $intent,
                'fields'        => $fields,
            ],
        ];
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }

    /**
     * @param array<string,mixed> $brief
     * @return array<string,mixed>|null
     */
    private static function resolve_style(array $brief): ?array
    {
        $id = trim((string)($brief['style'] ?? ''));
        if ($id === '') {
            $id = MediaPresetLibrary::default_id('styles');
        }
        return $id !== '' ? MediaPresetLibrary::style($id) : null;
    }

    /**
     * @param array<string,mixed> $brief
     * @return array<string,mixed>|null
     */
    private static function resolve_lighting(array $brief): ?array
    {
        $id = trim((string)($brief['lighting'] ?? ''));
        if ($id === '') {
            $id = MediaPresetLibrary::default_id('lighting');
        }
        return $id !== '' ? MediaPresetLibrary::lighting($id) : null;
    }

    /**
     * @param array<string,mixed>      $brief
     * @param array<string,mixed>|null $format
     * @return array{width:int,height:int,aspect:string}
     */
    private static function dimensions(array $brief, ?array $format): array
    {
        if ($format !== null) {
            return [
                'width'  => (int)$format['width'],
                'height' => (int)$format['height'],
                'aspect' => (string)($format['aspect'] ?? ''),
            ];
        }
        $aspect = trim((string)($brief['aspect'] ?? '2:3'));
        $ratio  = MediaPresetLibrary::aspect_ratio($aspect) ?? ['width' => 832, 'height' => 1216];
        return ['width' => $ratio['width'], 'height' => $ratio['height'], 'aspect' => $aspect];
    }

    /**
     * @param array<string,mixed>      $brief
     * @param array<string,mixed>      $style
     * @param array<string,mixed>      $lighting
     * @param array<string,mixed>|null $format
     * @return array<string,string>
     */
    private static function fields(
        array $brief,
        array $style,
        array $lighting,
        ?array $format
    ): array {
        $pick = static function (string $key, string $fallback) use ($brief): string {
            $value = trim((string)($brief[$key] ?? ''));
            return $value !== '' ? $value : $fallback;
        };
        $mood = trim((string)($style['mood'] ?? ''));
        $lightMood = trim((string)($lighting['mood'] ?? ''));
        if ($lightMood !== '') {
            $mood = $mood !== '' ? $mood . ', ' . $lightMood : $lightMood;
        }
        $rendering = trim((string)($style['rendering'] ?? '') . ', ' . (string)($style['quality'] ?? ''));
        $composition = (string)($format['composition_hint'] ?? $style['composition'] ?? '');
        return [
            'subject'     => trim((string)($brief['subject'] ?? '')),
            'lighting'    => (string)($lighting['prompt'] ?? ''),
            'lens'        => $pick('lens', (string)($style['lens'] ?? '')),
            'composition' => $pick('composition', $composition),
            'mood'        => $pick('mood', $mood),
            'background'  => $pick('background', (string)($style['background'] ?? '')),
            'rendering'   => trim($rendering, ', '),
        ];
    }

    /** @param array<string,string> $fields */
    private static function prompt(array $fields, string $intent): string
    {
        $parts = [];
        foreach (self::FIELD_ORDER as $key) {
            $value = trim((string)($fields[$key] ?? ''));
            if ($value !== '') {
                $parts[] = $value;
            }
        }
        return trim(implode(', ', $parts) . self::INTENT_SUFFIX[$intent], ", \t\n\r\0\x0B");
    }

    /**
     * @param array<string,mixed> $brief
     * @param array<string,mixed> $style
     * @param array<string,mixed> $lighting
     */
    private static function negative(array $brief, array $style, array $lighting): string
    {
        $parts = [
            (string)($style['negative'] ?? ''),
            (string)($lighting['negative_add'] ?? ''),
            (string)($brief['negative'] ?? ''),
            self::GUARD_NEGATIVE,
        ];
        $clean = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part !== '') {
                $clean[] = $part;
            }
        }
        return implode(', ', $clean);
    }

    /**
     * ControlNet hints from style + lighting presets, de-duplicated by unit.
     *
     * @param array<string,mixed> $style
     * @param array<string,mixed> $lighting
     * @return list<array{unit:string,weight:float,start_percent:float,end_percent:float}>
     */
    public static function controlnet(array $style, array $lighting): array
    {
        $units = [];
        foreach ((array)($lighting['controlnet'] ?? []) as $entry) {
            if (!is_array($entry) || empty($entry['unit'])) {
                continue;
            }
            $units[(string)$entry['unit']] = [
                'unit'          => (string)$entry['unit'],
                'weight'        => (float)($entry['weight'] ?? 0.4),
                'start_percent' => (float)($entry['start_percent'] ?? 0.0),
                'end_percent'   => (float)($entry['end_percent'] ?? 0.6),
            ];
        }
        foreach ((array)($style['controlnet_hint'] ?? []) as $unit => $weight) {
            $unit = (string)$unit;
            if ($unit === '' || isset($units[$unit])) {
                continue;
            }
            $units[$unit] = [
                'unit'          => $unit,
                'weight'        => (float)$weight,
                'start_percent' => 0.0,
                'end_percent'   => 0.55,
            ];
        }
        return array_values($units);
    }

    /**
     * @param array<string,mixed> $brief
     * @param array<string,mixed> $style
     */
    private static function denoise(array $brief, array $style, string $intent): float
    {
        if ($intent === 'inpaint') {
            return 1.0;
        }
        $value = (float)($brief['denoise'] ?? $style['denoise_hint'] ?? 0.45);
        return max(0.10, min(0.90, $value));
    }
}
