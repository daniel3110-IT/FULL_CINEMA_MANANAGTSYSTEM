<?php

/**
 * Partial: POS concessions view (Rev. 84 fix — split from admin_pos.php to
 * honour the 350-line cap; behaviour unchanged from Rev. 66/69).
 * Expects $snacks from controllers/admin_pos.php.
 */

declare(strict_types=1);

// Rev. 97: panel key parameter — "snacks" (default) or "restaurant" so the
// restaurant station reuses the exact same unified Gastronomie catalog.
$posSnackPanel = $posSnackPanel ?? 'snacks';
?>
            <div class="ch-pos-view" id="pos-view-snacks-<?= e((string)$posSnackPanel) ?>"
                 data-pos-panel="<?= e((string)$posSnackPanel) ?>" hidden>
                <?php if ($snacks === []) : ?>
                    <p class="ch-pos-sub">
                        <?= e(__t(
                            'Keine Snacks & Getränke in der Datenbank.',
                            'No snacks & drinks in the database.'
                        )) ?>
                    </p>
                <?php else : ?>
                    <?php
                    // Rev. 97: merged "Bar & Lounge" + "Snacks & Getränke" into ONE
                    // unified Gastronomie-Katalog with two filter groups:
                    // drinks (getraenk) and food (snacks, meals, sweets, ice cream …).
                    $snackKatLabels = [
                        'drinks' => __t('Drinks & Bar', 'Drinks & Bar'),
                        'food'   => __t('Snacks & Food', 'Snacks & Food'),
                    ];
                    $snackGruppen = ['drinks' => [], 'food' => []];
                    // Rev. 99: bar beverage categories join the "Drinks & Bar" group.
                    $drinkKats = ['getraenk', 'bar_cocktail', 'bar_alkoholfrei'];
                    foreach ($snacks as $sn) {
                        $kat = (string)($sn['category'] ?? 'snack');
                        $gruppe = in_array($kat, $drinkKats, true) ? 'drinks' : 'food';
                        $snackGruppen[$gruppe][] = $sn;
                    }
                    ?>
                    <?php // Rev. 97: toolbar (live search + chips) lives in the unified catalog
                          // header above the workspace (.ch-pos-catalog-head in admin_pos.php). ?>
                    <div class="ch-pos-snack-groups">
                        <?php foreach ($snackGruppen as $kat => $items) : ?>
                            <?php if ($items === []) { continue; } ?>
                            <details class="ch-pos-snack-group" data-snack-group="<?= e($kat) ?>"
                                     data-pos-acc="snacks-<?= e((string)$posSnackPanel) ?>-<?= e($kat) ?>" open>
                                <summary class="ch-pos-snack-group__title">
                                    <?= e($snackKatLabels[$kat]) ?>
                                    <span class="ch-pos-snack-group__count"><?= count($items) ?></span>
                                    <span class="ch-pos-chevron" aria-hidden="true">&#9662;</span>
                                </summary>
                                <div class="ch-pos-snack-grid">
                                    <?php foreach ($items as $sn) : ?>
                                        <?php
                                        $snName = (string)$sn['name']
                                            . ((string)($sn['size_label'] ?? '') !== ''
                                                ? ' (' . (string)$sn['size_label'] . ')' : '');
                                        $snSuche = mb_strtolower((string)$sn['name'] . ' '
                                            . (string)($sn['size_label'] ?? ''));
                                        ?>
                                        <div class="ch-pos-snack" data-snack-id="<?= (int)$sn['id'] ?>"
                                             data-snack-kat="<?= e($kat) ?>"
                                             data-snack-search="<?= e($snSuche) ?>">
                                            <span class="ch-pos-snack__name"><?= e((string)$sn['name']) ?></span>
                                            <span class="ch-pos-snack__meta">
                                                <?= e((string)($sn['size_label'] ?? '')) ?>
                                            </span>
                                            <span class="ch-pos-snack__bottom">
                                                <span class="ch-pos-snack__preis">
                                                    <?= number_format((float)$sn['price'], 2, ',', '.') ?> €
                                                </span>
                                                <button class="ch-pos-btn ch-pos-btn--small ch-pos-snack__add"
                                                        type="button"
                                                        data-snack-add="<?= (int)$sn['id'] ?>"
                                                        aria-label="<?= e(__t('Hinzufügen: ', 'Add: ') . $snName) ?>">
                                                    +
                                                </button>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>