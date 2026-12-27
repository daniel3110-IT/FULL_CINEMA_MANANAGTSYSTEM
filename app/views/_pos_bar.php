<?php

/**
 * Partial: POS station "Bar & Lounge" (Rev. 94) — visible ONLY for the Bar tab
 * (context-scoped rendering, data-pos-panel="bar").
 * Fast drink/cocktail tiles, open bar tabs and Bar-Vorbestellungen (pickup) queue.
 */

declare(strict_types=1);

// Rev. 99: the station sells the real catalogue — beverage rows come from the
// POS datasource ($snacks = pos_snacks_laden()) so prices and availability are
// server-side truth (the cart re-validates via snack_bestellung_pruefen()).
// Rev. 100: the Bar station now shows the COMPLETE "Snacks & Getränke"
// catalogue — drinks in the first section, food/snacks in a second section.
$posBarTiles = [];
$posBarSnacks = [];
foreach (($snacks ?? []) as $sn) {
    $snKat = (string)($sn['category'] ?? '');
    if (in_array($snKat, ['getraenk', 'bar_cocktail', 'bar_alkoholfrei'], true)) {
        $posBarTiles[] = $sn;
    } else {
        $posBarSnacks[] = $sn;
    }
}
?>
<div class="ch-pos-view ch-pos-station" id="pos-view-bar" data-pos-panel="bar" hidden>
    <h2 class="ch-pos-station__title"><?= e(__t('Bar & Lounge', 'Bar & Lounge')) ?></h2>

    <details class="ch-pos-bartiles" data-pos-acc="bar-drinks" open>
        <summary class="ch-pos-zone__name">
            <?= e(__t('Getränke', 'Drinks')) ?> <span class="ch-pos-chevron" aria-hidden="true">&#9662;</span>
        </summary>
        <?php if ($posBarTiles === []) : ?>
            <p class="ch-pos-sub"><?= e(__t(
                'Keine Getränke in der Datenbank.',
                'No drinks in the database.'
            )) ?></p>
        <?php else : ?>
            <?php foreach ($posBarTiles as $getraenk) : ?>
                <button type="button" class="ch-pos-bartile"
                        data-bar-item="<?= e((string)$getraenk['name']) ?>"
                        data-bar-kategorie="<?= e((string)($getraenk['category'] ?? '')) ?>"
                        data-snack-add="<?= (int)$getraenk['id'] ?>">
                    <span class="ch-pos-bartile__name"><?= e((string)$getraenk['name']) ?></span>
                    <span class="ch-pos-bartile__preis">
                        <?= number_format((float)$getraenk['price'], 2, ',', '.') ?> €
                    </span>
                </button>
            <?php endforeach; ?>
        <?php endif; ?>
    </details>

    <?php // Rev. 100: food/snack rows from the "Snacks & Getränke" catalogue. ?>
    <details class="ch-pos-bartiles" data-pos-acc="bar-snacks" open>
        <summary class="ch-pos-zone__name">
            <?= e(__t('Snacks & Speisen', 'Snacks & food')) ?>
            <span class="ch-pos-chevron" aria-hidden="true">&#9662;</span>
        </summary>
        <?php if ($posBarSnacks === []) : ?>
            <p class="ch-pos-sub"><?= e(__t(
                'Keine Snacks in der Datenbank.',
                'No snacks in the database.'
            )) ?></p>
        <?php else : ?>
            <?php foreach ($posBarSnacks as $snack) : ?>
                <button type="button" class="ch-pos-bartile"
                        data-bar-item="<?= e((string)$snack['name']) ?>"
                        data-bar-kategorie="<?= e((string)($snack['category'] ?? '')) ?>"
                        data-snack-add="<?= (int)$snack['id'] ?>">
                    <span class="ch-pos-bartile__name"><?= e((string)$snack['name']) ?></span>
                    <span class="ch-pos-bartile__preis">
                        <?= number_format((float)$snack['price'], 2, ',', '.') ?> €
                    </span>
                </button>
            <?php endforeach; ?>
        <?php endif; ?>
    </details>

    <details class="ch-pos-bartabs" data-pos-acc="bar-tabs">
        <summary class="ch-pos-zone__name">
            <?= e(__t('Offene Bar-Tabs', 'Open bar tabs')) ?>
            <span class="ch-pos-chevron" aria-hidden="true">&#9662;</span>
        </summary>
        <p class="ch-pos-sub"><?= e(__t(
            'Offene Tabs werden hier beim Anlegen eines Tab-Verkaufs angezeigt.',
            'Open tabs appear here when a tab sale is started.'
        )) ?></p>
    </details>

    <details class="ch-pos-preorders" data-pos-acc="bar-preorders">
        <summary class="ch-pos-zone__name">
            <?= e(__t('Bar-Vorbestellungen (Abholung)', 'Bar pre-orders (pickup)')) ?>
            <span class="ch-pos-chevron" aria-hidden="true">&#9662;</span>
        </summary>
        <?php // Rev. 84: the queue-free bar pre-orders list is rendered by the shared partial. ?>
        <?php require __DIR__ . '/_pos_bar_queue.php'; ?>
    </details>
</div>
