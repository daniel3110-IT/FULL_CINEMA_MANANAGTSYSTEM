<?php

/**
 * Partial: POS concessions view (Rev. 84 fix — split from admin_pos.php to
 * honour the 350-line cap; behaviour unchanged from Rev. 66/69).
 * Expects $snacks from controllers/admin_pos.php.
 */

declare(strict_types=1);
?>
            <div class="ch-pos-view" id="pos-view-snacks" hidden>
                <?php if ($snacks === []) : ?>
                    <p class="ch-pos-sub">
                        <?= e(__t(
                            'Keine Snacks & Getränke in der Datenbank.',
                            'No snacks & drinks in the database.'
                        )) ?>
                    </p>
                <?php else : ?>
                    <?php
                    // Rev. 66: concessions grouped by Snack.Kategorie + quick filter/search.
                    $snackKatLabels = [
                        'getraenk' => __t('Getränke', 'Drinks'),
                        'snack'    => __t('Snacks', 'Snacks'),
                        'essen'    => __t('Speisen', 'Food'),
                        'suesse'   => __t('Süßes', 'Sweets'),
                        'eis'      => __t('Eis', 'Ice cream'),
                        'menue'    => __t('Menüs', 'Menus'),
                        'special'  => __t('Specials', 'Specials'),
                    ];
                    $snackKatOrder = array_keys($snackKatLabels);
                    $snackGruppen = [];
                    foreach ($snacks as $sn) {
                        $kat = (string)($sn['category'] ?? 'snack');
                        if (!isset($snackKatLabels[$kat])) {
                            $snackKatLabels[$kat] = ucfirst($kat);
                        }
                        $snackGruppen[$kat][] = $sn;
                    }
                    uksort($snackGruppen, static function (string $a, string $b) use ($snackKatOrder): int {
                        $ia = array_search($a, $snackKatOrder, true);
                        $ib = array_search($b, $snackKatOrder, true);
                        return ($ia === false ? PHP_INT_MAX : $ia) <=> ($ib === false ? PHP_INT_MAX : $ib);
                    });
                    ?>
                    <div class="ch-pos-snack-toolbar">
                        <input class="ch-pos-input ch-pos-snack-suche" id="pos-snack-suche" type="search"
                               placeholder="<?= e(__t('Snack / Getränk suchen …', 'Search snack / drink …')) ?>"
                               aria-label="<?= e(__t('Snacks & Getränke durchsuchen', 'Search snacks & drinks')) ?>">
                        <div class="ch-pos-snack-chips" role="group"
                             aria-label="<?= e(__t('Kategorie filtern', 'Filter by category')) ?>">
                            <button type="button" class="ch-pos-chip is-active" data-snack-filter="alle">
                                <?= e(__t('Alle', 'All')) ?>
                                <span class="ch-pos-chip__count"><?= count($snacks) ?></span>
                            </button>
                            <?php foreach ($snackGruppen as $kat => $items) : ?>
                                <button type="button" class="ch-pos-chip" data-snack-filter="<?= e($kat) ?>">
                                    <?= e($snackKatLabels[$kat]) ?>
                                    <span class="ch-pos-chip__count"><?= count($items) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="ch-pos-snack-groups">
                        <?php foreach ($snackGruppen as $kat => $items) : ?>
                            <section class="ch-pos-snack-group" data-snack-group="<?= e($kat) ?>">
                                <h3 class="ch-pos-snack-group__title">
                                    <?= e($snackKatLabels[$kat]) ?>
                                    <span class="ch-pos-snack-group__count"><?= count($items) ?></span>
                                </h3>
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
                            </section>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>