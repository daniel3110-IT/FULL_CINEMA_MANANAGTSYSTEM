<?php

/**
 * Rev. 122 (F-119): integrations.json schema validation + safe file helpers.
 * Authoritative flag contract: {"version": int, "flags": {name: bool, ...}}.
 */

declare(strict_types=1);

/** Absolute path of the active integrations flag file ('' when none found). */
function integrations_flag_datei(): string
{
    $file = trim((string)(getenv('CINEHAUS_INTEGRATIONS_FILE') ?: ''));
    if ($file !== '' && is_file($file)) {
        return $file;
    }
    $kandidaten = [
        __DIR__ . '/../../dev_and_test/docker_containers/integrations.json',
        __DIR__ . '/../../docker/dev/integrations.json',
    ];
    foreach ($kandidaten as $kandidat) {
        if (is_file($kandidat)) {
            return $kandidat;
        }
    }
    return '';
}

/**
 * Validate a decoded integrations.json payload.
 * @param mixed $json decoded json_decode(..., true)
 * @return array{ok:bool,errors:list<string>,flags:array<string,bool>}
 */
function integrations_schema_validate(mixed $json): array
{
    $errors = [];
    $flags = [];
    if (!is_array($json)) {
        return ['ok' => false, 'errors' => ['Root must be a JSON object.'], 'flags' => []];
    }
    if (!isset($json['version']) || !is_int($json['version']) || $json['version'] < 1) {
        $errors[] = 'Field "version" must be a positive integer.';
    }
    if (!isset($json['flags']) || !is_array($json['flags'])) {
        return ['ok' => false, 'errors' => array_merge($errors,
            ['Field "flags" must be an object of boolean values.']), 'flags' => []];
    }
    foreach ($json['flags'] as $name => $wert) {
        $name = (string)$name;
        if (preg_match('/^[a-z][a-z0-9_]{1,39}$/', $name) !== 1) {
            $errors[] = 'Invalid flag name "' . $name . '" (lower snake_case, 2-40 chars).';
            continue;
        }
        if (!is_bool($wert)) {
            $errors[] = 'Flag "' . $name . '" must be true or false.';
            continue;
        }
        $flags[$name] = $wert;
    }
    return ['ok' => $errors === [], 'errors' => $errors, 'flags' => $flags];
}

/** Diff two flag maps. @return list<array{name:string,from:?bool,to:bool}> */
function integrations_schema_diff(array $alt, array $neu): array
{
    $out = [];
    foreach (array_unique(array_merge(array_keys($alt), array_keys($neu))) as $name) {
        $from = array_key_exists($name, $alt) ? (bool)$alt[$name] : null;
        $to = (bool)($neu[$name] ?? false);
        if ($from !== $to) {
            $out[] = ['name' => (string)$name, 'from' => $from, 'to' => $to];
        }
    }
    return $out;
}

/** Encode a canonical integrations.json payload. */
function integrations_schema_encode(array $flags): string
{
    ksort($flags);
    $flags = array_map(static fn($v): bool => (bool)$v, $flags);
    return json_encode(
        ['version' => 1, 'flags' => $flags],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) . "\n";
}

/**
 * List existing backup files next to the integrations file (newest first).
 * @return list<string> basenames only
 */
function integrations_backups_listen(string $datei): array
{
    $dir = dirname($datei);
    $out = [];
    foreach (glob($dir . '/integrations.backup.*.json') ?: [] as $treffer) {
        $out[] = basename($treffer);
    }
    rsort($out);
    return $out;
}
