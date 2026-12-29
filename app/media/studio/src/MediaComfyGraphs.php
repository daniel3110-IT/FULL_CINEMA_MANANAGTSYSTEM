<?php

/**
 * Rev. 108: ComfyUI API-format workflow templates.
 *
 * The graphs live as sanitised JSON under app/media/studio/workflows/*.api.json
 * (API variant only - never a UI export). Parameters are injected through
 * {{token}} placeholders; the resolver keeps numeric types for whole-string
 * tokens and reports every missing parameter before a job is queued.
 */

declare(strict_types=1);

final class MediaComfyGraphs
{
    /** Template name => file name. @var array<string,string> */
    private const TEMPLATES = [
        'txt2img'       => 'txt2img_sdxl.api.json',
        'txt2img_hires' => 'txt2img_sdxl_hires.api.json',
        'img2img'       => 'img2img_sdxl.api.json',
        'inpaint'       => 'inpaint_sdxl.api.json',
        'controlnet'    => 'controlnet_union_sdxl.api.json',
        'ipadapter'     => 'ipadapter_style_sdxl.api.json',
        'flux'          => 'flux_txt2img.api.json',
        'upscale'       => 'upscale_esrgan.api.json',
    ];

    public static function dir(): string
    {
        return dirname(__DIR__) . '/workflows';
    }

    /** @return list<string> */
    public static function names(): array
    {
        return array_keys(self::TEMPLATES);
    }

    /** @return array<string,mixed>|null */
    public static function template(string $name): ?array
    {
        if (!isset(self::TEMPLATES[$name])) {
            return null;
        }
        $path = self::dir() . '/' . self::TEMPLATES[$name];
        $raw  = is_file($path) ? (string)file_get_contents($path) : '';
        $doc  = $raw !== '' ? json_decode($raw, true) : null;
        return is_array($doc) ? $doc : null;
    }

    /** @return list<string> placeholder names used by a template */
    public static function tokens(string $name): array
    {
        $template = self::template($name);
        if ($template === null) {
            return [];
        }
        $found = [];
        self::collect_tokens($template, $found);
        $tokens = array_keys($found);
        sort($tokens);
        return $tokens;
    }

    /**
     * @param array<string,mixed> $params
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function build(string $name, array $params): array
    {
        $template = self::template($name);
        if ($template === null) {
            return self::fail('unknown workflow template: ' . $name);
        }
        $missing = [];
        $graph   = self::resolve($template, $params, $missing);
        if ($missing !== []) {
            $unique = array_values(array_unique($missing));
            sort($unique);
            return self::fail('missing workflow parameters: ' . implode(', ', $unique));
        }
        $check = self::validate($graph);
        if (!$check['ok']) {
            return $check;
        }
        return ['ok' => true, 'data' => $graph, 'error' => ''];
    }

    /**
     * Structural gate: node ids resolve, every node carries class_type + inputs,
     * no placeholder survives, every node link points at an existing node.
     *
     * @param array<string,mixed> $graph
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function validate(array $graph): array
    {
        if ($graph === []) {
            return self::fail('empty workflow graph');
        }
        foreach ($graph as $id => $node) {
            $id = (string)$id;
            if (!is_array($node) || !isset($node['class_type']) || !is_array($node['inputs'] ?? null)) {
                return self::fail('node ' . $id . ' lacks class_type or inputs');
            }
            foreach ($node['inputs'] as $input => $value) {
                if (is_string($value) && str_contains($value, '{{')) {
                    return self::fail('node ' . $id . ' keeps an unresolved token in ' . (string)$input);
                }
                if (self::is_link($value) && !isset($graph[(string)$value[0]])) {
                    return self::fail('node ' . $id . ' links to unknown node ' . (string)$value[0]);
                }
            }
        }
        return ['ok' => true, 'data' => ['nodes' => count($graph)], 'error' => ''];
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }

    private static function is_link(mixed $value): bool
    {
        if (!is_array($value) || count($value) !== 2 || !array_is_list($value)) {
            return false;
        }
        return (is_string($value[0]) || is_int($value[0])) && is_int($value[1]);
    }

    /**
     * @param mixed               $node
     * @param array<string,mixed> $params
     * @param list<string>        $missing
     */
    private static function resolve(mixed $node, array $params, array &$missing): mixed
    {
        if (is_array($node)) {
            $out = [];
            foreach ($node as $key => $value) {
                $out[$key] = self::resolve($value, $params, $missing);
            }
            return $out;
        }
        if (!is_string($node) || !str_contains($node, '{{')) {
            return $node;
        }
        if (preg_match('/^\{\{([a-z0-9_]+)\}\}$/', $node, $match) === 1) {
            $token = $match[1];
            if (!array_key_exists($token, $params)) {
                $missing[] = $token;
                return $node;
            }
            return $params[$token];
        }
        $replaced = preg_replace_callback(
            '/\{\{([a-z0-9_]+)\}\}/',
            static function (array $match) use ($params, &$missing): string {
                if (!array_key_exists($match[1], $params)) {
                    $missing[] = $match[1];
                    return $match[0];
                }
                return (string)$params[$match[1]];
            },
            $node
        );
        return $replaced ?? $node;
    }

    /**
     * @param array<mixed>       $node
     * @param array<string,bool> $found
     */
    private static function collect_tokens(array $node, array &$found): void
    {
        foreach ($node as $value) {
            if (is_array($value)) {
                self::collect_tokens($value, $found);
                continue;
            }
            if (is_string($value) && preg_match_all('/\{\{([a-z0-9_]+)\}\}/', $value, $matches) > 0) {
                foreach ($matches[1] as $token) {
                    $found[$token] = true;
                }
            }
        }
    }
}
