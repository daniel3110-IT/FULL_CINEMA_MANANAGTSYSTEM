<?php

/**
 * Partial: Admin-Interface → Externe Services → LDAP (Rev. 81).
 *
 * The dev container supplies the LDAP settings automatically via env variables
 * (LDAP_HOST, LDAP_PORT, LDAP_BASE_DN, LDAP_BIND_DN, LDAP_BIND_PASS,
 * LDAP_MAIL_DOMAIN) — that stays the default. The manual configuration below
 * overrides those values (stored in Konfiguration, bind password encrypted).
 *
 * Variables from app/controllers/admin_nextcloud.php:
 *   $ldapKonfig, $ldapAktiv, $ldapAktivQuelle, $ldapManuellAktiv,
 *   $ldapManuellWerte, $ldapModusWert, $ldapPassMask.
 */

declare(strict_types=1);

$ldapAktivQuelleText = match ($ldapAktivQuelle) {
    'admin'             => __t('Admin-Interface (manuell)', 'Admin interface (manual)'),
    'integrations.json' => __t('Control Center (Container-Flag)', 'Control Center (container flag)'),
    'env'               => __t('Env (CINEHAUS_INTEGRATION_LDAP)', 'Env (CINEHAUS_INTEGRATION_LDAP)'),
    default             => __t('Default (AUS)', 'Default (OFF)'),
};
$ldapKonfigQuelleText = $ldapManuellAktiv
    ? __t('Manuell (Admin-Interface)', 'Manual (admin interface)')
    : __t('Env / Container (automatisch)', 'Env / container (automatic)');
?>
<details class="ch-card ch-mb" id="svc-ldap">
    <summary class="ch-card__title"><?= e(__t('LDAP – Identität & Rollen', 'LDAP – Identity & roles')) ?></summary>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'Im Dev-Container kommt die Konfiguration automatisch aus den Env-Variablen '
            . '(LDAP_HOST, LDAP_PORT, LDAP_BASE_DN, LDAP_BIND_DN, LDAP_BIND_PASS, LDAP_MAIL_DOMAIN). '
            . 'Alternativ hier manuell konfigurieren: manuelle Werte überschreiben die Container-/Env-Werte, '
            . 'leere Felder fallen auf Env zurück. Das Bind-Passwort wird verschlüsselt gespeichert.',
            'In the dev container the configuration comes automatically from the env variables '
            . '(LDAP_HOST, LDAP_PORT, LDAP_BASE_DN, LDAP_BIND_DN, LDAP_BIND_PASS, LDAP_MAIL_DOMAIN). '
            . 'Alternatively configure it manually here: manual values override the container/env '
            . 'values, empty fields fall back to env. The bind password is stored encrypted.'
        )) ?>
    </small></p>

    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Einstellung', 'Setting')) ?></th>
                <th><?= e(__t('Effektiver Wert', 'Effective value')) ?></th>
            </tr></thead>
            <tbody>
            <tr>
                <td><?= e(__t('Status', 'Status')) ?></td>
                <td>
                    <span class="ch-badge ch-badge--<?= $ldapAktiv ? 'ok' : 'storniert' ?>">
                        <?= $ldapAktiv ? __t('aktiv', 'active') : __t('inaktiv', 'inactive') ?></span>
                    <small class="ch-text-muted">(<?= e($ldapAktivQuelleText) ?>)</small>
                </td>
            </tr>
            <tr>
                <td><?= e(__t('Konfigurationsquelle', 'Configuration source')) ?></td>
                <td><code><?= e($ldapKonfigQuelleText) ?></code></td>
            </tr>
            <tr><td><code>LDAP_HOST</code></td><td><code><?= e((string)$ldapKonfig['host']) ?></code></td></tr>
            <tr><td><code>LDAP_PORT</code></td><td><code><?= (int)$ldapKonfig['port'] ?></code></td></tr>
            <tr><td><code>LDAP_BASE_DN</code></td><td><code><?= e((string)$ldapKonfig['base_dn']) ?></code></td></tr>
            <tr><td><code>LDAP_BIND_DN</code></td><td><code><?= e((string)$ldapKonfig['bind_dn']) ?></code></td></tr>
            <tr><td><code>LDAP_BIND_PASS</code></td>
                <td><code><?= $ldapPassMask !== '' ? e($ldapPassMask) : '–' ?></code></td></tr>
            <tr><td><code>LDAP_MAIL_DOMAIN</code></td>
                <td><code><?= e((string)$ldapKonfig['mail_domain']) ?></code></td></tr>
            </tbody>
        </table>
    </div>

    <form method="post" action="<?= e(seite('admin_nextcloud')) ?>" class="ch-mb">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="ldap_test">
        <button class="ch-btn" type="submit"><?= icon('gauge') ?> <?= e(__t(
            'LDAP-Verbindung testen',
            'Test LDAP connection'
        )) ?></button>
    </form>

    <h3 class="ch-subtitle"><?= e(__t('Manuelle LDAP-Konfiguration', 'Manual LDAP configuration')) ?></h3>
    <form class="ch-form" method="post" action="<?= e(seite('admin_nextcloud')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="ldap_konfiguration_speichern">

        <div class="ch-field">
            <label class="ch-label" for="ldap-aktiv"><?= e(__t('LDAP-Status', 'LDAP status')) ?></label>
            <select class="ch-input" id="ldap-aktiv" name="ldap_aktiv">
                <option value="" <?= $ldapModusWert === '' ? 'selected' : '' ?>>
                    <?= e(__t(
                        'Automatisch (Container-Flag / Env)',
                        'Automatic (container flag / env)'
                    )) ?></option>
                <option value="1" <?= $ldapModusWert === '1' ? 'selected' : '' ?>>
                    <?= e(__t('Aktiv (manuell einschalten)', 'Active (switch on manually)')) ?></option>
                <option value="0" <?= $ldapModusWert === '0' ? 'selected' : '' ?>>
                    <?= e(__t('Inaktiv (manuell ausschalten)', 'Inactive (switch off manually)')) ?></option>
            </select>
            <small class="ch-text-muted"><?= e(__t(
                '„Automatisch" übernimmt das Integrations-Flag (Control Center / CINEHAUS_INTEGRATION_LDAP). '
                . 'Für eine eigene LDAP-Instanz ohne Control Center „Aktiv" wählen.',
                '"Automatic" follows the integration flag (Control Center / CINEHAUS_INTEGRATION_LDAP). '
                . 'Choose "Active" for an own LDAP instance without the Control Center.'
            )) ?></small>
        </div>

        <p>
            <label>
                <input type="checkbox" name="ldap_manuell_aktiv" value="1"
                    <?= $ldapManuellAktiv ? 'checked' : '' ?>>
                <strong><?= e(__t(
                    'Manuelle Konfiguration verwenden (überschreibt Container/Env)',
                    'Use manual configuration (overrides container/env)'
                )) ?></strong>
            </label>
            <br><small class="ch-text-muted"><?= e(__t(
                'Ohne Haken bleiben die Env-/Container-Werte aktiv.',
                'Without the tick the env/container values stay active.'
            )) ?></small>
        </p>

        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ldap-host"><?= e(__t('Host', 'Host')) ?></label>
                <input class="ch-input" id="ldap-host" type="text" name="ldap_host"
                       maxlength="255" placeholder="ldap.example.org"
                       value="<?= e((string)$ldapManuellWerte['host']) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ldap-port"><?= e(__t('Port', 'Port')) ?></label>
                <input class="ch-input" id="ldap-port" type="number" name="ldap_port"
                       min="1" max="65535" placeholder="389"
                       value="<?= (int)$ldapManuellWerte['port'] > 0
                           ? (int)$ldapManuellWerte['port'] : '' ?>">
            </div>
        </div>

        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ldap-base"><?= e(__t('Base-DN', 'Base DN')) ?></label>
                <input class="ch-input" id="ldap-base" type="text" name="ldap_base_dn"
                       maxlength="255" placeholder="dc=cinehaus,dc=local"
                       value="<?= e((string)$ldapManuellWerte['base_dn']) ?>">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ldap-bind"><?= e(__t(
                    'Bind-DN (Service-Konto)',
                    'Bind DN (service account)'
                )) ?></label>
                <input class="ch-input" id="ldap-bind" type="text" name="ldap_bind_dn"
                       maxlength="255" placeholder="cn=svc_webapp,ou=services,dc=cinehaus,dc=local"
                       value="<?= e((string)$ldapManuellWerte['bind_dn']) ?>">
            </div>
        </div>

        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="ldap-pass"><?= e(__t(
                    'Bind-Passwort (verschlüsselt gespeichert)',
                    'Bind password (stored encrypted)'
                )) ?></label>
                <input class="ch-input" id="ldap-pass" type="password" name="ldap_bind_pass"
                       value="<?= e($ldapPassMask) ?>" autocomplete="off" maxlength="300">
                <small class="ch-text-muted"><?= e(__t(
                    'Leer/maskiert lassen = bestehendes Passwort behalten.',
                    'Leave empty/masked to keep the existing password.'
                )) ?></small>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="ldap-mail-domain"><?= e(__t(
                    'Mail-Domain (Login-Varianten)',
                    'Mail domain (login variants)'
                )) ?></label>
                <input class="ch-input" id="ldap-mail-domain" type="text" name="ldap_mail_domain"
                       maxlength="190" placeholder="cinehaus.local"
                       value="<?= e((string)$ldapManuellWerte['mail_domain']) ?>">
            </div>
        </div>

        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('check') ?> <?= e(__t(
            'LDAP-Konfiguration speichern',
            'Save LDAP configuration'
        )) ?></button>
    </form>
</details>
