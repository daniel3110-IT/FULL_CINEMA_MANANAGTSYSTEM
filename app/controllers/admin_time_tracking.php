<?php

/**
 * Controller: admin_time_tracking (Rev. 73) — Zeiterfassung (Management-Interface).
 * Lightweight overlay on Benutzer/Mitarbeiter: clock-in/out, breaks, project
 * hours. Every staff member (timetracking.view via role) clocks themselves;
 * timetracking.manage (or mgmt) may clock for ANY employee and see all entries.
 * Auth: route_guard() → seiten_recht_map()['admin_time_tracking'] = 'timetracking.view'.
 */

declare(strict_types=1);

requireRolle('mitarbeiter');   // customers never reach this page
require_once __DIR__ . '/../includes/time_tracking.php';

$myId = (int)(benutzer_id() ?? 0);
$canManage = hat_recht('timetracking.manage') || hat_rolle('mgmt');
$fehler = [];
$meldungen = [];

/** Ownership check: entry belongs to current user or caller may manage. */
function time_tracking_may_act(int $entryId, int $myId, bool $canManage): bool
{
    try {
        $stmt = pdo()->prepare(
            'SELECT ID_Benutzer FROM MitarbeiterZeiterfassung WHERE ID_Zeiterfassung = ?'
        );
        $stmt->execute([$entryId]);
        $owner = (int)$stmt->fetchColumn();
        return $owner > 0 && ($owner === $myId || $canManage);
    } catch (Throwable) {
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'clock_in') {
        $zielId = (int)($_POST['id_benutzer'] ?? $myId);
        if ($zielId !== $myId && !$canManage) {
            $zielId = $myId;   // force self without manage right
        }
        $res = time_tracking_clock_in(
            $zielId,
            (string)($_POST['projekt'] ?? ''),
            (string)($_POST['notiz'] ?? '')
        );
        if ($res['ok']) {
            audit('zeiterfassung_ein', 'Benutzer#' . $zielId, 'Einstempeln');
            $meldungen[] = __t('Eingestempelt.', 'Clocked in.');
        } else {
            $fehler[] = (string)$res['error'];
        }
    } elseif ($aktion === 'clock_out') {
        $entryId = (int)($_POST['entry_id'] ?? 0);
        if ($entryId < 1 || !time_tracking_may_act($entryId, $myId, $canManage)) {
            $fehler[] = __t('Keine Berechtigung für diese Zeiterfassung.', 'Not permitted for this entry.');
        } else {
            $res = time_tracking_clock_out($entryId);
            if ($res['ok']) {
                audit('zeiterfassung_aus', 'Zeiterfassung#' . $entryId, 'Ausstempeln');
                $meldungen[] = __t('Ausgestempelt.', 'Clocked out.');
            } else {
                $fehler[] = (string)$res['error'];
            }
        }
    } elseif ($aktion === 'break_start') {
        $entryId = (int)($_POST['entry_id'] ?? 0);
        if ($entryId < 1 || !time_tracking_may_act($entryId, $myId, $canManage)) {
            $fehler[] = __t('Keine Berechtigung für diese Zeiterfassung.', 'Not permitted for this entry.');
        } else {
            $res = time_tracking_break_start($entryId);
            if ($res['ok']) {
                $meldungen[] = __t('Pause gestartet.', 'Break started.');
            } else {
                $fehler[] = (string)$res['error'];
            }
        }
    } elseif ($aktion === 'break_end') {
        $entryId = (int)($_POST['entry_id'] ?? 0);
        $breakId = (int)($_POST['break_id'] ?? 0);
        if ($entryId < 1 || !time_tracking_may_act($entryId, $myId, $canManage)) {
            $fehler[] = __t('Keine Berechtigung für diese Zeiterfassung.', 'Not permitted for this entry.');
        } else {
            $res = time_tracking_break_end($breakId, $entryId);
            if ($res['ok']) {
                $meldungen[] = __t('Pause beendet.', 'Break ended.');
            } else {
                $fehler[] = (string)$res['error'];
            }
        }
    }
}

// ------------------------------------------------------------------ Filters
$von = (string)($_GET['von'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $von) !== 1) {
    $von = '';
}
$bis = (string)($_GET['bis'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $bis) !== 1) {
    $bis = '';
}
$projekt = trim((string)($_GET['projekt'] ?? ''));
$filterUserId = $canManage ? (int)($_GET['user_id'] ?? 0) : 0;

// ------------------------------------------------------------------ View data
if ($canManage) {
    $eintraege = time_tracking_all_entries(
        ['user_id' => $filterUserId, 'from' => $von, 'to' => $bis, 'project' => $projekt],
        300
    );
    $offeneSessions = time_tracking_all_open();
    $mitarbeiterListe = time_tracking_staff();
} else {
    $eintraege = time_tracking_entries($myId, $von !== '' ? $von : null, $bis !== '' ? $bis : null, 200);
    $offeneSessions = [];
    $eigeneOffen = time_tracking_open_entry($myId);
    if ($eigeneOffen !== null) {
        $offeneSessions[] = $eigeneOffen;
    }
    $mitarbeiterListe = [];
}

// My own open session + open break (self-service clock actions).
$meineOffene = time_tracking_open_entry($myId);
$meinePause = $meineOffene !== null
    ? time_tracking_open_break((int)$meineOffene['ID_Zeiterfassung'])
    : null;

// Open break per session (for manage actions on the list).
$offenePausenJeSession = [];
foreach ($offeneSessions as $os) {
    $p = time_tracking_open_break((int)$os['ID_Zeiterfassung']);
    if ($p !== null) {
        $offenePausenJeSession[(int)$os['ID_Zeiterfassung']] = $p;
    }
}

// Net hours summary over the displayed entries.
$summeStunden = 0.0;
foreach ($eintraege as $e) {
    $summeStunden = round($summeStunden + time_tracking_net_hours($e), 2);
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;

