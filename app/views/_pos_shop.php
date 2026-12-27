<?php

/**
 * Partial: POS station "Shop & Event-Kasse" (Rev. 94 / Rev. 98) — visible ONLY
 * for the Shop & Event-Kasse tab (context-scoped rendering, data-pos-panel="shop").
 *
 * Rev. 98: DB-driven merchandise catalog (fanshop_items, 30 seeded products)
 * with live search (name or SKU/barcode), quantity inputs per card and a
 * server-validated counter sale — stock deduction, 19 % VAT breakdown and
 * fanshop_orders receipt logging live in includes/pos_shop.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/pos_shop.php';

$posShopItems = pos_shop_items();
$posEvents = [
    ['name' => 'Festival-Pass',     'typ' => 'pass'],
    ['name' => 'Kinotag-Ticket',    'typ' => 'pass'],
    ['name' => 'Gruppen-Event',     'typ' => 'event'],
];
?>
<div class="ch-pos-view ch-pos-station" id="pos-view-shop" data-pos-panel="shop" hidden>
    <h2 class="ch-pos-station__title"><?= e(__t('Shop & Event-Kasse', 'Shop & Event till')) ?></h2>

    <div class="ch-pos-scan">
        <label class="ch-visually-hidden" for="pos-sku"><?= e(__t('Barcode / SKU', 'Barcode / SKU')) ?></label>
        <input class="ch-pos-input" id="pos-sku" type="search"
               placeholder="<?= e(__t('Artikel, SKU oder Barcode suchen …', 'Search item, SKU or barcode …')) ?>"
               autocomplete="off" data-shop-pos-search>
    </div>

    <details class="ch-pos-shop-merch" data-pos-acc="shop-merch" open>
        <summary class="ch-pos-zone__name">
            <?= e(__t('Merchandise', 'Merchandise')) ?>
            <span class="ch-pos-chevron" aria-hidden="true">&#9662;</span>
        </summary>
    <?php if ($posShopItems === []) : ?>
        <p class="ch-pos-sub"><?= e(__t(
            'Keine Shop-Artikel in der Datenbank — bitte cli/seed_shop_products.php ausführen.',
            'No shop items in the database — please run cli/seed_shop_products.php.'
        )) ?></p>
    <?php else : ?>
        <form method="post" action="<?= e(seite('admin_pos')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="shop_verkauf">
            <section class="ch-pos-merch" aria-label="<?= e(__t('Merchandise', 'Merchandise')) ?>">
                <?php foreach ($posShopItems as $artikel) : ?>
                    <?php
                    $shopName  = (string)$artikel['name_de'];
                    $shopSuche = mb_strtolower($shopName . ' ' . (string)$artikel['sku']);
                    ?>
                    <article class="ch-pos-merchcard" data-shop-pos-card
                             data-shop-pos-search="<?= e($shopSuche) ?>">
                        <h3 class="ch-pos-merchcard__name"><?= e($shopName) ?></h3>
                        <p class="ch-pos-merchcard__variants">
                            <span class="ch-pos-snack__preis"><?= number_format((float)$artikel['price'], 2, ',', '.') ?> €</span>
                            <span class="ch-text-muted">
                                <?= e((string)$artikel['sku']) ?> ·
                                <?= e(__t('Bestand', 'Stock')) ?>: <?= (int)$artikel['stock'] ?>
                            </span>
                        </p>
                        <label class="ch-visually-hidden" for="pos-shop-qty-<?= (int)$artikel['item_id'] ?>">
                            <?= e(__t('Menge', 'Quantity')) ?>
                        </label>
                        <input class="ch-pos-input ch-pos-input--sm" id="pos-shop-qty-<?= (int)$artikel['item_id'] ?>"
                               type="number" name="shop_items[<?= (int)$artikel['item_id'] ?>]"
                               min="0" max="10" value="0" inputmode="numeric">
                    </article>
                <?php endforeach; ?>
            </section>
            <p>
                <button class="ch-btn-primary" type="submit">
                    <?= e(__t('Shop-Verkauf abschließen', 'Complete shop sale')) ?>
                </button>
                <span class="ch-text-muted"><small><?= e(__t(
                    'Preise inkl. 19 % MwSt. — Bestand wird abgebucht.',
                    'Prices incl. 19 % VAT — stock is deducted.'
                )) ?></small></span>
            </p>
        </form>
    <?php endif; ?>
    </details>

    <details class="ch-pos-events" data-pos-acc="shop-events" open>
        <summary class="ch-pos-zone__name">
            <?= e(__t('Event- & Festival-Pässe', 'Event & festival passes')) ?>
            <span class="ch-pos-chevron" aria-hidden="true">&#9662;</span>
        </summary>
        <?php foreach ($posEvents as $event) : ?>
            <button type="button" class="ch-pos-eventtile" data-event-pass="<?= e($event['typ']) ?>">
                <?= e($event['name']) ?>
            </button>
        <?php endforeach; ?>
    </details>
    <script>
    (function () {
        'use strict';
        var input = document.querySelector('[data-shop-pos-search]');
        var panel = document.getElementById('pos-view-shop');
        if (!input || !panel) { return; }
        input.addEventListener('input', function () {
            var term = input.value.trim().toLowerCase();
            Array.prototype.forEach.call(panel.querySelectorAll('[data-shop-pos-card]'), function (card) {
                var hay = (card.getAttribute('data-shop-pos-search') || '') + ' '
                    + ((card.textContent || '').toLowerCase());
                card.hidden = term !== '' && hay.indexOf(term) === -1;
            });
        });
    })();
    </script>
</div>
