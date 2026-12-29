<?php

/**
 * Rev. 108: Media Studio job runner.
 *
 * pipeline: upload inputs -> resolve workflow JSON -> POST /prompt ->
 * poll /history with backoff and a hard deadline -> download via /view ->
 * store under app/media with a provenance sidecar. Every step records its
 * state in the job store; failures never throw and always leave a job record.
 */

declare(strict_types=1);

final class MediaComfyRunner
{
    private MediaComfyClient $client;
    private MediaJobStore $store;

    public function __construct(MediaComfyClient $client, MediaJobStore $store)
    {
        $this->client = $client;
        $this->store  = $store;
    }

    /**
     * @param array{
     *   template:string, params:array<string,mixed>, inputs?:array<string,string>,
     *   target:array{dir:string,name:string,ext?:string}, max_wait?:int,
     *   meta?:array<string,mixed>
     * } $plan
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public function run(array $plan): array
    {
        $template = (string)($plan['template'] ?? '');
        $params   = is_array($plan['params'] ?? null) ? $plan['params'] : [];
        $target   = is_array($plan['target'] ?? null) ? $plan['target'] : [];
        $inputs   = is_array($plan['inputs'] ?? null) ? $plan['inputs'] : [];
        $meta     = is_array($plan['meta'] ?? null) ? $plan['meta'] : [];
        $maxWait  = max(30, (int)($plan['max_wait'] ?? 900));
        $dir      = (string)($target['dir'] ?? '');
        if (!$this->inside_media($dir)) {
            return self::fail('target directory must live under app/media: ' . $dir);
        }
        $created = $this->store->create([
            'template' => $template,
            'target'   => rtrim($this->relative($dir), '/') . '/' . (string)($target['name'] ?? ''),
            'meta'     => $meta,
        ]);
        if (!$created['ok']) {
            return self::fail($created['error']);
        }
        $jobId  = (string)$created['data']['id'];
        $start  = microtime(true);
        foreach ($inputs as $token => $filePath) {
            $upload = $this->client->upload_image((string)$filePath);
            if (!$upload['ok']) {
                return $this->fail_job($jobId, 'input upload failed: ' . $upload['error']);
            }
            $params[(string)$token] = (string)$upload['data']['ref'];
        }
        $graph = MediaComfyGraphs::build($template, $params);
        if (!$graph['ok']) {
            return $this->fail_job($jobId, $graph['error']);
        }
        $queued = $this->client->prompt($graph['data'], 'cinehaus-media-studio');
        if (!$queued['ok']) {
            return $this->fail_job($jobId, $queued['error']);
        }
        $promptId = (string)$queued['data']['prompt_id'];
        $this->store->update($jobId, ['state' => 'running', 'prompt_id' => $promptId]);

        $image = $this->await($promptId, $maxWait);
        if (!$image['ok']) {
            return $this->fail_job($jobId, $image['error'], $promptId);
        }
        $bytes = $this->client->view(
            (string)$image['data']['filename'],
            (string)$image['data']['subfolder'],
            (string)$image['data']['type']
        );
        if (!$bytes['ok'] || $bytes['data']['bytes'] === '') {
            return $this->fail_job($jobId, 'download failed: ' . $bytes['error'], $promptId);
        }
        $stored = $this->store_output(
            ['dir' => $dir, 'name' => (string)($target['name'] ?? 'asset'), 'ext' => (string)($target['ext'] ?? '')],
            (string)$image['data']['filename'],
            $bytes['data']['bytes'],
            $meta + ['template' => $template, 'prompt_id' => $promptId]
        );
        if (!$stored['ok']) {
            return $this->fail_job($jobId, $stored['error'], $promptId);
        }
        $elapsed = round(microtime(true) - $start, 1);
        $this->store->update($jobId, [
            'state'     => 'done',
            'prompt_id' => $promptId,
            'output'    => $stored['data']['path'],
            'sidecar'   => $stored['data']['sidecar'],
            'elapsed_s' => $elapsed,
        ]);
        return ['ok' => true, 'error' => '', 'data' => [
            'job_id'    => $jobId,
            'prompt_id' => $promptId,
            'state'     => 'done',
            'path'      => $stored['data']['path'],
            'sidecar'   => $stored['data']['sidecar'],
            'elapsed_s' => $elapsed,
        ]];
    }

    /**
     * Job record plus live queue position (polling hook for the CLI).
     *
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public function status(string $jobId): array
    {
        $job = $this->store->get($jobId);
        if ($job === null) {
            return self::fail('unknown job: ' . $jobId);
        }
        $position = null;
        $running  = false;
        $promptId = (string)($job['prompt_id'] ?? '');
        if ($promptId !== '' && in_array((string)($job['state'] ?? ''), ['queued', 'running'], true)) {
            $queue = $this->client->queue();
            if ($queue['ok']) {
                foreach ($queue['data']['running'] as $entry) {
                    if (is_array($entry) && (string)($entry[1] ?? '') === $promptId) {
                        $running = true;
                    }
                }
                foreach ($queue['data']['pending'] as $index => $entry) {
                    if (is_array($entry) && (string)($entry[1] ?? '') === $promptId) {
                        $position = (int)$index + 1;
                    }
                }
            }
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'job'            => $job,
            'queue_running'  => $running,
            'queue_position' => $position,
        ]];
    }

    /**
     * Poll /history until the prompt yields an image, fails or times out.
     *
     * @return array{ok:bool,data:array{filename:string,subfolder:string,type:string},error:string}
     */
    private function await(string $promptId, int $maxWait): array
    {
        $started  = microtime(true);
        $interval = 1;
        while (true) {
            $history = $this->client->history($promptId);
            if (!$history['ok']) {
                return ['ok' => false, 'data' => [], 'error' => $history['error']];
            }
            $entry = $history['data']['entry'];
            if ($entry !== []) {
                $status = is_array($entry['status'] ?? null) ? $entry['status'] : [];
                if ((string)($status['status_str'] ?? '') === 'error') {
                    return ['ok' => false, 'data' => [],
                            'error' => 'ComfyUI execution error: ' . $this->status_message($status)];
                }
                $image = $this->first_image($entry);
                if ($image !== null) {
                    return ['ok' => true, 'error' => '', 'data' => $image];
                }
                if (($status['completed'] ?? false) === true) {
                    return ['ok' => false, 'data' => [], 'error' => 'prompt completed without images'];
                }
            }
            if ((microtime(true) - $started) >= $maxWait) {
                return ['ok' => false, 'data' => [], 'error' => 'timed out after ' . $maxWait . ' s'];
            }
            sleep($interval);
            $interval = min(5, $interval + 1);
        }
    }

    /**
     * @param array<string,mixed> $entry
     * @return array{filename:string,subfolder:string,type:string}|null
     */
    private function first_image(array $entry): ?array
    {
        $outputs = $entry['outputs'] ?? [];
        if (!is_array($outputs)) {
            return null;
        }
        foreach ($outputs as $node) {
            $images = is_array($node) && is_array($node['images'] ?? null) ? $node['images'] : [];
            foreach ($images as $image) {
                if (is_array($image) && !empty($image['filename'])) {
                    return [
                        'filename'  => (string)$image['filename'],
                        'subfolder' => (string)($image['subfolder'] ?? ''),
                        'type'      => (string)($image['type'] ?? 'output'),
                    ];
                }
            }
        }
        return null;
    }

    /** @param array<string,mixed> $status */
    private function status_message(array $status): string
    {
        $messages = is_array($status['messages'] ?? null) ? $status['messages'] : [];
        foreach (array_reverse($messages) as $message) {
            if (!is_array($message) || ($message[0] ?? '') !== 'execution_error') {
                continue;
            }
            $payload = is_array($message[1] ?? null) ? $message[1] : [];
            $text = (string)($payload['exception_message'] ?? 'execution interrupted');
            return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        }
        return 'execution interrupted';
    }

    /**
     * Persist the downloaded image plus its provenance sidecar.
     *
     * @param array{dir:string,name:string,ext:string} $target
     * @param array<string,mixed>                      $meta
     * @return array{ok:bool,data:array{path:string,sidecar:string},error:string}
     */
    private function store_output(array $target, string $sourceName, string $bytes, array $meta): array
    {
        $dir = rtrim($target['dir'], '/');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'data' => ['path' => '', 'sidecar' => ''], 'error' => 'target dir not writable'];
        }
        $ext = strtolower(pathinfo($sourceName, PATHINFO_EXTENSION));
        if ($target['ext'] !== '') {
            $ext = strtolower(ltrim($target['ext'], '.'));
        }
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            $ext = 'png';
        }
        $slug    = self::slug($target['name']);
        $path    = $dir . '/' . $slug . '.' . $ext;
        $version = 2;
        while (is_file($path)) {
            $path = $dir . '/' . $slug . '_v' . $version . '.' . $ext;
            $version++;
        }
        if (file_put_contents($path, $bytes, LOCK_EX) === false) {
            return ['ok' => false, 'data' => ['path' => '', 'sidecar' => ''], 'error' => 'output not writable'];
        }
        $sidecar = $this->write_sidecar($path, $meta);
        return ['ok' => true, 'error' => '', 'data' => [
            'path'    => $this->relative($path),
            'sidecar' => $this->relative($sidecar),
        ]];
    }

    /** @param array<string,mixed> $meta */
    private function write_sidecar(string $assetPath, array $meta): string
    {
        $sidecar = $assetPath . '.license.txt';
        $lines = [
            'CINEHAUS Media Studio asset - provenance sidecar (Rev. 108)',
            'asset:      ' . basename($assetPath),
            'generator:  app/media/studio (ComfyUI)',
        ];
        $keys = ['template', 'prompt_id', 'style', 'lighting', 'format', 'model', 'seed', 'prompt', 'negative'];
        foreach ($keys as $key) {
            if (isset($meta[$key]) && (string)$meta[$key] !== '') {
                $lines[] = str_pad($key . ':', 12) . (string)$meta[$key];
            }
        }
        $lines[] = 'license:    output license depends on the generating model - verify before commercial use';
        $lines[] = 'generated:  ' . date('c');
        file_put_contents($sidecar, implode("\n", $lines) . "\n", LOCK_EX);
        return $sidecar;
    }

    private function inside_media(string $dir): bool
    {
        if ($dir === '' || str_contains($dir, '..')) {
            return false;
        }
        $root = rtrim((string)realpath(dirname(__DIR__, 3)), '/');
        $abs  = str_starts_with($dir, '/') ? $dir : $root . '/' . ltrim($dir, '/');
        return str_starts_with($abs, $root . '/media/');
    }

    private function relative(string $abs): string
    {
        $root = rtrim((string)realpath(dirname(__DIR__, 3)), '/');
        $real = realpath($abs);
        $path = $real !== false ? $real : $abs;
        return str_starts_with($path, $root . '/') ? substr($path, strlen($root) + 1) : $path;
    }

    private static function slug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');
        return $slug !== '' ? $slug : 'asset';
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private function fail_job(string $jobId, string $error, string $promptId = ''): array
    {
        $patch = ['state' => 'failed', 'error' => $error];
        if ($promptId !== '') {
            $patch['prompt_id'] = $promptId;
        }
        $this->store->update($jobId, $patch);
        return self::fail($error, $jobId);
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error, string $jobId = ''): array
    {
        return ['ok' => false, 'data' => $jobId !== '' ? ['job_id' => $jobId] : [], 'error' => $error];
    }
}
