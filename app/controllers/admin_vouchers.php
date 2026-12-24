<?php

/**
 * Controller: admin_vouchers (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_vouchers.php.
 * Admin-Interface: Gutscheine (Rev. 8, Phase 4).
 * - Neue Codes generieren (kryptografisch sicher, includes/voucher.php),
 *   optional einem Benutzerkonto zuordnen.
 * - Activate/deactivate (status: open ↔ blocked; redeemed remain
 *   unchanged – redemption history is preserved).
 * - View redemption status (owner, redemption time, reservation).
 * - Every action is audited (AenderungsLog).
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/voucher.php';

$fehler = [];
$erfolg = [];
$neu = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'generieren') {
        $varianten = gutschein_varianten();
        $wahl = filter_var(
            $_POST['variante'] ?? '',
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0]]
        );
        $benutzerId = (int)($_POST['id_benutzer'] ?? 0);

        if ($wahl === false || !isset($varianten[$wahl])) {
            $fehler[] = __t('Bitte eine gültige Gutschein-Variante wählen.', 'Please select a valid voucher variant.');
        }
        $zugewiesen = null;
        if (!$fehler && $benutzerId > 0) {
            $stmt = pdo()->prepare('SELECT ID_Benutzer FROM Benutzer WHERE ID_Benutzer = ?');
            $stmt->execute([$benutzerId]);
            if (($stmt->fetch(PDO::FETCH_ASSOC) ?: null) === null) {
                $fehler[] = __t('Der gewählte Benutzer existiert nicht.', 'The selected user does not exist.');
            } else {
                $zugewiesen = $benutzerId;
            }
        }
        if (!$fehler) {
            // Generate cryptographically secure code with uniqueness check.
            $code = '';
            for ($versuch = 0; $versuch < 10; $versuch++) {
                $kandidat = gutschein_code_generieren();
                if (gutschein_finden($kandidat) === null) {
                    $code = $kandidat;
                    break;
                }
            }
            if ($code === '') {
                $fehler[] = __t('Gutschein-Code konnte nicht erzeugt werden.', 'Voucher code could not be generated.');
            } else {
                $stmt = pdo()->prepare(
                    'INSERT INTO Gutschein (ID_Benutzer, Code, Typ, Wert, Status)
                     VALUES (?, ?, ?, ?, ' . "'offen'" . ')'
                );
                $stmt->execute([$zugewiesen, $code, $varianten[$wahl]['typ'], $varianten[$wahl]['wert']]);
                $neu = ['Code' => $code, 'Label' => $varianten[$wahl]['label']];
                audit(
                    'gutschein_generiert',
                    'Gutschein#' . (string)(int)pdo()->lastInsertId(),
                    $varianten[$wahl]['label']
                    . ($zugewiesen !== null ? ' für Benutzer #' . $zugewiesen : ' (ohne Kontobezug)')
                );
                $erfolg[] = __t('Gutschein generiert.', 'Voucher generated.');
            }
        }
    }

    if ($aktion === 'status_toggle') {
        $id = (int)($_POST['id_gutschein'] ?? 0);
        // Only togglable open ⇄ blocked; redeemed remain preserved.
        $stmt = pdo()->prepare(
            "UPDATE Gutschein
             SET Status = IF(Status = 'offen', 'gesperrt', 'offen')
             WHERE ID = ? AND Status IN ('offen', 'gesperrt')"
        );
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) {
            $fehler[] = __t('Statuswechsel nicht möglich (Gutschein ist bereits eingelöst oder existiert nicht).', 'Status change not possible (voucher is already redeemed or does not exist).');
        } else {
            $stmt = pdo()->prepare('SELECT Code, Status FROM Gutschein WHERE ID = ?');
            $stmt->execute([$id]);
            $g = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
            audit(
                'gutschein_status_geaendert',
                (string)($g['Code'] ?? '#' . $id),
                'Neuer Status: ' . (string)($g['Status'] ?? '?')
            );
            $erfolg[] = __t('Status geändert.', 'Status changed.');
        }
    }
}

$benutzer = pdo()->query(
    'SELECT ID_Benutzer, Email FROM Benutzer ORDER BY Email LIMIT 500'
)->fetchAll(PDO::FETCH_ASSOC);

$gutscheine = pdo()->query(
    'SELECT g.ID, g.Code, g.Typ, g.Wert, g.Status, g.EingeloestAm, g.ID_Reservierung,
            b.Email AS BenutzerEmail
     FROM Gutschein g
     LEFT JOIN Benutzer b ON b.ID_Benutzer = g.ID_Benutzer
     ORDER BY g.ID DESC
     LIMIT 500'
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
