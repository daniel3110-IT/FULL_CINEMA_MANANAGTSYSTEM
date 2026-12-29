<?php

/**
 * Rev. 108: file-based job store for the Media Studio runner.
 *
 * One JSON document per job under app/media/studio/state/jobs/ - queue state,
 * prompt id, prompt/negative, output path and error text survive a CLI exit
 * and give the poller (studio_cli.php status) something to read.
 */

declare(strict_types=1);

final class MediaJobStore
{
    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? (dirname(__DIR__) . '/state/jobs');
    }

    public function dir(): string
    {
        return $this->dir;
    }

    /**
     * @param array<string,mixed> $job
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public function create(array $job): array
    {
        if (!$this->ensure_dir()) {
            return self::fail('job directory not writable: ' . $this->dir);
        }
        $now    = time();
        $id     = 'ms_' . date('Ymd_His', $now) . '_' . bin2hex(random_bytes(3));
        $record = array_merge([
            'state'   => 'queued',
            'created' => $now,
            'updated' => $now,
        ], $job, ['id' => $id]);
        $path = $this->path($id);
        if ($path === null || !$this->write($path, $record)) {
            return self::fail('job record not writable');
        }
        return ['ok' => true, 'error' => '', 'data' => $record];
    }

    /**
     * @param array<string,mixed> $patch
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public function update(string $id, array $patch): array
    {
        $path = $this->path($id);
        $job  = $path !== null ? $this->read($path) : null;
        if ($job === null) {
            return self::fail('unknown job: ' . $id);
        }
        $job = array_merge($job, $patch, ['updated' => time()]);
        if (!$this->write($path, $job)) {
            return self::fail('job record not writable');
        }
        return ['ok' => true, 'error' => '', 'data' => $job];
    }

    /** @return array<string,mixed>|null */
    public function get(string $id): ?array
    {
        $path = $this->path($id);
        return $path !== null ? $this->read($path) : null;
    }

    /** @return list<array<string,mixed>> newest first */
    public function all(int $limit = 50): array
    {
        $jobs = [];
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            $job = $this->read($file);
            if ($job !== null) {
                $jobs[] = $job;
            }
        }
        usort($jobs, static fn (array $a, array $b): int => (int)($b['created'] ?? 0) <=> (int)($a['created'] ?? 0));
        return array_slice($jobs, 0, max(1, $limit));
    }

    /** Remove finished jobs older than the TTL; returns the number removed. */
    public function prune(int $ttlSeconds = 86400): int
    {
        $cutoff  = time() - max(60, $ttlSeconds);
        $removed = 0;
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            $job = $this->read($file);
            if ($job === null) {
                continue;
            }
            $finished = in_array((string)($job['state'] ?? ''), ['done', 'failed'], true);
            if ($finished && (int)($job['updated'] ?? 0) < $cutoff && @unlink($file)) {
                $removed++;
            }
        }
        return $removed;
    }

    private function ensure_dir(): bool
    {
        return is_dir($this->dir) || mkdir($this->dir, 0775, true) || is_dir($this->dir);
    }

    private function path(string $id): ?string
    {
        if (preg_match('/^[A-Za-z0-9_\-]{3,80}$/', $id) !== 1) {
            return null;
        }
        return $this->dir . '/' . $id . '.json';
    }

    /** @return array<string,mixed>|null */
    private function read(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }
        $doc = json_decode((string)file_get_contents($path), true);
        return is_array($doc) ? $doc : null;
    }

    /** @param array<string,mixed> $record */
    private function write(string $path, array $record): bool
    {
        $json = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }
        return file_put_contents($path, $json . "\n", LOCK_EX) !== false;
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }
}
