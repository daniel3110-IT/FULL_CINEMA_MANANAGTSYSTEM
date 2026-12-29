<?php

/**
 * Rev. 108: Media Studio preset access layer.
 *
 * Reads the JSON preset documents under app/media/studio/presets/
 * (styles, lighting, formats) once per request and resolves entries by id.
 * Pure data access - no network, no database, never throws.
 */

declare(strict_types=1);

final class MediaPresetLibrary
{
    /** Preset documents shipped with the module. @var array<string,string> */
    private const FILES = [
        'styles'   => 'styles.json',
        'lighting' => 'lighting.json',
        'formats'  => 'formats.json',
    ];

    /** Per-request document cache. @var array<string,array<string,mixed>> */
    private static array $cache = [];

    public static function dir(): string
    {
        return dirname(__DIR__) . '/presets';
    }

    /** @return array<string,mixed>|null */
    public static function doc(string $kind): ?array
    {
        if (!isset(self::FILES[$kind])) {
            return null;
        }
        if (!array_key_exists($kind, self::$cache)) {
            $path = self::dir() . '/' . self::FILES[$kind];
            $raw  = is_file($path) ? (string)file_get_contents($path) : '';
            $doc  = $raw !== '' ? json_decode($raw, true) : null;
            if (!is_array($doc)) {
                return null;
            }
            self::$cache[$kind] = $doc;
        }
        return self::$cache[$kind];
    }

    /** @return list<array<string,mixed>> */
    public static function items(string $kind): array
    {
        $doc   = self::doc($kind);
        $items = $doc[$kind] ?? null;
        return is_array($items) ? array_values($items) : [];
    }

    /** @return array<string,mixed>|null */
    public static function find(string $kind, string $id): ?array
    {
        foreach (self::items($kind) as $item) {
            if ((string)($item['id'] ?? '') === $id) {
                return $item;
            }
        }
        return null;
    }

    /** @return array<string,mixed>|null */
    public static function style(string $id): ?array
    {
        return self::find('styles', $id);
    }

    /** @return array<string,mixed>|null */
    public static function lighting(string $id): ?array
    {
        return self::find('lighting', $id);
    }

    /** @return array<string,mixed>|null */
    public static function format(string $id): ?array
    {
        return self::find('formats', $id);
    }

    public static function default_id(string $kind): string
    {
        $doc = self::doc($kind);
        return (string)($doc['default'] ?? '');
    }

    /** @return list<array<string,mixed>> */
    public static function formats_by_use(string $use): array
    {
        $out = [];
        foreach (self::items('formats') as $format) {
            if ((string)($format['use'] ?? '') === $use) {
                $out[] = $format;
            }
        }
        return $out;
    }

    /** @return array{width:int,height:int}|null */
    public static function aspect_ratio(string $aspect): ?array
    {
        $doc   = self::doc('formats');
        $table = $doc['aspect_ratios'] ?? null;
        $entry = is_array($table) ? ($table[$aspect] ?? null) : null;
        if (!is_array($entry)) {
            return null;
        }
        return [
            'width'  => (int)($entry['width'] ?? 0),
            'height' => (int)($entry['height'] ?? 0),
        ];
    }

    /**
     * Compact index for CLIs and admin dropdowns.
     *
     * @return array<string,list<array{id:string,label:string}>>
     */
    public static function index(): array
    {
        $out = [];
        foreach (array_keys(self::FILES) as $kind) {
            $out[$kind] = [];
            foreach (self::items($kind) as $item) {
                $out[$kind][] = [
                    'id'    => (string)($item['id'] ?? ''),
                    'label' => (string)($item['label'] ?? ''),
                ];
            }
        }
        return $out;
    }
}
