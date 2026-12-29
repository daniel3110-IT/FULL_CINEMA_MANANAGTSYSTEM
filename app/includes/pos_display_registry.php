<?php

/**
 * Shared JSON-backed registry store for POS terminals and displays (Rev. 112).
 *
 * Dev/Test-only JSON persistence (no schema change needed; DML-only app user).
 * One cinema / location / zone can hold 1:n POS terminals and 1:n displays.
 *
 * Storage: <repo>/dev_and_test/registry/{pos_terminals,displays}.json
 */

declare(strict_types=1);

/** Absolute path to the registry storage directory. */
function pos_display_registry_dir(): string
{
    return __DIR__ . '/../../dev_and_test/registry';
}

/** Load a registry file → list of records (empty list on missing/corrupt). */
function pos_display_registry_load(string $name): array
{
    $file = pos_display_registry_dir() . '/' . $name . '.json';
    if (!is_file($file)) {
        return [];
    }
    $raw = @file_get_contents($file);
    if ($raw === false) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Save a registry file atomically with owner-only permissions. */
function pos_display_registry_save(string $name, array $records): bool
{
    $dir = pos_display_registry_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        return false;
    }
    $file = $dir . '/' . $name . '.json';
    $tmp  = $file . '.tmp';
    $json = json_encode(array_values($records), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }
    if (@file_put_contents($tmp, $json) === false) {
        return false;
    }
    @chmod($tmp, 0600);
    return @rename($tmp, $file);
}

/** Generate a stable sanitized registry id from a name. */
function pos_display_registry_slug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : ('entry-' . time());
}

/** Find a record index by id; returns -1 when not found. */
function pos_display_registry_index(array $records, string $id): int
{
    foreach ($records as $i => $rec) {
        if ((string)($rec['id'] ?? '') === $id) {
            return (int)$i;
        }
    }
    return -1;
}

/** Upsert one record (by id) into the given registry. */
function pos_display_registry_upsert(string $name, array $record): array
{
    $records = pos_display_registry_load($name);
    $idx = pos_display_registry_index($records, (string)($record['id'] ?? ''));
    if ($idx >= 0) {
        $records[$idx] = array_merge($records[$idx], $record);
    } else {
        $record['created_at'] = time();
        $records[] = $record;
    }
    pos_display_registry_save($name, $records);
    return $records;
}

/** Delete one record (by id) from the given registry. */
function pos_display_registry_delete(string $name, string $id): array
{
    $records = pos_display_registry_load($name);
    $idx = pos_display_registry_index($records, $id);
    if ($idx >= 0) {
        array_splice($records, $idx, 1);
        pos_display_registry_save($name, $records);
    }
    return $records;
}

/** Valid display aspect ratios (name => [w, h]). */
function pos_display_aspect_ratios(): array
{
    return [
        '16:9'  => [1920, 1080],
        '9:16'  => [1080, 1920],
        '21:9'  => [2560, 1097],
        '2:3'   => [1080, 1620],
        'custom' => [0, 0],
    ];
}

/** Supported display view targets. */
function pos_display_view_targets(): array
{
    return [
        'lageplan'    => ['Lageplan / Map', 'Site map (interactive floor plan)'],
        'besucher'    => ['Besucheransicht', 'Visitor view'],
        'spielplan'   => ['Aktueller Spielplan', 'Live showtime schedule'],
        'gastro'      => ['Menü / Gastro-Tafel', 'Concession / gastronomy menu'],
        'pos_customer' => ['POS Kundenansicht', 'POS customer-facing view'],
        'embed'       => ['Eigene URL / Embed', 'Custom embed URL'],
    ];
}
