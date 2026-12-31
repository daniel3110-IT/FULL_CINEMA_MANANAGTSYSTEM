<?php

/**
 * Rev. 115: device registry part 2 — pairing status helper + display/master
 * configuration helpers (display_configs + master_configs). Split from
 * device_registry.php (350-line file cap); device_registry.php requires this
 * file so the public function surface stays unchanged.
 */

declare(strict_types=1);

/** Device status summary for a registration key (client pairing poll). */
function device_status_by_key(string $key): array
{
    $device = device_find_by_key($key);
    if ($device === null) {
        return ['ok' => false, 'error' => 'unknown_key'];
    }
    $registered = (string)$device['status'] === 'registered';
    return [
        'ok' => true,
        'status' => (string)$device['status'],
        'device_id' => $registered ? (string)$device['id'] : null,
    ];
}


// ---------------------------------------------------------------------------
// Display configuration helpers (display_configs + master_configs)
// ---------------------------------------------------------------------------

/** Default individual scenes JSON (one fullscreen schedule scene). */
function display_default_scenes_json(): string
{
    $default = [
        [
            'id' => 'scene_default',
            'name' => 'Default Schedule',
            'durationSeconds' => 30,
            'layoutMode' => 'fullscreen',
            'tiles' => [
                ['position' => 0, 'moduleType' => 'cinema_schedule_detail', 'config' => []],
            ],
        ],
    ];
    return json_encode($default, JSON_UNESCAPED_UNICODE) ?: '[]';
}

/** Valid layout modes for the display configurator. */
function display_layout_modes(): array
{
    return ['fullscreen', '50_50_h', '50_50_v', '70_30', '3_tile', '2x2'];
}

/** Valid content module types (widgets). */
function display_module_types(): array
{
    return [
        'cinema_schedule_detail',
        'cinema_schedule_compact',
        'advertisement',
        'cinema_promo',
        'interactive_touch_plan',
    ];
}

/**
 * Load the display_configs row for a display ID (returns defaults if absent).
 * @return array<string,mixed>
 */
function display_config_load(string $displayId): array
{
    $stmt = pdo()->prepare('SELECT * FROM display_configs WHERE display_id = ? LIMIT 1');
    $stmt->execute([$displayId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (is_array($row)) {
        $row['scenes'] = json_decode((string)$row['individual_scenes_json'], true) ?: [];
        return $row;
    }
    $defaultJson = display_default_scenes_json();
    return [
        'display_id' => $displayId,
        'active_master_config_id' => null,
        'orientation' => 0,
        'individual_scenes_json' => $defaultJson,
        'scenes' => json_decode($defaultJson, true) ?: [],
    ];
}

/** Upsert the display_configs row for a display. */
function display_config_save(string $displayId, array $data): bool
{
    $orientation = in_array((int)($data['orientation'] ?? 0), [0, 90, 180, 270], true)
        ? (int)$data['orientation'] : 0;
    $masterId = isset($data['active_master_config_id']) && $data['active_master_config_id'] !== null
        ? (int)$data['active_master_config_id'] : null;
    $scenesJson = is_string($data['scenes_json'] ?? null)
        ? (string)$data['scenes_json']
        : (json_encode($data['scenes'] ?? [], JSON_UNESCAPED_UNICODE) ?: '[]');
    pdo()->prepare(
        'INSERT INTO display_configs
           (display_id, active_master_config_id, orientation, individual_scenes_json)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           active_master_config_id = VALUES(active_master_config_id),
           orientation = VALUES(orientation),
           individual_scenes_json = VALUES(individual_scenes_json)'
    )->execute([$displayId, $masterId, $orientation, $scenesJson]);
    return true;
}

/** Detach a display from its master config (back to individual config). */
function display_config_detach_master(string $displayId): bool
{
    $stmt = pdo()->prepare(
        'UPDATE display_configs SET active_master_config_id = NULL WHERE display_id = ?'
    );
    $stmt->execute([$displayId]);
    return $stmt->rowCount() > 0;
}


/** List all master configs. @return array<int,array<string,mixed>> */
function master_config_list(): array
{
    $rows = pdo()->query('SELECT * FROM master_configs ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['scenes'] = json_decode((string)$r['scenes_json'], true) ?: [];
    }
    unset($r);
    return $rows;
}

/** Find one master config row (null if absent). */
function master_config_find(int $id): ?array
{
    $stmt = pdo()->prepare('SELECT * FROM master_configs WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($row)) {
        return null;
    }
    $row['scenes'] = json_decode((string)$row['scenes_json'], true) ?: [];
    return $row;
}

/** Save (insert or update) a master config template. Returns ID or null. */
function master_config_save(int $id, string $name, string $description, int $orientation, string $scenesJson): ?int
{
    $cleanName = trim($name);
    if ($cleanName === '') {
        return null;
    }
    $ori = in_array($orientation, [0, 90, 180, 270], true) ? $orientation : 0;
    if ($id > 0) {
        pdo()->prepare(
            'UPDATE master_configs
                SET name = ?, description = ?, orientation = ?, scenes_json = ?
              WHERE id = ?'
        )->execute([$cleanName, $description, $ori, $scenesJson, $id]);
        return $id;
    }
    pdo()->prepare(
        'INSERT INTO master_configs (name, description, orientation, scenes_json)
         VALUES (?, ?, ?, ?)'
    )->execute([$cleanName, $description, $ori, $scenesJson]);
    return (int)pdo()->lastInsertId();
}

/** Delete a master config (FK sets display_configs.active_master_config_id -> NULL). */
function master_config_delete(int $id): bool
{
    $stmt = pdo()->prepare('DELETE FROM master_configs WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

/**
 * Assign a master config to N displays (bulk rollout, 1..N).
 * @param array<int,string> $displayIds
 */
function master_config_assign(int $masterId, array $displayIds): int
{
    $count = 0;
    foreach ($displayIds as $displayId) {
        $displayId = trim((string)$displayId);
        if ($displayId === '' || device_find_by_id($displayId) === null) {
            continue;
        }
        $cfg = display_config_load($displayId);
        display_config_save($displayId, [
            'orientation' => (int)($cfg['orientation'] ?? 0),
            'active_master_config_id' => $masterId,
            'scenes_json' => (string)$cfg['individual_scenes_json'],
        ]);
        $count++;
    }
    return $count;
}

/** List display IDs currently controlled by a master config. @return array<int,string> */
function master_config_assigned_displays(int $masterId): array
{
    $stmt = pdo()->prepare(
        'SELECT display_id FROM display_configs WHERE active_master_config_id = ?'
    );
    $stmt->execute([$masterId]);
    return array_map(
        static fn(array $r): string => (string)$r['display_id'],
        $stmt->fetchAll(PDO::FETCH_ASSOC)
    );
}

/**
 * Rev. 122: delete a single pending pairing request by registration key.
 * Only rows with status = 'pending' are touched (registered devices keep
 * their delete action in the registered-devices list).
 */
function device_delete_pending_by_key(string $key): bool
{
    $key = trim($key);
    if ($key === '') {
        return false;
    }
    $stmt = pdo()->prepare("DELETE FROM devices WHERE registration_key = ? AND status = 'pending'");
    $stmt->execute([$key]);
    return $stmt->rowCount() > 0;
}

