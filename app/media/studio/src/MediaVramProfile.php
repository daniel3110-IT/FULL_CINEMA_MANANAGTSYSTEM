<?php

/**
 * Rev. 108: Media Studio hardware profile for a 25-30 GB VRAM GPU.
 *
 * The studio targets a dedicated generation window: SDXL base + refiner stay
 * resident, high-resolution latents and ControlNet/IP-Adapter graphs fit without
 * low-VRAM offloading. Model file names follow the measured local inventory in
 * docs/toolbox/pipelines/comfyui-pipeline.md section 5 (2026-12-27).
 */

declare(strict_types=1);

final class MediaVramProfile
{
    public const WINDOW_MIN_GB = 25;
    public const WINDOW_MAX_GB = 30;

    /** Free VRAM required before a hires + refiner job is considered safe. */
    public const READY_FREE_GB = 12.0;

    /**
     * ComfyUI launch hints for the 25-30 GB window - keep the models on the GPU.
     *
     * @return array<string,mixed>
     */
    public static function launch_hints(): array
    {
        return [
            'mode'       => 'highvram',
            'args'       => ['--highvram', '--preview-method', 'taesd'],
            'avoid_args' => ['--lowvram', '--novram', '--cpu'],
            'note'       => 'base and refiner stay resident; low-VRAM offloading is the bottleneck to avoid',
        ];
    }

    /** @return array<string,string> */
    public static function models(): array
    {
        return [
            'base'            => 'sd_image/sd_xl_base_1.0.safetensors',
            'refiner'         => 'sd_image/sd_xl_refiner_1.0.safetensors',
            'turbo'           => 'sd_image/sd_xl_turbo_1.0_fp16.safetensors',
            'flux_unet'       => 'flux/flux1-schnell-fp8.safetensors',
            'flux_clip_l'     => 'clip_l.safetensors',
            'flux_t5'         => 't5xxl_fp8_e4m3fn_scaled.safetensors',
            'flux_vae'        => 'ae.safetensors',
            // Measured file name carries a trailing space before the extension.
            'controlnet_union' => 'sd/controlnet-union-sdxl-1.0 .safetensors',
            'upscale_fast'    => 'RealESRGAN_x2.pth',
            'upscale_sharp'   => '4x-UltraSharp.pth',
        ];
    }

    /**
     * Sampler preset per style band.
     *
     * @return array{steps:int,cfg:float,sampler:string,scheduler:string}
     */
    public static function sampling(string $band): array
    {
        $table = [
            'photoreal'    => ['steps' => 30, 'cfg' => 5.0, 'sampler' => 'dpmpp_2m', 'scheduler' => 'karras'],
            'illustrative' => ['steps' => 28, 'cfg' => 6.0, 'sampler' => 'dpmpp_2m', 'scheduler' => 'karras'],
            'vector'       => ['steps' => 28, 'cfg' => 6.5, 'sampler' => 'dpmpp_2m', 'scheduler' => 'karras'],
            'comic'        => ['steps' => 30, 'cfg' => 6.0, 'sampler' => 'dpmpp_2m', 'scheduler' => 'karras'],
            'flux'         => ['steps' => 8, 'cfg' => 1.0, 'sampler' => 'euler', 'scheduler' => 'simple'],
            'turbo'        => ['steps' => 6, 'cfg' => 1.5, 'sampler' => 'euler', 'scheduler' => 'normal'],
        ];
        return $table[$band] ?? $table['photoreal'];
    }

    /** @return array{model:string,steps:int,cfg:float,denoise:float} */
    public static function refiner(): array
    {
        return [
            'model'   => self::models()['refiner'],
            'steps'   => 12,
            'cfg'     => 6.0,
            'denoise' => 0.35,
        ];
    }

    /**
     * Hires-fix latent target: 1.5x the base bucket, capped at 2.3 megapixels.
     *
     * @return array{width:int,height:int}
     */
    public static function hires_size(int $width, int $height, float $factor = 1.5): array
    {
        $maxPixels = 2300000;
        $w = $width * $factor;
        $h = $height * $factor;
        $pixels = $w * $h;
        if ($pixels > $maxPixels) {
            $shrink = sqrt($maxPixels / $pixels);
            $w *= $shrink;
            $h *= $shrink;
        }
        return [
            'width'  => max(64, (int)round($w / 8) * 8),
            'height' => max(64, (int)round($h / 8) * 8),
        ];
    }

    /**
     * Evaluate a ComfyUI /system_stats payload against the VRAM window.
     *
     * @param array<string,mixed> $stats
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public static function assess(array $stats): array
    {
        $devices = $stats['devices'] ?? [];
        if (!is_array($devices) || $devices === []) {
            return ['ok' => false, 'data' => [], 'error' => 'no devices in system_stats'];
        }
        $totalGb = 0.0;
        $freeGb  = 0.0;
        $gpuSeen = false;
        foreach ($devices as $device) {
            if (!is_array($device)) {
                continue;
            }
            $type = strtolower((string)($device['type'] ?? 'cpu'));
            if ($type === 'cpu') {
                continue;
            }
            $gpuSeen = true;
            $totalGb += (float)($device['vram_total'] ?? 0) / 1073741824.0;
            $freeGb  += (float)($device['vram_free'] ?? 0) / 1073741824.0;
        }
        $verdict = 'cpu-only';
        if ($gpuSeen) {
            $verdict = $freeGb >= self::READY_FREE_GB ? 'ready' : ($freeGb >= 6.0 ? 'tight' : 'low');
        }
        return [
            'ok'    => true,
            'error' => '',
            'data'  => [
                'gpu'         => $gpuSeen,
                'vram_total'  => round($totalGb, 1),
                'vram_free'   => round($freeGb, 1),
                'window'      => ['min_gb' => self::WINDOW_MIN_GB, 'max_gb' => self::WINDOW_MAX_GB],
                'in_window'   => $gpuSeen
                    && $totalGb >= self::WINDOW_MIN_GB && $totalGb <= self::WINDOW_MAX_GB,
                'verdict'     => $verdict,
                'launch'      => self::launch_hints(),
            ],
        ];
    }
}
