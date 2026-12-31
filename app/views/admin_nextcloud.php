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
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t(
        'Admin-Interface: Externe Services',
        'Admin Interface: External services'
    )) ?><?php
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

<?= ch_page_feedback([], implode(' · ', $fehler), implode(' · ', $erfolg)) ?>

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


<?php // ===== Section 5: Externe Buchhaltung (partial) ===== ?>
<?php require __DIR__ . '/_admin_nextcloud_accounting.php'; ?>

<?php // ===== Section 7: Integrations-Flags (F-119, Phase II S2-008) ===== ?>
<?php
$flagDatei = integration_flags_datei();
$flagListe = integration_flags_roh()['flags'];
$flagSchreibbar = $flagDatei !== '' && is_writable($flagDatei);
$flagBak = $flagDatei !== '' && is_file($flagDatei . '.bak');
?>
<details class="ch-card ch-mb" id="svc-flags">
    <summary class="ch-card__title"><?= e(__t(
        'Integrations-Flags (integrations.json)',
        'Integration flags (integrations.json)'
    )) ?> (<?= count($flagListe) ?>)</summary>
    <p class="ch-text-muted"><small>
        <?= e(__t('Autoritative Datei:', 'Authoritative file:')) ?>
        <code><?= e($flagDatei !== '' ? $flagDatei : '—') ?></code>
        <?php if (!$flagSchreibbar) : ?>
            <br><?= e(__t(
                'Datei ist schreibgeschützt (Container-Mount) – Steuerung über das Control Center.',
                'File is read-only (container mount) – control it via the Control Center.'
            )) ?>
        <?php endif; ?>
    </small></p>
    <?php if ($flagSchreibbar) : ?>
        <form class="ch-form" method="post" action="<?= e(seite('admin_nextcloud')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="flags_speichern">
            <div class="ch-form-row">
                <?php foreach ($flagListe as $flagName => $flagWert) : ?>
                    <label class="ch-label" style="display:flex;gap:.4rem;align-items:center;">
                        <input type="checkbox" name="flags[<?= e($flagName) ?>]" value="1"
                            <?= $flagWert ? 'checked' : '' ?>>
                        <code><?= e($flagName) ?></code>
                        <span class="ch-badge ch-badge--<?= $flagWert ? 'ok' : 'storniert' ?>">
                            <?= $flagWert ? e(__t('an', 'on')) : e(__t('aus', 'off')) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <button class="ch-btn ch-btn--primary" type="submit">
                <?= icon('check') ?><?= e(__t(
                    'Flags speichern (Diff im Feedback)',
                    'Save flags (diff in feedback)'
                )) ?>
            </button>
        </form>
        <?php if ($flagBak) : ?>
            <form method="post" action="<?= e(seite('admin_nextcloud')) ?>" style="margin-top:.5rem;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="flags_wiederherstellen">
                <button class="ch-btn" type="submit">
                    <?= e(__t(
                        'Vorherigen Stand wiederherstellen (.bak)',
                        'Restore previous state (.bak)'
                    )) ?>
                </button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</details>

<?php // ===== Section 6: Service-Protokolle (partial, Rev. 81) ===== ?>
<?php require __DIR__ . '/_admin_nextcloud_logs.php'; ?>


