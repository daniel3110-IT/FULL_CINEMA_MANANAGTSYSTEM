<?php

/**
 * Partial: POS station "Self-Service Kiosk" (Rev. 94) — customer-facing lock
 * mode, visible ONLY for the Kiosk tab (data-pos-panel="kiosk"). Simplified,
 * high-contrast customer touch flow with zero staff buttons, zero drawer /
 * register controls and a PIN-protected staff exit trigger.
 */

declare(strict_types=1);
?>
<div class="ch-pos-view ch-pos-station ch-pos-kiosk" id="pos-view-kiosk" data-pos-panel="kiosk" hidden>
    <h2 class="ch-pos-station__title"><?= e(__t('Self-Service Kiosk', 'Self-service kiosk')) ?></h2>
    <p class="ch-pos-sub"><?= e(__t(
        'Kunden-Bedienung: Tickets kaufen, Reservierung abholen, Snacks & Essen bestellen.',
        'Customer flow: buy tickets, pick up a reservation, order snacks & food.'
    )) ?></p>

    <div class="ch-pos-kiosk__flow">
        <button type="button" class="ch-pos-kiosk__action" data-kiosk-flow="ticket">
            <span class="ch-pos-kiosk__icon" aria-hidden="true"><?= icon('ticket') ?></span>
            <?= e(__t('Tickets kaufen', 'Buy tickets')) ?>
        </button>
        <button type="button" class="ch-pos-kiosk__action" data-kiosk-flow="pickup">
            <span class="ch-pos-kiosk__icon" aria-hidden="true"><?= icon('seat') ?></span>
            <?= e(__t('Reservierung abholen', 'Pick up reservation')) ?>
        </button>
        <button type="button" class="ch-pos-kiosk__action" data-kiosk-flow="order">
            <span class="ch-pos-kiosk__icon" aria-hidden="true"><?= icon('popcorn') ?></span>
            <?= e(__t('Snacks / Essen bestellen', 'Order snacks / food')) ?>
        </button>
    </div>

    <?php // Rev. 94: PIN-protected staff exit trigger (never a plain exit link). ?>
    <details class="ch-pos-kiosk__exit">
        <summary class="ch-btn-ghost"><?= e(__t('Mitarbeiter-Zugang', 'Staff access')) ?></summary>
        <form class="ch-pos-kiosk__pin" method="post" action="<?= e(seite('admin_pos')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="kiosk_verlassen">
            <label class="ch-label" for="pos-kiosk-pin"><?= e(__t('Mitarbeiter-PIN', 'Staff PIN')) ?></label>
            <input class="ch-pos-input" id="pos-kiosk-pin" name="kiosk_pin" type="password"
                   inputmode="numeric" maxlength="8" required autocomplete="off">
            <button class="ch-btn-primary" type="submit"><?= e(__t('Kiosk beenden', 'Exit kiosk')) ?></button>
        </form>
    </details>
</div>
