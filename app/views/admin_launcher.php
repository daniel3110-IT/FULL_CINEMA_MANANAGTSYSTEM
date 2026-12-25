<?php

/**
 * View: admin_launcher (Rev. 89) — Management Center → Services & Launcher.
 * Variables: $launcherEntries (RBAC-filtered list from
 * app/includes/service_launcher.php via controllers/admin_launcher.php).
 */

declare(strict_types=1);
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Services & Launcher', 'Services & launcher')) ?></h1>
<?php endif; ?>

<section class="ch-card ch-mb" aria-labelledby="launcher-title">
    <h2 class="ch-card__title" id="launcher-title">
        <?= icon('key') ?> <?= e(__t('Services & Launcher', 'Services & launcher')) ?>
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Zentrale Sprungpunkte in alle verbundenen Dienste. Sichtbarkeit folgt '
            . 'dem RBAC: nur Dienste mit passendem Recht werden angezeigt; die '
            . 'Anmeldung läuft über OpenLDAP / Authentik SSO.',
            'Central deep-links into all connected services. Visibility follows '
            . 'RBAC: only services with a matching permission are shown; sign-in '
            . 'runs via OpenLDAP / Authentik SSO.'
        )) ?>
    </p>

    <?php if ($launcherEntries === []) : ?>
        <p class="ch-text-muted"><?= e(__t('Keine Dienste freigeschaltet.', 'No services unlocked.')) ?></p>
    <?php else : ?>
        <div class="svc-launcher">
            <?php foreach ($launcherEntries as $entry) : ?>
                <a class="svc-card" href="<?= e((string)$entry['url']) ?>"
                   target="_blank" rel="noopener noreferrer">
                    <span class="svc-card__name">
                        <?= icon((string)$entry['icon']) ?> <?= e((string)$entry['label']) ?>
                    </span>
                    <span class="svc-card__url"><?= e((string)$entry['url']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php // Rev. 89: Management Center ↔ Nextcloud cross-links — deep-links open in a
      // new window; visibility is role-based (externe_portale.php gates). ?>
<?php if (!empty($ncPortale)) : ?>
<section class="ch-card ch-mb" aria-labelledby="launcher-nc-title">
    <h2 class="ch-card__title" id="launcher-nc-title">
        <?= icon('key') ?>
        <?= e(__t('Nextcloud Apps (rollenbasiert)', 'Nextcloud apps (role-based)')) ?>
    </h2>
    <p class="ch-text-muted">
        <?= e(__t(
            'Direktsprünge in die Nextcloud-Groupware (Kalender/Plan, Mail, Tasks, '
            . 'Docs, Deck, Talk, Kontakte). Jeder Link öffnet in einem neuen Fenster; '
            . 'die Sichtbarkeit folgt der Rolle (RBAC) — mgmt sieht alle Einträge.',
            'Deep-links into the Nextcloud groupware (calendar/plan, mail, tasks, '
            . 'docs, deck, talk, contacts). Every link opens in a new window; '
            . 'visibility follows the role (RBAC) — mgmt sees all entries.'
        )) ?>
    </p>
    <div class="ch-stack-inline" role="group"
         aria-label="<?= e(__t('Nextcloud Apps öffnen', 'Open Nextcloud apps')) ?>">
        <?php foreach ($ncPortale as $portal) : ?>
            <?php // "nextcloud" opens as primary; all links open in a new window/tab. ?>
            <a class="ch-btn ch-btn--small<?= ($portal['key'] ?? '') === 'nextcloud' ? ' ch-btn--primary' : '' ?>"
               href="<?= e((string)$portal['url']) ?>" target="_blank" rel="noopener noreferrer">
                <?= icon((string)$portal['icon']) ?> <?= e((string)$portal['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
