<?php

/**
 * View: admin_launcher (Rev. 89; Rev. 95 accordion + tile cleanup) —
 * Management Center → Services & Launcher.
 * Variables: $launcherIntern / $launcherExtern (RBAC-filtered from
 * app/includes/service_launcher.php) and $ncPortale.
 *
 * Security (Rev. 95): raw SSO URLs and hand-off tokens are NEVER rendered as
 * visible text — the URL only lives in the action link's href attribute.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ui_accordion.php';

/** Clean service tile: icon, title, 1-line description, status, action link.
 *  Rev. 102 (Slice 2): level-2 collapsible card — individual collapse/expand
 *  toggle per tile (native <details>, state persisted by mc_accordion.js). */
$svcTile = static function (array $entry): void {
    $url = (string)($entry['url'] ?? '');
    $online = trim($url) !== '';
    $desc = (string)($entry['desc'] ?? '');
    $label = (string)$entry['label'];
    $tid = 'svc-' . substr(md5($url . '|' . $label), 0, 10);
    ?>
    <details class="svc-tile" data-mc-acc="<?= e($tid) ?>" open>
        <summary class="svc-tile__summary">
            <span class="svc-tile__head">
                <span class="svc-tile__icon" aria-hidden="true"><?= icon((string)$entry['icon']) ?></span>
                <span class="svc-tile__status<?= $online ? ' svc-tile__status--online' : '' ?>">
                    <?= e($online ? __t('Online', 'Online') : __t('Nicht konfiguriert', 'Not configured')) ?>
                </span>
            </span>
            <span class="svc-tile__name"><?= e($label) ?></span>
        </summary>
        <div class="svc-tile__body">
            <?php if ($desc !== '') : ?><p class="svc-tile__desc"><?= e($desc) ?></p><?php endif; ?>
            <a class="ch-btn ch-btn--small svc-tile__action" href="<?= e($url) ?>"
               target="_blank" rel="noopener noreferrer">
                <?= e(__t('App öffnen', 'Open app')) ?> ↗
            </a>
        </div>
    </details>
    <?php
};
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Services & Launcher', 'Services & launcher')) ?></h1>
<?php endif; ?>

<?php // Rev. 103: Admin Overview ("Admin-Übersicht") as the primary block of
      // Start & Übersicht for admin roles — system health, user/sync stats,
      // quick admin actions and service status cards (RBAC-gated). ?>
<?php if (!empty($adminUebersicht)) : ?>
    <?php require __DIR__ . '/_management_admin_overview.php'; ?>
<?php endif; ?>

<?php // Rev. 92/95: card-based launcher split into Internal Services / Apps,
      // External Systems & Portals and Nextcloud Apps (registry: service_launcher.php). ?>
<?php if ($launcherIntern === [] && $launcherExtern === [] && empty($ncPortale)) : ?>
<section class="ch-card ch-mb">
    <p class="ch-text-muted"><?= e(__t('Keine Dienste freigeschaltet.', 'No services unlocked.')) ?></p>
</section>
<?php endif; ?>

<?php if ($launcherIntern !== []) : ?>
<?php mc_accordion_start(
    'launcher-internal',
    __t('Interne Dienste & Apps', 'Internal services & apps'),
    count($launcherIntern) . ' ' . __t('Apps', 'apps'),
    'key'
); ?>
    <p class="ch-text-muted">
        <?= e(__t(
            'Die Split-Stack-Anwendungen des CineHouse-Systems – Anmeldung erfolgt '
            . 'für LDAP-Accounts automatisch per SSO.',
            'The CineHouse split-stack applications – LDAP accounts are signed in '
            . 'automatically via SSO.'
        )) ?>
    </p>
    <div class="svc-launcher">
        <?php foreach ($launcherIntern as $entry) : $svcTile($entry); endforeach; ?>
    </div>
<?php mc_accordion_end(); ?>
<?php endif; ?>

<?php if ($launcherExtern !== []) : ?>
<?php mc_accordion_start(
    'launcher-external',
    __t('Externe Systeme & Portale', 'External systems & portals'),
    count($launcherExtern) . ' ' . __t('Systeme', 'systems'),
    'key'
); ?>
    <div class="svc-launcher">
        <?php foreach ($launcherExtern as $entry) : $svcTile($entry); endforeach; ?>
    </div>
<?php mc_accordion_end(); ?>
<?php endif; ?>

<?php // Rev. 89/95: Management Center ↔ Nextcloud cross-links as an independent
      // collapsible card; visibility is role-based (externe_portale.php gates). ?>
<?php if (!empty($ncPortale)) : ?>
<?php mc_accordion_start(
    'launcher-nextcloud',
    __t('Nextcloud Apps (rollenbasiert)', 'Nextcloud apps (role-based)'),
    count($ncPortale) . ' ' . __t('Apps', 'apps'),
    'key'
); ?>
    <div class="svc-launcher">
        <?php foreach ($ncPortale as $portal) : ?>
            <?php $ncTid = 'svc-nc-' . substr(md5((string)$portal['url']), 0, 10); ?>
            <details class="svc-tile" data-mc-acc="<?= e($ncTid) ?>" open>
                <summary class="svc-tile__summary">
                    <span class="svc-tile__head">
                        <span class="svc-tile__icon" aria-hidden="true"><?= icon((string)$portal['icon']) ?></span>
                        <span class="svc-tile__status svc-tile__status--online"><?= e(__t('Online', 'Online')) ?></span>
                    </span>
                    <span class="svc-tile__name"><?= e((string)$portal['label']) ?></span>
                </summary>
                <div class="svc-tile__body">
                    <a class="ch-btn ch-btn--small svc-tile__action" href="<?= e((string)$portal['url']) ?>"
                       target="_blank" rel="noopener noreferrer">
                        <?= e(__t('App öffnen', 'Open app')) ?> ↗
                    </a>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
<?php mc_accordion_end(); ?>
<?php endif; ?>
