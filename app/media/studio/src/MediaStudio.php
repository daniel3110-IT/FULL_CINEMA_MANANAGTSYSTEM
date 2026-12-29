<?php

/**
 * Rev. 108: Media Studio facade.
 *
 * Turns a composer brief into a runnable plan for MediaComfyRunner:
 *   - plan_generate  txt2img with optional SDXL refiner hires pass / Flux / turbo
 *   - plan_edit      img2img refinement of an existing or uploaded image
 *   - plan_inpaint   masked inpainting (mask document rendered to PNG)
 *   - plan_upscale   ESRGAN post-upscale of an image
 * Every plan carries prompt provenance for the sidecar writer.
 */

declare(strict_types=1);

final class MediaStudio
{
    public static function app_root(): string
    {
        return rtrim((string)realpath(dirname(__DIR__, 3)), '/');
    }

    public static function runner(): MediaComfyRunner
    {
        return new MediaComfyRunner(new MediaComfyClient(), new MediaJobStore());
    }

    /**
     * @param array<string,mixed> $brief composer brief + engine, model, name, seed, refiner
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function plan_generate(array $brief): array
    {
        $brief['intent'] = 'generate';
        $composed = MediaPromptComposer::compose($brief);
        if (!$composed['ok']) {
            return self::fail($composed['error']);
        }
        $data   = $composed['data'];
        $engine = (string)($brief['engine'] ?? 'sdxl');
        $name   = (string)($brief['name'] ?? '');
        $seed   = self::seed($brief, $data);
        $prefix = 'cinehaus/' . self::slug($name !== '' ? $name : (string)$data['style']);
        if ($engine === 'flux') {
            $params   = self::flux_params($data, $seed, $prefix);
            $template = 'flux';
            $model    = (string)$params['unet'];
        } else {
            $key      = $engine === 'turbo' ? 'turbo' : 'base';
            $model    = (string)($brief['model'] ?? MediaVramProfile::models()[$key]);
            $params   = self::sdxl_params($data, $seed, $prefix, $model, $engine);
            $template = 'txt2img';
            if (($brief['refiner'] ?? true) !== false && $engine !== 'turbo') {
                $refiner = MediaVramProfile::refiner();
                $hires   = MediaVramProfile::hires_size($data['width'], $data['height']);
                $params += [
                    'refiner_model'   => $refiner['model'],
                    'refiner_steps'   => $refiner['steps'],
                    'refiner_cfg'     => $refiner['cfg'],
                    'refiner_denoise' => $refiner['denoise'],
                    'hires_width'     => $hires['width'],
                    'hires_height'    => $hires['height'],
                ];
                $template = 'txt2img_hires';
            }
        }
        return self::plan($template, $params, [], $data, $name);
    }

    /**
     * Iterative refinement of an existing or uploaded image (img2img).
     *
     * @param array<string,mixed> $brief composer brief + name, strength, target_dir
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function plan_edit(string $sourceRelative, array $brief): array
    {
        $brief['intent'] = 'edit';
        $source = self::media_file($sourceRelative);
        if ($source === null) {
            return self::fail('source image must live under app/media/: ' . $sourceRelative);
        }
        $composed = MediaPromptComposer::compose($brief);
        if (!$composed['ok']) {
            return self::fail($composed['error']);
        }
        $data   = $composed['data'];
        $seed   = self::seed($brief, $data);
        $name   = (string)($brief['name'] ?? pathinfo($source, PATHINFO_FILENAME) . '-edit');
        $model  = (string)($brief['model'] ?? MediaVramProfile::models()['base']);
        $params = self::sdxl_params($data, $seed, 'cinehaus/' . self::slug($name), $model, 'sdxl');
        $params['denoise'] = (float)($brief['strength'] ?? $data['denoise_hint']);
        $data['target_dir'] = (string)($brief['target_dir'] ?? self::relative_dir(dirname($source)));
        return self::plan('img2img', $params, ['input_image' => $source], $data, $name);
    }

    /**
     * Masked inpainting: only the mask document region is regenerated.
     *
     * @param array<string,mixed> $brief
     * @param array<string,mixed> $maskDoc MediaMaskCanvas document
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function plan_inpaint(string $sourceRelative, array $brief, array $maskDoc): array
    {
        $brief['intent'] = 'inpaint';
        $source = self::media_file($sourceRelative);
        if ($source === null) {
            return self::fail('source image must live under app/media/: ' . $sourceRelative);
        }
        $composed = MediaPromptComposer::compose($brief);
        if (!$composed['ok']) {
            return self::fail($composed['error']);
        }
        $data = $composed['data'];
        $name = (string)($brief['name'] ?? pathinfo($source, PATHINFO_FILENAME) . '-inpaint');
        $mask = dirname(__DIR__) . '/state/masks/' . self::slug($name) . '-mask.png';
        $saved = MediaMaskRenderer::save_png($maskDoc, $mask);
        if (!$saved['ok']) {
            return self::fail('mask rendering failed: ' . $saved['error']);
        }
        $seed  = self::seed($brief, $data);
        $model = (string)($brief['model'] ?? MediaVramProfile::models()['base']);
        $params = self::sdxl_params($data, $seed, 'cinehaus/' . self::slug($name), $model, 'sdxl');
        $params['denoise']      = 1.0;
        $params['grow_mask_by'] = (int)($brief['grow_mask_by'] ?? 8);
        $data['target_dir'] = (string)($brief['target_dir'] ?? self::relative_dir(dirname($source)));
        return self::plan(
            'inpaint',
            $params,
            ['input_image' => $source, 'mask_image' => $mask],
            $data,
            $name
        );
    }

    /**
     * ESRGAN post-upscale of an existing image.
     *
     * @param array<string,mixed> $options model, name
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function plan_upscale(string $sourceRelative, array $options = []): array
    {
        $source = self::media_file($sourceRelative);
        if ($source === null) {
            return self::fail('source image must live under app/media/: ' . $sourceRelative);
        }
        $name  = (string)($options['name'] ?? pathinfo($source, PATHINFO_FILENAME) . '-upscaled');
        $model = (string)($options['model'] ?? MediaVramProfile::models()['upscale_fast']);
        return ['ok' => true, 'error' => '', 'data' => [
            'template' => 'upscale',
            'params'   => [
                'upscale_model' => $model,
                'prefix'        => 'cinehaus/' . self::slug($name),
            ],
            'inputs'  => ['input_image' => $source],
            'target'  => [
                'dir'  => dirname($source),
                'name' => $name,
                'ext'  => pathinfo($source, PATHINFO_EXTENSION),
            ],
            'meta'    => ['template' => 'upscale', 'model' => $model],
            'preview' => ['prompt' => '', 'negative' => ''],
        ]];
    }

    /**
     * @param array<string,mixed> $params
     * @param array<string,string> $inputs token => absolute file path
     * @param array<string,mixed> $data composer output
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    private static function plan(
        string $template,
        array $params,
        array $inputs,
        array $data,
        string $name
    ): array {
        $model  = (string)($params['model'] ?? $params['unet'] ?? '');
        $seed   = (int)($params['seed'] ?? 0);
        $target = [
            'dir'  => self::media_dir((string)$data['target_dir']),
            'name' => self::target_name($name, $data),
            'ext'  => 'png',
        ];
        return ['ok' => true, 'error' => '', 'data' => [
            'template' => $template,
            'params'   => $params,
            'inputs'   => $inputs,
            'target'   => $target,
            'meta'     => self::meta($data, $seed, $model),
            'preview'  => [
                'prompt'   => (string)$data['prompt'],
                'negative' => (string)$data['negative'],
            ],
        ]];
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private static function sdxl_params(
        array $data,
        int $seed,
        string $prefix,
        string $model,
        string $engine
    ): array {
        $band     = $engine === 'turbo' ? 'turbo' : (string)$data['style_band'];
        $sampling = MediaVramProfile::sampling($band);
        return [
            'model'     => $model,
            'positive'  => (string)$data['prompt'],
            'negative'  => (string)$data['negative'],
            'width'     => (int)$data['width'],
            'height'    => (int)$data['height'],
            'seed'      => $seed,
            'steps'     => (int)$sampling['steps'],
            'cfg'       => (float)$sampling['cfg'],
            'sampler'   => (string)$sampling['sampler'],
            'scheduler' => (string)$sampling['scheduler'],
            'prefix'    => $prefix,
        ];
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private static function flux_params(array $data, int $seed, string $prefix): array
    {
        $models   = MediaVramProfile::models();
        $sampling = MediaVramProfile::sampling('flux');
        return [
            'unet'         => $models['flux_unet'],
            'weight_dtype' => 'default',
            'clip_l'       => $models['flux_clip_l'],
            't5'           => $models['flux_t5'],
            'vae'          => $models['flux_vae'],
            'width'        => (int)$data['width'],
            'height'       => (int)$data['height'],
            'positive'     => (string)$data['prompt'],
            'seed'         => $seed,
            'steps'        => (int)$sampling['steps'],
            'cfg'          => (float)$sampling['cfg'],
            'sampler'      => (string)$sampling['sampler'],
            'scheduler'    => (string)$sampling['scheduler'],
            'prefix'       => $prefix,
        ];
    }

    /**
     * @param array<string,mixed> $brief
     * @param array<string,mixed> $data composer output
     */
    private static function seed(array $brief, array $data): int
    {
        if (isset($brief['seed']) && (int)$brief['seed'] > 0) {
            return (int)$brief['seed'];
        }
        $base = (string)($brief['subject'] ?? '') . '|' . (string)$data['style'] . '|'
            . (string)$data['lighting'] . '|' . (string)($data['format'] ?? '');
        return (int)(crc32($base) % 2147483647);
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,string|int>
     */
    private static function meta(array $data, int $seed, string $model): array
    {
        return [
            'prompt'   => (string)$data['prompt'],
            'negative' => (string)$data['negative'],
            'style'    => (string)$data['style'],
            'lighting' => (string)$data['lighting'],
            'format'   => (string)($data['format'] ?? ''),
            'model'    => $model,
            'seed'     => $seed,
        ];
    }

    /** @param array<string,mixed> $data */
    private static function target_name(string $name, array $data): string
    {
        if ($name !== '') {
            return $name;
        }
        return self::slug((string)$data['style']) . '-' . self::slug((string)($data['format'] ?? 'asset'));
    }

    /** Absolute directory for a composer target_dir ("app/media/..." or "media/..."). */
    public static function media_dir(string $targetDir): string
    {
        $clean = ltrim(str_replace('\\', '/', $targetDir), '/');
        if (str_starts_with($clean, 'app/')) {
            $clean = substr($clean, 4);
        }
        if (!str_starts_with($clean, 'media/') || str_contains($clean, '..')) {
            $clean = 'media/gallery';
        }
        return self::app_root() . '/' . rtrim($clean, '/');
    }

    /** Absolute path of an image under app/media, or null. */
    public static function media_file(string $relative): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relative), '/');
        if (str_starts_with($clean, 'app/')) {
            $clean = substr($clean, 4);
        }
        if (!str_starts_with($clean, 'media/') || str_contains($clean, '..')) {
            return null;
        }
        $abs = self::app_root() . '/' . $clean;
        return is_file($abs) ? $abs : null;
    }

    private static function relative_dir(string $absDir): string
    {
        $root = self::app_root();
        $rel  = str_starts_with($absDir, $root . '/') ? substr($absDir, strlen($root) + 1) : 'media/gallery';
        return 'app/' . rtrim($rel, '/');
    }

    public static function slug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');
        return $slug !== '' ? substr($slug, 0, 64) : 'asset';
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }
}
