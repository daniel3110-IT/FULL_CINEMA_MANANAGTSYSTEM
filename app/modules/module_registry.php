<?php

/**
 * CINEHAUS — pluggable extension-module registry (wave refactor_media_data_separation, Slice S7).
 *
 * Discovery: app/modules/<dir>/module.json (dirs starting with "_" are templates).
 * Activation: `modules` table (is_active) when reachable; otherwise module.json
 * default_active — in APP_ENV=prod the fallback is fail-closed (false).
 *
 * Contract (documented in docs/project_planning/refactor_media_data_separation/
 * 05_PLUGGABLE_MODULES.md):
 *   module_registry_all()      => array<string, array>   discovered modules
 *   module_enabled($key)       => bool                   runtime activation state
 *   module_route_allowed($r)   => bool                   front-controller route gate
 *   module_list_for_admin()    => list<array>            rows for the toggle UI
 *   module_set_active($k,$on)  => array{ok,data,error}   UPDATE modules (never deletes rows)
 *
 * Defensive by design: a missing DB / missing table never breaks the core —
 * the registry answers with JSON defaults instead.
 */

declare(strict_types=1);

/** Route ownership map: module_key => list<route>. See route_map.php. */
function module_route_map(): array
{
    static $map = null;
    if ($map === null) {
        $loaded = require __DIR__ . '/route_map.php';
        $map = is_array($loaded) ? $loaded : [];
    }
    return $map;
}

/** Discover all modules from module.json files (templates skipped). */
function module_registry_all(): array
{
    static $registry = null;
    if ($registry !== null) {
        return $registry;
    }
    $registry = [];
    foreach (glob(__DIR__ . '/*/module.json') ?: [] as $file) {
        $dir = basename(dirname($file));
        if (str_starts_with($dir, '_')) {
            continue;
        }
        $json = json_decode((string)file_get_contents($file), true);
        if (!is_array($json)) {
            continue;
        }
        if (!isset($json['key'], $json['display_name'], $json['version'])) {
            continue;
        }
        $json['dir'] = $dir;
        $registry[(string)$json['key']] = $json;
    }
    return $registry;
}

/**
 * DB state: module_key => is_active (int). Returns [] when the DB or the
 * `modules` table is unreachable — callers fall back to module.json defaults.
 */
function module_db_rows(): array
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }
    if (!function_exists('pdo')) {
        return $rows = [];   // app context loads db.php before the registry is used
    }
    try {
        $fetch = pdo()->query('SELECT module_key, is_active FROM modules')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        return $rows = is_array($fetch) ? $fetch : [];
    } catch (Throwable $e) {
        return $rows = [];
    }
}

/** Runtime activation state of an extension module (fail-closed for unknown keys). */
function module_enabled(string $key): bool
{
    $key = strtolower(trim($key));
    $registry = module_registry_all();
    if (!isset($registry[$key])) {
        return false;
    }
    $rows = module_db_rows();
    if (array_key_exists($key, $rows)) {
        return (bool)$rows[$key];
    }
    $env = strtolower((string)(getenv('APP_ENV') ?: getenv('KINO_ENV') ?: 'dev'));
    if ($env === 'prod' || $env === 'production') {
        return false;   // prod without an explicit DB row = inactive
    }
    return (bool)($registry[$key]['default_active'] ?? false);
}

/** Owning module of a route, or null for CORE routes. */
function module_route_owner(string $route): ?string
{
    foreach (module_route_map() as $module => $routes) {
        if (in_array($route, $routes, true)) {
            return (string)$module;
        }
    }
    return null;
}

/** Front-controller gate: core routes always allowed, module routes gated. */
function module_route_allowed(string $route): bool
{
    $owner = module_route_owner($route);
    if ($owner === null) {
        return true;
    }
    return module_enabled($owner);
}

/** Rows for the admin toggle UI (Management -> System -> Modul-Konfiguration). */
function module_list_for_admin(): array
{
    $registry = module_registry_all();
    $rows = module_db_rows();
    $out = [];
    foreach (module_route_map() as $key => $routes) {
        $entry = $registry[$key] ?? [];
        $active = array_key_exists($key, $rows)
            ? (bool)$rows[$key]
            : (bool)($entry['default_active'] ?? false);
        $out[] = [
            'module_key'   => (string)$key,
            'display_name' => (string)($entry['display_name'] ?? $key),
            'description'  => (string)($entry['description'] ?? ''),
            'version'      => (string)($entry['version'] ?? '1.0.0'),
            'is_active'    => $active,
            'routes'       => $routes,
        ];
    }
    return $out;
}

/**
 * Activate/deactivate a module at runtime. Updates `modules.is_active` only —
 * module data is preserved. Returns the standard client envelope.
 *
 * @return array{ok:bool,data:mixed,error:string}
 */
function module_set_active(string $key, bool $active): array
{
    $key = strtolower(trim($key));
    if (!array_key_exists($key, module_route_map())) {
        return ['ok' => false, 'data' => null, 'error' => 'Unknown module: ' . $key];
    }
    if (!function_exists('pdo')) {
        return ['ok' => false, 'data' => null, 'error' => 'Database not available.'];
    }
    try {
        $registry = module_registry_all();
        $display = (string)($registry[$key]['display_name'] ?? $key);
        $stmt = pdo()->prepare(
            'INSERT INTO modules (module_key, display_name, is_active) VALUES (?, ?, ?) '
            . 'ON DUPLICATE KEY UPDATE is_active = VALUES(is_active)'
        );
        $stmt->execute([$key, $display, $active ? 1 : 0]);
        return ['ok' => true, 'data' => ['module_key' => $key, 'is_active' => $active], 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'data' => null, 'error' => 'Module toggle failed.'];
    }
}
