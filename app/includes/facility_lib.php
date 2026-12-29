<?php

/**
 * Rev. 108+: Facility management library (rooms, maintenance, equipment, parking).
 * Reads/writes via pdo()->prepare(); errors never throw (returns [] / zeros).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** List rooms (optional type/floor filters). @return array<int,array<string,mixed>> */
function facility_list_rooms(?string $type = null, ?int $floor = null): array
{
    try {
        $sql = 'SELECT * FROM facility_rooms WHERE 1=1';
        $params = [];
        if ($type !== null && $type !== '') {
            $sql .= ' AND room_type = ?';
            $params[] = $type;
        }
        if ($floor !== null) {
            $sql .= ' AND floor_level = ?';
            $params[] = $floor;
        }
        $sql .= ' ORDER BY floor_level ASC, room_number ASC';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/** Facility overview counters. @return array<string,int> */
function facility_count_stats(): array
{
    $out = ['rooms_total' => 0, 'open_tasks' => 0, 'equipment_issues' => 0, 'parking_total' => 0];
    try {
        $out['rooms_total'] = (int)pdo()->query('SELECT COUNT(*) FROM facility_rooms')->fetchColumn();
        $out['open_tasks'] = (int)pdo()->query(
            "SELECT COUNT(*) FROM maintenance_tasks WHERE status IN ('open','in_progress','overdue')"
        )->fetchColumn();
        $out['equipment_issues'] = (int)pdo()->query(
            "SELECT COUNT(*) FROM facility_equipment WHERE status IN ('maintenance_needed','out_of_order')"
        )->fetchColumn();
        $out['parking_total'] = (int)pdo()->query('SELECT COUNT(*) FROM parking_spaces')->fetchColumn();
    } catch (Throwable) {
        // zeros
    }
    return $out;
}

/** List maintenance tasks (optional status/category filter). @return array<int,array<string,mixed>> */
function facility_list_maintenance(?string $status = null, ?string $category = null): array
{
    try {
        $sql = 'SELECT * FROM maintenance_tasks WHERE 1=1';
        $params = [];
        if ($status !== null && $status !== '') {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }
        if ($category !== null && $category !== '') {
            $sql .= ' AND category = ?';
            $params[] = $category;
        }
        $sql .= ' ORDER BY FIELD(priority, "urgent","high","medium","low"), task_id DESC LIMIT 100';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/** List equipment (optional category/status filter). @return array<int,array<string,mixed>> */
function facility_list_equipment(?string $category = null, ?string $status = null): array
{
    try {
        $sql = 'SELECT * FROM facility_equipment WHERE 1=1';
        $params = [];
        if ($category !== null && $category !== '') {
            $sql .= ' AND category = ?';
            $params[] = $category;
        }
        if ($status !== null && $status !== '') {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY equip_id DESC LIMIT 200';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/** List parking spaces grouped/filtered by zone. @return array<int,array<string,mixed>> */
function facility_list_parking(?string $zone = null): array
{
    try {
        if ($zone !== null && $zone !== '') {
            $stmt = pdo()->prepare('SELECT * FROM parking_spaces WHERE zone = ? ORDER BY space_number ASC');
            $stmt->execute([$zone]);
        } else {
            $stmt = pdo()->query('SELECT * FROM parking_spaces ORDER BY zone ASC, space_number ASC');
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/** Parking occupancy summary by zone. @return array<string,int> */
function facility_parking_occupancy(): array
{
    $out = [];
    try {
        $rows = pdo()->query(
            'SELECT zone, COUNT(*) AS total, SUM(is_occupied) AS occupied FROM parking_spaces GROUP BY zone'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as $r) {
            $out[(string)$r['zone']] = (int)$r['occupied'] . '/' . (int)$r['total'];
        }
    } catch (Throwable) {
        // none
    }
    return $out;
}
