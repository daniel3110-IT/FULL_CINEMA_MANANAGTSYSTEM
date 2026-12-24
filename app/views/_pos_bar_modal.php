<?php

/**
 * Partial: POS cash payment modal (Rev. 69 / Slice 1).
 * Client-side change preview only — the server (pos_zahlung_bar) stays the
 * source of truth for validation and change rounding.
 */

declare(strict_types=1);
?>
<div class="ch-modal" id="pos-bar-modal" hidden role="dialog" aria-modal="true" aria-labelledby="pos-bar-titel">
    <div class="ch-modal__dialog ch-pos-barmodal">
        <h2 class="ch-card__title" id="pos-bar-titel"><?= e(__t('Barzahlung', 'Cash payment')) ?></h2>
        <div class="ch-pos-barmodal__row ch-pos-barmodal__row--summe">
            <span><?= e(__t('Zu zahlen', 'Total due')) ?></span>
            <strong id="pos-bar-summe">— €</strong>
        </div>
        <div class="ch-pos-field">
            <label class="ch-pos-label" for="pos-gegeben"><?= e(__t('Gegeben (€)', 'Tendered (€)')) ?></label>
            <input class="ch-pos-input" id="pos-gegeben" name="gegeben" type="number" step="0.01" min="0"
                   inputmode="decimal" placeholder="0.00" autocomplete="off">
        </div>
        <div class="ch-pos-quickcash" role="group" aria-label="<?= e(__t('Schnellauswahl', 'Quick amounts')) ?>">
            <button class="ch-pos-btn ch-pos-btn--small" type="button" data-quick-cash="exact"><?= e(__t('Passend', 'Exact')) ?></button>
            <button class="ch-pos-btn ch-pos-btn--small" type="button" data-quick-cash="10">10 €</button>
            <button class="ch-pos-btn ch-pos-btn--small" type="button" data-quick-cash="20">20 €</button>
            <button class="ch-pos-btn ch-pos-btn--small" type="button" data-quick-cash="50">50 €</button>
            <button class="ch-pos-btn ch-pos-btn--small" type="button" data-quick-cash="100">100 €</button>
        </div>
        <div class="ch-pos-barmodal__row">
            <span><?= e(__t('Rückgeld', 'Change')) ?></span>
            <strong id="pos-bar-rueckgeld">— €</strong>
        </div>
        <p class="ch-pos-alert ch-pos-alert--error" id="pos-bar-warn" role="alert" hidden></p>
        <div class="ch-pos-barmodal__actions">
            <button class="ch-pos-btn ch-pos-btn--primary" type="button" id="pos-bar-submit">
                <?= e(__t('Zahlung abschließen', 'Complete payment')) ?>
            </button>
            <button class="ch-pos-btn" type="button" data-pos-close-modal><?= e(__t('Abbrechen', 'Cancel')) ?></button>
        </div>
    </div>
</div>
