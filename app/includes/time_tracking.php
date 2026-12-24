<?php

/**
 * Time tracking helpers (Rev. 73) — lightweight overlay on Benutzer/Mitarbeiter.
 *
 * - One open session per user (MitarbeiterZeiterfassung.BeendetAm IS NULL).
 * - Breaks live in ZeiterfassungPause; PauseSekunden is accumulated on break end.
 * - Works for local AND LDAP accounts (Quelle = 'lokal' | 'ldap'); LDAP is
 *   never required — local accounts clock in/out independently.
 * - Every function returns ['ok'=>bool,'data'=>mixed,'error'=>string] and never
 *   throws (graceful degradation when tables are not migrated yet).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/**
 * Open session of a user (or null).
 * @return array<string,mixed>|null
 */
function time_tracking_open_entry(int $userId): ?array
{
    if ($userId < 1) {
        return null;
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT * FROM MitarbeiterZeiterfassung
              WHERE ID_Benutzer = ? AND BeendetAm IS NULL
              ORDER BY ID_Zeiterfassung DESC LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    } catch (Throwable) {
        return null;
    }
}

/**
 * Open break of a session (or null).
 * @return array<string,mixed>|null
 */
function time_tracking_open_break(int $entryId): ?array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT * FROM ZeiterfassungPause
              WHERE ID_Zeiterfassung = ? AND BeendetAm IS NULL
              ORDER BY ID_Pause DESC LIMIT 1'
        );
        $stmt->execute([$entryId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    } catch (Throwable) {
        return null;
    }
}

/** Auth source of a user ('lokal' | 'ldap') — degraded fallback 'lokal'. */
function time_tracking_source(int $userId): string
{
    try {
        $stmt = pdo()->prepare('SELECT AuthQuelle FROM Benutzer WHERE ID_Benutzer = ?');
        $stmt->execute([$userId]);
        $quelle = $stmt->fetchColumn();
        return $quelle !== false && strtolower((string)$quelle) === 'ldap' ? 'ldap' : 'lokal';
    } catch (Throwable) {
        return 'lokal';
    }
}

/**
 * Clock in: creates a new session. Fails when the user already has an open one.
 * @return array{ok:bool,data:mixed,error:string}
 */
function time_tracking_clock_in(
    int $userId,
    ?string $project = null,
    ?string $note = null,
    ?string $costCenter = null
): array {
    if ($userId < 1) {
        return ['ok' => false, 'data' => null, 'error' => 'Ungültiger Benutzer.'];
    }
    if (time_tracking_open_entry($userId) !== null) {
        return ['ok' => false, 'data' => null, 'error' => 'Es läuft bereits eine Zeiterfassung.'];
    }
    // Rev. 84 (S4a): optional cost center (kino|gastronomie|bar); invalid → null.
    $center = in_array($costCenter, ['kino', 'gastronomie', 'bar'], true) ? $costCenter : null;
    // Rev. 84 (S5b, D6): stamp the session account mode on the ledger row.
    $modus = function_exists('record_mode') ? record_mode() : 'prod';
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO MitarbeiterZeiterfassung
                (ID_Benutzer, Projekt, Notiz, Quelle, CostCenter, RecordMode)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            trim((string)$project) !== '' ? trim((string)$project) : null,
            trim((string)$note) !== '' ? trim((string)$note) : null,
            time_tracking_source($userId),
            $center,
            $modus,
        ]);
        return ['ok' => true, 'data' => (int)pdo()->lastInsertId(), 'error' => ''];
    } catch (Throwable) {
        return ['ok' => false, 'data' => null, 'error' => 'Einstempeln fehlgeschlagen.'];
    }
}

/**
 * Clock out: closes an open session (idempotent guard on BeendetAm IS NULL).
 * @return array{ok:bool,data:mixed,error:string}
 */
function time_tracking_clock_out(int $entryId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT ID_Zeiterfassung, GestartetAm FROM MitarbeiterZeiterfassung
              WHERE ID_Zeiterfassung = ? AND BeendetAm IS NULL'
        );
        $stmt->execute([$entryId]);
        $zeile = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($zeile)) {
            return ['ok' => false, 'data' => null, 'error' => 'Keine offene Zeiterfassung gefunden.'];
        }
        // Close a still-running break first so the totals stay consistent.
        $openBreak = time_tracking_open_break($entryId);
        if ($openBreak !== null) {
            time_tracking_break_end((int)$openBreak['ID_Pause'], $entryId);
        }
        // Rev. 84 (S4b): enforce the mandatory break (ArbZG §4) before clock-out.
        $pauseStmt = pdo()->prepare(
            'SELECT PauseSekunden FROM MitarbeiterZeiterfassung WHERE ID_Zeiterfassung = ?'
        );
        $pauseStmt->execute([$entryId]);
        $pause = (int)$pauseStmt->fetchColumn();
        $roh   = max(0, time() - (int)strtotime((string)$zeile['GestartetAm']));
        $pflicht = time_tracking_break_required_seconds(max(0, $roh - $pause));
        if ($pflicht > 0 && $pause < $pflicht) {
            return ['ok' => false, 'data' => null, 'error' =>
                'Pflichtpause fehlt: mindestens ' . (int)($pflicht / 60) . ' Minuten Pause erfassen.'];
        }
        pdo()->prepare('UPDATE MitarbeiterZeiterfassung SET BeendetAm = NOW() WHERE ID_Zeiterfassung = ?')
            ->execute([$entryId]);
        return ['ok' => true, 'data' => true, 'error' => ''];
    } catch (Throwable) {
        return ['ok' => false, 'data' => null, 'error' => 'Ausstempeln fehlgeschlagen.'];
    }
}

/**
 * Rev. 84 (S4b): mandatory break seconds for a net session (ArbZG §4):
 * more than 6 h ⇒ 30 min, more than 9 h ⇒ 45 min.
 */
function time_tracking_break_required_seconds(int $netSeconds): int
{
    $stunden = $netSeconds / 3600;
    if ($stunden > 9) {
        return 45 * 60;
    }
    if ($stunden > 6) {
        return 30 * 60;
    }
    return 0;
}

/**
 * Start a break for an open session.
 * @return array{ok:bool,data:mixed,error:string}
 */
function time_tracking_break_start(int $entryId): array
{
    if (time_tracking_open_break($entryId) !== null) {
        return ['ok' => false, 'data' => null, 'error' => 'Es läuft bereits eine Pause.'];
    }
    try {
        $stmt = pdo()->prepare(
            'SELECT ID_Zeiterfassung FROM MitarbeiterZeiterfassung
              WHERE ID_Zeiterfassung = ? AND BeendetAm IS NULL'
        );
        $stmt->execute([$entryId]);
        if ($stmt->fetch() === false) {
            return ['ok' => false, 'data' => null, 'error' => 'Keine offene Zeiterfassung gefunden.'];
        }
        pdo()->prepare('INSERT INTO ZeiterfassungPause (ID_Zeiterfassung) VALUES (?)')
            ->execute([$entryId]);
        return ['ok' => true, 'data' => (int)pdo()->lastInsertId(), 'error' => ''];
    } catch (Throwable) {
        return ['ok' => false, 'data' => null, 'error' => 'Pause konnte nicht gestartet werden.'];
    }
}

/**
 * End a break and accumulate its duration on the session (PauseSekunden).
 * @return array{ok:bool,data:mixed,error:string}
 */
function time_tracking_break_end(int $breakId, int $entryId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT ID_Pause FROM ZeiterfassungPause
              WHERE ID_Pause = ? AND ID_Zeiterfassung = ? AND BeendetAm IS NULL'
        );
        $stmt->execute([$breakId, $entryId]);
        if ($stmt->fetch() === false) {
            return ['ok' => false, 'data' => null, 'error' => 'Keine offene Pause gefunden.'];
        }
        pdo()->prepare('UPDATE ZeiterfassungPause SET BeendetAm = NOW() WHERE ID_Pause = ?')
            ->execute([$breakId]);
        pdo()->prepare(
            'UPDATE MitarbeiterZeiterfassung
                SET PauseSekunden = PauseSekunden + COALESCE(
                    (SELECT TIMESTAMPDIFF(SECOND, GestartetAm, BeendetAm)
                       FROM ZeiterfassungPause WHERE ID_Pause = ?), 0)
              WHERE ID_Zeiterfassung = ?'
        )->execute([$breakId, $entryId]);
        return ['ok' => true, 'data' => true, 'error' => ''];
    } catch (Throwable) {
        return ['ok' => false, 'data' => null, 'error' => 'Pause konnte nicht beendet werden.'];
    }
}

/**
 * Net work hours of one session (worked seconds minus pause seconds, 2 decimals).
 * @param array<string,mixed> $entry
 */
function time_tracking_net_hours(array $entry): float
{
    $start = strtotime((string)($entry['GestartetAm'] ?? ''));
    $end = !empty($entry['BeendetAm']) ? strtotime((string)$entry['BeendetAm']) : time();
    if ($start === false || $end === false || $end < $start) {
        return 0.0;
    }
    $seconds = max(0, $end - $start - (int)($entry['PauseSekunden'] ?? 0));
    return round($seconds / 3600, 2);
}

/**
 * Entries of one user within an optional date range (newest first).
 * @return list<array<string,mixed>>
 */
function time_tracking_entries(int $userId, ?string $from = null, ?string $to = null, int $limit = 200): array
{
    try {
        $sql = 'SELECT z.*, b.Name AS BenutzerName
                  FROM MitarbeiterZeiterfassung z
                  JOIN Benutzer b ON b.ID_Benutzer = z.ID_Benutzer
                 WHERE z.ID_Benutzer = ?';
        $params = [$userId];
        if ($from !== null && $from !== '') {
            $sql .= ' AND DATE(z.GestartetAm) >= ?';
            $params[] = $from;
        }
        if ($to !== null && $to !== '') {
            $sql .= ' AND DATE(z.GestartetAm) <= ?';
            $params[] = $to;
        }
        $sql .= ' ORDER BY z.GestartetAm DESC LIMIT ' . max(1, min(2000, $limit));
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/**
 * All open sessions with user names (Management overview).
 * @return list<array<string,mixed>>
 */
function time_tracking_all_open(): array
{
    try {
        return pdo()->query(
            'SELECT z.*, b.Name AS BenutzerName
               FROM MitarbeiterZeiterfassung z
               JOIN Benutzer b ON b.ID_Benutzer = z.ID_Benutzer
              WHERE z.BeendetAm IS NULL
              ORDER BY z.GestartetAm'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/**
 * All entries across employees for the management/accounting list.
 * @param array{user_id?:int,from?:string,to?:string,project?:string} $filter
 * @return list<array<string,mixed>>
 */
function time_tracking_all_entries(array $filter = [], int $limit = 500): array
{
    try {
        $sql = 'SELECT z.*, b.Name AS BenutzerName, m.PersonalNummer
                  FROM MitarbeiterZeiterfassung z
                  JOIN Benutzer b ON b.ID_Benutzer = z.ID_Benutzer
                  LEFT JOIN Mitarbeiter m ON m.ID_Benutzer = z.ID_Benutzer
                 WHERE 1 = 1';
        $params = [];
        if (($filter['user_id'] ?? 0) > 0) {
            $sql .= ' AND z.ID_Benutzer = ?';
            $params[] = (int)$filter['user_id'];
        }
        if (($filter['from'] ?? '') !== '') {
            $sql .= ' AND DATE(z.GestartetAm) >= ?';
            $params[] = (string)$filter['from'];
        }
        if (($filter['to'] ?? '') !== '') {
            $sql .= ' AND DATE(z.GestartetAm) <= ?';
            $params[] = (string)$filter['to'];
        }
        if (($filter['project'] ?? '') !== '') {
            $sql .= ' AND z.Projekt LIKE ?';
            $params[] = '%' . (string)$filter['project'] . '%';
        }
        $sql .= ' ORDER BY z.GestartetAm DESC LIMIT ' . max(1, min(5000, $limit));
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}

/**
 * Staff accounts eligible for time tracking (mgmt + mitarbeiter), for selectors.
 * @return list<array<string,mixed>>
 */
function time_tracking_staff(): array
{
    try {
        return pdo()->query(
            "SELECT b.ID_Benutzer, b.Name, b.Rolle, m.PersonalNummer, m.Abteilung
               FROM Benutzer b
               LEFT JOIN Mitarbeiter m ON m.ID_Benutzer = b.ID_Benutzer
              WHERE b.Rolle IN ('mgmt','mitarbeiter') AND b.Aktiv = 1
              ORDER BY b.Name"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
}


