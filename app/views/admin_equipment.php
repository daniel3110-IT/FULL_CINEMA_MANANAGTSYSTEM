<?php

/**
 * Rev. 108+: View admin_equipment — equipment inventory.
 * @var array<int,array<string,mixed>> $equipment
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

if (empty($inAdminShell)) {
    echo ch_page_header(__t('Ausstattung', 'Equipment'));
}
?>
<div class="ch-container ch-stack">
    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Geräte', 'Equipment')) ?></h2>
        <?php if ($equipment === []): ?><p><?= e(__t('Keine Geräte.', 'No equipment.')) ?></p><?php else: ?>
            <table class="ch-table">
                <thead><tr><th>ID</th><th><?= e(__t('Name', 'Name')) ?></th><th><?= e(__t('Kategorie', 'Category')) ?></th>
                    <th><?= e(__t('Hersteller', 'Manufacturer')) ?></th><th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Nächste Prüfung', 'Next inspection')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($equipment as $e): ?>
                    <tr><td><?= (int)$e['equip_id'] ?></td><td><?= e((string)$e['name']) ?></td>
                        <td><?= e((string)$e['category']) ?></td><td><?= e((string)($e['manufacturer'] ?? '-')) ?></td>
                        <td><?= e((string)$e['status']) ?></td>
                        <td><?= e((string)($e['next_inspection'] ?? '-')) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
