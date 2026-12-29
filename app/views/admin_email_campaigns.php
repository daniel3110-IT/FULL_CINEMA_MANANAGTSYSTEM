<?php

/**
 * Rev. 108: View admin_email_campaigns — newsletter builder.
 * @var array<int,array<string,mixed>> $emails
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('E-Mail-Kampagnen', 'Email Campaigns')) . '</h1>';
}
?>
<div class="ch-container ch-stack">
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Neue E-Mail-Kampagne', 'New email campaign')) ?></h2>
        <p style="font-size:.8rem;opacity:.75">
            <?= e(__t('Platzhalter', 'Placeholders')) ?>:
            <code>{{cinema_name}}</code> <code>{{program_this_week}}</code>
            <code>{{voucher_code}}</code> <code>{{event_date}}</code>
        </p>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?><input type="hidden" name="aktion" value="create">
            <label><?= e(__t('Name', 'Name')) ?> <input class="ch-input" type="text" name="name" required maxlength="120"></label>
            <label><?= e(__t('Betreff', 'Subject')) ?> <input class="ch-input" type="text" name="subject_line" maxlength="200"></label>
            <label><?= e(__t('HTML-Body', 'HTML body')) ?>
                <textarea class="ch-input" name="body_template" rows="5"></textarea></label>
            <label><?= e(__t('Empfänger', 'Recipients')) ?>
                <select class="ch-input" name="segment">
                    <option value="all">all</option><option value="members">members</option>
                    <option value="opt_in">opt_in</option>
                </select></label>
            <label><?= e(__t('Geplant für', 'Scheduled for')) ?> <input class="ch-input" type="datetime-local" name="scheduled_at"></label>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        </form>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Kampagnen', 'Campaigns')) ?></h2>
        <?php if ($emails === []): ?><p><?= e(__t('Keine Kampagnen.', 'No campaigns.')) ?></p><?php else: ?>
            <table class="ch-table">
                <thead><tr><th>ID</th><th><?= e(__t('Name', 'Name')) ?></th><th><?= e(__t('Betreff', 'Subject')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th><th><?= e(__t('Gesendet', 'Sent')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($emails as $em): ?>
                    <tr><td><?= (int)$em['email_id'] ?></td><td><?= e((string)$em['name']) ?></td>
                        <td><?= e((string)($em['subject_line'] ?? '-')) ?></td><td><?= e((string)$em['status']) ?></td>
                        <td><?= (int)$em['sent_count'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
