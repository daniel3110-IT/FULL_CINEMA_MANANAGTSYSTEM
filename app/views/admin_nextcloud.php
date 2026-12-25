<?php

/**
 * View: admin_nextcloud (G8-02 Phase 3) – reine Ausgabe.
 * Rev. 72 (Slice 2): "Externe Services" — centralized configuration for
 * LDAP, Mail, Nextcloud + future integrations.
 * Rev. 80: ALL sections are collapsible (<details>, collapsed by default).
 * "Externe Buchhaltung" merged in as a sub-section (was the standalone
 * admin_accounting_config nav entry).
 * Variables from app/controllers/admin_nextcloud.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/service_urls.php'; // Rev. 90: env-portable URLs

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t(
        'Admin-Interface: Externe Services',
        'Admin Interface: External services'
    )) ?></h1><?php
endif; ?>

<?php $ncQuelle = integration_source('nextcloud'); ?>
<?php if (!$ncQuelle['enabled']) : ?>
<div class="ch-alert ch-alert--error">
    <strong>Nextcloud is switched off.</strong>
    <?= e(__t('Flag aus', 'Flag from')) ?> <code><?= e($ncQuelle['source']) ?></code> – <?= e(__t(
        'der Core (Programm, Buchung, Kasse) läuft ohne Groupware weiter. Aktivieren: '
        . 'Control Center → Schalter „Nextcloud“ ON, dann Stack starten.',
        'the core (program, booking, POS) continues without groupware. To enable: '
        . 'Control Center → “Nextcloud” switch ON, then start the stack.'
    )) ?>
</div>
<?php endif; ?>

<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success"><?= e($f) ?></div><?php
endforeach; ?>

<?php if (!function_exists('integration_source')) {
    require_once __DIR__ . '/../includes/integrations.php';
} ?>
<?php
// Rev. 81: LDAP effective state comes from the controller (ldap_konfig()/ldap_ist_aktiv()).
$extNc   = integration_source('nextcloud');
$mailModusWert = konfiguration('mail_modus', 'simulation');
$ncAktivWert = konfiguration('nextcloud_aktiv', '0') === '1';
$extNcAktiv = $extNc['enabled'] && $ncAktivWert;
$acctAktivWert = !empty($acctAktiv);
?>

<?php // ===== Section 1: Übersicht (collapsed by default) ===== ?>
<details class="ch-card ch-mb" id="externe-services-uebersicht">
    <summary class="ch-card__title"><?= e(__t(
        'Externe Services – Übersicht (LDAP · Mail · Nextcloud · Buchhaltung)',
        'External services – overview (LDAP · Mail · Nextcloud · Accounting)'
    )) ?></summary>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'Zentrale Konfiguration aller externen Integrationen. Secrets stehen ausschließlich '
            . 'als Env-Variablennamen in der Konfiguration – Werte nur in der .env (gitignored).',
            'Central configuration of all external integrations. Secrets are stored exclusively '
            . 'as env variable names in the configuration – values only in .env (gitignored).'
        )) ?>
    </small></p>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Dienst', 'Service')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th><?= e(__t('Konfiguration', 'Configuration')) ?></th>
            </tr></thead>
            <tbody>
            <tr>
                <td><strong>LDAP</strong> – <?= e(__t('Identität & Rollen', 'Identity & roles')) ?></td>
                <td><span class="ch-badge ch-badge--<?= $ldapAktiv ? 'ok' : 'storniert' ?>">
                    <?= $ldapAktiv ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?></span></td>
                <td class="ch-text-muted"><small>
                    <a href="#svc-ldap"><?= e(__t('Details unten', 'Details below')) ?></a>
                </small></td>
            </tr>
            <tr>
                <td><strong>Mail</strong> – <?= e(__t('Bestätigungen & Rechnungen', 'Confirmations & invoices')) ?></td>
                <td><span class="ch-badge ch-badge--<?= $mailModusWert !== 'simulation' ? 'ok' : 'storniert' ?>">
                    <?= e($mailModusWert) ?></span></td>
                <td class="ch-text-muted"><small>
                    <a href="#svc-mail"><?= e(__t('Details unten', 'Details below')) ?></a>
                </small></td>
            </tr>
            <tr>
                <td><strong>Nextcloud</strong> – <?= e(__t('Groupware', 'Groupware')) ?></td>
                <td><span class="ch-badge ch-badge--<?= $extNcAktiv ? 'ok' : 'storniert' ?>">
                    <?= $extNcAktiv ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?></span></td>
                <td class="ch-text-muted"><small>
                    <a href="#svc-nextcloud"><?= e(__t('Details unten', 'Details below')) ?></a>
                </small></td>
            </tr>
            <tr>
                <td><strong><?= e(__t('Externe Buchhaltung', 'External accounting')) ?></strong>
                    – <?= e(__t('Export & Sync', 'Export & sync')) ?></td>
                <td><span class="ch-badge ch-badge--<?= $acctAktivWert ? 'ok' : 'storniert' ?>">
                    <?= $acctAktivWert ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?></span></td>
                <td class="ch-text-muted"><small>
                    <a href="#svc-buchhaltung"><?= e(__t('Details unten', 'Details below')) ?></a>
                </small></td>
            </tr>
            </tbody>
        </table>
    </div>
</details>

<?php // ===== Section 2: LDAP — automatisch (Container/Env) oder manuell (Rev. 81, partial) ===== ?>
<?php require __DIR__ . '/_admin_nextcloud_ldap.php'; ?>

<?php // ===== Section 3: E-Mail (collapsed by default) ===== ?>
<details class="ch-card ch-mb" id="svc-mail">
    <summary class="ch-card__title"><?= e(__t(
        'E-Mail – Bestätigungen & Rechnungen',
        'E-mail – Confirmations & invoices'
    )) ?></summary>
    <p>
        <?= e(__t('Aktiver Modus', 'Active mode')) ?>:
        <span class="ch-badge ch-badge--<?= $mailModusWert !== 'simulation' ? 'ok' : 'storniert' ?>">
            <?= e($mailModusWert) ?></span>
    </p>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'SMTP-Zugangsdaten werden ausschließlich als Env-Variablennamen gespeichert. '
            . 'Die vollständige E-Mail-Konfiguration liegt unter Allgemeine Einstellungen.',
            'SMTP credentials are stored as env variable names only. '
            . 'The complete e-mail configuration lives under General settings.'
        )) ?>
    </small></p>
    <p>
        <a class="ch-btn" href="<?= e(seite('admin_system')) ?>#sys-email">
            <?= e(__t('E-Mail-Versand konfigurieren', 'Configure email delivery')) ?>
        </a>
    </p>
</details>

<?php // ===== Section 4: Nextcloud (collapsed by default) ===== ?>
<details class="ch-card ch-mb" id="svc-nextcloud">
    <summary class="ch-card__title"><?= e(__t(
        'Nextcloud – Groupware (Einstellungen & IAM-Sync)',
        'Nextcloud – Groupware (settings & IAM sync)'
    )) ?></summary>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'Ziel-Instanz ist der lokale Nextcloud AIO Docker-Stack; Basis-URL und env-Namen '
            . 'unten konfigurieren. Secrets nur als Env-Variablennamen – Werte ausschließlich '
            . 'in .env (gitignored), niemals in der Datenbank.',
            'Target instance is the local Nextcloud AIO Docker stack; configure the base URL '
            . 'and env names below. Secrets as env variable names only – values exclusively '
            . 'in .env (gitignored), never in the database.'
        )) ?>
    </small></p>

    <?php // IAM sync (LDAP → roles) ?>
    <h3 class="ch-subtitle"><?= e(__t('IAM-Sync (LDAP → Rollen)', 'IAM sync (LDAP → roles)')) ?>
        <small>Rev. 45 (G7-05)</small></h3>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'Zieht die LDAP-Gruppen in MitarbeiterRolle (Quelle ldap) und setzt '
            . 'Benutzer.Rolle (mgmt/mitarbeiter) neu – idempotent, überschreibt nur '
            . 'LDAP-Quellen. Erfordert das Recht nextcloud.manage (mgmt) und aktives LDAP-Flag. '
            . 'CLI-Äquivalent: php cli/iam_sync.php --pull',
            'Pulls the LDAP groups into MitarbeiterRolle (source ldap) and updates '
            . 'Benutzer.Rolle (mgmt/mitarbeiter) – idempotent, overwrites LDAP sources only. '
            . 'Requires permission nextcloud.manage (mgmt) and the active LDAP flag. '
            . 'CLI equivalent: php cli/iam_sync.php --pull'
        )) ?>
    </small></p>
    <form method="post" action="<?= e(seite('admin_nextcloud')) ?>" class="ch-mb">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="iam_sync_pull">
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= icon('gauge') ?> <?= e(__t('IAM-Sync starten (LDAP → Rollen)', 'Start IAM sync (LDAP → roles)')) ?>
        </button>
    </form>

    <?php // Nextcloud settings form ?>
    <h3 class="ch-subtitle"><?= e(__t('Nextcloud-Einstellungen', 'Nextcloud settings')) ?></h3>
    <form method="post" action="<?= e(seite('admin_nextcloud')) ?>" class="ch-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <p>
            <label><input type="checkbox" name="nextcloud_aktiv" value="1"
                   <?= konfiguration('nextcloud_aktiv', '0') === '1' ? 'checked' : '' ?>>
                <?= e(__t('Nextcloud-Integration aktivieren', 'Enable Nextcloud integration')) ?></label>
        </p>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="nc-url"><?= e(__t('Basis-URL', 'Base URL')) ?></label>
                <input class="ch-input" id="nc-url" type="url" name="nextcloud_url"
                       value="<?= e(konfiguration('nextcloud_url', service_url('nextcloud'))) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="nc-pfad"><?= e(__t('WebDAV-Pfad', 'WebDAV path')) ?></label>
                <input class="ch-input" id="nc-pfad" type="text" name="nextcloud_sync_pfad"
                       value="<?= e(konfiguration('nextcloud_sync_pfad', '/remote.php/dav/files')) ?>">
            </div>
        </div>
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="nc-user-env"><?= e(__t('Env-Name Nextcloud-Benutzer', 'Env name Nextcloud user')) ?></label>
                <input class="ch-input" id="nc-user-env" type="text" name="nextcloud_user_env"
                       placeholder="<?= e(__t('z. B. NEXTCLOUD_USER', 'e.g. NEXTCLOUD_USER')) ?>"
                       value="<?= e(konfiguration('nextcloud_user_env', '')) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="nc-pass-env"><?= e(__t(
                    'Env-Name App-Passwort',
                    'Env name app password'
                )) ?></label>
                <input class="ch-input" id="nc-pass-env" type="text" name="nextcloud_app_password_env"
                       placeholder="<?= e(__t('z. B. NEXTCLOUD_APP_PASSWORD', 'e.g. NEXTCLOUD_APP_PASSWORD')) ?>"
                       value="<?= e(konfiguration('nextcloud_app_password_env', '')) ?>">
            </div>
        </div>
        <p>
            <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?> <?= e(__t(
                'Speichern',
                'Save'
            )) ?></button>
            <a class="ch-btn" href="<?= e(seite('admin_api_view')) ?>"><?= icon('info') ?> <?= e(__t(
                'API-Ansicht öffnen',
                'Open API view'
            )) ?></a>
        </p>
    </form>
</details>


<?php // ===== Section 5: Externe Buchhaltung (Rev. 80 — merged from admin_accounting_config) ===== ?>
<details class="ch-card ch-mb" id="svc-buchhaltung">
    <summary class="ch-card__title"><?= e(__t(
        'Externe Buchhaltung – Export & Sync',
        'External accounting – export & sync'
    )) ?></summary>
    <p class="ch-text-muted"><small><?= e(__t(
        'Die externe Anbindung ist standardmäßig AUS. Der Kernbetrieb (Kasse, Buchungen, Exporte) '
        . 'funktioniert unabhängig davon. Zugangsdaten werden verschlüsselt gespeichert.',
        'The external connection is OFF by default. Core operation (POS, bookings, exports) '
        . 'works independently. Credentials are stored encrypted.'
    )) ?></small></p>
    <p class="ch-text-muted"><small>
        <?= e(__t('Letzter manueller Sync:', 'Last manual sync:')) ?>
        <strong><?= e($acctSyncLetzte !== '' ? $acctSyncLetzte : '–') ?></strong>
    </small></p>

    <form class="ch-form" method="post" action="<?= e(seite('admin_nextcloud')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="externe_buchhaltung_speichern">

        <div class="ch-field">
            <label>
                <input type="checkbox" name="accounting_external_enabled" value="1"
                    <?= $acctAktiv ? 'checked' : '' ?>>
                <strong><?= e(__t(
                    'Externe Buchhaltungs-/Rechnungsanbindung aktivieren',
                    'Enable external accounting/invoicing connection'
                )) ?></strong>
            </label>
            <br><small class="ch-text-muted"><?= e(__t(
                'Feature-Toggle (Default: AUS).',
                'Feature toggle (default: OFF).'
            )) ?></small>
        </div>

        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="acct-api-url"><?= e(__t(
                    'API-Basis-URL des Buchhaltungssystems',
                    'Accounting system API base URL'
                )) ?></label>
                <input class="ch-input" id="acct-api-url" type="url" name="accounting_external_api_url"
                       value="<?= e($acctApiUrl) ?>" maxlength="255"
                       placeholder="https://accounting.example/api/v1">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="acct-api-key"><?= e(__t(
                    'API-Key (verschlüsselt gespeichert)',
                    'API key (stored encrypted)'
                )) ?></label>
                <input class="ch-input" id="acct-api-key" type="password" name="accounting_external_api_key"
                       value="<?= e($acctApiKeyMask) ?>" autocomplete="off" maxlength="300">
                <small class="ch-text-muted"><?= e(__t(
                    'Leer/maskiert lassen = bestehenden Key behalten.',
                    'Leave empty/masked to keep the existing key.'
                )) ?></small>
            </div>
        </div>

        <div class="ch-field">
            <label class="ch-label" for="acct-invoice-api"><?= e(__t(
                'Rechnungs-API-Endpunkt (optional)',
                'Invoice API endpoint (optional)'
            )) ?></label>
            <input class="ch-input" id="acct-invoice-api" type="url" name="accounting_invoice_api_endpoint"
                   value="<?= e($acctInvoiceEndpoint) ?>" maxlength="255"
                   placeholder="https://accounting.example/api/v1/invoices">
        </div>

        <fieldset>
            <legend><strong><?= e(__t('Exportformate', 'Export formats')) ?></strong></legend>
            <label><input type="checkbox" name="accounting_export_csv" value="1"
                          <?= $acctExportCsv ? 'checked' : '' ?>>
                CSV (DATEV-kompatible Spalten, Semikolon, UTF-8 BOM)</label><br>
            <label><input type="checkbox" name="accounting_export_json" value="1"
                          <?= $acctExportJson ? 'checked' : '' ?>> JSON</label><br>
            <label><input type="checkbox" name="accounting_export_datev_xml" value="1"
                          <?= $acctExportDatev ? 'checked' : '' ?>> DATEV-kompatibles XML</label>
        </fieldset>

        <div class="ch-field">
            <label class="ch-label" for="acct-datev-mapping"><?= e(__t(
                'DATEV-Spaltenmapping (JSON)',
                'DATEV column mapping (JSON)'
            )) ?></label>
            <textarea class="ch-input" id="acct-datev-mapping" name="accounting_datev_mapping"
                      rows="5" spellcheck="false"><?= e($acctMapping) ?></textarea>
            <small class="ch-text-muted"><?= e(__t(
                'Optional: Zuordnung DATEV-Feld → interner Schlüssel, z. B. '
                . '{"Personalnummer":"pers_nr","Kostenstelle":"kst"}.',
                'Optional: mapping DATEV field → internal key, e.g. '
                . '{"Personalnummer":"pers_nr","Kostenstelle":"kst"}.'
            )) ?></small>
        </div>

        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
    </form>

    <?php // Sync trigger ?>
    <form method="post" action="<?= e(seite('admin_nextcloud')) ?>" style="margin-top:.75rem;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="buchhaltung_sync_trigger">
        <button class="ch-btn" type="submit"><?= icon('gauge') ?> <?= e(__t(
            'Export/Sync jetzt auslösen',
            'Trigger export/sync now'
        )) ?></button>
    </form>
</details>


<?php // ===== Section 6: Service-Protokolle (partial, Rev. 81) ===== ?>
<?php require __DIR__ . '/_admin_nextcloud_logs.php'; ?>


