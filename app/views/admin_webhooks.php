<?php

/**
 * View: admin_webhooks (Rev. 53, P2-1) — webhook retry queue + targets.
 * Variables come from the controller (app/controllers/admin_webhooks.php).
 */

declare(strict_types=1);
?>
<?php if (empty($inAdminShell)): ?>
    <h1 class="ch-title"><?= e(__t('Webhook-Queue', 'Webhook queue')) ?></h1>
<?php endif; ?>

<p class="ch-text-muted">
    <?= e(__t(
        'Fehlgeschlagene Zustellungen werden mit Backoff (5/15/45/120 Min.) '
            . 'erneut versucht – automatisch per dev_and_test/tes_seed/webhook_cron.php.',
        'Failed deliveries are retried with backoff (5/15/45/120 min) — automatically by dev_and_test/tes_seed/webhook_cron.php.'
    )) ?>
    <?php if ($letzterLauf !== ''): ?>
        <br><small><?= e(__t('Letzter Cron-Lauf', 'Last cron run')) ?>: <?= e($letzterLauf) ?></small>
    <?php endif; ?>
</p>

<?php foreach ($fehler as $f): ?>
    <div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div>
<?php endforeach; ?>
<?php if ($okMeldung !== ''): ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e($okMeldung) ?></div>
<?php endif; ?>

<?php // Rev. 100: actions card is now a collapsible accordion card too. ?>
<?php mc_accordion_start('webhooks-actions', __t('Aktionen', 'Actions'), '', 'key'); ?>
    <form method="post" style="display:inline">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="run_now">
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Fällige Einträge jetzt zustellen', 'Deliver due entries now')) ?>
        </button>
    </form>
    <?php $confirmClear = e(__t('Gesamte Queue leeren?', 'Clear the entire queue?')); ?>
    <form method="post" style="display:inline"
          onsubmit="return confirm('<?= $confirmClear ?>');">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="clear">
        <button class="ch-btn ch-btn--danger" type="submit"><?= e(__t('Queue leeren', 'Clear queue')) ?></button>
    </form>
<?php mc_accordion_end(); ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Warteschlange', 'Queue')) ?> (<?= count($queue) ?>)</h2>
    <?php if (empty($queue)): ?>
        <p class="ch-text-muted"><?= e(__t('Die Queue ist leer.', 'The queue is empty.')) ?></p>
    <?php else: ?>
        <table class="ch-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th><?= e(__t('Ziel-URL', 'Target URL')) ?></th>
                    <th>Event</th>
                    <th><?= e(__t('Versuche', 'Attempts')) ?></th>
                    <th><?= e(__t('Nächster Versuch', 'Next attempt')) ?></th>
                    <th><?= e(__t('Aktion', 'Action')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($queue as $q): ?>
                <tr>
                    <td><?= (int)$q['id'] ?></td>
                    <td><?= e((string)($q['url'] ?? ('Webhook #' . (int)$q['webhook_id']))) ?></td>
                    <td><?= e((string)$q['event']) ?></td>
                    <td><?= (int)$q['attempts'] ?></td>
                    <td><?= e((string)$q['next_attempt_at']) ?></td>
                    <td>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="retry">
                            <input type="hidden" name="queue_id" value="<?= (int)$q['id'] ?>">
                            <button class="ch-btn ch-btn--small" type="submit">
                                <?= e(__t('Sofort erneut', 'Retry now')) ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">
        <?= e(__t('Konfigurierte Webhook-Ziele', 'Configured webhook targets')) ?> (<?= count($ziele) ?>)
    </h2>
    <?php if (empty($ziele)): ?>
        <p class="ch-text-muted">
            <?= e(__t(
                'Keine Ziele konfiguriert (Admin-Interface → API & Sync).',
                'No targets configured (Admin Interface → API & Sync).'
            )) ?>
        </p>
    <?php else: ?>
        <table class="ch-table">
            <thead><tr><th>ID</th><th>URL</th><th><?= e(__t('Aktiv', 'Active')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($ziele as $w): ?>
                <tr>
                    <td><?= (int)$w['id'] ?></td>
                    <td><?= e((string)$w['url']) ?></td>
                    <td><?= (int)$w['is_active'] === 1 ? 'ja' : 'nein' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
