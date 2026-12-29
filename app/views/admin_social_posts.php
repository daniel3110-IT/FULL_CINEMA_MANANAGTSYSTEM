<?php

/**
 * Rev. 108: View admin_social_posts — social composer + list (no A/B testing).
 * @var array<int,array<string,mixed>> $posts
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Social Media', 'Social Media')) . '</h1>';
}
$platforms = ['instagram_feed', 'instagram_story', 'instagram_reels', 'facebook_post', 'facebook_event', 'tiktok', 'youtube_shorts'];
$ratios = ['9:16', '1:1', '4:5', '16:9'];
?>
<div class="ch-container ch-stack">
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Neuer Post', 'New post')) ?></h2>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?><input type="hidden" name="aktion" value="create">
            <label><?= e(__t('Plattform', 'Platform')) ?>
                <select class="ch-input" name="platform">
                    <?php foreach ($platforms as $p): ?><option value="<?= e($p) ?>"><?= e($p) ?></option><?php endforeach; ?>
                </select></label>
            <label><?= e(__t('Caption', 'Caption')) ?>
                <textarea class="ch-input" name="caption" rows="3" required maxlength="2200"></textarea></label>
            <label>#Hashtags <input class="ch-input" type="text" name="hashtags" maxlength="500"></label>
            <label><?= e(__t('Medienpfad', 'Media path')) ?> <input class="ch-input" type="text" name="media_path"></label>
            <label><?= e(__t('Seitenverhältnis', 'Aspect ratio')) ?>
                <select class="ch-input" name="aspect_ratio">
                    <?php foreach ($ratios as $r): ?><option value="<?= e($r) ?>"><?= e($r) ?></option><?php endforeach; ?>
                </select></label>
            <label><?= e(__t('Geplant für', 'Scheduled for')) ?> <input class="ch-input" type="datetime-local" name="scheduled_at"></label>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        </form>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Posts', 'Posts')) ?></h2>
        <?php if ($posts === []): ?><p><?= e(__t('Keine Posts.', 'No posts.')) ?></p><?php else: ?>
            <table class="ch-table">
                <thead><tr><th>ID</th><th><?= e(__t('Plattform', 'Platform')) ?></th><th><?= e(__t('Caption', 'Caption')) ?></th>
                    <th><?= e(__t('Format', 'Format')) ?></th><th><?= e(__t('Status', 'Status')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($posts as $p): ?>
                    <tr><td><?= (int)$p['post_id'] ?></td><td><?= e((string)$p['platform']) ?></td>
                        <td><?= e(mb_substr((string)$p['caption'], 0, 60)) ?></td>
                        <td><?= e((string)($p['aspect_ratio'] ?? '-')) ?></td><td><?= e((string)$p['status']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
