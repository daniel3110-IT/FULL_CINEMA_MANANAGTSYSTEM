<?php

/**
 * Image Bridge – open-source image generation abstraction (Rev. 32).
 *
 * Complements includes/llm_bridge.php for decorative images, poster
 * placeholders and icon artwork. Provider chain (first success wins):
 *
 *   1. AUTOMATIC1111 WebUI (local, --api)  :7860  /sdapi/v1/txt2img
 *   2. ComfyUI/sd-webui OpenAI-compatible  :8188  /v1/images/generations
 *   3. Pollinations.ai (free, no setup)    https://image.pollinations.ai
 *   4. Code-generated SVG placeholder      (always available, offline-safe)
 *
 * Rev. 35 – dynamic configuration via the admin panel (Admin-Interface → KI):
 * there is NO ComfyUI container in the dev stack anymore. The generator is
 * configured at runtime from the `Konfiguration` table (DB-first):
 *   comfyui_provider = auto|a1111|comfyui|pollinations|svg|none
 *   comfyui_url      = explicit endpoint (local host.docker.internal,
 *                      external server or cloud service)
 *   comfyui_api_key  = encrypted API key (includes/secrets.php)
 * Env fallback when the DB has no value yet (dev_and_test/docker_containers/.env / project .env):
 *   KINO_IMG_PROVIDER, KINO_IMG_BASE_URL, KINO_IMG_API_KEY,
 *   KINO_IMG_WIDTH / KINO_IMG_HEIGHT / KINO_IMG_TIMEOUT
 *
 * Container-to-host: host.docker.internal (Docker) or 127.0.0.1 (LAMP).
 * Every generated asset MUST be stored with a .license.txt sidecar
 * (generator, provider, model hint, timestamp) – documentation duty per file.
 */

declare(strict_types=1);
require_once __DIR__ . '/image_bridge_providers.php';   // Phase II S3-005 split
require_once __DIR__ . '/image_bridge_http.php';        // Phase II S3-005 split

final class ImageBridge
{
    use ImageBridgeProvidersTrait;
    use ImageBridgeIoHttpTrait;

    public const PROVIDER_A1111      = 'a1111';
    public const PROVIDER_COMFYUI    = 'comfyui';
    public const PROVIDER_POLLINATIONS = 'pollinations';
    public const PROVIDER_SVG        = 'svg';
    public const PROVIDER_NONE       = 'none';

    /** Originality guard: results must never imitate real film posters. */
    private const PROMPT_PREFIX =
        'original abstract cinematic artwork, no text, no logos, no real '
        . 'movie poster imitation, cinema ambience, elegant dark palette: ';

    private int $timeout;
    private int $width;
    private int $height;
    /** Rev. 35: explicit endpoint from admin config (DB) or env fallback. */
    private string $explicitBase = '';

    public function __construct()
    {
        $this->timeout = (int)(getenv('KINO_IMG_TIMEOUT') ?: '120');
        $this->width   = (int)(getenv('KINO_IMG_WIDTH') ?: '832');
        $this->height  = (int)(getenv('KINO_IMG_HEIGHT') ?: '1216');
    }

    /** Rev. 35: Bearer header from the encrypted comfyui_api_key (if any). */
    private function authHeaders(): array
    {
        $headers = ['Content-Type: application/json'];
        $key = '';
        if (function_exists('secret_entschluesseln')) {
            require_once __DIR__ . '/secrets.php';
            if (function_exists('konfiguration')) {
                $key = secret_entschluesseln(
                    (string)konfiguration('comfyui_api_key', '')
                );
            }
        }
        if ($key === '') {
            $key = trim((string)(getenv('KINO_IMG_API_KEY') ?: ''));
        }
        if ($key !== '') {
            $headers[] = 'Authorization: Bearer ' . $key;
        }
        return $headers;
    }

    /**
     * Generate an image for a prompt.
     *
     * @return array{ok:bool,provider:string,path:string,error:string,sidecar:string}
     *         path/sidecar are absolute file paths written under $targetDir.
     */
    public function generate(string $prompt, string $targetDir, string $slug): array
    {
        $provider = $this->config('comfyui_provider', 'KINO_IMG_PROVIDER', 'auto');
        $provider = strtolower(trim($provider));
        if ($provider === self::PROVIDER_NONE) {
            return $this->svgFallback($prompt, $targetDir, $slug, 'disabled');
        }
        $fullPrompt = self::PROMPT_PREFIX . $prompt;
        $explicit   = rtrim(trim($this->config('comfyui_url', 'KINO_IMG_BASE_URL', '')), '/');
        $this->explicitBase = $explicit;

        $candidates = $this->buildChain($provider, $explicit);
        foreach ($candidates as $name) {
            $binary = match ($name) {
                self::PROVIDER_A1111 => $this->fromA1111($fullPrompt),
                self::PROVIDER_COMFYUI => $this->fromOpenAiImages($fullPrompt),
                self::PROVIDER_POLLINATIONS => $this->fromPollinations($fullPrompt),
                default => null,
            };
            if ($binary !== null && $binary !== '') {
                return $this->store($binary, $name, 'png', $fullPrompt, $targetDir, $slug);
            }
        }
        return $this->svgFallback($prompt, $targetDir, $slug, 'no provider reachable');
    }

    /**
     * Rev. 35: DB-first configuration with env fallback. Reads the
     * `Konfiguration` table when available (admin panel values win);
     * otherwise falls back to the environment variable $envKey.
     * Decrypts 'enc:'/'plain:' secret values via includes/secrets.php.
     */
    private function config(string $dbKey, string $envKey, string $default): string
    {
        $wert = '';
        if (function_exists('konfiguration')) {
            try {
                $wert = trim((string)konfiguration($dbKey, ''));
            } catch (Throwable) {
                $wert = ''; // DB not ready → env fallback, never a crash
            }
        }
        if ($wert === '') {
            $wert = trim((string)(getenv($envKey) ?: ''));
        }
        if (
            $wert !== '' && function_exists('secret_entschluesseln')
            && str_starts_with($wert, 'enc:')
        ) {
            require_once __DIR__ . '/secrets.php';
            $wert = secret_entschluesseln($wert);
        }
        return $wert !== '' ? $wert : $default;
    }

    /** @return list<string> */
    private function buildChain(string $provider, string $explicit): array
    {
        if ($provider !== 'auto' && $provider !== self::PROVIDER_SVG) {
            return [$provider];
        }
        $chain = [];
        if ($explicit !== '') {
            $chain[] = str_contains($explicit, 'sdapi') ? self::PROVIDER_A1111 : self::PROVIDER_COMFYUI;
        }
        $chain[] = self::PROVIDER_A1111;        // localhost:7860 / docker bridge
        $chain[] = self::PROVIDER_COMFYUI;      // localhost:8188 / docker bridge
        $chain[] = self::PROVIDER_POLLINATIONS; // free network fallback
        return $chain;
    }


    /** Persist binary + license sidecar; returns the structured result. */
    private function store(
        string $binary,
        string $provider,
        string $ext,
        string $prompt,
        string $targetDir,
        string $slug
    ): array {
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return $this->failResult($provider, 'target dir not writable');
        }
        // Integrity guard: only accept real raster images (PNG/JPEG magic).
        if (!$this->looksLikeImage($binary)) {
            return $this->failResult($provider, 'provider returned no valid image');
        }
        $path = rtrim($targetDir, '/') . '/' . $slug . '_ai.' . $ext;
        file_put_contents($path, $binary);
        $sidecar = $this->writeSidecar($path, $provider, $prompt);
        return ['ok' => true, 'provider' => $provider, 'path' => $path, 'error' => '', 'sidecar' => $sidecar];
    }

    /** Offline-safe SVG placeholder (project-original artwork style). */
    private function svgFallback(
        string $prompt,
        string $targetDir,
        string $slug,
        string $reason
    ): array {
        $svg = $this->placeholderSvg();
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return $this->failResult(self::PROVIDER_NONE, 'target dir not writable');
        }
        $path = rtrim($targetDir, '/') . '/' . $slug . '_placeholder.svg';
        file_put_contents($path, $svg);
        $sidecar = $this->writeSidecar($path, self::PROVIDER_SVG, $prompt, $reason);
        return ['ok' => true, 'provider' => self::PROVIDER_SVG, 'path' => $path, 'error' => '', 'sidecar' => $sidecar];
    }

    /** Structured failure result (all providers report the same shape). */
    private function failResult(string $provider, string $error): array
    {
        return ['ok' => false, 'provider' => $provider, 'path' => '', 'error' => $error, 'sidecar' => ''];
    }

    /** Magic-byte check: PNG (89 50 4E 47) or JPEG (FF D8 FF). */
    private function looksLikeImage(string $binary): bool
    {
        return str_starts_with($binary, "\x89PNG")
            || str_starts_with($binary, "\xFF\xD8\xFF");
    }

    /** Compact CINEHAUS placeholder artwork (dark + gold, MTZ Sulzbach). */
    private function placeholderSvg(): string
    {
        $gold = '#c9a24b';
        $dark = '#141019';
        $lines = [
            '<svg xmlns="http://www.w3.org/2000/svg" width="832" height="1216"',
            '  viewBox="0 0 832 1216" role="img" aria-label="placeholder">',
            "  <rect width=\"832\" height=\"1216\" fill=\"{$dark}\"/>",
            "  <rect x=\"40\" y=\"40\" width=\"752\" height=\"1136\" rx=\"24\"",
            "    fill=\"none\" stroke=\"{$gold}\" stroke-width=\"3\"/>",
            "  <circle cx=\"416\" cy=\"480\" r=\"150\" fill=\"none\"",
            "    stroke=\"{$gold}\" stroke-width=\"3\" opacity=\"0.6\"/>",
            "  <path d=\"M416 380 l30 90 h95 l-77 56 29 90 -77 -56 -77 56",
            "    29 -90 -77 -56 h95 z\" fill=\"{$gold}\" opacity=\"0.5\"/>",
            "  <text x=\"416\" y=\"760\" text-anchor=\"middle\" fill=\"#e8e2d6\"",
            "    font-family=\"Georgia, serif\" font-size=\"40\">CINEHAUS</text>",
            "  <text x=\"416\" y=\"820\" text-anchor=\"middle\" fill=\"#9a927f\"",
            "    font-family=\"Georgia, serif\" font-size=\"24\">MTZ Sulzbach</text>",
            '</svg>',
        ];
        return implode("\n", $lines) . "\n";
    }

    /** Documentation duty: generator/provider/prompt/timestamp sidecar. */
    private function writeSidecar(string $assetPath, string $provider, string $prompt, string $note = ''): string
    {
        $sidecar = $assetPath . '.license.txt';
        $lines = [
            'CINEHAUS generated asset – documentation sidecar (Rev. 32 policy)',
            'asset:      ' . basename($assetPath),
            'provider:   ' . $provider,
            'prompt:     ' . $prompt,
            'note:       ' . ($note !== '' ? $note : 'originality guard applied; not a real film poster'),
            'license:    output license depends on the generating model – verify before commercial use',
            'generated:  ' . date('c'),
        ];
        file_put_contents($sidecar, implode("\n", $lines) . "\n");
        return $sidecar;
    }

    /**
     * Rev. 35: lightweight reachability probe for the admin panel
     * ("Verbindung testen" button). Never throws; returns a structured result.
     *
     * @return array{ok:bool,meldung:string,dauer_ms:int}
     */
    public function verbindungTesten(): array
    {
        $tStart = microtime(true);
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'meldung' => 'PHP-Curl-Erweiterung fehlt.', 'dauer_ms' => 0];
        }
        $provider = strtolower(trim($this->config('comfyui_provider', 'KINO_IMG_PROVIDER', 'auto')));
        $baseUrl  = rtrim(trim($this->config('comfyui_url', 'KINO_IMG_BASE_URL', '')), '/');
        if ($provider === self::PROVIDER_NONE) {
            return ['ok' => false, 'meldung' => 'Bildgenerierung ist deaktiviert (Provider „none“).', 'dauer_ms' => 0];
        }
        if ($baseUrl === '') {
            // 'auto' without URL: probe the host fallbacks (7860/8188).
            foreach (
                ['http://host.docker.internal:8188', 'http://127.0.0.1:8188',
                      'http://host.docker.internal:7860', 'http://127.0.0.1:7860'] as $probe
            ) {
                $code = $this->probeCode($probe . '/system_stats')
                     ?: $this->probeCode($probe);
                if ($code > 0 && $code < 500) {
                    return ['ok' => true,
                            'meldung' => 'Generator unter ' . $probe . ' erreichbar (HTTP ' . $code . ').',
                            'dauer_ms' => (int)((microtime(true) - $tStart) * 1000)];
                }
            }
            return ['ok' => false,
                    'meldung' => 'Kein Bild-Generator erreichbar (auto-Chain: :8188/:7860 auf Host). URL im Admin-Panel setzen.',
                    'dauer_ms' => (int)((microtime(true) - $tStart) * 1000)];
        }
        $code = $this->probeCode($baseUrl . '/system_stats')   // ComfyUI
             ?: $this->probeCode($baseUrl . '/sdapi/v1/server-info') // A1111
             ?: $this->probeCode($baseUrl);
        if ($code > 0 && $code < 500) {
            return ['ok' => true, 'meldung' => 'Endpoint erreichbar (HTTP ' . $code . ').',
                    'dauer_ms' => (int)((microtime(true) - $tStart) * 1000)];
        }
        return ['ok' => false,
                'meldung' => $code > 0
                    ? 'Endpoint antwortet mit HTTP ' . $code . ' – URL/Key prüfen.'
                    : 'Endpoint nicht erreichbar – URL, Firewall und ggf. API-Key prüfen.',
                'dauer_ms' => (int)((microtime(true) - $tStart) * 1000)];
    }

}
