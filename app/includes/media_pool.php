<?php

/**
 * Phase II S2-009 (F-070): read-only media pool browser over app/media.
 *
 * Scans the media folders (movies, ads, mascots, gallery, …) with size and
 * file info — no uploads, no deletes, no DB writes. Pure filesystem reads.
 */

declare(strict_types=1);

/** Absolute path of the media root (app/media). */
function media_pool_wurzel(): string
{
    $wurzel = realpath(__DIR__ . '/../media');
    return $wurzel !== false ? $wurzel : __DIR__ . '/../media';
}

/**
 * Scan up to $maxTiefe folder levels below app/media.
 *
 * @return list<array{folder:string,anzahl:int,bytes:int,
 *   dateien:list<array{name:string,bytes:int,mtime:int}>}>
 */
function media_pool_ordner(int $maxTiefe = 2, int $maxDateien = 12): array
{
    $wurzel = media_pool_wurzel();
    if (!is_dir($wurzel)) {
        return [];
    }
    $ordner = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($wurzel, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $pfad => $info) {
        /** @var SplFileInfo $info */
        if (!$info->isDir()) {
            continue;
        }
        $relativ = trim(str_replace($wurzel, '', (string)$pfad), DIRECTORY_SEPARATOR);
        $tiefe = $relativ === '' ? 0 : substr_count($relativ, DIRECTORY_SEPARATOR) + 1;
        if ($tiefe > $maxTiefe) {
            continue;
        }
        $ordner[$relativ] = ['folder' => $relativ, 'anzahl' => 0, 'bytes' => 0, 'dateien' => []];
    }
    foreach ($iterator as $pfad => $info) {
        /** @var SplFileInfo $info */
        if (!$info->isFile()) {
            continue;
        }
        $relativ = str_replace($wurzel . DIRECTORY_SEPARATOR, '', (string)$pfad);
        $teile = explode(DIRECTORY_SEPARATOR, $relativ);
        array_pop($teile);
        $ordnerKey = implode(DIRECTORY_SEPARATOR, $teile);
        if (!isset($ordner[$ordnerKey])) {
            continue;
        }
        $ordner[$ordnerKey]['anzahl']++;
        $ordner[$ordnerKey]['bytes'] += (int)$info->getSize();
        if (count($ordner[$ordnerKey]['dateien']) < $maxDateien) {
            $ordner[$ordnerKey]['dateien'][] = [
                'name' => $info->getFilename(),
                'bytes' => (int)$info->getSize(),
                'mtime' => (int)$info->getMTime(),
            ];
        }
    }
    ksort($ordner);
    return array_values($ordner);
}

/** Human-readable size (KB/MB) for the media pool. */
function media_pool_groesse(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }
    return $bytes . ' B';
}
