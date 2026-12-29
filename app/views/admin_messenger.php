<?php

/**
 * Rev. 108: View admin_messenger — WhatsApp-style broadcast composer.
 * @var array<int,array<string,mixed>> $broadcasts
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Messenger Broadcasts', 'Messenger Broadcasts')) . '</h1>';
}
?>
<div class="ch-container ch-stack">
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Neuer Broadcast', 'New broadcast')) ?></h2>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?><input type="hidden" name="aktion" value="create">
            <label><?= e(__t('Nachricht (max. 1000)', 'Message (max 1000)')) ?>
                <textarea class="ch-input" name="message_text" rows="3" required maxlength="1000"></textarea></label>
            <label><?= e(__t('Medienpfad', 'Media path')) ?> <input class="ch-input" type="text" name="media_path"></label>
            <label>Deep Link <input class="ch-input" type="text" name="deep_link" maxlength="255"></label>
            <label><?= e(__t('Geplant für', 'Scheduled for')) ?> <input class="ch-input" type="datetime-local" name="scheduled_at"></label>
            <label><input type="checkbox" name="opt_in_required" checked>
                <?= e(__t('Opt-in erforderlich (DSGVO)', 'Opt-in required (GDPR)')) ?></label>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        </form>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Broadcasts', 'Broadcasts')) ?></h2>
        <?php if ($broadcasts === []): ?><p><?= e(__t('Keine Broadcasts.', 'No broadcasts.')) ?></p><?php else: ?>
            <table class="ch-table">
                <thead><tr><th>ID</th><th><?= e(__t('Nachricht', 'Message')) ?></th><th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Gesendet', 'Sent')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($broadcasts as $b): ?>
                    <tr><td><?= (int)$b['broadcast_id'] ?></td>
                        <td><?= e(mb_substr((string)$b['message_text'], 0, 70)) ?></td>
                        <td><?= e((string)$b['status']) ?></td><td><?= (int)$b['sent_count'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
