<?php

/**
 * Rev. 108: View admin_campaigns — campaign list + create form.
 * @var array<int,array<string,mixed>> $campaigns
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Kampagnen', 'Campaigns')) . '</h1>';
}
$channels = ['web', 'lobby', 'preshow', 'social', 'email', 'whatsapp', 'print'];
?>
<div class="ch-container ch-stack">
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Neue Kampagne', 'New campaign')) ?></h2>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?>
            <input type="hidden" name="aktion" value="create">
            <label><?= e(__t('Name', 'Name')) ?>
                <input class="ch-input" type="text" name="name" required maxlength="120"></label>
            <label><?= e(__t('Status', 'Status')) ?>
                <select class="ch-input" name="status">
                    <option value="draft">draft</option><option value="active">active</option>
                    <option value="paused">paused</option><option value="completed">completed</option>
                </select></label>
            <label><?= e(__t('Start', 'Start')) ?> <input class="ch-input" type="date" name="start_date"></label>
            <label><?= e(__t('Ende', 'End')) ?> <input class="ch-input" type="date" name="end_date"></label>
            <label><?= e(__t('Priorität', 'Priority')) ?> <input class="ch-input" type="number" name="priority" value="0"></label>
            <fieldset><legend><?= e(__t('Kanäle', 'Channels')) ?></legend>
                <?php foreach ($channels as $c): ?>
                    <label><input type="checkbox" name="channels[]" value="<?= e($c) ?>"> <?= e($c) ?></label>
                <?php endforeach; ?>
            </fieldset>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        </form>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Kampagnen', 'Campaigns')) ?></h2>
        <?php if ($campaigns === []): ?>
            <p><?= e(__t('Keine Kampagnen.', 'No campaigns.')) ?></p>
        <?php else: ?>
            <table class="ch-table">
                <thead><tr><th>ID</th><th><?= e(__t('Name', 'Name')) ?></th><th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Zeitraum', 'Period')) ?></th><th><?= e(__t('Prio', 'Prio')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($campaigns as $c): ?>
                    <tr>
                        <td><?= (int)$c['campaign_id'] ?></td>
                        <td><?= e((string)$c['name']) ?></td>
                        <td><?= e((string)$c['status']) ?></td>
                        <td><?= e((string)($c['start_date'] ?? '-')) ?> &ndash; <?= e((string)($c['end_date'] ?? '-')) ?></td>
                        <td><?= (int)$c['priority'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
