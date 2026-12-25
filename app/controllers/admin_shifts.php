<?php

/**
 * Controller: admin_shifts (Rev. 83 S20, ADR-Rev83-04b) — shift scheduling.
 *
 * Internal management page: list + create + cancel/delete planned shifts.
 * RBAC: route gate admin_shifts => employees.manage (mgmt short-circuit).
 * All writes: CSRF + server validation + audit. Table: Schicht (Rev. 83 schema).
 */

declare(strict_types=1);

$shiftFehler = [];
$shiftOk = '';

/** datetime-local ("YYYY-MM-DDTHH:MM") → "YYYY-MM-DD HH:MM:00" or null. */
function shift_datum_pruefen(string $wert): ?string
{
    $wert = str_replace('T', ' ', trim($wert));
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $wert) !== 1) {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d H:i', $wert);
    return ($dt !== false && $dt->format('Y-m-d H:i') === $wert) ? $wert . ':00' : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');
    $shiftId = (int)($_POST['id'] ?? 0);

    if ($aktion === 'schicht_anlegen') {
        $benutzerId = (int)($_POST['id_benutzer'] ?? 0);
        $beginn = shift_datum_pruefen((string)($_POST['beginn'] ?? ''));
        $ende   = shift_datum_pruefen((string)($_POST['ende'] ?? ''));
        $notiz  = mb_substr(trim((string)($_POST['notiz'] ?? '')), 0, 255);
        // Rev. 84 (S4b): zone planning across halls, lounges, club, restaurant, bar.
        $zone   = (string)($_POST['zone'] ?? 'kino');
        if (!in_array($zone, ['kino', 'lounge', 'club', 'restaurant', 'bar'], true)) {
            $zone = 'kino';
        }
        if ($benutzerId < 1) {
            $shiftFehler[] = __t('Bitte eine:n Mitarbeiter:in wählen.', 'Please choose a staff member.');
        }
        if ($beginn === null || $ende === null) {
            $shiftFehler[] = __t('Beginn und Ende angeben (Datum + Uhrzeit).', 'Provide start and end (date + time).');
        } elseif ($ende <= $beginn) {
            $shiftFehler[] = __t('Das Ende muss nach dem Beginn liegen.', 'End must be after start.');
        }
        if ($shiftFehler === []) {
            try {
                $stmt = pdo()->prepare(
                    'INSERT INTO shifts (member_id, start_time, end_time, note, zone)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $benutzerId, $beginn, $ende, $notiz !== '' ? $notiz : null, $zone,
                ]);
                audit('schicht_angelegt', '#' . (int)pdo()->lastInsertId(),
                    $beginn . ' – ' . $ende . ' · ' . $zone);
                umleitung(seite('admin_shifts') . '&ok=1');
            } catch (Throwable $e) {
                error_log('[admin_shifts] insert: ' . $e->getMessage());
                $shiftFehler[] = __t(
                    'Schicht konnte nicht gespeichert werden (Tabelle Schicht vorhanden? Schema-Import ausführen).',
                    'Shift could not be saved (table Schicht present? run the schema import).'
                );
            }
        }
    }
    if ($aktion === 'schicht_abbrechen' && $shiftId > 0) {
        $stmt = pdo()->prepare("UPDATE shifts SET status = 'abgesagt' WHERE id = ?");
        $stmt->execute([$shiftId]);
        audit('schicht_abgesagt', '#' . $shiftId, 'Status abgesagt');
        umleitung(seite('admin_shifts') . '&ok=1');
    }
    if ($aktion === 'schicht_loeschen' && $shiftId > 0) {
        $stmt = pdo()->prepare('DELETE FROM shifts WHERE id = ?');
        $stmt->execute([$shiftId]);
        audit('schicht_geloescht', '#' . $shiftId, '');
        umleitung(seite('admin_shifts') . '&ok=1');
    }
}

if (isset($_GET['ok'])) {
    $shiftOk = __t('Gespeichert.', 'Saved.');
}

$shiftMitarbeiter = [];
$schichten = [];
$shiftAbdeckung = [];
try {
    $shiftMitarbeiter = pdo()->query(
        "SELECT member_id, name FROM members
          WHERE is_active = 1 AND role IN ('mitarbeiter','mgmt') ORDER BY name"
    )->fetchAll(PDO::FETCH_ASSOC);
    $schichten = pdo()->query(
        'SELECT s.id, s.start_time, s.end_time, s.note, s.zone, s.status, b.name AS employees
           FROM shifts s LEFT JOIN members b ON b.member_id = s.member_id
          ORDER BY s.start_time DESC LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
    // Rev. 84 (S4b): upcoming shift coverage per zone (planning grid).
    $shiftAbdeckung = pdo()->query(
        "SELECT COALESCE(zone, 'kino') AS zone, COUNT(*) AS n FROM shifts
          WHERE status <> 'abgesagt' AND start_time >= NOW()
          GROUP BY COALESCE(zone, 'kino') ORDER BY zone"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('[admin_shifts] query: ' . $e->getMessage());
    $shiftFehler[] = __t(
        'Schicht-Tabelle nicht verfügbar — app/sql/cinehausdb.sql importieren (Rev. 83 Block).',
        'Shift table unavailable — import app/sql/cinehausdb.sql (Rev. 83 block).'
    );
}

$renderView = true;
