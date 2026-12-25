<?php

/**
 * Partial: POS station "Restaurant" (Rev. 94) — visible ONLY for the Restaurant
 * tab (context-scoped rendering, data-pos-panel="restaurant").
 * Interactive floor/table plan, menu categories, course firing, modifiers,
 * kitchen/bar routing, table transfer/merge and split-bill options.
 * Master data lives in the Management Center (admin_restaurant).
 */

declare(strict_types=1);

$posZonen = [
    'Foyer Lounge'   => [1, 2, 3, 4],
    'Terrasse'       => [5, 6, 7],
    'Cinema Dine-In' => [8, 9, 10, 11, 12],
];
$posTischStatus = [
    1 => 'frei', 2 => 'belegt', 3 => 'rechnung', 4 => 'frei',
    5 => 'frei', 6 => 'belegt', 7 => 'frei',
    8 => 'belegt', 9 => 'rechnung', 10 => 'frei', 11 => 'belegt', 12 => 'frei',
];
$posStatusLabel = [
    'frei'     => __t('Frei', 'Free'),
    'belegt'   => __t('Belegt', 'Occupied'),
    'rechnung' => __t('Rechnung angefordert', 'Bill requested'),
];
?>
<div class="ch-pos-view ch-pos-station" id="pos-view-restaurant" data-pos-panel="restaurant" hidden>
    <h2 class="ch-pos-station__title"><?= e(__t('Restaurant & Tischservice', 'Restaurant & table service')) ?></h2>
    <?php // Rev. 97: table selector — Table 1-12 vs. Counter direct sale. The
          // restaurant reuses the exact same unified Gastronomie catalog. ?>
    <div class="ch-pos-table-select">
        <label class="ch-pos-label" for="pos-table-select"><?= e(__t('Tisch / Verkauf', 'Table / sale')) ?></label>
        <select id="pos-table-select" class="ch-pos-input">
            <option value="counter"><?= e(__t('Counter – Direktverkauf', 'Counter – direct sale')) ?></option>
            <?php for ($tischNr = 1; $tischNr <= 12; $tischNr++) : ?>
                <option value="<?= $tischNr ?>"><?= e(__t('Tisch ', 'Table ') . $tischNr) ?></option>
            <?php endfor; ?>
        </select>
        <span class="ch-pos-sub"><?= e(__t(
            'Warenkorb nutzt denselben Gastronomie-Katalog wie der Kassenbereich.',
            'Cart uses the same gastronomy catalog as the box office.'
        )) ?></span>
    </div>

    <section class="ch-pos-floor" aria-label="<?= e(__t('Tischplan', 'Floor plan')) ?>">
        <?php foreach ($posZonen as $zone => $tische) : ?>
            <div class="ch-pos-zone">
                <h3 class="ch-pos-zone__name"><?= e($zone) ?></h3>
                <div class="ch-pos-tables">
                    <?php foreach ($tische as $tischNr) :
                        $status = $posTischStatus[$tischNr] ?? 'frei'; ?>
                        <button type="button"
                                class="ch-pos-table ch-pos-table--<?= e($status) ?>"
                                data-table="<?= (int)$tischNr ?>"
                                title="<?= e('Tisch ' . $tischNr . ' · ' . $posStatusLabel[$status]) ?>">
                            <span class="ch-pos-table__nr"><?= (int)$tischNr ?></span>
                            <small><?= e($posStatusLabel[$status]) ?></small>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="ch-pos-courses" aria-label="<?= e(__t('Gänge', 'Courses')) ?>">
        <h3 class="ch-pos-zone__name"><?= e(__t('Gang auslösen (Küche)', 'Fire course (kitchen)')) ?></h3>
        <button type="button" class="ch-pos-course" data-course="starter"><?= e(__t('Vorspeise', 'Starter')) ?></button>
        <button type="button" class="ch-pos-course" data-course="main"><?= e(__t('Hauptgang', 'Main')) ?></button>
        <button type="button" class="ch-pos-course" data-course="dessert"><?= e(__t('Dessert', 'Dessert')) ?></button>
    </section>

    <section class="ch-pos-split" aria-label="<?= e(__t('Rechnung teilen', 'Split bill')) ?>">
        <h3 class="ch-pos-zone__name"><?= e(__t('Split-Bill', 'Split bill')) ?></h3>
        <button type="button" class="ch-btn-ghost" data-split="item"><?= e(__t('Nach Position', 'By item')) ?></button>
        <button type="button" class="ch-btn-ghost" data-split="guest"><?= e(__t('Pro Gast', 'Per guest')) ?></button>
        <button type="button" class="ch-btn-ghost" data-split="equal"><?= e(__t('Gleich aufteilen', 'Equal split')) ?></button>
        <button type="button" class="ch-btn-ghost" data-table-transfer><?= e(__t('Tisch umbuchen / zusammenlegen', 'Transfer / merge table')) ?></button>
    </section>
</div>
<?php // Rev. 97: restaurant reuses the exact same unified Gastronomie catalog panel. ?>
<?php $posSnackPanel = 'restaurant'; require __DIR__ . '/_pos_snacks.php'; $posSnackPanel = null; ?>
