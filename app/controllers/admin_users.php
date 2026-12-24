<?php

/**
 * Controller: admin_users (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_users.php.
 * Admin-Interface: Benutzer (Rev. 4, FR-1).
 * - mgmt only. List, change role, activate/deactivate.
 * - Role changes are audited (AenderungsLog).
 * - Protection: your own account cannot be deactivated/demoted here
 *   (otherwise the last admin would be locked out immediately).
 */

declare(strict_types=1);

requireRolle('mgmt');

$fehler = [];
$erfolg = [];
$meineId = benutzer_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');
    $zielId = (int)($_POST['id_benutzer'] ?? 0);

    // Rev. 57: only demotion (admin → customer) is allowed. Promoting a
    // customer to admin was removed on purpose (clean role separation).
    if ($aktion === 'rolle' && $zielId !== $meineId) {
        $neueRolle = 'kunde';
        $stmt = pdo()->prepare('UPDATE Benutzer SET Rolle = ? WHERE ID_Benutzer = ?');
        $stmt->execute([$neueRolle, $zielId]);
        audit('rolle_geaendert', '#' . $zielId, 'Neue Rolle: ' . $neueRolle);
        $erfolg[] = __t('Rolle geändert.', 'Role changed.');
    }

    if ($aktion === 'aktiv' && $zielId !== $meineId) {
        $stmt = pdo()->prepare('UPDATE Benutzer SET Aktiv = 1 - Aktiv WHERE ID_Benutzer = ?');
        $stmt->execute([$zielId]);
        $stmt = pdo()->prepare('SELECT Email, Aktiv FROM Benutzer WHERE ID_Benutzer = ?');
        $stmt->execute([$zielId]);
        $b = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        audit(
            'benutzer_aktiv_geaendert',
            (string)($b['Email'] ?? '#' . $zielId),
            'Aktiv=' . (int)($b['Aktiv'] ?? 0)
        );
        $erfolg[] = __t('Status geändert.', 'Status changed.');
    }

    // Rev. 57: delete a customer account (customers only; admins are never
    // deleted here, and the own account stays protected). FK cascades/SET NULL
    // handle dependent rows; rows without FK (LoginVersuch, ChatNachricht) are
    // cleaned up explicitly inside the transaction.
    if ($aktion === 'loeschen' && $zielId !== $meineId) {
        $stmt = pdo()->prepare('SELECT Rolle, Email FROM Benutzer WHERE ID_Benutzer = ?');
        $stmt->execute([$zielId]);
        $ziel = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($ziel === null) {
            $fehler[] = __t('Kunde nicht gefunden.', 'Customer not found.');
        } elseif ((string)$ziel['Rolle'] !== 'kunde') {
            $fehler[] = __t(
                'Nur Kundenkonten können gelöscht werden.',
                'Only customer accounts can be deleted.'
            );
        } else {
            try {
                $db = pdo();
                $db->beginTransaction();
                $db->prepare('DELETE FROM LoginVersuch WHERE Email = ?')->execute([(string)$ziel['Email']]);
                $db->prepare('DELETE FROM ChatNachricht WHERE ID_Benutzer = ?')->execute([$zielId]);
                $db->prepare("DELETE FROM Benutzer WHERE ID_Benutzer = ? AND Rolle = 'kunde'")->execute([$zielId]);
                $db->commit();
                audit('benutzer_geloescht', '#' . $zielId, 'Kunde gelöscht: ' . (string)$ziel['Email']);
                $erfolg[] = __t('Kunde gelöscht.', 'Customer deleted.');
            } catch (Throwable) {
                if (pdo()->inTransaction()) {
                    pdo()->rollBack();
                }
                $fehler[] = __t('Kunde konnte nicht gelöscht werden.', 'Customer could not be deleted.');
            }
        }
    }
}

// Rev. 16 (client request): admin and customer accounts are shown SEPARATELY.
// Administrators appear ONLY with username (name) – no email column.
$admins = pdo()->query(
    "SELECT ID_Benutzer, Name, Rolle, Aktiv, CreatedAt, KundenNummer
     FROM Benutzer WHERE Rolle = 'mgmt' ORDER BY Name"
)->fetchAll(PDO::FETCH_ASSOC);
$kunden = pdo()->query(
    "SELECT ID_Benutzer, Email, Name, Rolle, Aktiv, CreatedAt, KundenNummer, Telefon, Ort
     FROM Benutzer WHERE Rolle = 'kunde' ORDER BY Name"
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
