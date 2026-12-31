<?php

/**
 * View: admin_gastro_control (Rev. 120, F-035) — Gastronomie Management
 * Control Center. Variables from controllers/gastro_control.php:
 * $gastroFloor, $gastroOrders, $gastroInventory, $gastroPreorders,
 * $gastroBarActive, $gastroMenuNames, $gastroOk, $gastroFehler, $inAdminShell.
 */

declare(strict_types=1);
require_once __DIR__ . '/../../../core/ui/page_anatomy.php';

if (empty($inAdminShell)) {
    echo ch_page_header(__t('Gastronomie Steuerung', 'Gastronomy control'));
}
echo ch_page_feedback([], implode(' ', $gastroFehler), $gastroOk);
?>
<div class="gastro-control" id="gastro-control"
     data-kds-url="<?= e(seite('gastro_kds_api')) ?>"
     data-inventory-url="<?= e(seite('gastro_inventory_api')) ?>"
     data-handoff-url="<?= e(seite('gastro_pos_handoff_api')) ?>"
     data-csrf="<?= e(csrf_token()) ?>">

    <nav class="ch-tabs" role="tablist"
         aria-label="<?= e(__t('Gastronomie-Bereiche', 'Gastronomy sections')) ?>">
        <button class="ch-tab ch-tab--active" type="button" role="tab" data-gastro-tab="floor">
            <?= e(__t('Tische & Belegung', 'Tables & floor')) ?>
        </button>
        <button class="ch-tab" type="button" role="tab" data-gastro-tab="kds">
            <?= e(__t('KDS-Warteschlange', 'KDS queue')) ?>
        </button>
        <button class="ch-tab" type="button" role="tab" data-gastro-tab="inventory">
            <?= e(__t('Inventar & Kosten', 'Inventory & costing')) ?>
        </button>
        <button class="ch-tab" type="button" role="tab" data-gastro-tab="preorders">
            <?= e(__t('Bar-Abholung', 'Bar pickup')) ?>
        </button>
    </nav>

    <?php require __DIR__ . '/_gastro_floor.php'; ?>
    <?php require __DIR__ . '/_gastro_kds.php'; ?>
    <?php require __DIR__ . '/_gastro_inventory.php'; ?>
    <?php require __DIR__ . '/_gastro_preorders.php'; ?>
</div>

<?php require __DIR__ . '/_gastro_script.php'; ?>
