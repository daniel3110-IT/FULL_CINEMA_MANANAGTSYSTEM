<?php

/**
 * Hall & venue data access layer (Rev. F069 — Dynamic Hall & Venue Management).
 *
 * Single source of truth for hall queries across the Management Center:
 * F-069 (CRUD console), F-039 (schedule grid lanes), F-041 (conflict checks),
 * F-036 (live KPI capacity denominators). Zero hardcoded halls.
 */

declare(strict_types=1);

/** Normalise a hall row: decode capabilities JSON + cast numeric fields. */
function hall_normalize(array $row): array
{
    $caps = $row['capabilities'] ?? null;
    if (is_string($caps)) {
        $decoded = json_decode($caps, true);
        $caps = is_array($decoded) ? $decoded : [];
    }
    $row['capabilities'] = is_array($caps) ? array_values($caps) : [];
    $row['hall_id'] = (int)$row['hall_id'];
    $row['total_capacity'] = (int)($row['total_capacity'] ?? 0);
    $row['default_cleaning_buffer_minutes'] = (int)($row['default_cleaning_buffer_minutes'] ?? 15);
    $row['sort_order'] = (int)($row['sort_order'] ?? 0);
    return $row;
}

/** All halls incl. archived — the F-069 admin console list. */
function hall_get_all(): array
{
    $stmt = pdo()->query('SELECT * FROM halls ORDER BY sort_order ASC, hall_id ASC');
    return array_map('hall_normalize', $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/** Halls visible in the F-039 schedule grid: active + maintenance, by sort_order. */
function hall_get_active_or_maintenance(): array
{
    $stmt = pdo()->query(
        "SELECT * FROM halls WHERE status IN ('active','maintenance')
         ORDER BY sort_order ASC, hall_id ASC"
    );
    return array_map('hall_normalize', $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/** Active halls only — the only halls that may receive new screenings. */
function hall_get_schedulable(): array
{
    $stmt = pdo()->query("SELECT * FROM halls WHERE status = 'active' ORDER BY sort_order ASC, hall_id ASC");
    return array_map('hall_normalize', $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/** Single hall by id (normalised) or null. */
function hall_get_by_id(int $id): ?array
{
    $stmt = pdo()->prepare('SELECT * FROM halls WHERE hall_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? hall_normalize($row) : null;
}

/** Live KPI denominator (F-036): SUM(total_capacity) of ACTIVE halls; 0 = none. */
function hall_total_active_capacity(): int
{
    $stmt = pdo()->query("SELECT COALESCE(SUM(total_capacity), 0) FROM halls WHERE status = 'active'");
    return (int)$stmt->fetchColumn();
}

/** Count all halls (empty-state detection: 0 = fresh production install). */
function hall_count(): int
{
    return (int)pdo()->query('SELECT COUNT(*) FROM halls')->fetchColumn();
}

/** Is the format supported by the hall capabilities (F-041 conflict input)? */
function hall_supports_format(array $hall, string $format): bool
{
    $caps = $hall['capabilities'] ?? [];
    if (is_string($caps)) {
        $decoded = json_decode($caps, true);
        $caps = is_array($decoded) ? $decoded : [];
    }
    return in_array($format, $caps, true);
}

/** Effective end minutes of a screening incl. the hall cleaning buffer (F-039). */
function hall_effective_end_minutes(int $startMinutes, int $runtimeMinutes, array $hall): int
{
    return $startMinutes + $runtimeMinutes + (int)($hall['default_cleaning_buffer_minutes'] ?? 15);
}

/** Generate a unique hall slug from a name (fallback "hall-<time>"). */
function hall_generate_code(string $name, ?int $excludeId = null): string
{
    $base = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    if ($base === '') {
        $base = 'hall-' . time();
    }
    $base = substr($base, 0, 24);
    $code = $base;
    $n = 1;
    while (true) {
        $sql = 'SELECT COUNT(*) FROM halls WHERE code = ?' . ($excludeId !== null ? ' AND hall_id <> ?' : '');
        $stmt = pdo()->prepare($sql);
        $stmt->execute($excludeId !== null ? [$code, $excludeId] : [$code]);
        if ((int)$stmt->fetchColumn() === 0) {
            return $code;
        }
        $code = $base . '-' . (++$n);
    }
}

/** Create a hall from validated input; returns the new hall_id. */
function hall_create(array $data): int
{
    $capabilities = $data['capabilities'] ?? [];
    if (is_string($capabilities)) {
        $decoded = json_decode($capabilities, true);
        $capabilities = is_array($decoded) ? $decoded : [];
    }
    $name = (string)($data['name'] ?? '');
    $code = trim((string)($data['code'] ?? ''));
    if ($code === '') {
        $code = hall_generate_code($name);
    }
    $formats = in_array('3D', $capabilities, true) ? '2D+3D' : '2D';
    $legacyType = match ((string)($data['venue_type'] ?? 'auditorium')) {
        'lounge' => 'lounge',
        'studio' => 'club',
        default  => ((int)($data['total_capacity'] ?? 0) >= 60 ? 'gross' : 'klein'),
    };

    $stmt = pdo()->prepare(
        'INSERT INTO halls (name, code, type, venue_type, seating_mode, total_capacity, formats,
                            capabilities, default_cleaning_buffer_minutes, status, sort_order, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $name,
        $code,
        $legacyType,
        (string)($data['venue_type'] ?? 'auditorium'),
        (string)($data['seating_mode'] ?? 'assigned_seats'),
        max(1, (int)($data['total_capacity'] ?? 1)),
        $formats,
        $capabilities !== [] ? json_encode($capabilities) : null,
        max(0, (int)($data['default_cleaning_buffer_minutes'] ?? 15)),
        (string)($data['status'] ?? 'active'),
        (int)($data['sort_order'] ?? 0),
        (string)($data['notes'] ?? ''),
    ]);
    return (int)pdo()->lastInsertId();
}

/** Update a hall (whitelisted fields only); keeps legacy type/formats in sync. */
function hall_update(int $id, array $data): void
{
    $allowed = ['name', 'code', 'venue_type', 'seating_mode', 'total_capacity', 'capabilities',
        'default_cleaning_buffer_minutes', 'status', 'sort_order', 'notes'];
    $sets = [];
    $params = [];
    foreach ($data as $key => $val) {
        if (!in_array($key, $allowed, true)) {
            continue;
        }
        if ($key === 'capabilities' && is_array($val)) {
            $val = $val !== [] ? json_encode($val) : null;
        }
        $sets[] = "`{$key}` = ?";
        $params[] = $val;
    }
    if ($sets === []) {
        return;
    }
    // Keep legacy columns in sync (schedule format validation reads them).
    if (isset($data['capabilities']) && is_array($data['capabilities'])) {
        $sets[] = '`formats` = ?';
        $params[] = in_array('3D', $data['capabilities'], true) ? '2D+3D' : '2D';
    }
    if (isset($data['venue_type']) || isset($data['total_capacity'])) {
        $current = hall_get_by_id($id);
        $vType = (string)($data['venue_type'] ?? ($current['venue_type'] ?? 'auditorium'));
        $cap = (int)($data['total_capacity'] ?? ($current['total_capacity'] ?? 0));
        $legacy = match ($vType) {
            'lounge' => 'lounge',
            'studio' => 'club',
            default  => ($cap >= 60 ? 'gross' : 'klein'),
        };
        $sets[] = '`type` = ?';
        $params[] = $legacy;
    }
    $params[] = $id;
    $stmt = pdo()->prepare('UPDATE halls SET ' . implode(', ', $sets) . ' WHERE hall_id = ?');
    $stmt->execute($params);
}

/**
 * Rev. 124: usage facts for the hard-delete guard. Screenings reference the
 * hall with a RESTRICT FK (blocking); seat definitions belong to the hall and
 * are removed with it.
 *
 * @return array{screenings:int,seats:int}
 */
function hall_usage(int $id): array
{
    $out = ['screenings' => 0, 'seats' => 0];
    try {
        $stmt = pdo()->prepare('SELECT COUNT(*) FROM screenings WHERE hall_id = ?');
        $stmt->execute([$id]);
        $out['screenings'] = (int)$stmt->fetchColumn();
        $stmt = pdo()->prepare('SELECT COUNT(*) FROM seats WHERE hall_id = ?');
        $stmt->execute([$id]);
        $out['seats'] = (int)$stmt->fetchColumn();
    } catch (Throwable) {
        // Schema drift — report as blocking (conservative).
        $out['screenings'] = max(1, $out['screenings']);
    }
    return $out;
}

/**
 * Rev. 124 (client order 2026-12-31): hard-delete an UNUSED hall. Blocked
 * while screenings reference the hall (archive instead). Seat definitions
 * belonging to the hall are removed in the same transaction; CASCADE FKs
 * (pricing_rules, seat_preferences, signage_admission_state) clean up
 * automatically and SET NULL FKs (member_preferences …) detach.
 *
 * @return array{ok:bool,error:string}
 */
function hall_delete(int $id): array
{
    $hall = hall_get_by_id($id);
    if ($hall === null) {
        return ['ok' => false, 'error' => __t('Saal nicht gefunden.', 'Hall not found.')];
    }
    $usage = hall_usage($id);
    if ($usage['screenings'] > 0) {
        return ['ok' => false, 'error' => sprintf(__t(
            'Saal ist in %d Vorstellung(en) verwendet – bitte archivieren statt löschen.',
            'Hall is used by %d screening(s) – archive it instead of deleting.'
        ), $usage['screenings'])];
    }
    try {
        pdo()->beginTransaction();
        pdo()->prepare('DELETE FROM seats WHERE hall_id = ?')->execute([$id]);
        pdo()->prepare('DELETE FROM halls WHERE hall_id = ?')->execute([$id]);
        pdo()->commit();
    } catch (Throwable) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        return ['ok' => false, 'error' => __t('Löschen fehlgeschlagen.', 'Delete failed.')];
    }
    return ['ok' => true, 'error' => ''];
}

/**
 * Structured conflict check for a screening slot (F-041 ready).
 * Returns list of ['type', 'severity' (blocking|warning), 'message'] entries.
 */
function hall_check_conflicts(int $hallId, string $date, string $startTime,
                              int $runtimeMinutes, string $filmFormat = '', ?int $excludeId = null): array
{
    $conflicts = [];
    $hall = hall_get_by_id($hallId);
    if ($hall === null) {
        return [['type' => 'hall_not_found', 'severity' => 'blocking',
            'message' => __t('Saal existiert nicht.', 'Hall does not exist.')]];
    }
    if ($hall['status'] === 'archived') {
        $conflicts[] = ['type' => 'hall_archived', 'severity' => 'blocking',
            'message' => __t('Saal ist archiviert.', 'Hall is archived.')];
    } elseif ($hall['status'] === 'maintenance') {
        $conflicts[] = ['type' => 'hall_maintenance', 'severity' => 'warning',
            'message' => __t('Saal ist in Wartung.', 'Hall is under maintenance.')];
    }
    if ($filmFormat !== '' && $hall['capabilities'] !== []
        && !hall_supports_format($hall, $filmFormat)) {
        $conflicts[] = ['type' => 'format_mismatch', 'severity' => 'warning',
            'message' => sprintf(
                __t('Format "%s" wird von diesem Saal nicht unterstützt.', 'Format "%s" not supported by this hall.'),
                $filmFormat
            )];
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT s.screening_id, s.screening_time, f.duration
               FROM screenings s
               JOIN films f ON f.film_id = s.film_id
              WHERE s.hall_id = ? AND s.date = ? AND s.screening_id <> ?'
        );
        $stmt->execute([$hallId, $date, $excludeId ?? 0]);
        $startMin = ((int)substr($startTime, 0, 2)) * 60 + (int)substr($startTime, 3, 2);
        $reqStart = $startMin;
        $reqEnd = $startMin + $runtimeMinutes + (int)($hall['default_cleaning_buffer_minutes'] ?? 15);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $exStart = ((int)substr((string)$row['screening_time'], 0, 2)) * 60
                + (int)substr((string)$row['screening_time'], 3, 2);
            $exDur = 0;
            if (preg_match('/(\d{1,3})\s*min/i', (string)$row['duration'], $m)) {
                $exDur = (int)$m[1];
            }
            $exEnd = $exStart + $exDur + (int)($hall['default_cleaning_buffer_minutes'] ?? 15);
            if ($reqStart < $exEnd && $reqEnd > $exStart) {
                $conflicts[] = ['type' => 'time_overlap', 'severity' => 'blocking',
                    'message' => __t('Zeitüberschneidung mit einer bestehenden Vorstellung.',
                        'Time overlap with an existing screening.'),
                    'overlaps_with' => (int)$row['screening_id']];
            }
        }
    } catch (Throwable) {
        // Conflict probe is advisory — schema drift must not break the form.
    }
    return $conflicts;
}

