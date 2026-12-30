<?php

/**
 * Rev. 114: Database-backed device registry service for multi-instance POS
 * terminals and displays (replaces the Rev. 112 JSON-file registry for the
 * new device registration / display configurator workflow).
 *
 * Tables (app/sql/cinehausdb.sql Rev. 114):
 *   device_counters  - atomic sequential ID counter (POS / DISPLAY)
 *   devices          - pending + registered POS terminals and displays
 *   master_configs   - reusable display configuration templates
 *   display_configs  - per-display config (individual or master-assigned)
 *
 * Online rule: last_seen_at within the last 30 seconds (15s heartbeat interval).
 * All DB code uses pdo()->prepare(...)->execute([...]).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Offline threshold in seconds (heartbeat every 15s, offline after 30s). */
const DEVICE_HEARTBEAT_INTERVAL = 15;
const DEVICE_OFFLINE_THRESHOLD = 30;

/**
 * Rev. 114: extensible device-type registry — the SINGLE source for tabs,
 * mega-menu entries, sequential ID prefixes and launch routes.
 *
 * To add a future device type, append one entry here (e.g. 'KIOSK' with
 * label, menu_label, icon, prefix, launch_route). The clickable tabs in
 * Device Registration, the System & Infrastruktur menu entries, the ID
 * format (pos-0001 / disp-0001 / …) and the launch URL follow automatically.
 *
 * @return array<string,array{label:array{0:string,1:string},menu_label:array{0:string,1:string},
 *               icon:string,prefix:string,launch_route:string}>
 */
function device_type_definitions(): array
{
    return [
        'POS' => [
            'label'        => ['Kassensystem (POS-Terminal)', 'Box office (POS terminal)'],
            'menu_label'   => ['Kassensystem (POS-Terminal) Registrierung', 'Box office (POS terminal) registration'],
            'icon'         => 'ticket',
            'prefix'       => 'pos',
            'launch_route' => 'admin_pos',
            // Rev. 115 (audit fix F2): POS registration is discoverable again —
            // re-enabled per the Management Center audit (report 02 T2 tab).
            'menu_entry'   => true,
        ],
        'DISPLAY' => [
            'label'        => ['Displays', 'Displays'],
            'menu_label'   => ['Displays Registrierung', 'Display registration'],
            'icon'         => 'image',
            'prefix'       => 'disp',
            'launch_route' => 'display',
            'menu_entry'   => true,
        ],
    ];
}

/** Valid device types (derived from the extensible registry). */
function device_types(): array
{
    return array_keys(device_type_definitions());
}

/** Prefix for the sequential device ID (POS -> pos, DISPLAY -> disp). */
function device_prefix(string $type): string
{
    $defs = device_type_definitions();
    return (string)($defs[strtoupper(trim($type))]['prefix'] ?? 'disp');
}

/** Normalize a device type ('pos'|'display' -> 'POS'|'DISPLAY'); invalid -> null. */
function device_normalize_type(string $type): ?string
{
    $upper = strtoupper(trim($type));
    return in_array($upper, device_types(), true) ? $upper : null;
}

/** Generate a unique 8-char alphanumeric registration key (no ambiguous chars). */
function device_generate_key(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $key = '';
        for ($i = 0; $i < 8; $i++) {
            $key .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $exists = device_find_by_key($key);
    } while ($exists !== null);
    return $key;
}

/**
 * Atomically reserve the next sequential number for a device type.
 * Must be called INSIDE an open transaction (device_approve_by_key).
 * Uses SELECT ... FOR UPDATE to lock the counter row.
 */
function device_reserve_next_number(string $type): int
{
    $stmt = pdo()->prepare(
        'SELECT last_number FROM device_counters WHERE device_type = ? FOR UPDATE'
    );
    $stmt->execute([$type]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($row)) {
        // Counter row missing -> create it (covers upgraded databases).
        pdo()->prepare(
            'INSERT IGNORE INTO device_counters (device_type, last_number) VALUES (?, 0)'
        )->execute([$type]);
        $next = 1;
    } else {
        $next = (int)$row['last_number'] + 1;
    }
    pdo()->prepare(
        'UPDATE device_counters SET last_number = ? WHERE device_type = ?'
    )->execute([$next, $type]);
    return $next;
}

/**
 * Register a new pending device request. The client screen shows the returned
 * registration_key; the admin approves it under System -> Device Registration.
 *
 * @return array{registration_key:string,device_type:string}
 */
function device_register_pending(string $type, ?string $name = null): array
{
    $normalized = device_normalize_type($type) ?? 'DISPLAY';
    $key = device_generate_key();
    $cleanName = $name !== null ? trim($name) : null;
    $pendingId = 'pending-' . strtolower($key);
    pdo()->prepare(
        'INSERT INTO devices (id, device_type, name, registration_key, status, launch_url)
         VALUES (?, ?, ?, ?, \'pending\', NULL)'
    )->execute([$pendingId, $normalized, $cleanName !== '' ? $cleanName : null, $key]);
    return ['registration_key' => $key, 'device_type' => $normalized];
}

/**
 * Approve a pending device by its registration key.
 * Atomically: reserve sequential number, build ID (pos-0001 / disp-0001),
 * flip status to 'registered', set launch_url.
 *
 * @return array{ok:bool,device?:array<string,mixed>,error?:string}
 */
function device_approve_by_key(string $key, ?string $name = null): array
{
    $cleanKey = trim($key);
    if ($cleanKey === '') {
        return ['ok' => false, 'error' => 'missing_key'];
    }
    $pending = device_find_by_key($cleanKey);
    if ($pending === null) {
        return ['ok' => false, 'error' => 'unknown_key'];
    }
    if ((string)$pending['status'] === 'registered') {
        return ['ok' => false, 'error' => 'already_registered'];
    }
    $type = (string)$pending['device_type'];
    try {
        pdo()->beginTransaction();
        $next = device_reserve_next_number($type);
        $id = device_prefix($type) . '-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
        $finalName = trim((string)($name ?? '')) !== ''
            ? trim((string)$name)
            : ($pending['name'] ?? null);
        $launchRoute = (string)(device_type_definitions()[$type]['launch_route'] ?? 'display');
        $launchUrl = '/?seite=' . $launchRoute . '&device=' . $id;
        pdo()->prepare(
            'UPDATE devices
                SET id = ?, name = ?, status = \'registered\', launch_url = ?
              WHERE registration_key = ?'
        )->execute([$id, $finalName, $launchUrl, $cleanKey]);
        pdo()->commit();
    } catch (Throwable $e) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        error_log('device_approve_by_key: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'transaction_failed'];
    }
    $device = device_find_by_id($id);
    if ($device === null) {
        return ['ok' => false, 'error' => 'device_lost_after_approve'];
    }
    return ['ok' => true, 'device' => $device];
}

/** Find a device row by registration key (null if absent). */
function device_find_by_key(string $key): ?array
{
    $stmt = pdo()->prepare('SELECT * FROM devices WHERE registration_key = ? LIMIT 1');
    $stmt->execute([trim($key)]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

/** Find a device row by its device ID (null if absent). */
function device_find_by_id(string $id): ?array
{
    $stmt = pdo()->prepare('SELECT * FROM devices WHERE id = ? LIMIT 1');
    $stmt->execute([trim($id)]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

/** Add computed 'online' flag based on last_seen_at (> 30s = offline). */
function device_decorate_online(array $device): array
{
    $lastSeen = $device['last_seen_at'] ?? null;
    $online = false;
    if (is_string($lastSeen) && $lastSeen !== '') {
        $ts = strtotime($lastSeen);
        if ($ts !== false) {
            $online = (time() - $ts) <= DEVICE_OFFLINE_THRESHOLD;
        }
    }
    $device['online'] = $online;
    return $device;
}


/**
 * List all devices (optionally filtered by type).
 * Each row carries the computed 'online' field.
 *
 * @return array<int,array<string,mixed>>
 */
function device_list_all(?string $type = null): array
{
    if ($type !== null) {
        $normalized = device_normalize_type($type);
        $stmt = pdo()->prepare('SELECT * FROM devices WHERE device_type = ? ORDER BY id');
        $stmt->execute([$normalized ?? 'DISPLAY']);
    } else {
        $stmt = pdo()->query('SELECT * FROM devices ORDER BY device_type, id');
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return array_map('device_decorate_online', $rows);
}

/** List only pending devices (approval queue). @return array<int,array<string,mixed>> */
function device_list_pending(): array
{
    $rows = pdo()->query(
        'SELECT * FROM devices WHERE status = \'pending\' ORDER BY created_at DESC'
    )->fetchAll(PDO::FETCH_ASSOC);
    return array_map('device_decorate_online', $rows);
}

/** List only registered devices (optionally by type). @return array<int,array<string,mixed>> */
function device_list_registered(?string $type = null): array
{
    if ($type !== null) {
        $normalized = device_normalize_type($type);
        $stmt = pdo()->prepare(
            'SELECT * FROM devices WHERE status = \'registered\' AND device_type = ? ORDER BY id'
        );
        $stmt->execute([$normalized ?? 'DISPLAY']);
    } else {
        $stmt = pdo()->query(
            'SELECT * FROM devices WHERE status = \'registered\' ORDER BY device_type, id'
        );
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return array_map('device_decorate_online', $rows);
}

/** Update last_seen_at for a registered device (heartbeat). */
function device_heartbeat(string $id): bool
{
    $stmt = pdo()->prepare(
        'UPDATE devices SET last_seen_at = NOW() WHERE id = ? AND status = \'registered\''
    );
    $stmt->execute([trim($id)]);
    return $stmt->rowCount() > 0;
}

/** Rename a registered device. */
function device_rename(string $id, string $name): bool
{
    $clean = trim($name);
    if ($clean === '') {
        return false;
    }
    $stmt = pdo()->prepare('UPDATE devices SET name = ? WHERE id = ?');
    $stmt->execute([$clean, trim($id)]);
    return $stmt->rowCount() > 0;
}

/**
 * Reset a device back to pending with a new registration key.
 * Clears last_seen_at + launch_url so the client must re-pair.
 *
 * @return array{ok:bool,registration_key?:string}
 */
function device_reset_registration(string $id): array
{
    $device = device_find_by_id($id);
    if ($device === null) {
        return ['ok' => false];
    }
    $newKey = device_generate_key();
    $pendingId = 'pending-' . strtolower($newKey);
    try {
        pdo()->beginTransaction();
        // The display_configs FK (fk_dc_device) references devices.id without
        // ON UPDATE CASCADE -> remove the dependent row before the id changes.
        pdo()->prepare('DELETE FROM display_configs WHERE display_id = ?')->execute([$id]);
        pdo()->prepare(
            'UPDATE devices
                SET id = ?, registration_key = ?, status = \'pending\',
                    launch_url = NULL, last_seen_at = NULL
              WHERE id = ?'
        )->execute([$pendingId, $newKey, $id]);
        pdo()->commit();
    } catch (Throwable $e) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        error_log('device_reset_registration: ' . $e->getMessage());
        return ['ok' => false];
    }
    return ['ok' => true, 'registration_key' => $newKey];
}

/** Delete a device record entirely (display_configs cascade). */
function device_delete(string $id): bool
{
    $stmt = pdo()->prepare('DELETE FROM devices WHERE id = ?');
    $stmt->execute([trim($id)]);
    return $stmt->rowCount() > 0;
}

// Rev. 115: rest of the registry (status helper + display/master config
// helpers) split out to keep this file under the 350-line cap.
require_once __DIR__ . '/device_registry_display.php';
