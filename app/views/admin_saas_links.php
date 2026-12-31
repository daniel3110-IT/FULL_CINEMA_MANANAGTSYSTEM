<?php

/**
 * View: admin_saas_links (Rev. 60B, T3.4) — Management-Interface card grid of
 * external systems visible for the current viewer. Variables from the controller.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit
?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Externe Systeme', 'External systems')) ?><?php
endif; ?>
<p class="ch-text-muted ch-mb">
    <?= e(__t('Zentrale Links zu externen Systemen (Nextcloud, Buchungssysteme …) – Sichtbarkeit nach Rolle/Gruppe.', 'Central links to external systems (Nextcloud, booking systems …) – visibility by role/group.')) ?>
</p>

<?php // Phase II S2-008 (F-119): data-backed summary status card. ?>
<?php
$saasAufloesbar = 0;
foreach ($links as $chLink) {
    if (($chLink['AufgeloesteUrl'] ?? null) !== null) {
        $saasAufloesbar++;
    }
}
$saasFlag = integration_source('nextcloud');
?>
<p class="ch-stack-inline ch-mb" role="status">
    <span class="ch-badge"><?= e(__t('Systeme', 'Systems')) ?>: <?= count($links) ?></span>
    <span class="ch-badge ch-badge--<?= $saasAufloesbar > 0 ? 'ok' : 'storniert' ?>">
        <?= e(__t('aufgelöst', 'resolved')) ?>: <?= $saasAufloesbar ?>/<?= count($links) ?></span>
    <span class="ch-badge ch-badge--<?= $saasFlag['enabled'] ? 'ok' : 'storniert' ?>">
        Nextcloud-Flag: <?= $saasFlag['enabled'] ? 'on' : 'off' ?> (<?= e($saasFlag['source']) ?>)</span>
</p>

<?php // Rev. 81: quick access — configure the URLs (mgmt) / open the portal registry (LDAP accounts). ?>
<?php if (!empty($darfExterneServices) || !empty($istLdapKonto)) : ?>
<p class="ch-stack-inline ch-mb">
    <?php if (!empty($darfExterneServices)) : ?>
        <a class="ch-btn" href="<?= e(seite('admin_nextcloud')) ?>">
            <?= icon('key') ?> <?= e(__t(
                'Externe Services konfigurieren',
                'Configure external services'
            )) ?></a>
    <?php endif; ?>
    <?php if (!empty($istLdapKonto)) : ?>
        <a class="ch-btn" href="<?= e(seite('admin_portale')) ?>">
            <?= icon('key') ?> <?= e(__t('Externe Portale öffnen', 'Open external portals')) ?></a>
    <?php endif; ?>
</p>
<?php endif; ?>

<?php if ($links === []) : ?>
    <div class="ch-empty">
        <span class="ch-empty__icon" aria-hidden="true"><?= icon('key') ?></span>
        <span class="ch-empty__titel"><?= e(__t('Keine externen Systeme für Ihre Rolle hinterlegt.', 'No external systems configured for your role.')) ?></span>
        <span class="ch-empty__text"><?= e(__t('Administratoren pflegen Links unter Admin-Interface → System & Einstellungen → Externe Links.', 'Administrators maintain links under Admin Interface → System & settings → External links.')) ?></span>
    </div>
<?php else : ?>
    <div class="ch-grid ch-grid--kpi">
        <?php foreach ($links as $l) : ?>
            <?php $url = $l['AufgeloesteUrl']; ?>
            <div class="ch-card">
                <h2 class="ch-card__title"><?= icon((string)($l['icon'] ?: 'info')) ?> <?= e((string)$l['name']) ?></h2>
                <?php if (trim((string)($l['description'] ?? '')) !== '') : ?>
                    <p class="ch-text-muted"><?= e((string)$l['description']) ?></p>
                <?php endif; ?>
                <?php if ($url !== null) : ?>
                    <a class="ch-btn ch-btn--primary" target="_blank" rel="noopener noreferrer" href="<?= e($url) ?>"><?= e(__t('Öffnen ↗', 'Open ↗')) ?></a>
                <?php else : ?>
                    <?php // Rev. 81: name the missing variable AND its Konfiguration fallback key. ?>
                    <?php $fehlendeVar = externer_link_variablen((string)($l['url_template'] ?? '')); ?>
                    <p class="ch-text-muted"><small>
                        <?= e(__t(
                            'Deaktiviert – Ziel-URL nicht aufgelöst.',
                            'Disabled – target URL not resolved.'
                        )) ?>
                        <?php if ($fehlendeVar !== []) : ?>
                            <?= e(__t('Variable', 'Variable')) ?>:
                            <?php foreach ($fehlendeVar as $fv) : ?>
                                <code><?= e($fv) ?></code>
                                <?= e(__t('oder Konfiguration', 'or configuration')) ?>
                                <code><?= e(strtolower($fv)) ?></code>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </small></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
