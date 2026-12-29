<?php

/**
 * Rev. 108: custom user asset library (uploads, logos, ControlNet / IP-Adapter
 * references, edit targets).
 *
 * Files live under app/media/studio/library/files/ (Apache-denied by the
 * studio .htaccess) and are indexed in library.json. Uploads are validated by
 * extension whitelist, magic bytes and size ceiling before they are stored.
 */

declare(strict_types=1);

final class MediaAssetLibrary
{
    public const KINDS = [
        'base', 'edit_target', 'logo', 'controlnet',
        'ipadapter_style', 'ipadapter_face', 'mask', 'segmentation',
    ];

    private const RASTER_EXT = ['png', 'jpg', 'jpeg', 'webp'];
    private const VECTOR_EXT = ['svg'];
    private const SVG_KINDS  = ['logo', 'base'];
    private const MAX_BYTES  = 16777216;

    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = rtrim($root ?? (dirname(__DIR__) . '/library'), '/');
    }

    public function root(): string
    {
        return $this->root;
    }

    public function files_dir(): string
    {
        return $this->root . '/files';
    }

    /**
     * Import a browser/CLI upload ($_FILES entry shape).
     *
     * @param array{name?:string,tmp_name?:string,size?:int,error?:int} $upload
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public function import(array $upload, string $kind): array
    {
        if (!in_array($kind, self::KINDS, true)) {
            return self::fail('unknown asset kind: ' . $kind);
        }
        if ((int)($upload['error'] ?? 0) !== 0) {
            return self::fail('upload error code ' . (int)$upload['error']);
        }
        $tmp = (string)($upload['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp) || !is_readable($tmp)) {
            return self::fail('upload temp file missing');
        }
        $name  = basename((string)($upload['name'] ?? 'upload'));
        $ext   = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allow = in_array($kind, self::SVG_KINDS, true)
            ? array_merge(self::RASTER_EXT, self::VECTOR_EXT) : self::RASTER_EXT;
        if (!in_array($ext, $allow, true)) {
            return self::fail('unsupported file type .' . $ext . ' for kind ' . $kind);
        }
        $bytes = filesize($tmp);
        if ($bytes === false || $bytes <= 0) {
            return self::fail('upload is empty');
        }
        if ($bytes > self::MAX_BYTES) {
            return self::fail('upload exceeds the 16 MB ceiling');
        }
        $binary = (string)file_get_contents($tmp);
        $sniff  = $ext === 'svg' ? MediaVectorPipeline::looks_like_svg($binary) : self::looks_like_raster($binary);
        if (!$sniff) {
            return self::fail('file content does not match the declared type');
        }
        if ($ext === 'svg') {
            $binary = MediaVectorPipeline::sanitize_svg($binary);
        }
        return $this->store($binary, $name, $ext, $kind, 'upload', []);
    }

    /**
     * Index an existing file below app/media (e.g. a generated picture that
     * should become an edit target) without copying it.
     *
     * @param array<string,mixed> $meta
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    public function register(string $relativePath, string $kind, array $meta = []): array
    {
        if (!in_array($kind, self::KINDS, true)) {
            return self::fail('unknown asset kind: ' . $kind);
        }
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (!str_starts_with($clean, 'media/') || str_contains($clean, '..')) {
            return self::fail('register path must start with media/ without traversal');
        }
        $abs = self::app_root() . '/' . $clean;
        if (!is_file($abs)) {
            return self::fail('file not found: ' . $clean);
        }
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $sha = hash_file('sha256', $abs);
        if ($sha === false) {
            return self::fail('file not readable: ' . $clean);
        }
        $existing = $this->find_by_sha($sha, $kind);
        if ($existing !== null) {
            return ['ok' => true, 'error' => '', 'data' => $existing + ['duplicate' => true]];
        }
        $entry = [
            'id'      => 'ca_' . substr($sha, 0, 12),
            'kind'    => $kind,
            'file'    => $clean,
            'ext'     => $ext,
            'sha256'  => $sha,
            'bytes'   => (int)filesize($abs),
            'width'   => null,
            'height'  => null,
            'source'  => 'registered',
            'added'   => date('c'),
        ] + $meta;
        $size = @getimagesize($abs);
        if (is_array($size)) {
            $entry['width']  = (int)$size[0];
            $entry['height'] = (int)$size[1];
        }
        return $this->append($entry);
    }

    /**
     * @param array<string,mixed> $meta
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    private function store(
        string $binary,
        string $name,
        string $ext,
        string $kind,
        string $source,
        array $meta
    ): array {
        $sha = hash('sha256', $binary);
        $existing = $this->find_by_sha($sha, $kind);
        if ($existing !== null) {
            return ['ok' => true, 'error' => '', 'data' => $existing + ['duplicate' => true]];
        }
        if (!$this->ensure_dir()) {
            return self::fail('library directory not writable');
        }
        $file = self::slug(pathinfo($name, PATHINFO_FILENAME)) . '-' . substr($sha, 0, 6) . '.' . $ext;
        $abs  = $this->files_dir() . '/' . $file;
        if (file_put_contents($abs, $binary, LOCK_EX) === false) {
            return self::fail('asset file not writable');
        }
        $width = null;
        $height = null;
        $size = @getimagesize($abs);
        if (is_array($size)) {
            $width  = (int)$size[0];
            $height = (int)$size[1];
        }
        $entry = [
            'id'            => 'ca_' . substr($sha, 0, 12),
            'kind'          => $kind,
            'file'          => $this->relative($abs),
            'ext'           => $ext,
            'sha256'        => $sha,
            'bytes'         => strlen($binary),
            'width'         => $width,
            'height'        => $height,
            'original_name' => $name,
            'source'        => $source,
            'added'         => date('c'),
        ] + $meta;
        return $this->append($entry);
    }

    /**
     * @param array<string,mixed> $entry
     * @return array{ok:bool,data:array<string,mixed>,error:string}
     */
    private function append(array $entry): array
    {
        $doc = $this->read_index();
        $doc['assets'][] = $entry;
        if (!$this->write_index($doc)) {
            return self::fail('library index not writable');
        }
        return ['ok' => true, 'error' => '', 'data' => $entry];
    }

    /** @return list<array<string,mixed>> */
    public function all(string $kind = ''): array
    {
        $out = [];
        foreach ($this->read_index()['assets'] as $asset) {
            if (!is_array($asset)) {
                continue;
            }
            if ($kind === '' || (string)($asset['kind'] ?? '') === $kind) {
                $out[] = $asset;
            }
        }
        return $out;
    }

    /** @return array<string,mixed>|null */
    public function get(string $id): ?array
    {
        foreach ($this->read_index()['assets'] as $asset) {
            if (is_array($asset) && (string)($asset['id'] ?? '') === $id) {
                return $asset;
            }
        }
        return null;
    }

    /** Absolute path of an indexed asset, or null when it is missing. */
    public function path(string $id): ?string
    {
        $asset = $this->get($id);
        if ($asset === null) {
            return null;
        }
        $rel = ltrim((string)($asset['file'] ?? ''), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return null;
        }
        $abs = self::app_root() . '/' . $rel;
        return is_file($abs) ? $abs : null;
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    public function remove(string $id, bool $deleteFile = true): array
    {
        $doc = $this->read_index();
        $keep = [];
        $removed = null;
        foreach ($doc['assets'] as $asset) {
            if (is_array($asset) && (string)($asset['id'] ?? '') === $id && $removed === null) {
                $removed = $asset;
                continue;
            }
            $keep[] = $asset;
        }
        if ($removed === null) {
            return self::fail('unknown asset: ' . $id);
        }
        $doc['assets'] = $keep;
        if (!$this->write_index($doc)) {
            return self::fail('library index not writable');
        }
        if ($deleteFile && str_starts_with((string)($removed['file'] ?? ''), 'media/studio/library/files/')) {
            $abs = self::app_root() . '/' . (string)$removed['file'];
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
        return ['ok' => true, 'error' => '', 'data' => ['removed' => (string)$id]];
    }

    /** @return array<string,mixed>|null */
    private function find_by_sha(string $sha, string $kind): ?array
    {
        foreach ($this->read_index()['assets'] as $asset) {
            if (is_array($asset)
                && (string)($asset['sha256'] ?? '') === $sha
                && (string)($asset['kind'] ?? '') === $kind
            ) {
                return $asset;
            }
        }
        return null;
    }

    private static function looks_like_raster(string $binary): bool
    {
        if (str_starts_with($binary, "\x89PNG")) {
            return true;
        }
        if (str_starts_with($binary, "\xFF\xD8\xFF")) {
            return true;
        }
        return strlen($binary) > 12
            && substr($binary, 0, 4) === 'RIFF'
            && substr($binary, 8, 4) === 'WEBP';
    }

    /** @return array{assets:list<mixed>} */
    private function read_index(): array
    {
        $path = $this->root . '/library.json';
        $raw  = is_file($path) ? (string)file_get_contents($path) : '';
        $doc  = $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($doc)) {
            return ['assets' => []];
        }
        $doc['assets'] = is_array($doc['assets'] ?? null) ? array_values($doc['assets']) : [];
        return $doc;
    }

    /** @param array<string,mixed> $doc */
    private function write_index(array $doc): bool
    {
        if (!$this->ensure_dir()) {
            return false;
        }
        $doc['schema']   = 'cinehaus.media_studio.assets.v1';
        $doc['revision'] = 'Rev. 108';
        $json = json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $json !== false && file_put_contents($this->root . '/library.json', $json . "\n", LOCK_EX) !== false;
    }

    private function ensure_dir(): bool
    {
        return is_dir($this->files_dir()) || mkdir($this->files_dir(), 0775, true) || is_dir($this->files_dir());
    }

    private static function slug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');
        return $slug !== '' ? substr($slug, 0, 48) : 'asset';
    }

    private function relative(string $abs): string
    {
        $root = self::app_root();
        return str_starts_with($abs, $root . '/') ? substr($abs, strlen($root) + 1) : $abs;
    }

    private static function app_root(): string
    {
        return rtrim((string)realpath(dirname(__DIR__, 3)), '/');
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => [], 'error' => $error];
    }
}
