<?php

/**
 * Rev. 108+: View admin_parking — parking occupancy + space list.
 * @var array<int,array<string,mixed>> $spaces
 * @var array<string,string> $occupancy
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

if (empty($inAdminShell)) {
    echo ch_page_header(__t('Parkplatzverwaltung', 'Parking Management'));
}
?>
<div class="ch-container ch-stack">
    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Belegung pro Zone', 'Occupancy per zone')) ?></h2>
        <?php if ($occupancy === []): ?><p><?= e(__t('Keine Parkdaten.', 'No parking data.')) ?></p><?php else: ?>
            <ul>
                <?php foreach ($occupancy as $zone => $ratio): ?>
                    <li><strong><?= e((string)$zone) ?></strong>: <?= e((string)$ratio) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Stellplätze', 'Spaces')) ?></h2>
        <?php if ($spaces === []): ?><p><?= e(__t('Keine Stellplätze.', 'No spaces.')) ?></p><?php else: ?>
            <table class="ch-table">
                <thead><tr><th><?= e(__t('Zone', 'Zone')) ?></th><th><?= e(__t('Nr.', 'No.')) ?></th>
                    <th><?= e(__t('Ebene', 'Level')) ?></th><th><?= e(__t('Typ', 'Type')) ?></th>
                    <th><?= e(__t('Belegt', 'Occupied')) ?></th></tr></thead>
                <tbody>
                <?php foreach (array_slice($spaces, 0, 200) as $s): ?>
                    <tr><td><?= e((string)$s['zone']) ?></td><td><?= e((string)$s['space_number']) ?></td>
                        <td><?= (int)$s['level'] ?></td><td><?= e((string)$s['space_type']) ?></td>
                        <td><?= ((int)$s['is_occupied'] === 1) ? '&#10003;' : '&ndash;' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
