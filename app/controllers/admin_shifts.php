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
    $shiftId = (int)($_POST['ID_Schicht'] ?? 0);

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
                    'INSERT INTO Schicht (ID_Benutzer, Beginn, Ende, Notiz, Zone)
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
        $stmt = pdo()->prepare("UPDATE Schicht SET Status = 'abgesagt' WHERE ID_Schicht = ?");
        $stmt->execute([$shiftId]);
        audit('schicht_abgesagt', '#' . $shiftId, 'Status abgesagt');
        umleitung(seite('admin_shifts') . '&ok=1');
    }
    if ($aktion === 'schicht_loeschen' && $shiftId > 0) {
        $stmt = pdo()->prepare('DELETE FROM Schicht WHERE ID_Schicht = ?');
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
        "SELECT ID_Benutzer, Name FROM Benutzer
          WHERE Aktiv = 1 AND Rolle IN ('mitarbeiter','mgmt') ORDER BY Name"
    )->fetchAll(PDO::FETCH_ASSOC);
    $schichten = pdo()->query(
        'SELECT s.ID_Schicht, s.Beginn, s.Ende, s.Notiz, s.Zone, s.Status, b.Name AS Mitarbeiter
           FROM Schicht s LEFT JOIN Benutzer b ON b.ID_Benutzer = s.ID_Benutzer
          ORDER BY s.Beginn DESC LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
    // Rev. 84 (S4b): upcoming shift coverage per zone (planning grid).
    $shiftAbdeckung = pdo()->query(
        "SELECT COALESCE(Zone, 'kino') AS Zone, COUNT(*) AS n FROM Schicht
          WHERE Status <> 'abgesagt' AND Beginn >= NOW()
          GROUP BY COALESCE(Zone, 'kino') ORDER BY Zone"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('[admin_shifts] query: ' . $e->getMessage());
    $shiftFehler[] = __t(
        'Schicht-Tabelle nicht verfügbar — app/sql/cinehausdb.sql importieren (Rev. 83 Block).',
        'Shift table unavailable — import app/sql/cinehausdb.sql (Rev. 83 block).'
    );
}

$renderView = true;
