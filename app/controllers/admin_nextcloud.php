<?php

/**
 * Controller: admin_nextcloud (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_nextcloud.php.
 * Admin: Nextcloud integration (Rev. 31, client order).
 * Rev. 72 (Slice 2): the page is the Admin-Interface "Externe Services" —
 * centralized configuration for LDAP, Mail, Nextcloud + future integrations.
 * The former Nextcloud portal block moved to Management → Externe Portale
 * (route admin_portale; LDAP accounts only, see includes/externe_portale.php).
 *
 * - mgmt role ONLY (client order: config page admin-only).
 * - Configuration via `Konfiguration` keys (nextcloud_*); secrets are
 *   NUR als Env-Variable-NAMEN gespeichert (Geheimnis-Regel Rev. 24/29 –
 *   values never in the DB).
 * - Ziel-Instanz: lokaler Nextcloud AIO Docker-Stack
 *   (05PoduktiveSysteme/Docker/compose.yaml, Profil "aio",
 *   http://localhost:8080 Erststart-Wizard, Daten ./daten/nextcloud-aio).
 * - Recherche + Kalkulation: docs/01_project_requirements/
 *   requirement_rev31_nextcloud_api_view.md
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/secrets.php';   // Rev. 80: encrypted accounting credential
require_once __DIR__ . '/../includes/ldap_config.php';   // Rev. 81: auto (env) or manual LDAP config
require_once __DIR__ . '/../includes/integration_flags_editor.php';   // Phase II S2-008 (F-119)

$erfolg = [];
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    // Phase II S2-008 (F-119): safe integrations.json flag editor (diff + restore).
    $chFlagPost = integration_flags_editor_post();
    foreach ($chFlagPost['erfolg'] as $chMeldung) {
        $erfolg[] = $chMeldung;
    }
    foreach ($chFlagPost['fehler'] as $chMeldung) {
        $fehler[] = $chMeldung;
    }

    // Rev. 81: manual LDAP configuration (Admin-Interface → Externe Services → LDAP).
    // Container/env defaults stay active unless `ldap_manuell_aktiv` is ticked.
    if (($_POST['aktion'] ?? '') === 'ldap_konfiguration_speichern') {
        $ldapModus = (string)($_POST['ldap_aktiv'] ?? '');
        if (!in_array($ldapModus, ['', '0', '1'], true)) {
            $ldapModus = '';
        }
        $ldapHost   = trim((string)($_POST['ldap_host'] ?? ''));
        $ldapPort   = (int)($_POST['ldap_port'] ?? 0);
        $ldapBase   = trim((string)($_POST['ldap_base_dn'] ?? ''));
        $ldapBindDn = trim((string)($_POST['ldap_bind_dn'] ?? ''));
        $ldapMail   = trim((string)($_POST['ldap_mail_domain'] ?? ''));
        if ($ldapHost !== '' && preg_match('/\s/', $ldapHost) === 1) {
            $fehler[] = __t(
                'LDAP-Host darf keine Leerzeichen enthalten.',
                'LDAP host must not contain spaces.'
            );
        }
        if ($ldapPort !== 0 && ($ldapPort < 1 || $ldapPort > 65535)) {
            $fehler[] = __t(
                'LDAP-Port muss zwischen 1 und 65535 liegen.',
                'LDAP port must be between 1 and 65535.'
            );
        }
        if ($ldapBase !== '' && !ldap_dn_gueltig($ldapBase)) {
            $fehler[] = __t(
                'Base-DN ist ungültig (Beispiel: dc=cinehaus,dc=local).',
                'Base DN is invalid (example: dc=cinehaus,dc=local).'
            );
        }
        if ($ldapBindDn !== '' && !ldap_dn_gueltig($ldapBindDn)) {
            $fehler[] = __t(
                'Bind-DN ist ungültig (Beispiel: cn=svc_webapp,ou=services,dc=cinehaus,dc=local).',
                'Bind DN is invalid (example: cn=svc_webapp,ou=services,dc=cinehaus,dc=local).'
            );
        }
        if ($fehler === []) {
            $ldapWerte = [
                'ldap_manuell_aktiv' => isset($_POST['ldap_manuell_aktiv']) ? '1' : '0',
                'ldap_aktiv'         => $ldapModus,
                'ldap_host'          => mb_substr($ldapHost, 0, 255),
                'ldap_port'          => $ldapPort > 0 ? (string)$ldapPort : '',
                'ldap_base_dn'       => mb_substr($ldapBase, 0, 255),
                'ldap_bind_dn'       => mb_substr($ldapBindDn, 0, 255),
                'ldap_mail_domain'   => mb_substr($ldapMail, 0, 190),
            ];
            // Encrypted bind password: only overwrite when a NEW (non-masked) value was sent.
            $ldapPassFeld = (string)($_POST['ldap_bind_pass'] ?? '');
            if ($ldapPassFeld !== '' && !str_starts_with($ldapPassFeld, '••••')) {
                $ldapWerte['ldap_bind_pass'] = secret_verschluesseln(mb_substr($ldapPassFeld, 0, 300));
            }
            $stmtL = pdo()->prepare(
                'INSERT INTO configurations (key_name, value, description) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value)'
            );
            foreach ($ldapWerte as $schluessel => $wert) {
                $stmtL->execute([$schluessel, $wert, 'Rev. 81: LDAP-Konfiguration (Externe Services)']);
            }
            audit(
                'ldap_konfiguration_gespeichert',
                'configurations',
                'manuell=' . $ldapWerte['ldap_manuell_aktiv']
                . ' aktiv=' . ($ldapModus === '' ? 'auto' : $ldapModus)
                . ' host=' . $ldapWerte['ldap_host']
                . (isset($ldapWerte['ldap_bind_pass']) ? ' pass=aktualisiert' : '')
            );
            umleitung(seite('admin_nextcloud') . '&ldap_gespeichert=1');
        }
    }

    // Rev. 81: connection test with the currently effective LDAP configuration.
    if (($_POST['aktion'] ?? '') === 'ldap_test') {
        require_once __DIR__ . '/../includes/ldap_client.php';
        $ldapTestErg = (new LdapClient())->testVerbindung();
        if ($ldapTestErg['ok']) {
            $erfolg[] = __t(
                'LDAP-Verbindung OK (Service-Bind + Base-Suche).',
                'LDAP connection OK (service bind + base search).'
            );
        } else {
            $fehler[] = __t('LDAP-Verbindung fehlgeschlagen: ', 'LDAP connection failed: ')
                . (string)$ldapTestErg['error'];
        }
        audit('ldap_verbindungstest', 'Externe Services', $ldapTestErg['ok'] ? 'ok' : 'fehler');
    }

    // Rev. 80: "Externe Buchhaltung" is now a sub-section of "Externe Services"
    // (was the standalone admin_accounting_config page, nav entry removed).
    if (($_POST['aktion'] ?? '') === 'externe_buchhaltung_speichern') {
        $acctApiUrl = trim((string)($_POST['accounting_external_api_url'] ?? ''));
        if ($acctApiUrl !== '' && filter_var($acctApiUrl, FILTER_VALIDATE_URL) === false) {
            $fehler[] = __t(
                'Bitte eine gültige API-Basis-URL angeben (Format http://host/path).',
                'Please enter a valid API base URL (format http://host/path).'
            );
        }
        $invoiceEndpoint = trim((string)($_POST['accounting_invoice_api_endpoint'] ?? ''));
        if ($invoiceEndpoint !== '' && filter_var($invoiceEndpoint, FILTER_VALIDATE_URL) === false) {
            $fehler[] = __t(
                'Bitte einen gültigen Rechnungs-API-Endpunkt angeben.',
                'Please enter a valid invoice API endpoint.'
            );
        }
        $mappingRoh = trim((string)($_POST['accounting_datev_mapping'] ?? ''));
        if ($mappingRoh === '') {
            $mappingRoh = '{}';
        }
        json_decode($mappingRoh);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $fehler[] = __t(
                'DATEV-Mapping ist kein gültiges JSON (z. B. {"Personalnummer":"pers_nr"}).',
                'DATEV mapping is not valid JSON (e.g. {"Personalnummer":"pers_nr"}).'
            );
        } elseif (mb_strlen($mappingRoh) > 4000) {
            $fehler[] = __t(
                'DATEV-Mapping ist zu lang (max. 4000 Zeichen).',
                'DATEV mapping is too long (max. 4000 characters).'
            );
        }
        if ($fehler === []) {
            $werte = [
                'accounting_external_enabled'     => isset($_POST['accounting_external_enabled']) ? '1' : '0',
                'accounting_export_csv'           => isset($_POST['accounting_export_csv']) ? '1' : '0',
                'accounting_export_json'          => isset($_POST['accounting_export_json']) ? '1' : '0',
                'accounting_export_datev_xml'     => isset($_POST['accounting_export_datev_xml']) ? '1' : '0',
                'accounting_external_api_url'     => mb_substr($acctApiUrl, 0, 255),
                'accounting_invoice_api_endpoint' => mb_substr($invoiceEndpoint, 0, 255),
                'accounting_datev_mapping'        => $mappingRoh,
            ];
            // Encrypted credential: only overwrite when a NEW (non-masked) key was sent.
            $keyFeld = (string)($_POST['accounting_external_api_key'] ?? '');
            if ($keyFeld !== '' && !str_starts_with($keyFeld, '••••')) {
                $werte['accounting_external_api_key'] = secret_verschluesseln(mb_substr($keyFeld, 0, 300));
            }
            $stmtB = pdo()->prepare(
                'INSERT INTO configurations (key_name, value, description) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value)'
            );
            foreach ($werte as $schluessel => $wert) {
                $stmtB->execute([$schluessel, $wert, 'Rev. 80: Externe Buchhaltung (Externe Services)']);
            }
            audit(
                'buchhaltung_extern_geaendert',
                'configurations',
                'aktiv=' . $werte['accounting_external_enabled']
                . ' csv=' . $werte['accounting_export_csv']
                . ' json=' . $werte['accounting_export_json']
                . ' datev=' . $werte['accounting_export_datev_xml']
                . (isset($werte['accounting_external_api_key']) ? ' key=aktualisiert' : '')
            );
            umleitung(seite('admin_nextcloud') . '&gespeichert=1');
        }
    }

    // Rev. 80: manual sync trigger for the external accounting connection.
    if (($_POST['aktion'] ?? '') === 'buchhaltung_sync_trigger') {
        $aktiv = konfiguration('accounting_external_enabled', '0') === '1';
        if (!$aktiv) {
            $fehler[] = __t(
                'Externe Buchhaltung ist deaktiviert – bitte zuerst aktivieren.',
                'External accounting is disabled – please enable it first.'
            );
        } else {
            $stmtS = pdo()->prepare(
                'INSERT INTO configurations (key_name, value, description) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value)'
            );
            $stmtS->execute([
                'accounting_sync_letzte',
                date('Y-m-d H:i:s'),
                'Rev. 80: Zeitpunkt des letzten manuellen Buchhaltungs-Syncs',
            ]);
            audit('buchhaltung_sync_ausgeloest', 'Externe Buchhaltung', date('Y-m-d H:i:s'));
            umleitung(seite('admin_nextcloud') . '&gespeichert=1');
        }
    }

    // Rev. 45 (G7-05): IAM-Sync-Button – LDAP-Gruppen → MitarbeiterRolle (in-process).
    if (($_POST['aktion'] ?? '') === 'iam_sync_pull') {
        requireRecht('nextcloud.manage');
        require_once __DIR__ . '/../includes/integrations.php';
        require_once __DIR__ . '/../includes/ldap_client.php';
        require_once __DIR__ . '/../includes/iam_sync_lib.php';
        $ldapSync = new LdapClient();
        if (!ldap_ist_aktiv() || !$ldapSync->isConfigured()) {
            umleitung(seite('admin_nextcloud') . '&iam=skip');
        }
        ob_start();
        $iamErg = iam_pull($ldapSync, false);
        ob_end_clean();
        audit(
            'iam_sync_pull',
            'admin_nextcloud',
            'users=' . (int)$iamErg['users'] . ', changed=' . (int)$iamErg['changed']
        );
        umleitung(
            seite('admin_nextcloud') . '&iam=ok&users=' . (int)$iamErg['users']
            . '&changed=' . (int)$iamErg['changed']
        );
    }

    $aktiv    = isset($_POST['nextcloud_aktiv']) ? '1' : '0';
    $url      = trim((string)($_POST['nextcloud_url'] ?? ''));
    $userEnv  = trim((string)($_POST['nextcloud_user_env'] ?? ''));
    $passEnv  = trim((string)($_POST['nextcloud_app_password_env'] ?? ''));
    $syncPfad = trim((string)($_POST['nextcloud_sync_pfad'] ?? ''));

    if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL) === false) {
        $fehler[] = __t('Nextcloud-URL ist ungültig.', 'Nextcloud URL is invalid.');
    } elseif (
        ($userEnv !== '' && preg_match('/\s/', $userEnv))
           || ($passEnv !== '' && preg_match('/\s/', $passEnv))
    ) {
        $fehler[] = __t('Env-Namen dürfen keine Leerzeichen enthalten.', 'Env names must not contain spaces.');
    } else {
        $paare = [
            'nextcloud_aktiv'            => $aktiv,
            'nextcloud_url'              => $url,
            'nextcloud_user_env'         => $userEnv,
            'nextcloud_app_password_env' => $passEnv,
            'nextcloud_sync_pfad'        => $syncPfad,
        ];
        $stmt = pdo()->prepare(
            'INSERT INTO configurations (key_name, value, description) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value)'
        );
        foreach ($paare as $schluessel => $wert) {
            $stmt->execute([$schluessel, $wert, 'Rev. 31: Nextcloud-Integration (Admin-Interface → System)']);
        }
        audit(
            'nextcloud_konfig_gespeichert',
            'configurations',
            'aktiv=' . $aktiv . ', url=' . $url
        );
        umleitung(seite('admin_nextcloud') . '&gespeichert=1');   // PRG: Werte frisch laden
    }
}

if (isset($_GET['gespeichert'])) {
    $erfolg[] = __t('Nextcloud-Einstellungen gespeichert.', 'Nextcloud settings saved.');
}
if (isset($_GET['ldap_gespeichert'])) {
    $erfolg[] = __t('LDAP-Konfiguration gespeichert.', 'LDAP configuration saved.');
}
if (($_GET['iam'] ?? '') === 'ok') {
    $erfolg[] = sprintf(
        __t(
            'IAM-Sync ausgeführt: %d Nutzer geprüft, %d geändert.',
            'IAM sync completed: %d users checked, %d changed.'
        ),
        (int)($_GET['users'] ?? 0),
        (int)($_GET['changed'] ?? 0)
    );
} elseif (($_GET['iam'] ?? '') === 'skip') {
    $fehler[] = __t(
        'IAM-Sync übersprungen – LDAP-Flag AUS oder LDAP nicht erreichbar.',
        'IAM sync skipped – LDAP flag OFF or LDAP unreachable.'
    );
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;

// Rev. 81: LDAP — effective configuration (manual override or container/env) for the view.
$ldapKonfig       = ldap_konfig();
$ldapAktiv        = ldap_ist_aktiv();
$ldapAktivQuelle  = ldap_aktiv_quelle();
$ldapManuellAktiv = (bool)$ldapKonfig['manuell_aktiv'];
$ldapManuellWerte = ldap_manuell_werte();
$ldapModusWert    = konfiguration('ldap_aktiv', '');   // '' = auto · '1' = on · '0' = off
$ldapPassMask     = secret_maskieren((string)$ldapKonfig['bind_pass']);

// Rev. 80: "Externe Buchhaltung" sub-section data (merged from admin_accounting_config).
$acctAktiv           = konfiguration('accounting_external_enabled', '0') === '1';
$acctApiUrl          = konfiguration('accounting_external_api_url', '');
$acctApiKeyMask      = secret_maskieren(
    secret_entschluesseln(konfiguration('accounting_external_api_key', ''))
);
$acctInvoiceEndpoint = konfiguration('accounting_invoice_api_endpoint', '');
$acctExportCsv       = konfiguration('accounting_export_csv', '1') === '1';
$acctExportJson      = konfiguration('accounting_export_json', '0') === '1';
$acctExportDatev     = konfiguration('accounting_export_datev_xml', '1') === '1';
$acctMapping         = konfiguration('accounting_datev_mapping', '{}');
$acctSyncLetzte      = konfiguration('accounting_sync_letzte', '');

// Rev. 80: service logs (last 20 integration-related audit entries).
$serviceLogs = [];
try {
    $serviceLogs = pdo()->query(
        "SELECT created_at, action, object, detail FROM audit_log
          WHERE action LIKE '%nextcloud%' OR action LIKE '%ldap%' OR action LIKE '%mail%'
             OR action LIKE '%buchhaltung%' OR action LIKE '%pos_simulator%' OR action LIKE '%iam_sync%'
          ORDER BY id DESC LIMIT 20"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    $serviceLogs = [];
}

