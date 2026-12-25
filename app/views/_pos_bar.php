<?php

/**
 * Partial: POS station "Bar & Lounge" (Rev. 94) — visible ONLY for the Bar tab
 * (context-scoped rendering, data-pos-panel="bar").
 * Fast drink/cocktail tiles, open bar tabs and Bar-Vorbestellungen (pickup) queue.
 */

declare(strict_types=1);

$posBarTiles = [
    ['name' => 'Espresso',        'kategorie' => 'kaffee'],
    ['name' => 'Cappuccino',      'kategorie' => 'kaffee'],
    ['name' => 'Cola 0,5',        'kategorie' => 'soft'],
    ['name' => 'Mineralwasser',   'kategorie' => 'soft'],
    ['name' => 'Bier vom Fass',   'kategorie' => 'bier'],
    ['name' => 'Weißwein 0,2',    'kategorie' => 'wein'],
    ['name' => 'Rotwein 0,2',     'kategorie' => 'wein'],
    ['name' => 'Aperol Spritz',   'kategorie' => 'cocktail'],
    ['name' => 'Gin Tonic',       'kategorie' => 'cocktail'],
    ['name' => 'Alcohol-free Spritz', 'kategorie' => 'cocktail'],
];
?>
<div class="ch-pos-view ch-pos-station" id="pos-view-bar" data-pos-panel="bar" hidden>
    <h2 class="ch-pos-station__title"><?= e(__t('Bar & Lounge', 'Bar & Lounge')) ?></h2>

    <section class="ch-pos-bartiles" aria-label="<?= e(__t('Getränke', 'Drinks')) ?>">
        <?php foreach ($posBarTiles as $getraenk) : ?>
            <button type="button" class="ch-pos-bartile"
                    data-bar-item="<?= e($getraenk['name']) ?>"
                    data-bar-kategorie="<?= e($getraenk['kategorie']) ?>">
                <?= e($getraenk['name']) ?>
            </button>
        <?php endforeach; ?>
    </section>

    <section class="ch-pos-bartabs" aria-label="<?= e(__t('Offene Tabs', 'Open tabs')) ?>">
        <h3 class="ch-pos-zone__name"><?= e(__t('Offene Bar-Tabs', 'Open bar tabs')) ?></h3>
        <p class="ch-pos-sub"><?= e(__t(
            'Offene Tabs werden hier beim Anlegen eines Tab-Verkaufs angezeigt.',
            'Open tabs appear here when a tab sale is started.'
        )) ?></p>
    </section>

    <section class="ch-pos-preorders" aria-label="<?= e(__t('Bar-Vorbestellungen', 'Bar pre-orders')) ?>">
        <h3 class="ch-pos-zone__name"><?= e(__t('Bar-Vorbestellungen (Abholung)', 'Bar pre-orders (pickup)')) ?></h3>
        <?php // Rev. 84: the queue-free bar pre-orders list is rendered by the shared partial. ?>
        <?php require __DIR__ . '/_pos_bar_queue.php'; ?>
    </section>
</div>
