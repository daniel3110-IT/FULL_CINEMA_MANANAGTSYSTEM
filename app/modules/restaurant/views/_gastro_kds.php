<?php

/**
 * Partial: admin_gastro_control — KDS-lite kitchen/bar display queue
 * (Rev. 120, F-035). Variables: $gastroOrders (gastro_control_kds_orders()),
 * $gastroInventory['items'], $gastroFloor.
 */

declare(strict_types=1);
?>
<section class="ch-card" data-gastro-panel="kds" hidden style="display:none">
    <h2 class="ch-card__title">
        <?= e(__t('Küchen-/Bar-Warteschlange (KDS)', 'Kitchen/bar display queue (KDS)')) ?>
    </h2>

    <form class="ch-form" id="gastro-kds-create">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="gastro-kds-item"><?= e(__t('Gericht', 'Dish')) ?></label>
                <select class="ch-input" id="gastro-kds-item" required>
                    <?php foreach ($gastroInventory['items'] as $inv) : ?>
                    <option value="<?= (int)$inv['id'] ?>"><?= e((string)$inv['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-kds-qty"><?= e(__t('Menge', 'Quantity')) ?></label>
                <input class="ch-input" id="gastro-kds-qty" type="number" min="1" max="99" value="1" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-kds-table"><?= e(__t('Tisch', 'Table')) ?></label>
                <select class="ch-input" id="gastro-kds-table">
                    <option value="0"><?= e(__t('Theke / Takeaway', 'Counter / takeaway')) ?></option>
                    <?php foreach ($gastroFloor as $t) : ?>
                    <option value="<?= (int)$t['table_id'] ?>"><?= e((string)$t['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Bestellung anlegen', 'Create order')) ?>
        </button>
    </form>

    <?php if ($gastroOrders === []) : ?>
        <p class="ch-text-muted">
            <?= e(__t('Keine Bestellungen in der Warteschlange.', 'No orders in the queue.')) ?>
        </p>
    <?php endif; ?>

    <div id="gastro-kds-board"
         style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:.75rem">
        <?php foreach ($gastroOrders as $order) : ?>
        <?php $isRush = !empty($order['is_rush']); ?>
        <article class="ch-card" data-order-id="<?= (int)$order['order_id'] ?>"
                 <?= $isRush ? 'style="border-left:3px solid var(--ch-color-error)"' : '' ?>>
            <h3 class="ch-card__title">
                <span class="ch-badge">#<?= (int)$order['order_id'] ?></span>
                <?= e((string)$order['table_label'] !== ''
                    ? (string)$order['table_label']
                    : __t('Theke', 'Counter')) ?>
                <span class="ch-badge <?= e(gastro_kds_badge_class((string)$order['status'])) ?>">
                    <?= e((string)$order['status_label']) ?>
                </span>
            </h3>
            <p class="ch-text-muted">
                <?= e(substr((string)$order['created_at'], 11, 5)) ?>
                · <?= e(number_format((float)$order['total_netto'], 2, ',', '.')) ?> €
                <span class="ch-badge <?= !empty($order['is_aging']) ? 'ch-badge--warn' : '' ?>">
                    ⏱ <?= e(gastro_format_elapsed((int)($order['elapsed_minutes'] ?? 0))) ?>
                </span>
                <?php if ($isRush) : ?>
                <span class="ch-badge ch-badge--warn">⚡ <?= e(__t('Eilig', 'Rush')) ?></span>
                <?php endif; ?>
            </p>
            <ul>
                <?php foreach ($order['items'] as $item) : ?>
                <li>
                    <?= (int)$item['qty'] ?>× <?= e((string)$item['name']) ?>
                    <?php if ((string)$item['note'] !== '') : ?>
                        <small class="ch-text-muted">(<?= e((string)$item['note']) ?>)</small>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <div>
                <?php if (!$isRush && in_array((string)$order['status'], ['new', 'preparing'], true)) : ?>
                <button class="ch-btn ch-btn--small" type="button"
                        data-kds-rush="<?= (int)$order['order_id'] ?>">
                    ⚡ <?= e(__t('Eilig', 'Rush')) ?>
                </button>
                <?php endif; ?>
                <?php foreach (gastro_kds_actions_for((string)$order['status']) as $action) : ?>
                <button class="ch-btn ch-btn--small" type="button"
                        data-kds-order="<?= (int)$order['order_id'] ?>"
                        data-kds-next="<?= e((string)$action['next']) ?>">
                    <?= e((string)$action['label']) ?>
                </button>
                <?php endforeach; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
