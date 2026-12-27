<?php

/**
 * Controller: account (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/account.php.
 * Mein Konto (Rev. 4, FR-3): Profildaten, eigene Reservierungen, Stornieren.
 *
 * - Access only for logged-in customers/management (session ID, no URL parameters).
 * - Cancel only at Status='reserviert' and ≥ 30 min before screening
 *   (server check!). On cancellation the seat rows are removed so the
 *   UNIQUE occupancy on Res_beinh_Platz frees the seat again.
 */

declare(strict_types=1);

// Rev. 44: Allow all authenticated users to see account page (membership info visible to staff).
// Enrollment/cancellation are guarded separately in the POST handlers.
requireRolle('kunde');

require_once __DIR__ . '/../includes/members.php';   // Rev. 27: Mitgliederprogramm (Opt-in)
require_once __DIR__ . '/../includes/time_tracking.php';   // Rev. 80: Zeiterfassung tab
require_once __DIR__ . '/../includes/account_actions.php';   // Rev. 80: payment + time helpers
$b = benutzer();
$fehler = [];
$erfolg = [];

// Rev. 80: tabbed account interface — role-based tab visibility:
//   • CINEHAUS-Mitgliederprogramm: kunde only (staff never see membership offers)
//   • Mitarbeiterrabatte + Zeiterfassung: staff (mitarbeiter/mgmt) only
// Rev. 81: `gruppenkino` — Gruppenkino im Mein Konto (alle angemeldeten Rollen).
$accountTabs = ['profil', 'buchungen', 'gruppenkino', 'mitgliedschaft', 'rabatte', 'zeiterfassung'];
$tab = (string)($_GET['tab'] ?? 'profil');
if (!in_array($tab, $accountTabs, true)) {
    $tab = 'profil';
}
$showMembership   = (string)$b['role'] === 'kunde';
$showStaffPerks   = in_array((string)$b['role'], ['mgmt', 'mitarbeiter'], true);
$showTimeTracking = $showStaffPerks;
if ($tab === 'mitgliedschaft' && !$showMembership) {
    $tab = 'profil';
}
if (in_array($tab, ['rabatte', 'zeiterfassung'], true) && !$showStaffPerks) {
    $tab = 'profil';
}

// --- POST: change profile / change password / cancel ----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    // ===== Rev. 27: membership programme (join/cancel, opt-in) =====
    // Rev. 43 (RBAC Rule 4): Staff (mgmt/mitarbeiter) cannot enroll or manage membership
    if ($aktion === 'mitglied_beitreten' && mitglied_programm_aktiv()) {
        if (ist_personal()) {
            $fehler[] = 'Membership enrollment is not available for staff accounts.';
        } else {
            $typ = (string)($_POST['tarif'] ?? '');
            $ergebnisMitglied = mitglied_beitreten((int)$b['member_id'], $typ);
            umleitung(seite('account') . '&' . ($ergebnisMitglied['ok'] ? 'mitglied_ok=' : 'mitglied_fehler=')
                . urlencode($ergebnisMitglied['detail']));   // PRG with message
        }
    }
    if ($aktion === 'mitglied_kuendigen') {
        if (ist_personal()) {
            $fehler[] = 'Membership cancellation is not available for staff accounts.';
        } else {
            $ergebnisMitglied = mitglied_kuendigen((int)$b['member_id']);
            umleitung(seite('account') . '&' . ($ergebnisMitglied['ok'] ? 'mitglied_ok=' : 'mitglied_fehler=')
                . urlencode($ergebnisMitglied['detail']));
        }
    }

    // ===== Rev. 80: Zeiterfassung (staff & admins only) — helper in includes/account_actions.php =====
    if ($showTimeTracking && in_array(
        $aktion,
        ['zeit_einstempeln', 'zeit_ausstempeln', 'pause_start', 'pause_ende'],
        true
    )) {
        $zeitAktion = account_zeiterfassung_aktion((int)$b['member_id'], $aktion);
        if ($zeitAktion['erfolg'] !== '') {
            $erfolg[] = $zeitAktion['erfolg'];
        }
        if ($zeitAktion['fehler'] !== '') {
            $fehler[] = $zeitAktion['fehler'];
        }
    }

    // ===== Rev. 80: saved payment methods (PayPal · Kreditkarte · EC/SEPA) =====
    // Helper in includes/account_actions.php (keeps this controller < 350 lines).
    if ($aktion === 'zahlungsmethode_hinzufuegen') {
        $zmAktion = account_zahlungsmethode_hinzufuegen($b);
        if ($zmAktion['ok']) {
            umleitung(seite('account') . '&tab=profil&zahlung_ok=1');
        }
        if ($zmAktion['fehler'] !== '') {
            $fehler[] = $zmAktion['fehler'];
        }
    }
    if ($aktion === 'zahlungsmethode_loeschen') {
        $zmAktion = account_zahlungsmethode_loeschen($b, (int)($_POST['zahlung_idx'] ?? -1));
        if ($zmAktion['ok']) {
            umleitung(seite('account') . '&tab=profil&zahlung_ok=1');
        }
        if ($zmAktion['fehler'] !== '') {
            $fehler[] = $zmAktion['fehler'];
        }
    }

    // ===== Rev. 81: Gruppenkino im Mein Konto (Helper in includes/account_gruppenkino.php) =====
    if (in_array($aktion, [
        'gruppe_anlegen', 'gruppe_beitreten', 'gruppe_reservieren',
        'gruppe_zahlen', 'gruppe_verlassen', 'gruppe_stornieren',
    ], true)) {
        require_once __DIR__ . '/../includes/account_gruppenkino.php';
        $gkAktion = account_gruppenkino_aktion((int)$b['member_id'], $aktion);
        if ($gkAktion['ok']) {
            $gkZiel = seite('account') . '&tab=gruppenkino';
            if ((string)($gkAktion['code'] ?? '') !== '') {
                $gkZiel .= '&code=' . rawurlencode((string)$gkAktion['code']);
            }
            umleitung($gkZiel . '&gk_ok=' . rawurlencode((string)$gkAktion['msg']));
        }
        $fehler[] = (string)$gkAktion['msg'];
    }

    if ($aktion === 'profil') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 150) {
            $fehler[] = 'Bitte einen Namen (max. 150 Zeichen) angeben.';
        } else {
            // Rev. 25: additional optional profile fields (phone, date of birth, address).
            $telefon = mb_substr(trim((string)($_POST['telefon'] ?? '')), 0, 40);
            $geburt  = trim((string)($_POST['geburtsdatum'] ?? ''));
            $strasse = mb_substr(trim((string)($_POST['strasse'] ?? '')), 0, 120);
            $plz     = mb_substr(trim((string)($_POST['plz'] ?? '')), 0, 10);
            $ort     = mb_substr(trim((string)($_POST['ort'] ?? '')), 0, 80);
            if ($geburt !== '' && DateTime::createFromFormat('Y-m-d', $geburt) === false) {
                $fehler[] = 'Geburtsdatum muss JJJJ-MM-TT sein (oder leer lassen).';
            }
            if ($geburt === '') {
                $geburt = null;
            }
            if (!$fehler) {
                $stmt = pdo()->prepare(
                    'UPDATE members SET name = ?, phone = ?, date_of_birth = ?,
                            street = ?, postal_code = ?, city = ?
                     WHERE member_id = ?'
                );
                $telefonya = $telefon !== '' ? $telefon : null;
                $strassena = $strasse !== '' ? $strasse : null;
                $plza      = $plz !== '' ? $plz : null;
                $orta      = $ort !== '' ? $ort : null;
                $stmt->execute([$name, $telefonya, $geburt, $strassena, $plza, $orta, $b['member_id']]);
                audit('profil_geaendert', (string)$b['email'], 'Profil inkl. Rev.-25-Felder aktualisiert');
                $erfolg[] = 'Profil gespeichert.';
                $b['name'] = $name;
            }
        }
    }

    if ($aktion === 'passwort') {
        $alt  = (string)($_POST['passwort_alt'] ?? '');
        $neu  = (string)($_POST['passwort_neu'] ?? '');
        $neu2 = (string)($_POST['passwort_neu2'] ?? '');

        $stmt = pdo()->prepare('SELECT password_hash FROM members WHERE member_id = ?');
        $stmt->execute([$b['member_id']]);
        $hashZeile = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);

        if ($hashZeile === null || !password_verify($alt, $hashZeile['password_hash'])) {
            $fehler[] = 'Aktuelles Passwort ist falsch.';
        } elseif (mb_strlen($neu) < 10) {
            $fehler[] = 'Das neue Passwort muss mindestens 10 Zeichen lang sein.';
        } elseif ($neu !== $neu2) {
            $fehler[] = 'Die neuen Passwörter stimmen nicht überein.';
        } else {
            $neuHash = passwort_hashen($neu);
            $stmt = pdo()->prepare('UPDATE members SET password_hash = ? WHERE member_id = ?');
            $stmt->execute([$neuHash, $b['member_id']]);
            audit('passwort_geaendert', (string)$b['email']);
            $erfolg[] = 'Passwort geändert.';
        }
    }

    if ($aktion === 'stornieren') {
        $resId = (int)($_POST['reservation'] ?? 0);
        if ($resId > 0) {
            // Only the OWN, active reservation may be cancelled.
            $stmt = pdo()->prepare(
                'SELECT r.reservation_id, a.date, a.screening_time
                 FROM reservations r
                 LEFT JOIN screenings a ON a.screening_id = r.screening_id
                 WHERE r.reservation_id = ? AND r.member_id = ? AND r.status = ' . "'reserviert'"
            );
            $stmt->execute([$resId, $b['member_id']]);
            $res = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);

            if ($res === null) {
                $fehler[] = 'Reservierung nicht gefunden oder bereits storniert.';
            } else {
                // Deadline: ≥ 30 minutes before screening (server check, not just UI).
                $vorstellung = strtotime(((string)$res['date']) . ' ' . ((string)$res['screening_time']));
                if (
                    $res['date'] === null || $vorstellung === false
                    || (time() > $vorstellung - 1800)
                ) {
                    $fehler[] = 'Eine Stornierung ist nur mindestens 30 Minuten vorbeginnendem Film möglich.';
                } else {
                    pdo()->beginTransaction();
                    try {
                        // Remove seat rows → UNIQUE occupancy frees the seat.
                        $stmt = pdo()->prepare('DELETE FROM reservation_seats WHERE reservation_id = ?');
                        $stmt->execute([$resId]);

                        $stmt = pdo()->prepare(
                            'UPDATE reservations SET status = ' . "'storniert'" . ' WHERE reservation_id = ?'
                        );
                        $stmt->execute([$resId]);

                        pdo()->commit();
                        audit('stornierung', (string)$b['email'], 'Reservierung #' . $resId);
                        $erfolg[] = 'Reservierung storniert – die Sitze wurden freigegeben.';
                    } catch (PDOException $e) {
                        pdo()->rollBack();
                        throw $e;
                    }
                }
            }
        }
    }
}

// --- eigene Reservierungen auflisten ---------------------------------------
$stmt = pdo()->prepare(
    'SELECT r.reservation_id, r.status, r.name, r.mail, r.quantity,
            a.date, a.screening_time, f.title, s.name AS SaalName
     FROM reservations r
     LEFT JOIN screenings a ON a.screening_id = r.screening_id
     LEFT JOIN films f ON f.film_id = a.film_id
     LEFT JOIN halls s ON s.hall_id = a.hall_id
     WHERE r.member_id = ?
     ORDER BY a.date DESC, a.screening_time DESC
     LIMIT 100'
);
$stmt->execute([$b['member_id']]);
$eigeneReservierungen = $stmt->fetchAll(PDO::FETCH_ASSOC);
// G8-02 Phase 3: side-effectful helpers + request flags moved to the controller
// verschoben (View liest keine Request-Daten; kunden_nummer_fuer() erzeugt lazy DB-Daten).
require_once __DIR__ . '/../includes/numbers.php';
$kundenNummerAnzeige = kunden_nummer_fuer((int)$b['member_id']) ?? ($b['customer_number'] ?? null);
$mitgliedStatus = mitglied_status((int)$b['member_id']);
$mitgliedOk = isset($_GET['mitglied_ok']) ? (string)$_GET['mitglied_ok'] : null;
$mitgliedFehler = isset($_GET['mitglied_fehler']) ? (string)$_GET['mitglied_fehler'] : null;

// Rev. 80: saved payment methods (JSON in Benutzer.Zahlungsinfo; token/last-4 only).
$zahlungsmethoden = json_decode((string)($b['payment_info'] ?? '[]'), true);
if (!is_array($zahlungsmethoden)) {
    $zahlungsmethoden = [];
}
$zahlungOk = isset($_GET['zahlung_ok']);

// Rev. 80: Zeiterfassung data for the staff tab (Tag / Woche / Monat / Jahr).
$zeitEintraege = [];
$zeitSumme = 0.0;
$zeitAnsicht = (string)($_GET['zeit'] ?? 'woche');
if (!in_array($zeitAnsicht, ['tag', 'woche', 'monat', 'jahr'], true)) {
    $zeitAnsicht = 'woche';
}
$offenerEintrag = null;
$offenePause = null;
if ($showTimeTracking) {
    $offenerEintrag = time_tracking_open_entry((int)$b['member_id']);
    $offenePause = $offenerEintrag !== null
        ? time_tracking_open_break((int)$offenerEintrag['time_entry_id']) : null;
    $jetzt = new DateTimeImmutable('now');
    if ($zeitAnsicht === 'tag') {
        $zVon = $jetzt->format('Y-m-d');
        $zBis = $jetzt->format('Y-m-d');
    } elseif ($zeitAnsicht === 'woche') {
        $zVon = $jetzt->modify('monday this week')->format('Y-m-d');
        $zBis = $jetzt->modify('sunday this week')->format('Y-m-d');
    } elseif ($zeitAnsicht === 'monat') {
        $zVon = $jetzt->modify('first day of this month')->format('Y-m-d');
        $zBis = $jetzt->modify('last day of this month')->format('Y-m-d');
    } else { // jahr
        $zVon = $jetzt->modify('first day of january this year')->format('Y-m-d');
        $zBis = $jetzt->modify('last day of december this year')->format('Y-m-d');
    }
    $zeitEintraege = time_tracking_entries((int)$b['member_id'], $zVon, $zBis, 500);
    foreach ($zeitEintraege as $ze) {
        $zeitSumme = round($zeitSumme + time_tracking_net_hours($ze), 2);
    }
}

// Rev. 80: staff discount display data (Mitarbeiterrabatte tab, staff only).
$mitarbeiterRabattProzent = max(0.0, min(100.0, (float)konfiguration('mitarbeiter_rabatt_prozent', '20')));
$mitarbeiterRabattBedingungen = konfiguration(
    'mitarbeiter_rabatt_bedingungen',
    'Nur fuer aktive Mitarbeiter:innen; nicht mit anderen Rabatten kombinierbar; '
    . 'Ausweis an der Kasse erforderlich.'
);
$mitarbeiterNummer = '';
if ($showStaffPerks) {
    // Rev. 99: the employees table was removed — the staff number lives in
    // OpenLDAP (employeeNumber) and resolves via the member's ldap_uid.
    try {
        require_once __DIR__ . '/../includes/employee_ldap_admin.php';
        $maUid = employee_member_ldap_uid((int)$b['member_id']);
        if ($maUid !== '') {
            $maTreffer = (new LdapClient())->findePerson($maUid);
            $mitarbeiterNummer = (string)($maTreffer['data']['employeenumber'] ?? '');
        }
    } catch (Throwable) {
        $mitarbeiterNummer = '';
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
// Rev. 81: Gruppenkino — Daten für den Tab `gruppenkino` und den Abschnitt
// „Gruppenbuchungen" im Buchungen-Tab (Helper hält diesen Controller < 350 Zeilen).
$gkFilme = [];
$gkMeineGruppen = [];
$gkCode = '';
if (in_array($tab, ['gruppenkino', 'buchungen'], true)) {
    require_once __DIR__ . '/../includes/account_gruppenkino.php';
    $gkCode = strtoupper(trim((string)($_GET['code'] ?? '')));
    $gkDaten = account_gruppenkino_daten((int)$b['member_id'], $gkCode);
    $gkFilme = $gkDaten['filme'];
    $gkMeineGruppen = $gkDaten['meine'];
}
if (isset($_GET['gk_ok'])) {
    $erfolg[] = (string)$_GET['gk_ok'];
}
$renderView = true;
