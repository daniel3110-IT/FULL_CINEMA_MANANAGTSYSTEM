<?php

/**
 * Rev. 108+: View admin_maintenance — maintenance task list + create form.
 * @var array<int,array<string,mixed>> $tasks
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Wartung', 'Maintenance')) . '</h1>';
}
$cats = ['cleaning', 'hvac', 'electrical', 'plumbing', 'projector', 'it_network', 'fire_safety', 'elevator', 'escalator', 'parking_equipment', 'landscape', 'general'];
?>
<div class="ch-container ch-stack">
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Neue Aufgabe', 'New task')) ?></h2>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?><input type="hidden" name="aktion" value="create">
            <label><?= e(__t('Titel', 'Title')) ?> <input class="ch-input" type="text" name="title" required maxlength="120"></label>
            <label><?= e(__t('Kategorie', 'Category')) ?>
                <select class="ch-input" name="category">
                    <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?>
                </select></label>
            <label><?= e(__t('Priorität', 'Priority')) ?>
                <select class="ch-input" name="priority">
                    <option value="medium">medium</option><option value="low">low</option>
                    <option value="high">high</option><option value="urgent">urgent</option>
                </select></label>
            <label><?= e(__t('Datum', 'Date')) ?> <input class="ch-input" type="date" name="scheduled_date"></label>
            <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
        </form>
    </section>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Aufgaben', 'Tasks')) ?></h2>
        <?php if ($tasks === []): ?><p><?= e(__t('Keine Aufgaben.', 'No tasks.')) ?></p><?php else: ?>
            <table class="ch-table">
                <thead><tr><th>ID</th><th><?= e(__t('Titel', 'Title')) ?></th><th><?= e(__t('Kategorie', 'Category')) ?></th>
                    <th><?= e(__t('Priorität', 'Priority')) ?></th><th><?= e(__t('Status', 'Status')) ?></th><th><?= e(__t('Datum', 'Date')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($tasks as $t): ?>
                    <tr><td><?= (int)$t['task_id'] ?></td><td><?= e((string)$t['title']) ?></td>
                        <td><?= e((string)$t['category']) ?></td><td><?= e((string)$t['priority']) ?></td>
                        <td><?= e((string)$t['status']) ?></td><td><?= e((string)($t['scheduled_date'] ?? '-')) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
