<?php

/**
 * Partial: _timetracking_profile (Rev. 73) — time tracking block for one employee.
 * Embedded in the staff directory (admin_employees). Pure output.
 * Expects: $ztUserId (int), $ztOffen (?array), $ztEintraege (list<array>),
 *          $ztWochenStunden (float), $ztName (string).
 */

declare(strict_types=1);

$ztFmt = static fn(?string $v): string => !empty($v)
    ? date('d.m.Y H:i', (int)strtotime($v)) : '–';
?>
<details class="ch-card ch-mb">
    <summary class="ch-card__title">
        <?= e(__t('Zeiterfassung', 'Time tracking')) ?> — <?= e($ztName) ?>
        <?php if ($ztOffen !== null) : ?>
            · <em><?= e(__t('läuft seit', 'running since')) ?> <?= e($ztFmt((string)$ztOffen['GestartetAm'])) ?></em>
        <?php endif; ?>
        · <?= number_format((float)$ztWochenStunden, 2, ',', '.') ?> h <?= e(__t('diese Woche', 'this week')) ?>
    </summary>
    <div class="ch-actionbar ch-mb">
        <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_time_tracking') . '&user_id=' . (int)$ztUserId) ?>">
            <?= e(__t('In der Zeiterfassung öffnen', 'Open in time tracking')) ?>
        </a>
    </div>
    <?php if ($ztEintraege === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine Einträge in den letzten 7 Tagen.', 'No entries in the last 7 days.')) ?>
        </p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Beginn', 'Start')) ?></th>
                    <th><?= e(__t('Ende', 'End')) ?></th>
                    <th><?= e(__t('Pause', 'Break')) ?></th>
                    <th><?= e(__t('Netto', 'Net')) ?></th>
                    <th><?= e(__t('Projekt', 'Project')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($ztEintraege as $ze) : ?>
                    <tr>
                        <td><?= e($ztFmt((string)$ze['GestartetAm'])) ?></td>
                        <td><?= !empty($ze['BeendetAm'])
                            ? e($ztFmt((string)$ze['BeendetAm']))
                            : '<em>' . e(__t('läuft', 'running')) . '</em>' ?></td>
                        <td><?= number_format(((int)($ze['PauseSekunden'] ?? 0)) / 60, 0, ',', '.') ?> min</td>
                        <td><strong><?= number_format(time_tracking_net_hours($ze), 2, ',', '.') ?> h</strong></td>
                        <td><?= e((string)($ze['Projekt'] ?? '–')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</details>
