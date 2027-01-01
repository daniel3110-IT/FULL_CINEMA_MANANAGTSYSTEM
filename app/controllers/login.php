<?php

/**
 * Controller: login (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/login.php.
 * Login (Rev. 4, FR-2).
 * - Generische Fehlermeldung („E-Mail/Passwort falsch") → kein User-Enumeration
 * - Rate-Limiting: 5 Fehlversuche je E-Mail in 15 min (auth.php)
 * - Nach Erfolg: session_regenerate_id(true) (Session-Fixation-Schutz)
 * - ?redirect=… is only accepted for internal pages (enum values)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/sso_bridge.php';   // Rev. 72 (Slice 3): LDAP SSO handoff
require_once __DIR__ . '/../includes/ldap_config.php';   // Rev. 81: ldap_ist_aktiv() (auto or manual)
require_once __DIR__ . '/../includes/app_mode.php';      // Rev. 83: app-mode (allowlist, login domains, kiosk)
require_once __DIR__ . '/../includes/sso_config.php';   // Rev. 101: Authentik OIDC auto-redirect

$fehler = null;

// Rev. 89: two account-type buttons decide the auth path — NO cross-check:
//   "Benutzer" (local)     → local customer DB only (LDAP never queried → fast)
//   "Mitarbeiter" (LDAP)   → LDAP first; local STAFF fallback (cinewebadmin)
//   "?webadmin=1"          → dedicated local cinewebadmin entry (ADR-Rev83-02)
// Generic errors stay (no user enumeration); the chosen tab is kept on the
// re-rendered form. Mode defaults: admin/pos/control → mitarbeiter, public → kunde.
$rohTab = (string)($_GET['rolle'] ?? $_POST['rolle'] ?? '');
$loginTab = $rohTab === 'mitarbeiter' ? 'mitarbeiter' : ($rohTab === 'webadmin' ? 'webadmin' : 'kunde');
if (isset($_GET['webadmin'])) {
    $loginTab = 'webadmin';
}
if ($rohTab === '' && !isset($_GET['webadmin'])
    && in_array(app_modus(), ['admin', 'pos', 'control'], true)) {
    $loginTab = 'mitarbeiter';
}
$redirect = (string)($_GET['redirect'] ?? $_POST['redirect'] ?? '');
// Allow redirects only to internal, known pages (no open redirects).
// An optional "&screening=<id>" suffix (seat page login link) survives the round-trip.
$redirectRoute = '';
$redirectZiel = '';
$redirectParts = explode('&', $redirect, 2);
if (
    $redirect !== '' && Seite::tryFrom($redirectParts[0]) !== null
    && !in_array($redirectParts[0], ['login', 'register', 'logout'], true)
) {
    $redirectRoute = $redirectParts[0];
    $redirectExtra = [];
    if (isset($redirectParts[1])) {
        parse_str($redirectParts[1], $redirectExtra);
    }
    $redirectParams = isset($redirectExtra['screening']) && (int)$redirectExtra['screening'] > 0
        ? ['screening' => (int)$redirectExtra['screening']] : [];
    $redirectZiel = seite($redirectRoute, $redirectParams);
}

// Rev. 101: Authentik OIDC — optional auto-redirect (sso_auto_redirect) plus a
// local escape. ?local=1 and the fail marker ?sso_fehler=1 suppress the
// redirect, so the local sign-in is always reachable and no redirect loop can
// form when the IdP is unreachable (core login stays decoupled).
$ssoAktiv = authentik_ist_aktiv();
$ssoFehler = isset($_GET['sso_fehler']);
$ssoLokal = isset($_GET['local']) && (string)$_GET['local'] === '1';
if ($_SERVER['REQUEST_METHOD'] === 'GET'
    && $ssoAktiv && !$ssoLokal && !$ssoFehler
    && !empty(authentik_konfig()['auto_redirect'])
) {
    $ssoParameter = ['aktion' => 'oidc_start'];
    if ($redirectRoute !== ''
        && !in_array($redirectRoute, ['login', 'register', 'logout', 'sso', 'sso_callback'], true)) {
        $ssoParameter['redirect'] = $redirectRoute;
    }
    umleitung(seite('sso', $ssoParameter));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    $modus = app_modus();   // Rev. 83: container mode (all|public|admin|pos|control)
    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['passwort'] ?? '');

    if (login_gesperrt($email)) {
        $fehler = 'zu viele Fehlversuche';   // wird unten generisch verschleiert
    } else {
        // Rev. 89: only the "Mitarbeiter" (LDAP) button talks to LDAP.
        // Mitglied/Website-Admin tabs are local-only → no LDAP roundtrip, no
        // cross-check (fast + deterministic). LDAP-first within the staff tab:
        // identifiers unknown to LDAP fall through to the LOCAL STAFF path
        // below (e.g. cinewebadmin); customers are never accepted there.
        $ldapZustaendig = false;
        if ($pass !== '' && ldap_ist_aktiv() && $loginTab === 'mitarbeiter') {
            require_once __DIR__ . '/../includes/auth_ldap.php';
            $ldapRes = ldap_anmeldung($email, $pass);
            if ($ldapRes !== null) {
                $ldapZustaendig = true;
                if ($ldapRes['ok']) {
                    login_versuch_registrieren($email, true);
                    benutzer_eingeloggt((int)$ldapRes['id'], (string)$ldapRes['rolle']);
                    if ($modus === 'pos') {
                        $_SESSION['kiosk'] = 1;   // Rev. 83: POS container sessions are kiosk sessions
                    }
                    audit('login', $email, 'LDAP, role: ' . $ldapRes['rolle']);
                    // Rev. 72 (Slice 3): SSO handoff — an LDAP login also signs the
                    // user into Nextcloud (signed one-time token) when the bridge is
                    // active AND a Nextcloud handoff consumer is configured.
                    if (sso_aktiv() && sso_handoff_konfiguriert()) {
                        $ssoToken = sso_token_erzeugen((int)$ldapRes['id'], $email);
                        if ($ssoToken !== null) {
                            umleitung(sso_weiter_url($ssoToken));
                        }
                    }
                    umleitung(redirect_nach_login() ?? ($redirectZiel !== ''
                        ? $redirectZiel : seite(modus_start_route($modus))));
                }
                // Definitive LDAP-Ablehnung: KEIN lokaler Fallback (F-19/R-03).
                login_versuch_registrieren($email, false);
                $fehler = 'E-Mail-Adresse oder Passwort ist falsch.';
            }
        }

        if (!$ldapZustaendig) {
            // Rev. 52 (B-16): deterministische Trefferauswahl – exakte
            // email match wins, then the smallest member_id.
            $stmt = pdo()->prepare(
                'SELECT member_id, password_hash, role, is_active FROM members
                  WHERE email = ? OR name = ?
                  ORDER BY (email = ?) DESC, member_id
                  LIMIT 1'
            );
            $stmt->execute([$email, $email, $email]);
            $b = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);

            // Rev. 89: account type must match the chosen tab —
            // "Benutzer" accepts ONLY local customer accounts (kunde);
            // "Mitarbeiter"/"Website-Admin" accept ONLY staff (never kunde).
            $tabTypOk = $b !== null
                && (($loginTab === 'kunde') === ((string)$b['role'] === 'kunde'));
            if ($b !== null && $b['is_active'] == 1 && password_verify($pass, $b['password_hash'])
                && $tabTypOk
                && login_domaene_ok((string)$b['role'], $modus)) {
                login_versuch_registrieren($email, true);
                benutzer_eingeloggt((int)$b['member_id'], (string)$b['role']);
                if ($modus === 'pos') {
                    $_SESSION['kiosk'] = 1;   // Rev. 83: POS container sessions are kiosk sessions
                }
                audit('login', $email, 'Rolle: ' . $b['role']);
                // Server-side remembered target (e.g. seat plan with screening)
                umleitung(redirect_nach_login() ?? ($redirectZiel !== ''
                    ? $redirectZiel : seite(modus_start_route($modus))));
            }
            // Fehler absichtlich generisch halten (kein User-Enumeration).
            login_versuch_registrieren($email, false);
            $fehler = 'E-Mail-Adresse oder Passwort ist falsch.';
        }
    }
    if ($fehler === 'zu viele Fehlversuche') {
        $fehler = 'E-Mail-Adresse oder Passwort ist falsch.';
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
