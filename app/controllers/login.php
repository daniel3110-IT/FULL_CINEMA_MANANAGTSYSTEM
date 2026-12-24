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
require_once __DIR__ . '/../includes/sso_config.php';    // Rev. 82: Authentik SSO config
require_once __DIR__ . '/../includes/sso_client.php';    // Rev. 82: Authentik OIDC client
require_once __DIR__ . '/../includes/app_mode.php';      // Rev. 83: app-mode (allowlist, login domains, kiosk)

// Rev. 82: Authentik SSO login start (GET only). Triggers on an explicit
// ?sso=1 request or, when auto-redirect is on, for a plain login visit.
// ?local=1 always keeps the local/LDAP login form reachable (fallback).
if ($_SERVER['REQUEST_METHOD'] === 'GET' && authentik_ist_aktiv()) {
    $ssoK = authentik_konfig();
    // Rev. 83: the cinewebadmin entry (?webadmin=1) always stays on the local form.
    $willSso = isset($_GET['sso'])
        || (!empty($ssoK['auto_redirect']) && !isset($_GET['local']) && !isset($_GET['webadmin']));
    if ($willSso) {
        $client   = new AuthentikSsoClient($ssoK);
        $state    = bin2hex(random_bytes(16));
        $verifier = AuthentikSsoClient::pkce_verifier();
        $challenge = AuthentikSsoClient::pkce_challenge($verifier);
        $authUrl  = $client->authorizeUrl($state, $challenge);
        if ($authUrl['ok']) {
            session_start_secure();
            $_SESSION['sso_state']    = $state;
            $_SESSION['sso_verifier'] = $verifier;
            umleitung((string)$authUrl['data']);
        }
    }
}

$fehler = null;

// Rev. 45 (G4-03): Login-Tabs „Kunde" / „Mitarbeiter/Admin" (ohne JS, per ?rolle=…).
// Die Anmeldung selbst bleibt EIN Formular/Handler (LDAP-first, generische Fehler).
// Rev. 83: third tab — Website-Admin (cinewebadmin, local only); internal modes
// (admin/pos/control) default to the staff tab, public mode to the customer tab.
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
// Allow redirects only to internal, known pages (no open redirects)
$redirectZiel = '';
if (
    $redirect !== '' && Seite::tryFrom($redirect) !== null
    && !in_array($redirect, ['login', 'register', 'logout'], true)
) {
    $redirectZiel = seite($redirect);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    $modus = app_modus();   // Rev. 83: container mode (all|public|admin|pos|control)
    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['passwort'] ?? '');

    if (login_gesperrt($email)) {
        $fehler = 'zu viele Fehlversuche';   // wird unten generisch verschleiert
    } else {
        // Rev. 39 (§6.4/T-503): LDAP first – but only when the flag is ON and the
        // identifier exists there. null = "not responsible" → local path.
        $ldapZustaendig = false;
        // Rev. 83: LDAP/SSO identities are internal-only — never in public mode.
        if ($pass !== '' && ldap_ist_aktiv() && $modus !== 'public') {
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
                    audit('login', $email, 'LDAP, Rolle: ' . $ldapRes['rolle']);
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
                        ? $redirectZiel : seite('home')));
                }
                // Definitive LDAP-Ablehnung: KEIN lokaler Fallback (F-19/R-03).
                login_versuch_registrieren($email, false);
                $fehler = 'E-Mail-Adresse oder Passwort ist falsch.';
            }
        }

        if (!$ldapZustaendig) {
            // Rev. 52 (B-16): deterministische Trefferauswahl – exakte
            // Email match wins, then the smallest ID_Benutzer.
            $stmt = pdo()->prepare(
                'SELECT ID_Benutzer, PassHash, Rolle, Aktiv FROM Benutzer
                  WHERE Email = ? OR Name = ?
                  ORDER BY (Email = ?) DESC, ID_Benutzer
                  LIMIT 1'
            );
            $stmt->execute([$email, $email, $email]);
            $b = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);

            if ($b !== null && $b['Aktiv'] == 1 && password_verify($pass, $b['PassHash'])
                && login_domaene_ok((string)$b['Rolle'], $modus)) {
                login_versuch_registrieren($email, true);
                benutzer_eingeloggt((int)$b['ID_Benutzer'], (string)$b['Rolle']);
                if ($modus === 'pos') {
                    $_SESSION['kiosk'] = 1;   // Rev. 83: POS container sessions are kiosk sessions
                }
                audit('login', $email, 'Rolle: ' . $b['Rolle']);
                // Server-side remembered target (e.g. seat plan with screening)
                umleitung(redirect_nach_login() ?? ($redirectZiel !== ''
                    ? $redirectZiel : seite('home')));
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
