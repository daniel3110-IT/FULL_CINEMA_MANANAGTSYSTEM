<?php

/**
 * Rev. 108: View admin_event_marketing — event marketing + Nextcloud linkage.
 * @var array<int,array<string,mixed>> $links
 * @var bool $ncEnabled
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Event-Marketing', 'Event Marketing')) . '</h1>';
}
$eventTypes = ['horror_night', 'halloween', 'classic', 'sneak_preview', 'cult_marathon', 'kids_matinee', 'premiere', 'special'];
?>
<div class="ch-container ch-stack">
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <p style="font-size:.8rem;opacity:.75">
        <?= e(__t('Nextcloud-Sync', 'Nextcloud sync')) ?>:
        <strong><?= $ncEnabled ? e(__t('aktiv', 'enabled')) : e(__t('inaktiv', 'disabled')) ?></strong>
    </p>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Event verknüpfen', 'Link event')) ?></h2>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?><input type="hidden" name="aktion" value="create">
            <label><?= e(__t('Event-Name', 'Event name')) ?> <input class="ch-input" type="text" name="event_name" required maxlength="120"></label>
            <label><?= e(__t('Event-Typ', 'Event type')) ?>
                <select class="ch-input" name="event_type">
                    <?php foreach ($eventTypes as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?>
                </select></label>
            <label><?= e(__t('Film-ID (optional)', 'Film ID (optional)')) ?> <input class="ch-input" type="number" name="film_id"></label>
            <label><?= e(__t('Vorführdatum', 'Screening date')) ?> <input class="ch-input" type="date" name="screening_date"></label>
            <label><?= e(__t('Kampagnen-ID (optional)', 'Campaign ID (optional)')) ?> <input class="ch-input" type="number" name="campaign_id"></label>
            <label><?= e(__t('Nextcloud-Ordnerpfad', 'Nextcloud folder path')) ?>
                <input class="ch-input" type="text" name="nextcloud_folder_path" placeholder="/Marketing/Events/2026/horror-night/"></label>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        </form>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Events', 'Events')) ?></h2>
        <?php if ($links === []): ?><p><?= e(__t('Keine Events.', 'No events.')) ?></p><?php else: ?>
            <table class="ch-table">
                <thead><tr><th>ID</th><th><?= e(__t('Name', 'Name')) ?></th><th><?= e(__t('Typ', 'Type')) ?></th>
                    <th><?= e(__t('Datum', 'Date')) ?></th><th><?= e(__t('Kampagne', 'Campaign')) ?></th>
                    <th>Nextcloud</th></tr></thead>
                <tbody>
                <?php foreach ($links as $l): ?>
                    <tr><td><?= (int)$l['link_id'] ?></td><td><?= e((string)$l['event_name']) ?></td>
                        <td><?= e((string)$l['event_type']) ?></td>
                        <td><?= e((string)($l['screening_date'] ?? '-')) ?></td>
                        <td><?= $l['campaign_id'] !== null ? (int)$l['campaign_id'] : '-' ?></td>
                        <td><?= !empty($l['nextcloud_folder_path']) ? e((string)$l['nextcloud_folder_path']) : '-' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
