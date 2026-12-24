<?php

/**
 * Partial: read-only bar pre-order pickup queue for the POS (Rev. 84 S3c).
 * Expects $posVorbestellungen from controllers/admin_pos.php. Handling
 * (prepared/delivered/cancelled) stays in ?seite=admin_bar — this list is
 * strictly read-only (approved plan item, previously deferred by the cap).
 */

declare(strict_types=1);
?>
    <details class="ch-pos-filmselect" id="pos-barqueue">
        <summary class="ch-pos-filmselect__toggle">
            <span><?= e(__t('Bar-Vorbestellungen (Abholung)', 'Bar pre-orders (pickup)')) ?>
                · <?= count($posVorbestellungen ?? []) ?></span>
        </summary>
        <?php if (($posVorbestellungen ?? []) === []) : ?>
            <p class="ch-pos-sub">
                <?= e(__t('Keine offenen Vorbestellungen.', 'No open pre-orders.')) ?>
            </p>
        <?php else : ?>
            <table class="ch-pos-table">
                <thead><tr>
                    <th>#</th>
                    <th><?= e(__t('Gast', 'Guest')) ?></th>
                    <th><?= e(__t('Abholung', 'Pickup')) ?></th>
                    <th><?= e(__t('Summe', 'Total')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($posVorbestellungen as $pre) : ?>
                    <tr>
                        <td><?= (int)$pre['ID_BarPreorder'] ?></td>
                        <td><?= e((string)$pre['GuestName']) ?></td>
                        <td><?= e((string)$pre['PickupSlot']) ?></td>
                        <td><?= e(number_format((float)$pre['Total'], 2, ',', '.')) ?> €</td>
                        <td><span class="ch-pos-chip"><?= e((string)$pre['Status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="ch-pos-sub">
                <a class="ch-pos-btn" href="<?= e(seite('admin_bar')) ?>">
                    <?= e(__t('In „Bar & Lounge“ bearbeiten', 'Handle in “Bar & Lounge”')) ?>
                </a>
            </p>
        <?php endif; ?>
    </details>
