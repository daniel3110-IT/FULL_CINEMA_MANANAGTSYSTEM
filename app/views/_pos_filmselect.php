<?php

/**
 * Partial: POS film/showtime column (Rev. 84 fix — split from admin_pos.php to
 * honour the 350-line cap; behaviour unchanged from Rev. 68/80).
 * Expects $datumFilter, $filme, $screeningId from controllers/admin_pos.php.
 */

declare(strict_types=1);
?>
        <!-- LEFT: movie + showtime selector (date tabs, no dropdown) -->
        <?php // Rev. 80: collapsible film-select bar (ein-/ausklappbar, sessionStorage-persisted). ?>
        <details class="ch-pos-filmselect" id="pos-filmselect-toggle" data-pos-panel="kasse" open>
            <summary class="ch-pos-filmselect__toggle">
                <span><?= e(__t('Filme & Vorstellungen', 'Films & showtimes')) ?></span>
                <span class="ch-pos-filmselect__arrow" aria-hidden="true">▼</span>
            </summary>
            <aside class="ch-pos-col ch-pos-col--links" aria-label="<?= e(__t(
                'Filme & Vorstellungen',
                'Films & showtimes'
            )) ?>">
            <div class="ch-pos-tabs" role="tablist">
                <?php
                $datumTabs = [
                    'heute' => __t('Heute', 'Today'),
                    'morgen' => __t('Morgen', 'Tomorrow'),
                    'alle' => __t('Alle', 'All'),
                ];
                foreach ($datumTabs as $tabKey => $tabLabel) :
                    $tabAktiv = $datumFilter === $tabKey;
                ?>
                    <a class="ch-pos-tab<?= $tabAktiv ? ' is-active' : '' ?>"
                       href="<?= e(seite('admin_pos') . '&datum=' . $tabKey) ?>">
                        <?= e($tabLabel) ?>
                    </a>
                <?php endforeach; ?>
                <form class="ch-pos-tab ch-pos-tab--date" method="get" action="">
                    <input type="hidden" name="seite" value="admin_pos">
                    <label class="ch-visually-hidden" for="pos-datum"><?= e(__t('Datum', 'Date')) ?></label>
                    <input class="ch-pos-input ch-pos-input--sm" id="pos-datum" name="datum" type="date"
                           value="<?= preg_match('/^\d{4}-\d{2}-\d{2}$/', $datumFilter) ? e($datumFilter) : '' ?>"
                           onchange="this.form.submit()">
                </form>
            </div>

            <div class="ch-pos-filmliste" id="pos-filmliste">
                <?php if ($filme === []) : ?>
                    <p class="ch-pos-sub">
                        <?= e(__t('Keine Vorstellungen für diesen Zeitraum.', 'No screenings for this period.')) ?>
                    </p>
                <?php endif; ?>
                <?php foreach ($filme as $film) : ?>
                    <article class="ch-pos-film">
                        <div class="ch-pos-film__kopf">
                            <?php if ($film['poster'] !== '') : ?>
                                <img class="ch-pos-film__poster" src="<?= e($film['poster']) ?>" alt="" loading="lazy">
                            <?php else : ?>
                                <span class="ch-pos-film__poster ch-pos-film__poster--ersatz" aria-hidden="true">
                                    <?= e(mb_substr($film['titel'], 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                            <div>
                                <h2 class="ch-pos-film__titel"><?= e($film['titel']) ?></h2>
                                <p class="ch-pos-film__meta">
                                    <span class="ch-pos-fsk">FSK <?= (int)$film['fsk'] ?></span>
                                    <?php if ($film['laenge'] !== '') : ?>· <?= e($film['laenge']) ?><?php endif; ?>
                                </p>
                            </div>
                        </div>
                        <div class="ch-pos-zeiten">
                            <?php foreach ($film['vorstellungen'] as $v) : ?>
                                <?php
                                $aktiv = (int)$v['id'] === $screeningId;
                                $vLink = seite('admin_pos') . '&datum=' . rawurlencode($datumFilter)
                                    . '&screening=' . (int)$v['id'];
                                $vTitle = $v['datum'] . ' ' . $v['uhrzeit'] . ' · ' . $v['saal']
                                    . ' · ' . $v['belegt'] . '/' . $v['gesamt'];
                                ?>
                                <a class="ch-pos-vorstellung<?= $aktiv ? ' is-active' : '' ?>"
                                   href="<?= e($vLink) ?>"
                                   data-screening="<?= (int)$v['id'] ?>"
                                   title="<?= e($vTitle) ?>">
                                    <span class="ch-pos-vorstellung__zeit"><?= e($v['uhrzeit']) ?></span>
                                    <span class="ch-pos-vorstellung__saal"><?= e($v['saal']) ?></span>
                                    <span class="ch-pos-ampel ch-pos-ampel--<?= e($v['ampel']) ?>">
                                        <?= (int)$v['auslastung'] ?> %
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            </aside>
        </details>
