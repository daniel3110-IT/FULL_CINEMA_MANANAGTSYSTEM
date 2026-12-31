<?php

/**
 * Partial: admin_gastro_control — bar preorder pickup queue (Rev. 120, F-035).
 * Variables: $gastroPreorders (gastro_control_preorders()), $gastroBarActive.
 * Fail-safe: the bar integration is optional — when the bar module is inactive
 * this section renders a notice instead of touching bar tables.
 */

declare(strict_types=1);
?>
<section class="ch-card" data-gastro-panel="preorders" hidden style="display:none">
    <h2 class="ch-card__title">
        <?= e(__t('Bar-Abholung (Vorbestellungen)', 'Bar pickup (pre-orders)')) ?>
    </h2>

    <?php if (!$gastroBarActive) : ?>
        <p class="ch-text-muted">
            <?= e(__t(
                'Das Modul „Bar & Lounge“ ist deaktiviert — die Abholverwaltung ist nicht verfügbar.',
                'The "Bar & Lounge" module is deactivated — pickup management is unavailable.'
            )) ?>
        </p>
    <?php elseif ($gastroPreorders === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine Vorbestellungen.', 'No pre-orders.')) ?>
        </p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Abholcode', 'Pickup code')) ?></th>
                    <th><?= e(__t('Gast', 'Guest')) ?></th>
                    <th><?= e(__t('Vorstellung', 'Screening')) ?></th>
                    <th><?= e(__t('Abholung', 'Pickup')) ?></th>
                    <th><?= e(__t('Summe', 'Total')) ?></th>
                    <th><?= e(__t('Status', 'Status')) ?></th>
                    <th><?= e(__t('Aktionen', 'Actions')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($gastroPreorders as $pre) : ?>
                    <tr>
                        <td>
                            <span class="ch-badge ch-badge--lux">
                                <?= e(gastro_control_pickup_code((int)$pre['id'])) ?>
                            </span>
                        </td>
                        <td><?= e((string)$pre['guest_name']) ?></td>
                        <td>
                            <?= e((string)($pre['date'] ?? '—')) ?>
                            <?= e(substr((string)($pre['screening_time'] ?? ''), 0, 5)) ?>
                        </td>
                        <td><?= e((string)$pre['pickup_slot']) ?></td>
                        <td><?= e(number_format((float)$pre['total'], 2, ',', '.')) ?> €</td>
                        <td>
                            <span class="ch-badge"><?= e((string)$pre['status']) ?></span>
                            <?php if (!empty($pre['is_aging'])) : ?>
                            <span class="ch-badge ch-badge--warn">
                                ⏱ <?= e(gastro_format_elapsed((int)($pre['elapsed_minutes'] ?? 0))) ?>
                            </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_gastro_control')) ?>" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="preorder_status">
                                <input type="hidden" name="id" value="<?= (int)$pre['id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit" name="status" value="prepared">
                                    <?= e(__t('Vorbereitet', 'Prepared')) ?>
                                </button>
                                <button class="ch-btn ch-btn--small" type="submit" name="status" value="delivered">
                                    <?= e(__t('Ausgegeben', 'Delivered')) ?>
                                </button>
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"
                                        name="status" value="cancelled">
                                    <?= e(__t('Storno', 'Cancel')) ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
