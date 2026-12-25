<?php

/**
 * Partial: POS touch numpad (Rev. 97).
 * Keys: 0-9, ",", "00", "C", "Qty ×", "Cash Given / Change €", "Custom Price €".
 * Interaction lives in assets/js/pos_numpad.js (no prices computed here).
 */

declare(strict_types=1);
?>
<div class="ch-pos-numpad" aria-label="<?= e(__t('Ziffernblock', 'Numpad')) ?>">
    <input class="ch-pos-numpad__display" id="pos-numpad-display" type="text" inputmode="decimal"
           autocomplete="off" aria-label="<?= e(__t('Eingabe', 'Entry')) ?>" placeholder="0,00">
    <span class="ch-pos-numpad__status" id="pos-numpad-status" role="status"></span>
    <div class="ch-pos-numpad__grid">
        <?php foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '0', ',', '00'] as $numKey) : ?>
            <button type="button" class="ch-pos-numpad__key" data-numpad-key="<?= e($numKey) ?>">
                <?= e($numKey) ?>
            </button>
        <?php endforeach; ?>
        <button type="button" class="ch-pos-numpad__key" data-numpad-key="C"
                aria-label="<?= e(__t('Löschen', 'Clear')) ?>">C</button>
        <button type="button" class="ch-pos-numpad__key" data-numpad-key="qty"
                aria-label="<?= e(__t('Menge mal', 'Quantity times')) ?>">Qty ×</button>
        <button type="button" class="ch-pos-numpad__key ch-pos-numpad__key--wide ch-pos-numpad__key--accent"
                data-numpad-key="cash">
            <?= e(__t('Cash Given / Change €', 'Cash Given / Change €')) ?>
        </button>
        <button type="button" class="ch-pos-numpad__key ch-pos-numpad__key--wide" data-numpad-key="price">
            <?= e(__t('Custom Price €', 'Custom Price €')) ?>
        </button>
    </div>
</div>
