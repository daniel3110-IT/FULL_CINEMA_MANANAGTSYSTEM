<?php

/**
 * Partial: admin_gastro_control — inventory & costing master data
 * (Rev. 120, F-035). Variables: $gastroInventory (gastro_control_inventory()).
 */

declare(strict_types=1);
$gastroAlerts = is_array($gastroInventory['alerts'] ?? null) ? $gastroInventory['alerts'] : [];
$gastroStock = is_array($gastroInventory['stock'] ?? null) ? $gastroInventory['stock'] : [];
$gastroLowMargin = (int)($gastroInventory['low_margin_count'] ?? 0);
$gastroCanAdmin = function_exists('hat_recht') && hat_recht('gastro.admin');
?>
<section class="ch-card" data-gastro-panel="inventory" hidden style="display:none">
    <h2 class="ch-card__title">
        <?= e(__t('Inventar & Portionskosten', 'Inventory & portion costing')) ?>
        <?php if ($gastroLowMargin > 0) : ?>
        <span class="ch-badge ch-badge--warn">
            <?= $gastroLowMargin ?> <?= e(__t('Low-Margin', 'low margin')) ?>
        </span>
        <?php endif; ?>
    </h2>

    <?php if ($gastroAlerts !== []) : ?>
    <div class="ch-alert ch-alert--error" role="alert">
        <?= e(count($gastroAlerts)) ?> <?= e(__t(
            'Zutat(en) unter Mindestbestand — bitte nachbestellen.',
            'Ingredient(s) below minimum stock — please restock.'
        )) ?>
    </div>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Zutat', 'Ingredient')) ?></th>
                <th><?= e(__t('Bestand', 'Stock')) ?></th>
                <th><?= e(__t('Mindestbestand', 'Low threshold')) ?></th>
                <th><?= e(__t('Kritisch', 'Critical')) ?></th>
                <th><?= e(__t('Stufe', 'Severity')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($gastroAlerts as $al) : ?>
                <tr>
                    <td><?= e((string)$al['ingredient_name']) ?></td>
                    <td><?= e((string)$al['current_qty']) ?> <?= e((string)$al['unit']) ?></td>
                    <td><?= e((string)$al['threshold_low']) ?></td>
                    <td><?= e((string)$al['threshold_critical']) ?></td>
                    <td>
                        <span class="ch-badge <?= (string)($al['severity'] ?? 'low') === 'critical' ? 'ch-badge--warn' : 'ch-badge--lux' ?>">
                            <?= e((string)($al['severity'] ?? 'low')) ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if ($gastroStock !== []) : ?>
    <h3 class="ch-card__title"><?= e(__t('Bestandsübersicht', 'Stock overview')) ?></h3>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th><?= e(__t('Zutat', 'Ingredient')) ?></th>
                <th><?= e(__t('Bestand', 'Stock')) ?></th>
                <th><?= e(__t('Einheit', 'Unit')) ?></th>
                <th><?= e(__t('Mindestbestand', 'Low threshold')) ?></th>
                <th><?= e(__t('Kritisch', 'Critical')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($gastroStock as $st) : ?>
                <tr>
                    <td><?= e((string)$st['ingredient_name']) ?></td>
                    <td><?= e((string)$st['current_qty']) ?></td>
                    <td><?= e((string)$st['unit']) ?></td>
                    <td><?= e((string)$st['threshold_low']) ?></td>
                    <td><?= e((string)$st['threshold_critical']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr>
                <th>ID</th>
                <th><?= e(__t('Kategorie', 'Category')) ?></th>
                <th><?= e(__t('Gericht', 'Dish')) ?></th>
                <th><?= e(__t('Verkaufspreis', 'Sell price')) ?></th>
                <th><?= e(__t('Zutatenkosten', 'Ingredient cost')) ?></th>
                <th><?= e(__t('Rezept', 'Recipe')) ?></th>
                <th><?= e(__t('Marge', 'Margin')) ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($gastroInventory['items'] as $inv) : ?>
                <tr>
                    <td><?= (int)$inv['id'] ?></td>
                    <td><?= e((string)$inv['category']) ?></td>
                    <td><?= e((string)$inv['name']) ?></td>
                    <td><?= e(number_format((float)$inv['price'], 2, ',', '.')) ?> €</td>
                    <td><?= e(number_format((float)$inv['cost'], 2, ',', '.')) ?> €</td>
                    <td><?= (int)($inv['ingredient_count'] ?? 0) ?> <?= e(__t('Pos.', 'lines')) ?></td>
                    <td>
                        <?php if ($inv['margin'] !== null) : ?>
                            <?php $marginVal = (float)$inv['margin']; ?>
                            <span class="ch-badge <?= $marginVal >= 60 ? 'ch-badge--ok'
                                : ($marginVal >= 30 ? 'ch-badge--warn' : 'ch-badge--warn') ?>"
                                  <?= $marginVal < 30 ? 'style="border-color:var(--ch-color-error);color:var(--ch-color-error)"' : '' ?>>
                                <?= e((string)$inv['margin']) ?>%
                            </span>
                            <?php if (!empty($inv['margin_warning'])) : ?>
                            <span class="ch-badge ch-badge--warn"><?= e(__t('Low-Margin', 'low margin')) ?></span>
                            <?php endif; ?>
                        <?php else : ?>
                            <span class="ch-text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($gastroCanAdmin) : ?>
    <h3 class="ch-card__title"><?= e(__t('Rezeptposition pflegen', 'Maintain recipe line')) ?></h3>
    <form class="ch-form" id="gastro-recipe-form">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="gastro-recipe-item"><?= e(__t('Gericht', 'Dish')) ?></label>
                <select class="ch-input" id="gastro-recipe-item" required>
                    <?php foreach ($gastroInventory['items'] as $inv) : ?>
                    <option value="<?= (int)$inv['id'] ?>"><?= e((string)$inv['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-recipe-name"><?= e(__t('Zutat', 'Ingredient')) ?></label>
                <input class="ch-input" id="gastro-recipe-name" type="text" maxlength="120" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-recipe-qty"><?= e(__t('Menge', 'Quantity')) ?></label>
                <input class="ch-input" id="gastro-recipe-qty" type="text" inputmode="decimal" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-recipe-unit"><?= e(__t('Einheit', 'Unit')) ?></label>
                <input class="ch-input" id="gastro-recipe-unit" type="text" maxlength="20" value="g" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-recipe-cost"><?= e(__t('Kosten/Einheit (€)', 'Cost/unit (€)')) ?></label>
                <input class="ch-input" id="gastro-recipe-cost" type="text" inputmode="decimal" required>
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Rezeptposition speichern', 'Save recipe line')) ?>
        </button>
    </form>
    <h3 class="ch-card__title"><?= e(__t('Bestand pflegen', 'Maintain stock')) ?></h3>
    <form class="ch-form" id="gastro-stock-form">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="gastro-stock-name"><?= e(__t('Zutat', 'Ingredient')) ?></label>
                <input class="ch-input" id="gastro-stock-name" type="text" maxlength="120" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-stock-qty"><?= e(__t('Bestand', 'Stock')) ?></label>
                <input class="ch-input" id="gastro-stock-qty" type="text" inputmode="decimal" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-stock-unit"><?= e(__t('Einheit', 'Unit')) ?></label>
                <input class="ch-input" id="gastro-stock-unit" type="text" maxlength="20" value="g" required>
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-stock-low"><?= e(__t('Mindestbestand', 'Low threshold')) ?></label>
                <input class="ch-input" id="gastro-stock-low" type="text" inputmode="decimal" value="0">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="gastro-stock-crit"><?= e(__t('Kritisch', 'Critical')) ?></label>
                <input class="ch-input" id="gastro-stock-crit" type="text" inputmode="decimal" value="0">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Bestand speichern', 'Save stock')) ?>
        </button>
    </form>
    <?php endif; ?>
</section>

