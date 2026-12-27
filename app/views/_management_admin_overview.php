<?php

/**
 * Partial view: Admin Overview (Rev. 103) — rendered as the primary block on
 * Management Center → Start & Übersicht for admin roles.
 *
 * Input: $adminUebersicht = admin_overview_daten() (includes/admin_overview.php).
 * Shows: user/sync statistics, service status cards, quick admin actions.
 */

declare(strict_types=1);

if (empty($adminUebersicht) || !is_array($adminUebersicht)) {
    return;
}
$aoStats    = (array)($adminUebersicht['stats'] ?? []);
$aoServices = (array)($adminUebersicht['services'] ?? []);
$aoActions  = (array)($adminUebersicht['quick_actions'] ?? []);
$aoOnline   = count(array_filter($aoServices, static fn(array $s): bool => !empty($s['ok'])));
?>
<?php mc_accordion_start(
    'admin_overview',
    __t('Admin-Übersicht', 'Admin Overview'),
    __t('Systemstatus & Kennzahlen', 'System health & stats'),
    'menu',
    true,
    sprintf(
        '%s: %d · %s: %d/%d',
        __t('Benutzer', 'Users'),
        (int)($aoStats['users_total'] ?? 0),
        __t('Dienste online', 'Services online'),
        $aoOnline,
        count($aoServices)
    )
); ?>
    <div class="mc-kpis">
        <div class="ch-kpi mc-kpi">
            <span class="mc-kpi__kopf">
                <span class="mc-kpi__icon" aria-hidden="true"><?= icon('users') ?></span>
                <span class="mc-kpi__label"><?= e(__t('Benutzer gesamt', 'Total users')) ?></span>
            </span>
            <span class="mc-kpi__wert"><?= (int)($aoStats['users_total'] ?? 0) ?></span>
        </div>
        <div class="ch-kpi mc-kpi">
            <span class="mc-kpi__kopf">
                <span class="mc-kpi__icon" aria-hidden="true"><?= icon('users') ?></span>
                <span class="mc-kpi__label"><?= e(__t('Aktive Benutzer', 'Active users')) ?></span>
            </span>
            <span class="mc-kpi__wert"><?= (int)($aoStats['users_active'] ?? 0) ?></span>
        </div>
        <div class="ch-kpi mc-kpi">
            <span class="mc-kpi__kopf">
                <span class="mc-kpi__icon" aria-hidden="true"><?= icon('key') ?></span>
                <span class="mc-kpi__label"><?= e(__t('LDAP-Accounts', 'LDAP accounts')) ?></span>
            </span>
            <span class="mc-kpi__wert"><?= (int)($aoStats['users_ldap'] ?? 0) ?></span>
        </div>
        <div class="ch-kpi mc-kpi">
            <span class="mc-kpi__kopf">
                <span class="mc-kpi__icon" aria-hidden="true"><?= icon('users') ?></span>
                <span class="mc-kpi__label"><?= e(__t('Mitarbeiter (Staff)', 'Staff members')) ?></span>
            </span>
            <span class="mc-kpi__wert"><?= (int)($aoStats['users_staff'] ?? 0) ?></span>
        </div>
    </div>

    <?php if ($aoServices !== []) : ?>
    <h3 class="ch-subtitle"><?= e(__t('Dienststatus', 'Service status')) ?></h3>
    <div class="svc-launcher">
        <?php foreach ($aoServices as $svc) : ?>
        <div class="svc-tile svc-tile--compact<?= !empty($svc['ok']) ? ' svc-tile--online' : '' ?>">
            <span class="svc-tile__head">
                <span class="svc-tile__icon" aria-hidden="true"><?= icon((string)$svc['icon']) ?></span>
                <span class="svc-tile__status<?= !empty($svc['ok']) ? ' svc-tile__status--online' : '' ?>">
                    <?= e(__t((string)$svc['status'], (string)$svc['status'])) ?>
                </span>
            </span>
            <span class="svc-tile__name"><?= e((string)$svc['label']) ?></span>
            <?php if (!empty($svc['ok'])) : ?>
            <a class="ch-btn ch-btn--small svc-tile__action" href="<?= e((string)$svc['url']) ?>"
               target="_blank" rel="noopener noreferrer">
                <?= e(__t('Öffnen', 'Open')) ?> ↗
            </a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($aoActions !== []) : ?>
    <h3 class="ch-subtitle"><?= e(__t('Schnelle Admin-Aktionen', 'Quick admin actions')) ?></h3>
    <div class="mc-widgets">
        <?php foreach ($aoActions as $act) : ?>
        <a class="mc-widget" href="<?= e((string)$act['link']) ?>">
            <span class="mc-widget__icon" aria-hidden="true"><?= icon((string)$act['icon']) ?></span>
            <span class="mc-widget__label"><?= e((string)$act['label']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php mc_accordion_end(); ?>
