<?php

/**
 * Controller: admin_sso (Rev. 82) — Admin-Interface → SSO / Authentik.
 * Logic/state only; output: app/views/admin_sso.php.
 *
 * Lets `mgmt` administrators:
 *   - enable/disable Authentik SSO dynamically (tri-state toggle)
 *   - configure + test endpoints (issuer, client id/secret, redirect, scopes,
 *     auto-redirect, role mapping) — stored in the Konfiguration table, secret encrypted
 *   - view live health of the Authentik IdP + LDAP bridge
 * All changes are CSRF-protected, audited and take effect on the next request.
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/sso_config.php';
require_once __DIR__ . '/../includes/sso_client.php';
require_once __DIR__ . '/../includes/secrets.php';

$fehler = [];
$erfolg = [];

/** Upsert a Konfiguration key (same technique as admin_system/admin_ai). */
function admin_sso_config_set(string $schluessel, string $wert): void
{
    $stmt = pdo()->prepare(
        'INSERT INTO `configurations` (`key_name`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
    );
    $stmt->execute([$schluessel, $wert]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    // ----- on/off toggle (dynamic, no restart) -----
    if ($aktion === 'sso_toggle') {
        $neu = authentik_ist_aktiv() ? '0' : '1';
        admin_sso_config_set('authentik_aktiv', $neu);
        audit('system_einstellung_geaendert', 'authentik_aktiv', $neu === '1' ? 'on' : 'off');
        umleitung(seite('admin_sso') . '&gespeichert=1');
    }

    // ----- back to auto (env / integration flag) -----
    if ($aktion === 'sso_auto') {
        admin_sso_config_set('sso_manuell_aktiv', '0');
        admin_sso_config_set('authentik_aktiv', '');
        audit('system_einstellung_geaendert', 'authentik', 'auto (env)');
        umleitung(seite('admin_sso') . '&gespeichert=1');
    }

    // ----- save manual endpoints + role mapping -----
    if ($aktion === 'sso_speichern') {
        $issuer = trim((string)($_POST['sso_issuer'] ?? ''));
        $pubIssuer = trim((string)($_POST['sso_public_issuer'] ?? ''));   // Rev. 101: browser-facing issuer
        $cid    = trim((string)($_POST['sso_client_id'] ?? ''));
        $secret = (string)($_POST['sso_client_secret'] ?? '');
        $redir  = trim((string)($_POST['sso_redirect_uri'] ?? ''));
        $scopes = trim((string)($_POST['sso_scopes'] ?? ''));
        $auto   = isset($_POST['sso_auto_redirect']) ? '1' : '0';
        $mapRoh = trim((string)($_POST['sso_role_map'] ?? ''));

        if ($issuer !== '' && !authentik_issuer_gueltig($issuer)) {
            $fehler[] = __t('Die Issuer-URL ist ungültig.', 'The issuer URL is invalid.');
        }
        if ($pubIssuer !== '' && !authentik_issuer_gueltig($pubIssuer)) {
            $fehler[] = __t(
                'Die öffentliche Issuer-URL ist ungültig.',
                'The public issuer URL is invalid.'
            );
        }
        if ($redir !== '' && filter_var($redir, FILTER_VALIDATE_URL) === false) {
            $fehler[] = __t('Die Redirect-URI ist ungültig.', 'The redirect URI is invalid.');
        }
        $map = null;
        if ($mapRoh !== '') {
            $decoded = json_decode($mapRoh, true);
            if (!is_array($decoded)) {
                $fehler[] = __t(
                    'Die Rollen-Zuordnung muss gültiges JSON sein.',
                    'The role mapping must be valid JSON.'
                );
            } else {
                $map = $decoded;
            }
        }
        if ($fehler === []) {
            admin_sso_config_set('sso_manuell_aktiv', '1');
            admin_sso_config_set('sso_issuer', $issuer);
            admin_sso_config_set('sso_public_issuer', $pubIssuer);   // Rev. 101
            admin_sso_config_set('sso_client_id', $cid);
            if ($secret !== '') {   // empty = keep existing secret
                admin_sso_config_set('sso_client_secret', secret_verschluesseln($secret));
            }
            admin_sso_config_set('sso_redirect_uri', $redir);
            admin_sso_config_set('sso_scopes', $scopes !== '' ? $scopes : 'openid profile email');
            admin_sso_config_set('sso_auto_redirect', $auto);
            admin_sso_config_set(
                'sso_role_map',
                $map !== null
                    ? (string)json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''
            );
            audit('system_einstellung_geaendert', 'sso_config', 'issuer=' . $issuer);
            umleitung(seite('admin_sso') . '&gespeichert=1');
        }
    }
}

// ----- display data --------------------------------------------------------
$ssoKonfig    = authentik_konfig();
$ssoAktiv     = authentik_ist_aktiv();
$ssoQuelle    = authentik_aktiv_quelle();
$gespeichert  = isset($_GET['gespeichert']);

// Live health probes (short timeouts, never throw).
// Rev. 115: cached for 5 minutes (admin_sso TTFB 687 ms -> < 50 ms) — the
// probes are display-only and no longer block every page render.
$ssoHealthTtl = 300;
$ssoHealth    = $_SESSION['admin_sso_health'] ?? null;
if (!is_array($ssoHealth) || (time() - (int)($ssoHealth['ts'] ?? 0)) > $ssoHealthTtl) {
    $client     = new AuthentikSsoClient($ssoKonfig);
    $ssoTest    = $client->testConnection();
    $ldapStatus = ['ok' => false, 'error' => 'LDAP unavailable'];
    try {
        require_once __DIR__ . '/../includes/ldap_client.php';
        $ldapStatus = (new LdapClient())->testVerbindung();
    } catch (Throwable $ex) {
        $ldapStatus = ['ok' => false, 'error' => $ex->getMessage()];
    }
    $ssoHealth = ['ts' => time(), 'ssoTest' => $ssoTest, 'ldapStatus' => $ldapStatus];
    $_SESSION['admin_sso_health'] = $ssoHealth;
} else {
    $ssoTest    = $ssoHealth['ssoTest'];
    $ldapStatus = $ssoHealth['ldapStatus'];
}
$roleMapJson = (string)json_encode(
    $ssoKonfig['role_map'] ?? authentik_default_role_map(),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
