<?php

/**
 * View: admin_sso (Rev. 82) — reine Ausgabe.
 * Variables provided by app/controllers/admin_sso.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/service_urls.php'; // Rev. 90: env-portable URLs

?>
<?php if (empty($inAdminShell)) : ?>
    <h1 class="ch-title"><?= e(__t('Admin-Interface: SSO / Authentik', 'Admin Interface: SSO / Authentik')) ?></h1>
<?php endif; ?>
<p class="ch-text-muted">
    <?= e(__t(
        'Zentrale Single-Sign-On-Anmeldung über Authentik (OIDC). Änderungen werden auditiert '
        . 'und wirken ab dem nächsten Seitenaufruf.',
        'Central single sign-on via Authentik (OIDC). Changes are audited and take effect on '
        . 'the next page load.'
    )) ?>
</p>

<?php if ($gespeichert) : ?>
    <div class="ch-alert ch-alert--success" role="status">
        <?= e(__t('Einstellung gespeichert.', 'Setting saved.')) ?>
    </div>
<?php endif; ?>
<?php foreach ($fehler as $f) : ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>

<!-- ===== Status & Toggle ===== -->
<details class="ch-card ch-mb" open>
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('info') ?> <?= e(__t('SSO-Status & Ein-/Ausschalter', 'SSO status & on/off switch')) ?>
    </summary>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <tbody>
            <tr>
                <th><?= e(__t('Authentik SSO', 'Authentik SSO')) ?></th>
                <td>
                    <span class="ch-badge ch-badge--<?= $ssoAktiv ? 'ok' : 'storniert' ?>">
                        <?= e($ssoAktiv ? __t('aktiv', 'active') : __t('inaktiv', 'inactive')) ?>
                    </span>
                    <small class="ch-text-muted">(<?= e(__t('Quelle', 'source')) ?>: <?= e($ssoQuelle) ?>)</small>
                </td>
            </tr>
            <tr>
                <th><?= e(__t('Authentik IdP (OIDC-Discovery)', 'Authentik IdP (OIDC discovery)')) ?></th>
                <td>
                    <span class="ch-badge ch-badge--<?= $ssoTest['ok'] ? 'ok' : 'storniert' ?>">
                        <?= e($ssoTest['ok']
                            ? __t('erreichbar', 'reachable')
                            : __t('nicht erreichbar', 'unreachable')) ?>
                    </span>
                    <?php if (($ssoTest['error'] ?? '') !== '') : ?>
                        <small class="ch-text-muted"><?= e($ssoTest['error']) ?></small>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th><?= e(__t('LDAP-Brücke', 'LDAP bridge')) ?></th>
                <td>
                    <span class="ch-badge ch-badge--<?= !empty($ldapStatus['ok']) ? 'ok' : 'storniert' ?>">
                        <?= e(!empty($ldapStatus['ok'])
                            ? __t('verbunden', 'connected')
                            : __t('nicht verbunden', 'disconnected')) ?>
                    </span>
                    <?php if (!empty($ldapStatus['error'])) : ?>
                        <small class="ch-text-muted"><?= e((string)$ldapStatus['error']) ?></small>
                    <?php endif; ?>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
    <div class="ch-stack-inline" style="margin-top:0.75rem;">
        <form method="post" action="<?= e(seite('admin_sso')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="sso_toggle">
            <button type="submit" class="ch-btn <?= $ssoAktiv ? '' : 'ch-btn--primary' ?>">
                <?= e($ssoAktiv ? __t('SSO deaktivieren', 'Disable SSO') : __t('SSO aktivieren', 'Enable SSO')) ?>
            </button>
        </form>
        <form method="post" action="<?= e(seite('admin_sso')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="sso_auto">
            <button type="submit" class="ch-btn">
                <?= e(__t('Auf Automatik (ENV) zurücksetzen', 'Reset to automatic (ENV)')) ?>
            </button>
        </form>
    </div>
</details>

<!-- ===== Endpoint configuration ===== -->
<details class="ch-card ch-mb" id="sso-config">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('info') ?> <?= e(__t(
            'Authentik-Endpunkte & Rollen-Zuordnung',
            'Authentik endpoints & role mapping'
        )) ?>
    </summary>
    <form method="post" action="<?= e(seite('admin_sso')) ?>" class="ch-stack"
          style="max-width:640px;margin-top:0.75rem;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="sso_speichern">

        <label><?= e(__t('Issuer-URL', 'Issuer URL')) ?>
            <input class="ch-input" type="text" name="sso_issuer"
                   value="<?= e((string)($ssoKonfig['issuer'] ?? '')) ?>"
                   placeholder="http://authentik-server:9000/application/o/cinehaus/">
        </label>
        <label><?= e(__t('Öffentliche Issuer-URL (Browser)', 'Public issuer URL (browser)')) ?>
            <input class="ch-input" type="text" name="sso_public_issuer"
                   value="<?= e((string)($ssoKonfig['public_issuer'] ?? '')) ?>"
                   placeholder="http://localhost:9000">
        </label>
        <label><?= e(__t('Client-ID', 'Client ID')) ?>
            <input class="ch-input" type="text" name="sso_client_id"
                   value="<?= e((string)($ssoKonfig['client_id'] ?? '')) ?>">
        </label>
        <label><?= e(__t('Client-Secret', 'Client secret')) ?>
            <input class="ch-input" type="password" name="sso_client_secret"
                   value="" autocomplete="new-password"
                   placeholder="<?= e(($ssoKonfig['client_secret'] ?? '') !== ''
                       ? __t('•••• gesetzt – leer lassen zum Behalten', '•••• set – leave empty to keep')
                       : 'Client-Secret') ?>">
        </label>
        <label><?= e(__t('Redirect-URI', 'Redirect URI')) ?>
            <input class="ch-input" type="text" name="sso_redirect_uri"
                   value="<?= e((string)($ssoKonfig['redirect_uri'] ?? '')) ?>"
                   placeholder="<?= e(service_url('cinema_website')) ?>/?seite=sso_callback">
        </label>
        <label><?= e(__t('Scopes', 'Scopes')) ?>
            <input class="ch-input" type="text" name="sso_scopes"
                   value="<?= e((string)($ssoKonfig['scopes'] ?? 'openid profile email')) ?>">
        </label>
        <label class="ch-checkbox">
            <input type="checkbox" name="sso_auto_redirect" value="1"
                   <?= !empty($ssoKonfig['auto_redirect']) ? 'checked' : '' ?>>
            <?= e(__t(
                'Automatisch zu Authentik weiterleiten (sonst lokaler Login mit SSO-Button)',
                'Auto-redirect to Authentik (otherwise local login with SSO button)'
            )) ?>
        </label>
        <label><?= e(__t('Rollen-Zuordnung (JSON: Gruppe → Rolle)', 'Role mapping (JSON: group → role)')) ?>
            <textarea class="ch-input" name="sso_role_map" rows="10"
                      style="font-family:monospace;"><?= e($roleMapJson) ?></textarea>
        </label>
        <div>
            <button type="submit" class="ch-btn ch-btn--primary">
                <?= e(__t('SSO-Konfiguration speichern', 'Save SSO configuration')) ?>
            </button>
        </div>
    </form>
</details>

<!-- ===== Role mapping preview ===== -->
<details class="ch-card ch-mb">
    <summary class="ch-card__title" style="cursor:pointer;">
        <?= icon('info') ?> <?= e(__t('Rollen-Zuordnung – Vorschau', 'Role mapping – preview')) ?>
    </summary>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Authentik-/LDAP-Gruppe', 'Authentik/LDAP group')) ?></th>
                <th><?= e(__t('CINEHAUS-Rolle', 'CINEHAUS role')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach (($ssoKonfig['role_map'] ?? authentik_default_role_map()) as $gruppe => $rolle) : ?>
                <tr>
                    <td><code><?= e((string)$gruppe) ?></code></td>
                    <td><?= e((string)$rolle) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</details>
