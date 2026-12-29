<?php

/**
 * Rev. 108: layered interchange export for Krita / GIMP round-trips.
 *
 * Builds OpenRaster (.ora, mimetype image/openraster) and Krita (.kra,
 * mimetype application/x-krita) archives from a stack of PNG layers plus a
 * merged PNG. Archives use a plain stored-ZIP writer - no zip extension.
 */

declare(strict_types=1);

final class MediaLayeredExport
{
    /**
     * @param array{width:int,height:int,layers:list<array<string,mixed>>,merged_png:string} $stack
     * @return array{ok:bool,data:array{bytes:string,mime:string,entries:int},error:string}
     */
    public static function openraster(array $stack): array
    {
        $check = self::validate($stack);
        if ($check !== '') {
            return self::fail($check);
        }
        $entries = [['name' => 'mimetype', 'data' => 'image/openraster']];
        $layers  = '';
        foreach (array_values($stack['layers']) as $index => $layer) {
            $src = 'data/layer' . $index . '.png';
            $entries[] = ['name' => $src, 'data' => (string)$layer['png']];
            $layers .= '<layer name="' . self::esc((string)($layer['name'] ?? ('Layer ' . ($index + 1))))
                . '" src="' . $src . '" x="0" y="0" opacity="1.0" visibility="visible"'
                . ' composite-op="svg:src-over"/>';
        }
        $entries[] = ['name' => 'stack.xml', 'data' => '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<image w="' . (int)$stack['width'] . '" h="' . (int)$stack['height']
            . '" version="0.0.3" xres="300" yres="300"><stack>' . $layers . '</stack></image>' . "\n"];
        $entries[] = ['name' => 'mergedimage.png', 'data' => (string)$stack['merged_png']];
        return self::archive($entries, 'image/openraster');
    }

    /**
     * @param array{width:int,height:int,layers:list<array<string,mixed>>,merged_png:string} $stack
     * @return array{ok:bool,data:array{bytes:string,mime:string,entries:int},error:string}
     */
    public static function krita(array $stack): array
    {
        $check = self::validate($stack);
        if ($check !== '') {
            return self::fail($check);
        }
        $entries = [['name' => 'mimetype', 'data' => 'application/x-krita']];
        $nodes   = '';
        foreach (array_values($stack['layers']) as $index => $layer) {
            $file = 'layers/layer' . ($index + 1);
            $entries[] = ['name' => $file, 'data' => (string)$layer['png']];
            $nodes .= '<layer name="' . self::esc((string)($layer['name'] ?? ('Layer ' . ($index + 1))))
                . '" opacity="255" composite-op="svg:src-over" x="0" y="0" filename="' . $file
                . '" colorspacename="RGBA" nodetype="paintlayer"/>';
        }
        $entries[] = ['name' => 'maindoc.xml', 'data' => '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<image xmlns="http://www.calligra.org/DTD/image" version="0.0.1" width="'
            . (int)$stack['width'] . '" height="' . (int)$stack['height']
            . '" name="cinehaus-media" colorspacename="RGBA" x-res="300" y-res="300"><stack>'
            . $nodes . '</stack></image>' . "\n"];
        $entries[] = ['name' => 'mergedimage.png', 'data' => (string)$stack['merged_png']];
        $entries[] = ['name' => 'preview.png', 'data' => (string)$stack['merged_png']];
        return self::archive($entries, 'application/x-krita');
    }

    /** @return array{ok:bool,data:array{path:string,bytes:int},error:string} */
    public static function save(string $bytes, string $path): array
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'data' => ['path' => '', 'bytes' => 0],
                    'error' => 'directory not writable'];
        }
        if (file_put_contents($path, $bytes, LOCK_EX) === false) {
            return ['ok' => false, 'data' => ['path' => '', 'bytes' => 0], 'error' => 'file not writable'];
        }
        return ['ok' => true, 'error' => '', 'data' => ['path' => $path, 'bytes' => strlen($bytes)]];
    }

    /** @param array<string,mixed> $stack */
    private static function validate(array $stack): string
    {
        if ((int)($stack['width'] ?? 0) < 1 || (int)($stack['height'] ?? 0) < 1) {
            return 'layer stack needs width and height';
        }
        if (!is_array($stack['layers'] ?? null) || $stack['layers'] === []) {
            return 'layer stack needs at least one layer';
        }
        if ((string)($stack['merged_png'] ?? '') === '') {
            return 'layer stack needs a merged PNG';
        }
        return '';
    }

    /**
     * @param list<array{name:string,data:string}> $entries
     * @return array{ok:bool,data:array{bytes:string,mime:string,entries:int},error:string}
     */
    private static function archive(array $entries, string $mime): array
    {
        if ($entries === []) {
            return self::fail('archive needs entries');
        }
        return ['ok' => true, 'error' => '', 'data' => [
            'bytes'   => self::zip_entries($entries),
            'mime'    => $mime,
            'entries' => count($entries),
        ]];
    }

    /**
     * Stored-ZIP (method 0) writer with a fixed DOS timestamp - deterministic.
     *
     * @param list<array{name:string,data:string}> $entries
     */
    private static function zip_entries(array $entries): string
    {
        $local   = '';
        $central = '';
        $offset  = 0;
        $time    = 0;
        $date    = (46 << 9) | (1 << 5) | 1;
        foreach ($entries as $entry) {
            $name = (string)$entry['name'];
            $data = (string)$entry['data'];
            $crc  = crc32($data);
            $size = strlen($data);
            $head = "PK\x03\x04" . pack('vvvvv', 20, 0x0800, 0, $time, $date)
                . pack('VVV', $crc, $size, $size)
                . pack('vv', strlen($name), 0) . $name;
            $local .= $head . $data;
            $central .= "PK\x01\x02" . pack('vvvvvv', 20, 20, 0x0800, 0, $time, $date)
                . pack('VVV', $crc, $size, $size)
                . pack('vvvvv', strlen($name), 0, 0, 0, 0)
                . pack('VV', 0, $offset) . $name;
            $offset += strlen($head) + $size;
        }
        $end = "PK\x05\x06" . pack('vvvv', 0, 0, count($entries), count($entries))
            . pack('VVv', strlen($central), $offset, 0);
        return $local . $central . $end;
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** @return array{ok:bool,data:array<string,mixed>,error:string} */
    private static function fail(string $error): array
    {
        return ['ok' => false, 'data' => ['bytes' => '', 'mime' => '', 'entries' => 0], 'error' => $error];
    }
}
