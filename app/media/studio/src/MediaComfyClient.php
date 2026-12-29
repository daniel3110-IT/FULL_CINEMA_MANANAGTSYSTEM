<?php

/**
 * Rev. 108: ComfyUI HTTP client for the Media Studio pipeline.
 *
 * Thin, never-throwing wrapper around the ComfyUI REST endpoints used by the
 * job runner (docs/toolbox/pipelines/comfyui-pipeline.md section 8):
 *   GET  /system_stats   health probe + device VRAM
 *   POST /prompt         queue a workflow (API JSON)
 *   GET  /history/{id}   poll a prompt result
 *   GET  /queue          queue inspection
 *   POST /interrupt      stop the running prompt
 *   POST /free           unload models / free memory
 *   POST /upload/image   stage an input image for LoadImage nodes
 *   GET  /view           download a generated image
 */

declare(strict_types=1);

final class MediaComfyClient
{
    private string $base;
    private int $timeout;

    public function __construct(?string $baseUrl = null, int $timeout = 30)
    {
        $base = trim((string)($baseUrl ?? self::default_base()));
        $this->base    = rtrim($base, '/');
        $this->timeout = max(3, $timeout);
    }

    public static function default_base(): string
    {
        $env = trim((string)(getenv('COMFYUI_URL') ?: ''));
        if ($env === '') {
            $env = trim((string)(getenv('KINO_IMG_BASE_URL') ?: ''));
        }
        return $env !== '' ? $env : 'http://127.0.0.1:8188';
    }

    public function base(): string
    {
        return $this->base;
    }

    /** The studio speaks ComfyUI only - an AUTOMATIC1111 /sdapi URL is rejected. */
    public function is_comfy(): bool
    {
        return $this->base !== '' && !str_contains($this->base, '/sdapi');
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    public function health(): array
    {
        $response = $this->request('GET', '/system_stats', null, [], 5);
        if (!$response['ok']) {
            return self::fail($response['error']);
        }
        $json = json_decode($response['body'], true);
        if (!is_array($json)) {
            return self::fail('system_stats returned no JSON');
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'version' => (string)($json['system']['comfyui_version'] ?? ''),
            'system'  => is_array($json['system'] ?? null) ? $json['system'] : [],
            'devices' => is_array($json['devices'] ?? null) ? $json['devices'] : [],
        ]];
    }

    /**
     * @param array<string,mixed> $graph API-format workflow graph
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public function prompt(array $graph, string $clientId = ''): array
    {
        $body = ['prompt' => $graph, 'client_id' => $clientId];
        $response = $this->request('POST', '/prompt', self::json($body), [], $this->timeout);
        if (!$response['ok']) {
            return self::fail($response['error']);
        }
        $json = json_decode($response['body'], true);
        if (!is_array($json) || !isset($json['prompt_id'])) {
            return self::fail('prompt rejected: ' . self::excerpt($response['body']));
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'prompt_id'   => (string)$json['prompt_id'],
            'number'      => (int)($json['number'] ?? 0),
            'node_errors' => is_array($json['node_errors'] ?? null) ? $json['node_errors'] : [],
        ]];
    }

    /** @return array{ok:bool,data:array{entry:array<string,mixed>},error:string} */
    public function history(string $promptId): array
    {
        $path = '/history/' . rawurlencode($promptId);
        $response = $this->request('GET', $path, null, [], 10);
        if (!$response['ok']) {
            return ['ok' => false, 'data' => ['entry' => []], 'error' => $response['error']];
        }
        $json  = json_decode($response['body'], true);
        $entry = is_array($json) && is_array($json[$promptId] ?? null) ? $json[$promptId] : [];
        return ['ok' => true, 'error' => '', 'data' => ['entry' => $entry]];
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    public function queue(): array
    {
        $response = $this->request('GET', '/queue', null, [], 5);
        if (!$response['ok']) {
            return self::fail($response['error']);
        }
        $json = json_decode($response['body'], true);
        if (!is_array($json)) {
            return self::fail('queue returned no JSON');
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'running' => is_array($json['queue_running'] ?? null) ? $json['queue_running'] : [],
            'pending' => is_array($json['queue_pending'] ?? null) ? $json['queue_pending'] : [],
        ]];
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    public function interrupt(): array
    {
        return $this->simple_post('/interrupt', []);
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    public function free(bool $unloadModels = true, bool $freeMemory = true): array
    {
        return $this->simple_post('/free', [
            'unload_models' => $unloadModels,
            'free_memory'   => $freeMemory,
        ]);
    }

    /**
     * Stage an input image (LoadImage nodes read from ComfyUI's input folder).
     *
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public function upload_image(string $filePath, string $name = '', string $subfolder = 'studio'): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return self::fail('upload source not readable: ' . basename($filePath));
        }
        if (!$this->is_comfy()) {
            return self::fail('endpoint is not a ComfyUI server: ' . $this->base);
        }
        if (!function_exists('curl_init')) {
            return self::fail('php curl extension missing');
        }
        $name = $name !== '' ? $name : basename($filePath);
        $ch = curl_init($this->base . '/upload/image');
        $mime = function_exists('mime_content_type') ? (string)mime_content_type($filePath) : '';
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER     => $this->headers(),
            CURLOPT_POSTFIELDS     => [
                'image'     => new CURLFile($filePath, $mime !== '' ? $mime : 'image/png', $name),
                'overwrite' => 'true',
                'subfolder' => $subfolder,
            ],
        ]);
        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($raw === false || $code !== 200) {
            return self::fail('upload failed (HTTP ' . $code . ')');
        }
        $json = json_decode((string)$raw, true);
        if (!is_array($json) || empty($json['name'])) {
            return self::fail('upload returned no file name');
        }
        $folder = (string)($json['subfolder'] ?? $subfolder);
        $name   = (string)$json['name'];
        return ['ok' => true, 'error' => '', 'data' => [
            'name'      => $name,
            'subfolder' => $folder,
            'type'      => 'input',
            'ref'       => $folder !== '' ? $folder . '/' . $name : $name,
        ]];
    }

    /**
     * Download a generated image through /view.
     *
     * @return array{ok:bool,data:array{bytes:string},error:string}
     */
    public function view(string $filename, string $subfolder = '', string $type = 'output'): array
    {
        $query = http_build_query([
            'filename'  => $filename,
            'subfolder' => $subfolder,
            'type'      => $type,
        ]);
        $response = $this->request('GET', '/view?' . $query, null, [], $this->timeout);
        if (!$response['ok']) {
            return ['ok' => false, 'data' => ['bytes' => ''], 'error' => $response['error']];
        }
        return ['ok' => true, 'error' => '', 'data' => ['bytes' => $response['body']]];
    }

    /** @param array<string,mixed> $payload */
    private function simple_post(string $path, array $payload): array
    {
        $response = $this->request('POST', $path, self::json($payload), [], 10);
        if (!$response['ok']) {
            return self::fail($response['error']);
        }
        return ['ok' => true, 'error' => '', 'data' => ['http' => $response['code']]];
    }

    /** @param array<string,mixed> $payload */
    private static function json(array $payload): string
    {
        return (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function excerpt(string $body): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $body) ?? $body);
        return strlen($text) > 180 ? substr($text, 0, 180) . '...' : $text;
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }

    /** @return list<string> */
    private function headers(): array
    {
        $headers = ['Content-Type: application/json'];
        $key = trim((string)(getenv('KINO_IMG_API_KEY') ?: ''));
        if ($key !== '') {
            $headers[] = 'Authorization: Bearer ' . $key;
        }
        return $headers;
    }

    /**
     * @param list<string> $headers
     * @return array{ok:bool,code:int,body:string,error:string}
     */
    private function request(
        string $method,
        string $path,
        ?string $body,
        array $headers,
        int $timeout
    ): array {
        if (!$this->is_comfy()) {
            return ['ok' => false, 'code' => 0, 'body' => '',
                    'error' => 'endpoint is not a ComfyUI server: ' . $this->base];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'code' => 0, 'body' => '', 'error' => 'php curl extension missing'];
        }
        $ch = curl_init($this->base . $path);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => max(3, $timeout),
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER     => array_merge($this->headers(), $headers),
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST]       = true;
            $options[CURLOPT_POSTFIELDS] = (string)$body;
        }
        curl_setopt_array($ch, $options);
        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($raw === false) {
            return ['ok' => false, 'code' => 0, 'body' => '',
                    'error' => 'ComfyUI unreachable: ' . (string)curl_error($ch)];
        }
        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'code' => $code, 'body' => (string)$raw,
                    'error' => 'ComfyUI HTTP ' . $code . ': ' . self::excerpt((string)$raw)];
        }
        return ['ok' => true, 'code' => $code, 'body' => (string)$raw, 'error' => ''];
    }
}
