<?php

/**
 * Controller: admin_halls (Rev. F069 — Dynamic Hall & Venue Management).
 *
 * Full lifecycle CRUD for halls / lounges / venues: create, edit, status
 * transitions (active | maintenance | archived), lane reorder (F-039),
 * clone (F-081) and archive with referential integrity. Zero hardcoded halls.
 * Permission: halls.manage (route_guard + requireRecht, server-side truth).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/hall_manager.php';

$hallErrors = [];
$hallSuccess = [];
$hallAction = (string)($_POST['hall_action'] ?? $_GET['hall_action'] ?? 'list');
$hallEdit = null;

// Allowed capability tokens per roadmap F-069 (downstream F-041 validation).
$hallCapabilityTokens = ['2D', '3D', 'IMAX', 'Dolby Atmos', '35mm', 'OV', 'Wheelchair Accessible'];

/** Validate + normalise the hall form input; returns [data, errors]. */
function hall_validate_input(array $in, array $capTokens, ?int $excludeId = null): array
{
    $errors = [];
    $data = [];

    $name = trim((string)($in['name'] ?? ''));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 64) {
        $errors[] = __t('Name muss 2–64 Zeichen lang sein.', 'Name must be 2–64 characters.');
    }
    $data['name'] = $name;

    $code = trim((string)($in['code'] ?? ''));
    if ($code !== '') {
        if (!preg_match('/^[a-z0-9\-]+$/', $code)) {
            $errors[] = __t(
                'Code: nur Kleinbuchstaben, Zahlen, Bindestriche.',
                'Code: lowercase letters, digits, hyphens only.'
            );
        } else {
            $sql = 'SELECT COUNT(*) FROM halls WHERE code = ?' . ($excludeId !== null ? ' AND hall_id <> ?' : '');
            $stmt = pdo()->prepare($sql);
            $stmt->execute($excludeId !== null ? [$code, $excludeId] : [$code]);
            if ((int)$stmt->fetchColumn() > 0) {
                $errors[] = __t('Code ist bereits vergeben.', 'Code is already in use.');
            }
        }
    }
    $data['code'] = $code;

    $validTypes = ['auditorium', 'lounge', 'open_air', 'studio', 'custom'];
    $data['venue_type'] = in_array($in['venue_type'] ?? '', $validTypes, true)
        ? (string)$in['venue_type'] : 'auditorium';

    $validModes = ['assigned_seats', 'general_admission'];
    $data['seating_mode'] = in_array($in['seating_mode'] ?? '', $validModes, true)
        ? (string)$in['seating_mode'] : 'assigned_seats';

    $cap = filter_var($in['total_capacity'] ?? null, FILTER_VALIDATE_INT);
    if ($cap === false || $cap === null || $cap <= 0) {
        $errors[] = __t('Kapazität muss eine Zahl größer 0 sein.', 'Capacity must be a number greater than 0.');
        $cap = 1;
    }
    $data['total_capacity'] = (int)$cap;

    $caps = $in['capabilities'] ?? [];
    if (is_string($caps)) {
        $caps = [$caps];
    }
    $data['capabilities'] = array_values(array_intersect(array_map('strval', (array)$caps), $capTokens));

    $buffer = filter_var($in['default_cleaning_buffer_minutes'] ?? 15, FILTER_VALIDATE_INT);
    $data['default_cleaning_buffer_minutes'] = max(0, (int)($buffer === false ? 15 : $buffer));

    $validStatus = ['active', 'maintenance', 'archived'];
    $data['status'] = in_array($in['status'] ?? '', $validStatus, true) ? (string)$in['status'] : 'active';

    $data['sort_order'] = max(0, (int)($in['sort_order'] ?? 0));
    $data['notes'] = trim((string)($in['notes'] ?? ''));

    return [$data, $errors];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    if ($hallAction === 'create') {
        [$data, $hallErrors] = hall_validate_input($_POST, $hallCapabilityTokens);
        if ($hallErrors === []) {
            $newId = hall_create($data);
            audit('create', 'hall:' . $newId, json_encode([
                'name' => $data['name'], 'code' => $data['code'],
                'venue_type' => $data['venue_type'], 'capacity' => $data['total_capacity'],
            ], JSON_UNESCAPED_UNICODE));
            $hallSuccess[] = __t('Saal wurde erstellt.', 'Hall created.');
            $hallAction = 'list';
        }
    } elseif ($hallAction === 'update') {
        $id = (int)($_POST['hall_id'] ?? 0);
        $before = hall_get_by_id($id);
        if ($before === null) {
            $hallErrors[] = __t('Saal nicht gefunden.', 'Hall not found.');
        } else {
            [$data, $hallErrors] = hall_validate_input($_POST, $hallCapabilityTokens, $id);
            if ($hallErrors === []) {
                hall_update($id, $data);
                audit('update', 'hall:' . $id, json_encode([
                    'before' => ['name' => $before['name'], 'status' => $before['status'],
                        'capacity' => $before['total_capacity']],
                    'after' => ['name' => $data['name'], 'status' => $data['status'],
                        'capacity' => $data['total_capacity']],
                ], JSON_UNESCAPED_UNICODE));
                $hallSuccess[] = __t('Saal wurde aktualisiert.', 'Hall updated.');
                $hallAction = 'list';
            } else {
                $hallEdit = array_merge($before, $data);
                $hallAction = 'edit';
            }
        }
    } elseif ($hallAction === 'status') {
        $id = (int)($_POST['hall_id'] ?? 0);
        $newStatus = (string)($_POST['new_status'] ?? '');
        $hall = hall_get_by_id($id);
        if ($hall !== null && in_array($newStatus, ['active', 'maintenance', 'archived'], true)) {
            hall_update($id, ['status' => $newStatus]);
            audit('status_change', 'hall:' . $id, $hall['status'] . ' → ' . $newStatus);
            $hallSuccess[] = __t('Status geändert.', 'Status changed.');
        } else {
            $hallErrors[] = __t('Ungültiger Statuswechsel.', 'Invalid status change.');
        }
        $hallAction = 'list';
    } elseif ($hallAction === 'archive') {
        $id = (int)($_POST['hall_id'] ?? 0);
        $hall = hall_get_by_id($id);
        if ($hall !== null && $hall['status'] !== 'archived') {
            // Soft-delete: archived halls keep referential integrity (tickets,
            // shifts, invoices, KPI audits) and leave the active schedule grid.
            hall_update($id, ['status' => 'archived']);
            audit('archive', 'hall:' . $id, 'soft_delete: ' . $hall['name']);
            $hallSuccess[] = __t('Saal archiviert (Daten bleiben erhalten).', 'Hall archived (data preserved).');
        }
        $hallAction = 'list';
    } elseif ($hallAction === 'delete') {
        // Rev. 124: hard-delete an UNUSED hall (client order 2026-12-31) —
        // halls referenced by screenings stay protected (archive instead).
        $id = (int)($_POST['hall_id'] ?? 0);
        $hall = hall_get_by_id($id);
        if ($hall === null) {
            $hallErrors[] = __t('Saal nicht gefunden.', 'Hall not found.');
        } else {
            $res = hall_delete($id);
            if ($res['ok']) {
                audit('delete', 'hall:' . $id, 'hard_delete: ' . $hall['name']);
                $hallSuccess[] = __t('Saal wurde gelöscht.', 'Hall deleted.');
            } else {
                $hallErrors[] = $res['error'];
            }
        }
        $hallAction = 'list';
    } elseif ($hallAction === 'reorder') {
        $order = (array)($_POST['hall_order'] ?? []);
        $applied = [];
        foreach ($order as $hallId => $sortOrder) {
            $hallId = (int)$hallId;
            if ($hallId > 0 && hall_get_by_id($hallId) !== null) {
                hall_update($hallId, ['sort_order' => max(0, (int)$sortOrder)]);
                $applied[$hallId] = max(0, (int)$sortOrder);
            }
        }
        audit('reorder', 'halls', json_encode($applied));
        $hallSuccess[] = __t('Reihenfolge aktualisiert.', 'Order updated.');
        $hallAction = 'list';
    } elseif ($hallAction === 'clone') {
        // F-081: clone a hall configuration (name suffix " (Copy)").
        $sourceId = (int)($_POST['source_hall_id'] ?? 0);
        $source = hall_get_by_id($sourceId);
        if ($source !== null) {
            $copy = $source;
            $copy['name'] = mb_substr($source['name'] . ' (Copy)', 0, 64);
            $copy['code'] = '';
            $copy['sort_order'] = $source['sort_order'] + 1;
            $copy['status'] = 'active';
            $newId = hall_create($copy);
            audit('clone', 'hall:' . $newId, 'cloned from hall:' . $sourceId);
            $hallSuccess[] = __t('Saal wurde geklont.', 'Hall cloned.');
        } else {
            $hallErrors[] = __t('Quell-Saal nicht gefunden.', 'Source hall not found.');
        }
        $hallAction = 'list';
    }
}

// GET: edit form needs the current hall row.
if ($hallAction === 'edit' && $hallEdit === null) {
    $hallEdit = hall_get_by_id((int)($_GET['id'] ?? 0));
    if ($hallEdit === null) {
        $hallErrors[] = __t('Saal nicht gefunden.', 'Hall not found.');
        $hallAction = 'list';
    }
}

$halls = hall_get_all();
// Rev. 124: per-hall usage for the delete guard (view hides the button while
// screenings reference the hall; the server-side guard stays authoritative).
$hallUsage = [];
foreach ($halls as $h) {
    $hallUsage[(int)$h['hall_id']] = hall_usage((int)$h['hall_id']);
}
$hallsTotal = count($halls);
$hallsActive = count(array_filter($halls, static fn(array $h): bool => $h['status'] === 'active'));
$hallsMaintenance = count(array_filter($halls, static fn(array $h): bool => $h['status'] === 'maintenance'));
$hallsCanManage = hat_recht('halls.manage');

// Render the view only when the controller did not abort early.
$renderView = true;