<?php

/**
 * Controller: my_account (Rev. 89) — Management Center "Mein Konto" hub.
 *
 * Employee self-service combining profile/identity settings with staff/HR
 * modules: Profile (bi-directional OpenLDAP sync, best effort), Time Tracking
 * (clock-in/out + breaks), Shift Roster (Schicht) and Leave & Absence
 * (UrlaubsAntrag). Extensible tab architecture via ess_tabs().
 *
 * Access: requireRolle('mitarbeiter') — staff only (employees + admins).
 * Output: app/views/my_account.php (+ my_account/_tab_<key>.php partials).
 */

declare(strict_types=1);

requireRolle('mitarbeiter');

require_once __DIR__ . '/../includes/employee_self_service.php';
require_once __DIR__ . '/../includes/account_actions.php';   // Rev. 80: time-tracking actions

$essBenutzer = benutzer();
$essId = (int)($essBenutzer['member_id'] ?? 0);
$essTabs = ess_tabs();
$essTab = (string)($_GET['tab'] ?? 'profile');
if (!isset($essTabs[$essTab])) {
    $essTab = 'profile';
}
$fehler = [];
$erfolg = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    // --- Profile: contact e-mail (DB + best-effort OpenLDAP sync) -------------
    if ($aktion === 'profil_kontakt_speichern') {
        $email = trim((string)($_POST['email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $fehler[] = __t('Ungültige E-Mail-Adresse.', 'Invalid email address.');
        } else {
            pdo()->prepare('UPDATE members SET email = ? WHERE member_id = ?')
                 ->execute([$email !== '' ? $email : null, $essId]);
            audit('profil_kontakt', (string)($essBenutzer['name'] ?? ''), 'Email: ' . $email);
            $erfolg[] = __t('Kontaktdaten gespeichert.', 'Contact details saved.');
            // Bi-directional sync: push the e-mail into OpenLDAP (best effort).
            try {
                require_once __DIR__ . '/../includes/ldap_client.php';
                $ldap = new LdapClient();
                if ($ldap->isConfigured() && $email !== '') {
                    $treffer = $ldap->findePerson((string)($essBenutzer['name'] ?? $email));
                    $dn = (string)($treffer['data']['dn'] ?? '');
                    if (($treffer['ok'] ?? false) && $dn !== '') {
                        $ldap->kontoAktualisieren($dn, ['mail' => $email]);
                    }
                }
            } catch (Throwable $e) {
                error_log('[my_account] ldap sync: ' . $e->getMessage());
            }
        }
    }

    // --- Profile: password change (DB + best-effort OpenLDAP password sync) ---
    if ($aktion === 'passwort_aendern') {
        $aktuell = (string)($_POST['passwort_aktuell'] ?? '');
        $neu = (string)($_POST['passwort_neu'] ?? '');
        $wieder = (string)($_POST['passwort_wieder'] ?? '');
        $st = pdo()->prepare('SELECT password_hash FROM members WHERE member_id = ?');
        $st->execute([$essId]);
        $hash = (string)($st->fetchColumn() ?: '');
        $hashOk = $hash === '' || password_verify($aktuell, $hash);
        if (!$hashOk) {
            $fehler[] = __t('Aktuelles Passwort ist falsch.', 'Current password is wrong.');
        } elseif (mb_strlen($neu) < 8) {
            $fehler[] = __t(
                'Neues Passwort bitte mindestens 8 Zeichen.',
                'New password must be at least 8 characters.'
            );
        } elseif ($neu !== $wieder) {
            $fehler[] = __t('Passwörter stimmen nicht überein.', 'Passwords do not match.');
        } else {
            pdo()->prepare('UPDATE members SET password_hash = ? WHERE member_id = ?')
                 ->execute([passwort_hashen($neu), $essId]);
            audit('passwort_geaendert', (string)($essBenutzer['name'] ?? ''), 'self-service');
            $erfolg[] = __t('Passwort geändert.', 'Password changed.');
            try {
                require_once __DIR__ . '/../includes/ldap_client.php';
                $ldap = new LdapClient();
                if ($ldap->isConfigured()) {
                    $treffer = $ldap->findePerson((string)($essBenutzer['name'] ?? ''));
                    $dn = (string)($treffer['data']['dn'] ?? '');
                    if (($treffer['ok'] ?? false) && $dn !== '') {
                        $ldap->passwortSetzen($dn, $neu);
                    }
                }
            } catch (Throwable $e) {
                error_log('[my_account] ldap password sync: ' . $e->getMessage());
            }
        }
    }

    // --- Time tracking (reuses Rev. 80 helpers; staff self-service) ----------
    if (in_array($aktion, ['zeit_einstempeln', 'zeit_ausstempeln', 'pause_start', 'pause_ende'], true)) {
        $zeitErg = account_zeiterfassung_aktion($essId, $aktion);
        if (($zeitErg['ok'] ?? false) === true) {
            $erfolg[] = (string)($zeitErg['erfolg'] ?? '');
            audit('zeiterfassung_self', (string)($essBenutzer['name'] ?? ''), $aktion);
        } else {
            $fehler[] = (string)($zeitErg['fehler'] ?? 'Time tracking action failed.');
        }
    }

    // --- Leave / absence request ----------------------------------------------
    if ($aktion === 'urlaub_beantragen') {
        $res = ess_leave_submit(
            $essId,
            (string)($_POST['typ'] ?? 'urlaub'),
            (string)($_POST['von'] ?? ''),
            (string)($_POST['bis'] ?? ''),
            (string)($_POST['notiz'] ?? '')
        );
        if (($res['ok'] ?? false) === true) {
            $erfolg[] = __t('Antrag eingereicht.', 'Request submitted.');
            audit('urlaub_beantragt', (string)($essBenutzer['name'] ?? ''), (string)($res['data'] ?? ''));
        } else {
            $fehler[] = (string)($res['error'] ?? 'Leave request failed.');
        }
    }

    // --- Cancel an own pending leave request ---------------------------------
    if ($aktion === 'urlaub_stornieren') {
        $antragId = (int)($_POST['id_antrag'] ?? 0);
        $res = ess_leave_cancel($essId, $antragId);
        if (($res['ok'] ?? false) === true) {
            $erfolg[] = __t('Antrag storniert.', 'Request cancelled.');
            audit('urlaub_storniert', (string)($essBenutzer['name'] ?? ''), '#' . $antragId);
        } else {
            $fehler[] = (string)($res['error'] ?? 'Cancel failed.');
        }
    }
}

// --- Data for the views (server-side truth) ------------------------------------
$profil = $essBenutzer ?? [];
$zeitOffen = time_tracking_open_entry($essId);
$zeitSumme = ess_time_summary($essId);
$schichten = ess_shifts($essId);
$antraege = ess_leave_requests($essId);
$urlaub = ess_leave_summary($essId);
$meineRollen = function_exists('benutzer_rollen') ? benutzer_rollen($essId) : [];
$istLdapKonto = function_exists('ist_ldap_benutzer') ? ist_ldap_benutzer($essId) : false;

$renderView = true;
