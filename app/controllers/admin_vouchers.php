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
        // Phase II S2-004 (F-061): bulk generator — 1..50 vouchers in one run.
        $anzahl = max(1, min(50, (int)($_POST['anzahl'] ?? 1)));

        if ($wahl === false || !isset($varianten[$wahl])) {
            $fehler[] = __t('Bitte eine gültige Gutschein-Variante wählen.', 'Please select a valid voucher variant.');
        }
        $zugewiesen = null;
        if (!$fehler && $benutzerId > 0) {
            $stmt = pdo()->prepare('SELECT member_id FROM members WHERE member_id = ?');
            $stmt->execute([$benutzerId]);
            if (($stmt->fetch(PDO::FETCH_ASSOC) ?: null) === null) {
                $fehler[] = __t('Der gewählte Benutzer existiert nicht.', 'The selected user does not exist.');
            } else {
                $zugewiesen = $benutzerId;
            }
        }
        if (!$fehler) {
            $stmt = pdo()->prepare(
                'INSERT INTO vouchers (member_id, code, type, value, status)
                 VALUES (?, ?, ?, ?, ' . "'offen'" . ')'
            );
            for ($i = 0; $i < $anzahl; $i++) {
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
                    $fehler[] = __t(
                        'Gutschein-Code konnte nicht erzeugt werden.',
                        'Voucher code could not be generated.'
                    );
                    break;
                }
                $stmt->execute([$zugewiesen, $code, $varianten[$wahl]['typ'], $varianten[$wahl]['wert']]);
                $neu = ['code' => $code, 'label' => $varianten[$wahl]['label']];
                audit(
                    'gutschein_generiert',
                    'Gutschein#' . (string)(int)pdo()->lastInsertId(),
                    $varianten[$wahl]['label']
                    . ($zugewiesen !== null ? ' für Benutzer #' . $zugewiesen : ' (ohne Kontobezug)')
                );
            }
            if (!$fehler) {
                $erfolg[] = $anzahl === 1
                    ? __t('Gutschein generiert.', 'Voucher generated.')
                    : sprintf(__t('%d Gutscheine generiert.', '%d vouchers generated.'), $anzahl);
            }
        }
    }

    if ($aktion === 'status_toggle') {
        $id = (int)($_POST['id_gutschein'] ?? 0);
        // Only togglable open ⇄ blocked; redeemed remain preserved.
        $stmt = pdo()->prepare(
            "UPDATE vouchers
             SET status = IF(status = 'offen', 'gesperrt', 'offen')
             WHERE id = ? AND status IN ('offen', 'gesperrt')"
        );
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) {
            $fehler[] = __t('Statuswechsel nicht möglich (Gutschein ist bereits eingelöst oder existiert nicht).', 'Status change not possible (voucher is already redeemed or does not exist).');
        } else {
            $stmt = pdo()->prepare('SELECT code, status FROM vouchers WHERE id = ?');
            $stmt->execute([$id]);
            $g = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
            audit(
                'gutschein_status_geaendert',
                (string)($g['code'] ?? '#' . $id),
                'Neuer Status: ' . (string)($g['status'] ?? '?')
            );
            $erfolg[] = __t('Status geändert.', 'Status changed.');
        }
    }
}

$benutzer = pdo()->query(
    'SELECT member_id, email FROM members ORDER BY email LIMIT 500'
)->fetchAll(PDO::FETCH_ASSOC);

$gutscheine = pdo()->query(
    'SELECT g.id, g.code, g.type, g.value, g.status, g.redeemed_at, g.reservation_id,
            b.email AS BenutzerEmail
     FROM vouchers g
     LEFT JOIN members b ON b.member_id = g.member_id
     ORDER BY g.id DESC
     LIMIT 500'
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
