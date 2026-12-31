<?php

/**
 * View: admin_containers (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_containers.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>
<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Container-Status', 'Container status')) ?>
<?php endif; ?>
<?php // Rev. 58: deprecated — no navigation entry anymore; route kept for compatibility. ?>
<div class="ch-alert ch-alert--info" role="status">
    <strong><?= e(__t('Veraltet (Rev. 58):', 'Deprecated (Rev. 58):')) ?></strong>
    <?= e(__t(
        'Diese Seite ist nicht mehr in der Navigation verlinkt und wird in einer späteren Revision entfernt.'
        . ' Container-Status prüfen Sie über das CINEHAUS Control Center oder per CLI.',
        'This page is no longer linked in the navigation and will be removed in a later revision.'
        . ' Check container status via the CINEHAUS Control Center or the CLI.'
    )) ?>
</div>
<div class="ch-panel-topbar">
    <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_panel')) ?>"><?= e(__t(
        '← Zurück zum Panel',
        '← Back to panel'
    )) ?></a>
    <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_containers')) ?>"><?= e(__t(
        '⟳ Status aktualisieren',
        '⟳ Refresh status'
    )) ?></a>
</div>

<?php if (!$devMode) : ?>
    <div class="ch-alert ch-alert--info" role="status">
        <?= e(__t(
            'Diese Seite ist für den Dev-/Simulationsbetrieb gedacht. In Produktion werden Container',
            'This page is intended for dev/simulation operation. In production, containers are'
        )) ?>
        <?= e(__t(
            'ausschließlich per CLI oder über das CINEHAUS Control Center verwaltet.',
            'managed exclusively via CLI or the CINEHAUS Control Center.'
        )) ?>
    </div>
<?php endif; ?>

<?php if (!$client->isConfigured()) : ?>
    <div class="ch-alert ch-alert--error">
        <strong><?= e(__t(
            'Nicht konfiguriert:',
            'Not configured:'
        )) ?></strong> <code>DOCKER_PROXY_TOKEN</code> <?= e(__t(
            'fehlt.',
            'is missing.'
        )) ?>
        <?= e(__t(
            'Der Lese-Proxy wird auf dem Host mit',
            'The read-only proxy is started on the host with'
        )) ?> <code>python3 dev_and_test/tools_dev/docker_proxy.py</code>
        <?= e(__t(
            'gestartet (Token:',
            'started (token:'
        )) ?> <code>dev_and_test/tools_dev/.docker_proxy_token</code>, <?= e(__t(
            'projektlokale',
            'project-local'
        )) ?>
        <code>.env</code>).
    </div>
<?php elseif (!$report['ok']) : ?>
    <div class="ch-alert ch-alert--error">
        <strong><?= e(__t('Control-Proxy nicht erreichbar.', 'Control proxy not reachable.')) ?></strong>
        <?= e((string)($report['error'] ?: __t('unbekannter Fehler', 'unknown error'))) ?> –
        <?= e(__t('Status wird als „Unknown“ angezeigt.', 'Status is shown as “Unknown”.')) ?>
    </div>
<?php endif; ?>

<div class="ch-table-scroll">
    <table class="ch-table">
        <thead>
        <tr><th><?= e(__t(
            'Dienst',
            'Service'
        )) ?></th><th>Status</th><th><?= e(__t(
            'Container / Detail',
            'Container / Detail'
        )) ?></th></tr>
        </thead>
        <tbody>
        <?php foreach ($ziele as $ziel) : ?>
            <?php
            $status = (string)($ziel['status'] ?? 'unknown');
            $badge = $status === 'running' ? 'ok' : 'storniert';
            ?>
            <tr>
                <td><strong><?= e((string)($ziel['label'] ?? $ziel['id'] ?? '?')) ?></strong></td>
                <td><span class="ch-badge ch-badge--<?= $badge ?>">
                        <?= e($statusLabel[$status] ?? $status) ?></span></td>
                <td>
                    <?php if (!empty($ziel['detail'])) : ?>
                        <div class="ch-text-muted"><small><?= e((string)$ziel['detail']) ?></small></div>
                    <?php endif; ?>
                    <?php foreach (($ziel['items'] ?? []) as $item) : ?>
                        <small><code><?= e((string)($item['name'] ?? '?')) ?></code> ·
                            <?= e((string)($item['state'] ?? 'unknown')) ?><?php
                            if (!empty($item['health'])) {
                                echo ' (' . e((string)$item['health']) . ')';
                            } ?></small><br>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($ziele === []) : ?>
            <tr><td colspan="3" class="ch-text-muted"><?= e(__t(
                'Keine Statusdaten – Proxy prüfen.',
                'No status data – check the proxy.'
            )) ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<p class="ch-text-muted"><small>
    <?= e(__t(
        'Nur Lesen: Hier gibt es bewusst keine Start-/Stop-/Löschen-Buttons.',
        'Read-only: deliberately no start/stop/delete buttons here.'
    )) ?>
    <?= e(__t('Container-Steuerung:', 'Container control:')) ?> <code>docker compose …</code>,
    <code>bash dev_and_test/simulations/simctl.sh start|stop …</code> <?= e(__t(
        'oder CINEHAUS Control Center.',
        'or CINEHAUS Control Center.'
    )) ?>
</small></p>
