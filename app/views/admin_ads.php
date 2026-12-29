<?php

/**
 * Rev. 108: View admin_ads — ad list + create form (multi-cinema assignment).
 * @var array<int,array<string,mixed>> $ads
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Anzeigen', 'Ads')) . '</h1>';
}
$channels = ['web', 'lobby', 'preshow', 'social', 'email', 'whatsapp', 'print'];
$types = ['poster', 'banner', 'commercial', 'social', 'email_template', 'print_template'];
?>
<div class="ch-container ch-stack">
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Neue Anzeige', 'New ad')) ?></h2>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?>
            <input type="hidden" name="aktion" value="create">
            <label><?= e(__t('Titel', 'Title')) ?> <input class="ch-input" type="text" name="title" required maxlength="120"></label>
            <label><?= e(__t('Typ', 'Type')) ?>
                <select class="ch-input" name="type">
                    <?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?>
                </select></label>
            <label><?= e(__t('Medienpfad', 'Media path')) ?>
                <input class="ch-input" type="text" name="media_path" placeholder="marketing/ads/web-banners/..." required></label>
            <label><?= e(__t('Kampagnen-ID (optional)', 'Campaign ID (optional)')) ?>
                <input class="ch-input" type="number" name="campaign_id"></label>
            <label><?= e(__t('Start', 'Start')) ?> <input class="ch-input" type="date" name="start_date"></label>
            <label><?= e(__t('Ende', 'End')) ?> <input class="ch-input" type="date" name="end_date"></label>
            <label><?= e(__t('Priorität', 'Priority')) ?> <input class="ch-input" type="number" name="priority" value="0"></label>
            <label><?= e(__t('Slot-Gewicht', 'Slot weight')) ?> <input class="ch-input" type="number" name="slot_weight" value="1" min="1"></label>
            <fieldset><legend><?= e(__t('Kanäle', 'Channels')) ?></legend>
                <?php foreach ($channels as $c): ?>
                    <label><input type="checkbox" name="channels[]" value="<?= e($c) ?>"> <?= e($c) ?></label>
                <?php endforeach; ?>
            </fieldset>
            <label><input type="checkbox" name="enabled" checked> <?= e(__t('Aktiv', 'Enabled')) ?></label>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        </form>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Anzeigen', 'Ads')) ?></h2>
        <?php if ($ads === []): ?>
            <p><?= e(__t('Keine Anzeigen.', 'No ads.')) ?></p>
        <?php else: ?>
            <table class="ch-table">
                <thead><tr><th>ID</th><th><?= e(__t('Titel', 'Title')) ?></th><th><?= e(__t('Typ', 'Type')) ?></th>
                    <th><?= e(__t('Kanäle', 'Channels')) ?></th><th><?= e(__t('Aktiv', 'Enabled')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($ads as $a): $ch = marketing_json_array($a['assign_channel'] ?? ''); ?>
                    <tr>
                        <td><?= (int)$a['ad_id'] ?></td>
                        <td><?= e((string)$a['title']) ?></td>
                        <td><?= e((string)$a['type']) ?></td>
                        <td><?= e(implode(', ', $ch)) ?></td>
                        <td><?= ((int)$a['enabled'] === 1) ? '&#10003;' : '&#10007;' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
