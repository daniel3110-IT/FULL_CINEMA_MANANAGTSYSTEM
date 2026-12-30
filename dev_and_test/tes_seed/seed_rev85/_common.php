<?php
/** Rev. 85 seed suite helpers (CLI only, deterministic, idempotent). */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\\n"); }
require_once __DIR__ . '/../../../app/db.php';
function r85_flag(string $k): bool { $v = getenv($k); return $v !== false && $v !== '' && $v !== '0'; }
function r85_cleanup_band(string $table, string $col, int $from, int $to): void
{
    try { pdo()->prepare("DELETE FROM `" . $table . "` WHERE `" . $col . "` BETWEEN ? AND ?")->execute([$from, $to]); }
    catch (Throwable $e) { echo "[cleanup skip] $table: " . $e->getMessage() . "\\n"; }
}
function r85_insert_chunked(string $sqlPrefix, array $rows, int $perRow, int $chunk = 50): int
{
    $done = 0;
    foreach (array_chunk($rows, $chunk) as $part) {
        $ph = implode(',', array_fill(0, count($part), '(' . implode(',', array_fill(0, $perRow, '?')) . ')'));
        $args = [];
        foreach ($part as $r) { foreach ($r as $v) { $args[] = $v; } }
        pdo()->prepare($sqlPrefix . ' VALUES ' . $ph)->execute($args);
        $done += count($part);
    }
    return $done;
}
