<?php

/**
 * Account actions (Rev. 80) — extracted from controllers/account.php to keep the
 * controller under the 350-line guardrail.
 *
 * - account_zeiterfassung_aktion(): clock in/out + break start/end (staff only).
 * - account_zahlungsmethode_hinzufuegen(): validate + append payment method
 *   (PayPal email · card last-4 + expiry · SEPA IBAN/BIC) to Benutzer.Zahlungsinfo.
 * - account_zahlungsmethode_loeschen(): remove a saved payment method by index.
 *
 * All functions return a plain array and never throw.
 */

declare(strict_types=1);

/**
 * Run a time-tracking action for one user.
 * @return array{ok:bool,erfolg:string,fehler:string}
 */
function account_zeiterfassung_aktion(int $uid, string $aktion): array
{
    $res = ['ok' => true, 'erfolg' => '', 'fehler' => ''];
    if ($aktion === 'zeit_einstempeln') {
        $projekt = trim((string)($_POST['projekt'] ?? ''));
        $notiz = trim((string)($_POST['notiz'] ?? ''));
        $erg = time_tracking_clock_in(
            $uid,
            $projekt !== '' ? $projekt : null,
            $notiz !== '' ? $notiz : null
        );
        $res['ok'] = (bool)$erg['ok'];
        $res[$res['ok'] ? 'erfolg' : 'fehler'] = $res['ok']
            ? __t('Eingestempelt.', 'Clocked in.')
            : (string)$erg['error'];
    } elseif ($aktion === 'zeit_ausstempeln') {
        $offen = time_tracking_open_entry($uid);
        if ($offen === null) {
            $res = ['ok' => false, 'erfolg' => '', 'fehler' => __t(
                'Keine offene Zeiterfassung.',
                'No open time entry.'
            )];
        } else {
            $erg = time_tracking_clock_out((int)$offen['ID_Zeiterfassung']);
            $res['ok'] = (bool)$erg['ok'];
            $res[$res['ok'] ? 'erfolg' : 'fehler'] = $res['ok']
                ? __t('Ausgestempelt.', 'Clocked out.')
                : (string)$erg['error'];
        }
    } elseif ($aktion === 'pause_start') {
        $offen = time_tracking_open_entry($uid);
        if ($offen === null) {
            $res = ['ok' => false, 'erfolg' => '', 'fehler' => __t(
                'Keine offene Zeiterfassung.',
                'No open time entry.'
            )];
        } else {
            $erg = time_tracking_break_start((int)$offen['ID_Zeiterfassung']);
            $res['ok'] = (bool)$erg['ok'];
            $res[$res['ok'] ? 'erfolg' : 'fehler'] = $res['ok']
                ? __t('Pause gestartet.', 'Break started.')
                : (string)$erg['error'];
        }
    } elseif ($aktion === 'pause_ende') {
        $offen = time_tracking_open_entry($uid);
        $offenePauseRow = $offen !== null
            ? time_tracking_open_break((int)$offen['ID_Zeiterfassung']) : null;
        if ($offen === null || $offenePauseRow === null) {
            $res = ['ok' => false, 'erfolg' => '', 'fehler' => __t(
                'Keine offene Pause.',
                'No open break.'
            )];
        } else {
            $erg = time_tracking_break_end(
                (int)$offenePauseRow['ID_Pause'],
                (int)$offen['ID_Zeiterfassung']
            );
            $res['ok'] = (bool)$erg['ok'];
            $res[$res['ok'] ? 'erfolg' : 'fehler'] = $res['ok']
                ? __t('Pause beendet.', 'Break ended.')
                : (string)$erg['error'];
        }
    }
    return $res;
}

/**
 * Validate the POSTed payment method and append it to Benutzer.Zahlungsinfo.
 * Only references are stored (email, last-4 + expiry, IBAN/BIC) — never raw PAN/CVC.
 * @param array<string,mixed> $benutzer
 * @return array{ok:bool,fehler:string}
 */
function account_zahlungsmethode_hinzufuegen(array $benutzer): array
{
    $typ = (string)($_POST['zahlung_typ'] ?? '');
    $zahlDaten = null;
    $fehler = '';
    if ($typ === 'paypal') {
        $emailPP = trim((string)($_POST['paypal_email'] ?? ''));
        if (filter_var($emailPP, FILTER_VALIDATE_EMAIL) !== false) {
            $zahlDaten = ['typ' => 'paypal', 'email' => mb_substr($emailPP, 0, 254)];
        } else {
            $fehler = __t('Ungültige PayPal-E-Mail.', 'Invalid PayPal email.');
        }
    } elseif ($typ === 'kreditkarte') {
        $last4 = substr(preg_replace('/[^0-9]/', '', (string)($_POST['kk_last4'] ?? '')) ?? '', -4);
        $expiry = trim((string)($_POST['kk_expiry'] ?? ''));
        if (strlen((string)$last4) === 4 && preg_match('/^\d{2}\/\d{2}$/', $expiry) === 1) {
            $zahlDaten = ['typ' => 'kreditkarte', 'last4' => (string)$last4, 'expiry' => $expiry];
        } else {
            $fehler = __t(
                'Ungültige Kartendaten (letzte 4 Ziffern + MM/JJ).',
                'Invalid card data (last 4 digits + MM/YY).'
            );
        }
    } elseif ($typ === 'sepa') {
        $iban = strtoupper(preg_replace('/\s+/', '', (string)($_POST['sepa_iban'] ?? '')) ?? '');
        $bic = strtoupper(trim((string)($_POST['sepa_bic'] ?? '')));
        if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban) === 1) {
            $zahlDaten = ['typ' => 'sepa', 'iban' => $iban, 'bic' => mb_substr($bic, 0, 11)];
        } else {
            $fehler = __t('Ungültige IBAN.', 'Invalid IBAN.');
        }
    } else {
        $fehler = __t('Unbekannter Zahlungstyp.', 'Unknown payment type.');
    }
    if ($fehler !== '' || $zahlDaten === null) {
        return ['ok' => false, 'fehler' => $fehler];
    }
    try {
        $existing = json_decode((string)($benutzer['Zahlungsinfo'] ?? '[]'), true);
        if (!is_array($existing)) {
            $existing = [];
        }
        $existing[] = $zahlDaten;
        $stmtZ = pdo()->prepare('UPDATE Benutzer SET Zahlungsinfo = ? WHERE ID_Benutzer = ?');
        $stmtZ->execute([json_encode($existing, JSON_UNESCAPED_UNICODE), $benutzer['ID_Benutzer']]);
        audit('zahlungsmethode_hinzugefuegt', (string)($benutzer['Email'] ?? ''), $typ);
        return ['ok' => true, 'fehler' => ''];
    } catch (PDOException) {
        return ['ok' => false, 'fehler' => __t(
            'Zahlungsmethode konnte nicht gespeichert werden (Schema-Migration fehlt).',
            'Payment method could not be saved (schema migration missing).'
        )];
    }
}

/**
 * Remove a saved payment method by index.
 * @param array<string,mixed> $benutzer
 * @return array{ok:bool,fehler:string}
 */
function account_zahlungsmethode_loeschen(array $benutzer, int $idx): array
{
    try {
        $existing = json_decode((string)($benutzer['Zahlungsinfo'] ?? '[]'), true);
        if (!is_array($existing) || !isset($existing[$idx])) {
            return ['ok' => false, 'fehler' => ''];
        }
        unset($existing[$idx]);
        $stmtZ = pdo()->prepare('UPDATE Benutzer SET Zahlungsinfo = ? WHERE ID_Benutzer = ?');
        $stmtZ->execute([json_encode(array_values($existing), JSON_UNESCAPED_UNICODE), $benutzer['ID_Benutzer']]);
        audit('zahlungsmethode_geloescht', (string)($benutzer['Email'] ?? ''), 'Index #' . $idx);
        return ['ok' => true, 'fehler' => ''];
    } catch (PDOException) {
        return ['ok' => false, 'fehler' => __t(
            'Zahlungsmethode konnte nicht entfernt werden.',
            'Payment method could not be removed.'
        )];
    }
}

