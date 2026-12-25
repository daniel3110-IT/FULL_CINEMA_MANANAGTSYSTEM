<?php

/**
 * Partial: my_account — Shift Roster tab (Rev. 89).
 * Variables: $schichten (list of Schicht rows) from controllers/my_account.php.
 */

declare(strict_types=1);
?>
<section class="ch-card ch-mb" aria-labelledby="ess-dienstplan-title">
    <h2 class="ch-card__title" id="ess-dienstplan-title">
        <?= e(__t('Dienstplan / Schichtplan', 'Shift roster')) ?>
    </h2>
    <?php if ($schichten === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t(
                'Keine Schichten eingetragen. Die Planung erfolgt über das '
                . 'Management Center → Schichtplan.',
                'No shifts on file. Scheduling happens in the Management Center → '
                . 'Shift schedule.'
            )) ?>
        </p>
    <?php else : ?>
        <table class="sim-table">
            <thead>
            <tr>
                <th><?= e(__t('Beginn', 'Start')) ?></th>
                <th><?= e(__t('Ende', 'End')) ?></th>
                <th><?= e(__t('Bereich', 'Area')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th><?= e(__t('Notiz', 'Note')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($schichten as $schicht) : ?>
                <tr>
                    <td><?= e((string)($schicht['start_time'] ?? '')) ?></td>
                    <td><?= e((string)($schicht['end_time'] ?? '')) ?></td>
                    <td><?= e((string)($schicht['zone'] ?? 'kino')) ?></td>
                    <td><?= e((string)($schicht['status'] ?? 'geplant')) ?></td>
                    <td><?= e((string)($schicht['note'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
