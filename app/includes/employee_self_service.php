<?php

/**
 * Rev. 89: Employee self-service helpers for the Management Center
 * "Mein Konto" hub (Profile & Identity, Time Tracking, Shift Roster,
 * Leave & Absence).
 *
 * Extensible tab architecture: ess_tabs() is the registry — add a key and the
 * matching partial app/views/my_account/_tab_<key>.php to plug in a new HR /
 * staff self-service feature (payslips, notices, training, …).
 *
 * Every function returns plain data (or the
 * ['ok'=>bool,'data'=>mixed,'error'=>string] envelope) and never throws;
 * optional tables degrade gracefully when the schema is not migrated yet.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/time_tracking.php';

/**
 * Extensible tab registry of the "Mein Konto" hub.
 * @return array<string,array{0:string,1:string}> key => [de, en]
 */
function ess_tabs(): array
{
    return [
        'profile'       => ['Profil & Identität', 'Profile & identity'],
        'time_tracking' => ['Zeiterfassung', 'Time tracking'],
        'shifts'        => ['Dienstplan / Schichtplan', 'Shift roster'],
        'leave'         => ['Urlaub & Abwesenheiten', 'Leave & absence'],
        // Rev. 89 plugin hook: append future HR modules here + add the partial
        // app/views/my_account/_tab_<key>.php (and optional controller branch).
    ];
}

/**
 * Leave requests of a user (newest first); [] when the table is missing.
 * @return list<array<string,mixed>>
 */
function ess_leave_requests(int $userId, int $limit = 50): array
{
    if ($userId < 1) {
        return [];
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT * FROM leave_requests
              WHERE member_id = ? ORDER BY date_from DESC LIMIT ' . max(1, min(200, $limit))
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/**
 * Submit a leave / sick-day request (type 'urlaub' | 'krank').
 * @return array{ok:bool,data:mixed,error:string}
 */
function ess_leave_submit(int $userId, string $typ, string $von, string $bis,
                          string $notiz = ''): array
{
    if ($userId < 1) {
        return ['ok' => false, 'data' => null, 'error' => 'Invalid user.'];
    }
    if (!in_array($typ, ['urlaub', 'krank'], true)) {
        return ['ok' => false, 'data' => null, 'error' => 'Invalid request type.'];
    }
    $von = trim($von);
    $bis = trim($bis);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $von) !== 1
        || preg_match('/^\d{4}-\d{2}-\d{2}$/', $bis) !== 1) {
        return ['ok' => false, 'data' => null, 'error' => 'Dates must be YYYY-MM-DD.'];
    }
    if ($bis < $von) {
        return ['ok' => false, 'data' => null, 'error' => 'End date is before start date.'];
    }
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO leave_requests (member_id, type, date_from, date_to, note)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $typ, $von, $bis, mb_substr(trim($notiz), 0, 255)]);
        return ['ok' => true, 'data' => (int)pdo()->lastInsertId(), 'error' => ''];
    } catch (Throwable $e) {
        error_log('[ess] leave submit: ' . $e->getMessage());
        return ['ok' => false, 'data' => null,
                'error' => 'Leave table missing — run the schema import.'];
    }
}

/**
 * Upcoming + recent shifts of a user (Schicht table); [] when missing.
 * @return list<array<string,mixed>>
 */
function ess_shifts(int $userId, int $limit = 20): array
{
    if ($userId < 1) {
        return [];
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT id, start_time, end_time, note, zone, status FROM shifts
              WHERE member_id = ? ORDER BY start_time DESC LIMIT ' . max(1, min(100, $limit))
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/**
 * Work-hour summary of the current month from MitarbeiterZeiterfassung.
 * @return array{heute_stunden:float,monat_stunden:float}
 */
function ess_time_summary(int $userId): array
{
    $heuteSek = 0;
    $monatMin = 0;
    if ($userId >= 1) {
        try {
            $stmt = pdo()->prepare(
                'SELECT start_time, ended_at, break_seconds FROM time_entries
                  WHERE member_id = ? AND start_time >= DATE_FORMAT(NOW(), "%Y-%m-01")'
            );
            $stmt->execute([$userId]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $zeile) {
                $start = strtotime((string)$zeile['start_time']);
                if ($start === false) {
                    continue;
                }
                $ende = !empty($zeile['ended_at'])
                    ? (int)strtotime((string)$zeile['ended_at']) : time();
                $sek = max(0, $ende - $start - (int)($zeile['break_seconds'] ?? 0));
                $monatMin += (int)round($sek / 60);
                if (date('Y-m-d', $start) === date('Y-m-d')) {
                    $heuteSek += $sek;
                }
            }
        } catch (Throwable) {
            // optional table missing → zero summary
        }
    }
    return [
        'heute_stunden' => round($heuteSek / 3600, 2),
        'monat_stunden' => round($monatMin / 60, 2),
    ];
}

/**
 * Vacation balance for the current year: entitlement (Konfiguration
 * urlaub_tage_jahr, default 30), approved days taken, remaining.
 * @return array{anspruch:int,genommen:int,rest:int}
 */
function ess_leave_summary(int $userId): array
{
    $jahr = (int)date('Y');
    $anspruch = (int)konfiguration('urlaub_tage_jahr', '30');
    $genommen = 0;
    foreach (ess_leave_requests($userId, 200) as $antrag) {
        if ((string)($antrag['type'] ?? '') !== 'urlaub') {
            continue;
        }
        if ((string)($antrag['status'] ?? '') !== 'genehmigt') {
            continue;
        }
        if (!str_starts_with((string)($antrag['date_from'] ?? ''), (string)$jahr)) {
            continue;
        }
        $von = strtotime((string)$antrag['date_from']);
        $bis = strtotime((string)$antrag['date_to']);
        if ($von !== false && $bis !== false && $bis >= $von) {
            $genommen += (int)(($bis - $von) / 86400) + 1;
        }
    }
    return ['anspruch' => $anspruch, 'genommen' => $genommen,
            'rest' => max(0, $anspruch - $genommen)];
}

/**
 * Cancel an own pending leave request (only status 'beantragt').
 * @return array{ok:bool,error:string}
 */
function ess_leave_cancel(int $userId, int $antragId): array
{
    if ($userId < 1 || $antragId < 1) {
        return ['ok' => false, 'error' => 'Invalid request.'];
    }
    try {
        $stmt = pdo()->prepare(
            "UPDATE leave_requests SET status = 'storniert'
              WHERE id = ? AND member_id = ? AND status = 'beantragt'"
        );
        $stmt->execute([$antragId, $userId]);
        if ($stmt->rowCount() < 1) {
            return ['ok' => false,
                    'error' => 'Only own pending requests can be cancelled.'];
        }
        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        error_log('[ess] leave cancel: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Leave table missing — run the schema import.'];
    }
}
