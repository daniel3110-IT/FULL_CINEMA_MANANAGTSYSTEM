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

/** Clean service tile: icon, title, 1-line description, status, action link. */
$svcTile = static function (array $entry): void {
    $url = (string)($entry['url'] ?? '');
    $online = trim($url) !== '';
    $desc = (string)($entry['desc'] ?? '');
    ?>
    <article class="svc-tile">
        <span class="svc-tile__head">
            <span class="svc-tile__icon" aria-hidden="true"><?= icon((string)$entry['icon']) ?></span>
            <span class="svc-tile__status<?= $online ? ' svc-tile__status--online' : '' ?>">
                <?= e($online ? __t('Online', 'Online') : __t('Nicht konfiguriert', 'Not configured')) ?>
            </span>
        </span>
        <h3 class="svc-tile__name"><?= e((string)$entry['label']) ?></h3>
        <?php if ($desc !== '') : ?><p class="svc-tile__desc"><?= e($desc) ?></p><?php endif; ?>
        <a class="ch-btn ch-btn--small svc-tile__action" href="<?= e($url) ?>"
           target="_blank" rel="noopener noreferrer">
            <?= e(__t('App öffnen', 'Open app')) ?> ↗
        </a>
    </article>
    <?php
};
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Services & Launcher', 'Services & launcher')) ?></h1>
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
            <article class="svc-tile">
                <span class="svc-tile__head">
                    <span class="svc-tile__icon" aria-hidden="true"><?= icon((string)$portal['icon']) ?></span>
                    <span class="svc-tile__status svc-tile__status--online"><?= e(__t('Online', 'Online')) ?></span>
                </span>
                <h3 class="svc-tile__name"><?= e((string)$portal['label']) ?></h3>
                <a class="ch-btn ch-btn--small svc-tile__action" href="<?= e((string)$portal['url']) ?>"
                   target="_blank" rel="noopener noreferrer">
                    <?= e(__t('App öffnen', 'Open app')) ?> ↗
                </a>
            </article>
        <?php endforeach; ?>
    </div>
<?php mc_accordion_end(); ?>
<?php endif; ?>
