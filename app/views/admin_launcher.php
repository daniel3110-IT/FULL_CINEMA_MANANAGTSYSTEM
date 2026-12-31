<?php

/**
 * View: admin_launcher (Rev. 89; Rev. 95 accordion + tile cleanup) —
 * Management Center → Services & Launcher.
 * Variables: $launcherIntern / $launcherExtern (RBAC-filtered from
 * app/includes/service_launcher.php; Rev. 114: no separate Nextcloud group).
 *
 * Security (Rev. 95): raw SSO URLs and hand-off tokens are NEVER rendered as
 * visible text — the URL only lives in the action link's href attribute.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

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
<?= ch_page_header(__t('Services & Launcher', 'Services & launcher')) ?>
<?php endif; ?>

<?php // Rev. 103: Admin Overview ("Admin-Übersicht") as the primary block of
      // Start & Übersicht for admin roles — system health, user/sync stats,
      // quick admin actions and service status cards (RBAC-gated). ?>
<?php if (!empty($adminUebersicht)) : ?>
    <?php require __DIR__ . '/_management_admin_overview.php'; ?>
<?php endif; ?>

<?php // Rev. 114 (follow-up): the separate "Neue Instanz starten" group was removed —
      // its two pairing-mode tiles live inside "Interne Dienste & Apps" now. ?>

<?php // Rev. 114: Section 2 – Registered & active devices (direct launch links + live status).
      // Always visible (client order: dauerhaft anzeigen, not only when devices exist). ?>
<?php mc_accordion_start(
    'launcher-registered-devices',
    __t('Registrierte & aktive Geräte', 'Registered & active devices'),
    count($registeredDevices) . ' ' . __t('Geräte', 'devices'),
    'key'
); ?>
    <?php if ($registeredDevices === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t(
                'Noch keine registrierten Geräte. Neue POS-/Display-Instanzen über „Neues POS-Terminal“ bzw. '
                . '„Neues Display“ starten und unter System & Infrastruktur → Geräte-Registrierung genehmigen.',
                'No registered devices yet. Start new POS/display instances via "New POS terminal" or '
                . '"New display" and approve them under System & Infrastructure → Device Registration.'
            )) ?>
        </p>
    <?php else : ?>
    <div class="svc-launcher">
        <?php foreach ($registeredDevices as $dev) :
            $devId = (string)$dev['id'];
            $devType = (string)$dev['device_type'];
            $devOnline = ($dev['online'] ?? false) === true;
            $devUrl = $devType === 'POS'
                ? seite('pos', ['device' => $devId])
                : seite('display', ['device' => $devId]);
            $devLabel = $devType === 'POS' ? 'pos' : 'disp';
            ?>
        <details class="svc-tile" open>
            <summary class="svc-tile__summary">
                <span class="svc-tile__head">
                    <span class="svc-tile__icon" aria-hidden="true">
                        <?= icon($devType === 'POS' ? 'ticket' : 'image') ?>
                    </span>
                    <span class="svc-tile__status<?= $devOnline ? ' svc-tile__status--online' : '' ?>">
                        <?= $devOnline ? e(__t('Online', 'Online')) : e(__t('Offline', 'Offline')) ?>
                    </span>
                </span>
                <span class="svc-tile__name">
                    <?= e((string)($dev['name'] ?? '') !== '' ? (string)$dev['name'] : $devId) ?>
                    <span class="ch-badge"><?= e($devId) ?></span>
                </span>
            </summary>
            <div class="svc-tile__body">
                <p class="svc-tile__desc">
                    <?= e($devType === 'POS' ? __t('POS-Terminal', 'POS terminal') : __t('Display', 'Display')) ?>
                    · <?= e(__t('Zuletzt gesehen', 'Last seen')) ?>:
                    <?= e((string)($dev['last_seen_at'] ?? '—')) ?>
                </p>
                <a class="ch-btn ch-btn--small svc-tile__action" target="_blank" rel="noopener noreferrer"
                   href="<?= e($devUrl) ?>">
                    <?= e(__t('Instanz starten', 'Launch instance')) ?> ↗
                </a>
            </div>
        </details>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php mc_accordion_end(); ?>

<?php // Rev. 92/95: card-based launcher split into Internal Services / Apps
      // and External Systems & Portals (registry: service_launcher.php). ?>
<?php mc_accordion_start(
    'launcher-internal',
    __t('Interne Dienste & Apps', 'Internal services & apps'),
    (count($launcherIntern) + 2) . ' ' . __t('Apps', 'apps'),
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
        <?php // Rev. 114: new instance tiles (pairing/registration mode) — formerly the
              // separate "Neue Instanz starten" group, now part of Internal services. ?>
        <details class="svc-tile" open>
            <summary class="svc-tile__summary">
                <span class="svc-tile__head">
                    <span class="svc-tile__icon" aria-hidden="true"><?= icon('ticket') ?></span>
                    <span class="svc-tile__status svc-tile__status--online">
                        <?= e(__t('Kopplungsmodus', 'Pairing mode')) ?>
                    </span>
                </span>
                <span class="svc-tile__name"><?= e(__t('Neues POS-Terminal', 'New POS terminal')) ?></span>
            </summary>
            <div class="svc-tile__body">
                <p class="svc-tile__desc">
                    <?= e(__t('Startet /pos im Registrierungsmodus.', 'Opens /pos in registration mode.')) ?>
                </p>
                <a class="ch-btn ch-btn--small svc-tile__action" target="_blank" rel="noopener noreferrer"
                   href="<?= e(seite('pos')) ?>">
                    <?= e(__t('POS-Instanz starten', 'Launch POS instance')) ?> ↗
                </a>
            </div>
        </details>
        <details class="svc-tile" open>
            <summary class="svc-tile__summary">
                <span class="svc-tile__head">
                    <span class="svc-tile__icon" aria-hidden="true"><?= icon('image') ?></span>
                    <span class="svc-tile__status svc-tile__status--online">
                        <?= e(__t('Kopplungsmodus', 'Pairing mode')) ?>
                    </span>
                </span>
                <span class="svc-tile__name"><?= e(__t('Neues Display', 'New display')) ?></span>
            </summary>
            <div class="svc-tile__body">
                <p class="svc-tile__desc">
                    <?= e(__t('Startet /display im Registrierungsmodus.', 'Opens /display in registration mode.')) ?>
                </p>
                <a class="ch-btn ch-btn--small svc-tile__action" target="_blank" rel="noopener noreferrer"
                   href="<?= e(seite('display')) ?>">
                    <?= e(__t('Display-Instanz starten', 'Launch display instance')) ?> ↗
                </a>
            </div>
        </details>
    </div>
<?php mc_accordion_end(); ?>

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

<?php // Rev. 114 (follow-up): the "Nextcloud Apps (rollenbasiert)" group was
      // removed on purpose — Nextcloud access lives ONLY in the external
      // systems & portals (Externe Systeme & Portale / admin_portale). ?>
