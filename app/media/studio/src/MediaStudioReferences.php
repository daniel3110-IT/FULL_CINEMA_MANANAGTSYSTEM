<?php

/**
 * Rev. 108: reference-conditioned generation plans (ControlNet, IP-Adapter).
 *
 * Uses the same composer output and target rules as MediaStudio, but swaps the
 * workflow template for the ControlNet union or IP-Adapter style graph. The
 * reference image is uploaded as an input token by the job runner.
 */

declare(strict_types=1);

final class MediaStudioReferences
{
    /**
     * ControlNet-guided txt2img (depth / canny / lineart reference image).
     *
     * @param array<string,mixed> $brief composer brief + name, model
     * @param array<string,mixed> $control unit, strength, start_percent, end_percent, model
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function controlnet(array $brief, string $controlRelative, array $control = []): array
    {
        $brief['intent'] = 'generate';
        $image = MediaStudio::media_file($controlRelative);
        if ($image === null) {
            return self::fail('control image must live under app/media/: ' . $controlRelative);
        }
        $composed = MediaPromptComposer::compose($brief);
        if (!$composed['ok']) {
            return self::fail($composed['error']);
        }
        $data     = $composed['data'];
        $seed     = self::seed($brief, $data);
        $name     = self::name($brief, $data, 'controlnet');
        $model    = (string)($brief['model'] ?? MediaVramProfile::models()['base']);
        $sampling = MediaVramProfile::sampling((string)$data['style_band']);
        $params   = [
            'model'            => $model,
            'positive'         => (string)$data['prompt'],
            'negative'         => (string)$data['negative'],
            'width'            => (int)$data['width'],
            'height'           => (int)$data['height'],
            'seed'             => $seed,
            'steps'            => (int)$sampling['steps'],
            'cfg'              => (float)$sampling['cfg'],
            'sampler'          => (string)$sampling['sampler'],
            'scheduler'        => (string)$sampling['scheduler'],
            'prefix'           => 'cinehaus/' . MediaStudio::slug($name),
            'controlnet_model' => (string)($control['model'] ?? MediaVramProfile::models()['controlnet_union']),
            'strength'         => (float)($control['strength'] ?? 0.55),
            'start_percent'    => (float)($control['start_percent'] ?? 0.0),
            'end_percent'      => (float)($control['end_percent'] ?? 0.65),
        ];
        return self::plan('controlnet', $params, ['controlnet_image' => $image], $data, $name, $model, $seed);
    }

    /**
     * IP-Adapter style / face reference (requires ComfyUI_IPAdapter_plus).
     *
     * @param array<string,mixed> $brief composer brief + name, model
     * @param array<string,mixed> $options ipadapter_model, weight, weight_type, start_at, end_at
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function ipadapter(array $brief, string $referenceRelative, array $options = []): array
    {
        $brief['intent'] = 'generate';
        $reference = MediaStudio::media_file($referenceRelative);
        if ($reference === null) {
            return self::fail('reference image must live under app/media/: ' . $referenceRelative);
        }
        $ipadapterModel = trim((string)($options['ipadapter_model'] ?? ''));
        if ($ipadapterModel === '') {
            return self::fail('ipadapter_model is required (file name inside ComfyUI models/ipadapter)');
        }
        $composed = MediaPromptComposer::compose($brief);
        if (!$composed['ok']) {
            return self::fail($composed['error']);
        }
        $data     = $composed['data'];
        $seed     = self::seed($brief, $data);
        $name     = self::name($brief, $data, 'ipadapter');
        $model    = (string)($brief['model'] ?? MediaVramProfile::models()['base']);
        $sampling = MediaVramProfile::sampling((string)$data['style_band']);
        $params   = [
            'model'           => $model,
            'ipadapter_model' => $ipadapterModel,
            'weight'          => (float)($options['weight'] ?? 0.8),
            'weight_type'     => (string)($options['weight_type'] ?? 'linear'),
            'start_at'        => (float)($options['start_at'] ?? 0.0),
            'end_at'          => (float)($options['end_at'] ?? 1.0),
            'positive'        => (string)$data['prompt'],
            'negative'        => (string)$data['negative'],
            'width'           => (int)$data['width'],
            'height'          => (int)$data['height'],
            'seed'            => $seed,
            'steps'           => (int)$sampling['steps'],
            'cfg'             => (float)$sampling['cfg'],
            'sampler'         => (string)$sampling['sampler'],
            'scheduler'       => (string)$sampling['scheduler'],
            'prefix'          => 'cinehaus/' . MediaStudio::slug($name),
        ];
        return self::plan('ipadapter', $params, ['reference_image' => $reference], $data, $name, $model, $seed);
    }

    /**
     * @param array<string,mixed>  $params
     * @param array<string,string> $inputs
     * @param array<string,mixed>  $data
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    private static function plan(
        string $template,
        array $params,
        array $inputs,
        array $data,
        string $name,
        string $model,
        int $seed
    ): array {
        return ['ok' => true, 'error' => '', 'data' => [
            'template' => $template,
            'params'   => $params,
            'inputs'   => $inputs,
            'target'   => [
                'dir'  => MediaStudio::media_dir((string)$data['target_dir']),
                'name' => $name,
                'ext'  => 'png',
            ],
            'meta'     => [
                'prompt'   => (string)$data['prompt'],
                'negative' => (string)$data['negative'],
                'style'    => (string)$data['style'],
                'lighting' => (string)$data['lighting'],
                'format'   => (string)($data['format'] ?? ''),
                'model'    => $model,
                'seed'     => $seed,
            ],
            'preview'  => [
                'prompt'   => (string)$data['prompt'],
                'negative' => (string)$data['negative'],
            ],
        ]];
    }

    /**
     * @param array<string,mixed> $brief
     * @param array<string,mixed> $data
     */
    private static function seed(array $brief, array $data): int
    {
        if (isset($brief['seed']) && (int)$brief['seed'] > 0) {
            return (int)$brief['seed'];
        }
        $base = (string)($brief['subject'] ?? '') . '|' . (string)$data['style'] . '|reference';
        return (int)(crc32($base) % 2147483647);
    }

    /**
     * @param array<string,mixed> $brief
     * @param array<string,mixed> $data
     */
    private static function name(array $brief, array $data, string $suffix): string
    {
        $name = trim((string)($brief['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }
        $format = str_replace(['poster_', 'event_', 'scene_'], '', (string)($data['format'] ?? 'asset'));
        return MediaStudio::slug((string)$data['style']) . '-' . $suffix . '-' . MediaStudio::slug($format);
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }
}
