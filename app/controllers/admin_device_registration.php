<?php

/**
 * Controller: admin_device_registration (Rev. 114) — Management Center ->
 * System & Infrastruktur -> Geräte-Registrierung (Device Registration).
 *
 * Responsibilities:
 *  - Pending pairing requests (registration keys shown on unauthenticated
 *    POS/Display screens) with optional device name + approve action.
 *  - Sequential auto-ID assignment on approval (device_counters transaction).
 *  - Registered device list with live Online/Offline status (15s heartbeat,
 *    offline > 30s), last seen, launch links + rename/reset/delete actions.
 *
 * RBAC: route gate admin_device_registration => devices.manage; re-checked.
 */

declare(strict_types=1);

requireRecht('devices.manage');
require_once __DIR__ . '/../includes/device_registry.php';

$devRegErrors = [];
$devRegOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'approve') {
        $key = trim((string)($_POST['registration_key'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));
        $result = device_approve_by_key($key, $name !== '' ? $name : null);
        if (($result['ok'] ?? false) === true) {
            $newId = (string)($result['device']['id'] ?? '');
            audit('device_approve', 'device', 'approved ' . $newId . ' (key ' . $key . ')');
            $devRegOk = __t(
                'Gerät genehmigt und registriert als ' . $newId . '.',
                'Device approved and registered as ' . $newId . '.'
            );
        } else {
            $devRegErrors[] = __t(
                'Genehmigung fehlgeschlagen: ' . (string)($result['error'] ?? 'unknown'),
                'Approval failed: ' . (string)($result['error'] ?? 'unknown')
            );
        }
    }

    if ($aktion === 'rename') {
        $id = trim((string)($_POST['device_id'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));
        if ($id !== '' && device_rename($id, $name)) {
            audit('device_rename', 'device', $id . ' -> ' . $name);
            $devRegOk = __t('Gerät umbenannt.', 'Device renamed.');
        } else {
            $devRegErrors[] = __t('Umbenennen fehlgeschlagen.', 'Rename failed.');
        }
    }

    if ($aktion === 'reset') {
        $id = trim((string)($_POST['device_id'] ?? ''));
        $result = device_reset_registration($id);
        if (($result['ok'] ?? false) === true) {
            audit('device_reset', 'device', $id . ' -> new key ' . (string)$result['registration_key']);
            $devRegOk = __t(
                'Registrierung zurückgesetzt. Neuer Schlüssel: ' . (string)$result['registration_key'],
                'Registration reset. New key: ' . (string)$result['registration_key']
            );
        } else {
            $devRegErrors[] = __t('Zurücksetzen fehlgeschlagen.', 'Reset failed.');
        }
    }

    if ($aktion === 'delete') {
        $id = trim((string)($_POST['device_id'] ?? ''));
        if ($id !== '' && device_delete($id)) {
            audit('device_delete', 'device', $id);
            $devRegOk = __t('Gerät gelöscht.', 'Device deleted.');
        } else {
            $devRegErrors[] = __t('Löschen fehlgeschlagen.', 'Delete failed.');
        }
    }

    // Rev. 122: per-request delete for pending pairing requests (stale or
    // mismatched keys, e.g. displays that can no longer be paired).
    if ($aktion === 'delete_pending') {
        $key = trim((string)($_POST['registration_key'] ?? ''));
        if ($key !== '' && device_delete_pending_by_key($key)) {
            audit('device_pending_delete', 'device', 'pending key ' . $key);
            $devRegOk = __t('Kopplungsanfrage gelöscht.', 'Pairing request deleted.');
        } else {
            $devRegErrors[] = __t(
                'Kopplungsanfrage konnte nicht gelöscht werden.',
                'Pairing request could not be deleted.'
            );
        }
    }

    // Rev. 115 (audit H1/H4): bulk approve all pending pairing requests.
    if ($aktion === 'bulk_approve') {
        $approved = 0;
        foreach (device_list_pending() as $pd) {
            $res = device_approve_by_key((string)$pd['registration_key']);
            if (($res['ok'] ?? false) === true) {
                $approved++;
            }
        }
        audit('device_bulk_approve', 'devices', $approved . ' pending approved');
        $devRegOk = __t(
            $approved . ' Kopplungsanfrage(n) genehmigt.',
            $approved . ' pairing request(s) approved.'
        );
    }

    // Rev. 115 (audit H1/H4): purge pending pairings older than 24 hours.
    if ($aktion === 'purge_stale') {
        $purged = 0;
        foreach (device_list_pending() as $pd) {
            $created = strtotime((string)($pd['created_at'] ?? ''));
            if ($created !== false && (time() - $created) > 86400) {
                $stmt = pdo()->prepare(
                    'DELETE FROM devices WHERE registration_key = ? AND status = \'pending\''
                );
                $stmt->execute([(string)$pd['registration_key']]);
                $purged += $stmt->rowCount();
            }
        }
        audit('device_purge_stale', 'devices', $purged . ' stale pending removed (>24h)');
        $devRegOk = __t(
            $purged . ' veraltete Kopplungsanfrage(n) entfernt (>24h).',
            $purged . ' stale pairing request(s) removed (>24h).'
        );
    }
}

$pendingDevices = device_list_pending();
$registeredDevices = device_list_registered();
$renderView = true;
