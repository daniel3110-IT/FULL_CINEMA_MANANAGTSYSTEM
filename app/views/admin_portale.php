<?php

/**
 * View: admin_portale (Rev. 72 / Slice 2) — Management-Interface
 * "Externe Portale". Renders the extensible portal registry
 * (includes/externe_portale.php). Variables: $portale (list of
 * key/label/url/icon), from app/controllers/admin_portale.php.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit
?>
<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Externe Portale', 'External portals')) ?>
<?php endif; ?>

<?php // Phase II S2-008 (F-119): data-backed groupware status card. ?>
<?php
$portalFlag = integration_source('nextcloud');
$portalDbAktiv = konfiguration('nextcloud_aktiv', '0') === '1';
$portalEffektiv = $portalFlag['enabled'] && $portalDbAktiv;
?>
<section class="ch-card ch-mb" aria-labelledby="portale-status-titel">
    <h2 class="ch-card__title" id="portale-status-titel">
        <?= icon('info') ?> <?= e(__t('Status Groupware-Integration', 'Groupware integration status')) ?>
    </h2>
    <p>
        <span class="ch-badge ch-badge--<?= $portalEffektiv ? 'ok' : 'storniert' ?>">
            <?= $portalEffektiv ? e(__t('aktiv', 'active')) : e(__t('inaktiv', 'inactive')) ?></span>
        <span class="ch-badge"><?= e(__t('Flag', 'Flag')) ?>:
            <?= $portalFlag['enabled'] ? 'on' : 'off' ?> (<?= e($portalFlag['source']) ?>)</span>
        <span class="ch-badge"><?= e(__t('Schalter', 'Switch')) ?>:
            <?= $portalDbAktiv ? 'on' : 'off' ?></span>
    </p>
    <?php if (hat_rolle('mgmt')) : ?>
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_nextcloud')) ?>#svc-flags">
            <?= e(__t('Flags verwalten (integrations.json)', 'Manage flags (integrations.json)')) ?>
        </a>
    <?php endif; ?>
</section>

<section class="ch-card ch-mb" aria-labelledby="portale-titel">
    <h2 class="ch-card__title" id="portale-titel">
        <?= icon('key') ?> <?= e(__t('Externe Portale', 'External portals')) ?>
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Direktsprünge in die Groupware-Suite und weitere externe Portale '
            . '(Base-URL aus Admin-Interface → Externe Services). Mitarbeiter mit '
            . 'LDAP-Konto melden sich mit denselben Zugangsdaten an; Postfächer '
            . 'laufen über den Nextcloud-Mail-Client. Jeder Link öffnet in einem '
            . 'neuen Fenster; die Sichtbarkeit ist rollenbasiert (RBAC).',
            'Direct links into the groupware suite and further external portals '
            . '(base URL from Admin Interface → External services). Staff with an '
            . 'LDAP account sign in with the same credentials; mailboxes run '
            . 'through the Nextcloud mail client. Every link opens in a new '
            . 'window; visibility is role-based (RBAC).'
        )) ?>
    </p>
    <?php if ($portale === []) : ?>
        <p class="ch-text-muted"><?= e(__t(
            'Keine Portale konfiguriert.',
            'No portals configured.'
        )) ?></p>
    <?php else : ?>
        <div class="ch-stack-inline" role="group" aria-label="<?= e(__t(
            'Externe Portale öffnen',
            'Open external portals'
        )) ?>">
            <?php foreach ($portale as $portal) : ?>
                <a class="ch-btn<?= $portal['key'] === 'nextcloud' ? ' ch-btn--primary' : '' ?>"
                   href="<?= e($portal['url']) ?>" target="_blank" rel="noopener noreferrer">
                    <?= icon($portal['icon']) ?> <?= e($portal['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <p class="ch-text-muted"><small>
        <?= e(__t(
            'SOPs, Schichtpläne & Handbücher (.md) liegen in Nextcloud unter',
            'SOPs, shift plans & manuals (.md) are stored in Nextcloud under'
        )) ?>
        <code>/Cinehaus/</code> (WebDAV-<?= e(__t(
            'Sync über',
            'sync via'
        )) ?> <code>includes/nextcloud_client.php</code>,
        API-<?= e(__t('Endpunkte', 'endpoints')) ?> <code>nc_dateien</code>/<code>nc_kalender</code>).
        <?= e(__t(
            'Weitere Portale: Eintrag in',
            'More portals: add an entry in'
        )) ?> <code>includes/externe_portale.php</code>.
    </small></p>
</section>
