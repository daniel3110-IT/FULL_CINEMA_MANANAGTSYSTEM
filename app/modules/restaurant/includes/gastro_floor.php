<?php

/**
 * Rev. 121 (F-036): Gastronomie Management — floor & table overview helpers
 * (module: app/modules/restaurant/). Extracted from gastro_control.php so the
 * 350-line file cap holds and the additive Rev. 121 refinements (elapsed time,
 * open order count, notes, split count) live in a single-responsibility file.
 *
 * DML-only via pdo()->prepare(); degrades to empty defaults on legacy schemas.
 */

declare(strict_types=1);

require_once __DIR__ . '/gastro_control.php';

/** Localized area labels (dining_tables.area enum). @return array<string,string> */
function gastro_control_area_labels(): array
{
    return [
        'restaurant' => __t('Restaurant', 'Restaurant'),
        'bar'        => __t('Bar', 'Bar'),
        'lounge'     => __t('Lounge', 'Lounge'),
    ];
}

/** Human elapsed-time string, e.g. 7 min / 1 h 05 min. */
function gastro_format_elapsed(int $minutes): string
{
    $minutes = max(0, $minutes);
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    return intdiv($minutes, 60) . ' h '
        . str_pad((string)($minutes % 60), 2, '0', STR_PAD_LEFT) . ' min';
}

/**
 * Interactive floor overview: every active dining table with today's live
 * state (free | reserved | occupied | billing) from table_reservations.
 * Rev. 121 additions: elapsed_minutes, open_order_count, note, split_count.
 *
 * @return list<array<string,mixed>>
 */
function gastro_control_floor_tables(): array
{
    $tables = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT dining_table_id, label, area, seats
               FROM dining_tables WHERE is_active = 1
              ORDER BY area, dining_table_id'
        );
        $stmt->execute();
        $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    $hasState = gastro_control_column_exists('table_reservations', 'table_state');
    $hasSplit = gastro_control_column_exists('table_reservations', 'split_count');
    $resByTable = [];
    try {
        $sql = 'SELECT id, dining_table_id, guest_name, party_size, slot_start, status, note'
            . ($hasState ? ', table_state' : '')
            . ($hasSplit ? ', split_count' : '')
            . ' FROM table_reservations'
            . ' WHERE slot_start >= CURDATE() AND slot_start < (CURDATE() + INTERVAL 1 DAY)'
            . " AND status IN ('requested', 'confirmed')"
            . ' ORDER BY slot_start ASC';
        $stmt = pdo()->prepare($sql);
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tid = (int)($row['dining_table_id'] ?? 0);
            if ($tid > 0 && !isset($resByTable[$tid])) {
                $resByTable[$tid] = $row;
            }
        }
    } catch (Throwable) {
        $resByTable = [];
    }
    $ordersByRes = [];
    try {
        $stmt = pdo()->prepare(
            "SELECT reservation_id, COUNT(*) AS cnt
               FROM gastro_orders
              WHERE reservation_id IS NOT NULL AND status IN ('new', 'preparing', 'ready')
              GROUP BY reservation_id"
        );
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $ordersByRes[(int)$row['reservation_id']] = (int)$row['cnt'];
        }
    } catch (Throwable) {
        $ordersByRes = [];
    }
    $now = time();
    $out = [];
    foreach ($tables as $t) {
        $tid = (int)$t['dining_table_id'];
        $res = $resByTable[$tid] ?? null;
        if ($res === null) {
            $state = 'free';
        } elseif ($hasState
            && in_array((string)($res['table_state'] ?? ''), ['free', 'reserved', 'occupied', 'billing'], true)) {
            $state = (string)$res['table_state'];
        } else {
            $state = ((string)$res['status'] === 'confirmed') ? 'occupied' : 'reserved';
        }
        $slotStart = $res !== null ? (string)$res['slot_start'] : '';
        $elapsed = 0;
        if ($slotStart !== '') {
            $ts = strtotime($slotStart);
            if ($ts !== false) {
                $elapsed = max(0, (int)floor(($now - $ts) / 60));
            }
        }
        $resId = $res !== null ? (int)$res['id'] : 0;
        $out[] = [
            'table_id'         => $tid,
            'label'            => (string)$t['label'],
            'area'             => (string)$t['area'],
            'seats'            => (int)$t['seats'],
            'state'            => $state,
            'reservation_id'   => $resId,
            'guest_name'       => $res !== null ? (string)$res['guest_name'] : '',
            'party_size'       => $res !== null ? (int)$res['party_size'] : 0,
            'slot_start'       => $slotStart,
            'elapsed_minutes'  => $elapsed,
            'open_order_count' => $resId > 0 ? (int)($ordersByRes[$resId] ?? 0) : 0,
            'note'             => $res !== null ? (string)($res['note'] ?? '') : '',
            'split_count'      => ($hasSplit && $res !== null)
                ? max(1, (int)($res['split_count'] ?? 1))
                : 1,
        ];
    }
    return $out;
}
