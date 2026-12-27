<?php

/**
 * Partial: program/_liste.php (Rev. 101) — collapsible programme list.
 *
 * Renders the day → film → hall accordion cards of "Aktuelles Programm" from
 * $tagesListe (controllers/program.php). Each level is a native <details>
 * element (works without JS); the expand/collapse-all buttons and the quick
 * filter are wired by the inline script in views/program.php.
 */

declare(strict_types=1);
?>
<div class="prog-toolbar" role="group"
     aria-label="<?= e(__t('Programm ein-/ausklappen', 'Expand/collapse programme')) ?>">
    <button type="button" class="ch-btn ch-btn--small" data-prog-all="open">
        <?= e(__t('Alle aufklappen', 'Expand all')) ?>
    </button>
    <button type="button" class="ch-btn ch-btn--small" data-prog-all="close">
        <?= e(__t('Alle zuklappen', 'Collapse all')) ?>
    </button>
</div>
<div class="prog-days">
    <?php foreach (($tagesListe ?? []) as $tagIndex => $tag) : ?>
        <?php
        $tagFlags = trim(
            ($tag['ist_heute'] ? 'heute ' : '')
            . ($tag['ist_morgen'] ? 'morgen ' : '')
            . ($tag['wochenende'] ? 'wochenende' : '')
        );
        ?>
    <details class="prog-day" data-prog-day
             data-prog-tag="<?= e($tagFlags) ?>"<?= $tagIndex === 0 ? ' open' : '' ?>>
        <summary class="prog-day__summary">
            <span class="prog-day__date"><?= e((string)$tag['label']) ?></span>
            <?php if ($tag['ist_heute']) : ?>
                <span class="ch-badge ch-badge--ok"><?= e(__t('Heute', 'Today')) ?></span>
            <?php endif; ?>
            <?php if ($tag['ist_morgen']) : ?>
                <span class="ch-badge"><?= e(__t('Morgen', 'Tomorrow')) ?></span>
            <?php endif; ?>
            <span class="prog-day__count">
                <?= (int)$tag['anzahl'] ?> <?= e(__t('Vorstellungen', 'screenings')) ?>
            </span>
        </summary>
        <div class="prog-day__body">
            <?php foreach ($tag['filme'] as $filmEintrag) : ?>
                <?php $film = $filmEintrag['film']; ?>
            <details class="prog-film" data-prog-film
                     data-format="<?= e((string)($film['format'] ?? '')) ?>"
                     data-sprache="<?= e((string)($film['language'] ?? '')) ?>"
                     data-genres="<?= e((string)$filmEintrag['genres']) ?>">
                <summary class="prog-film__summary">
                    <span class="prog-film__title"><?= e((string)$film['title']) ?></span>
                    <span class="ch-badge"><?= e((string)$film['format']) ?></span>
                    <span class="ch-badge"><?= e((string)$film['language']) ?></span>
                    <?php if ($film['premiere_date'] !== null
                              && strtotime((string)$film['premiere_date']) > time()) : ?>
                        <span class="ch-badge ch-badge--ok">Premiere</span>
                    <?php endif; ?>
                    <span class="prog-film__count"><?= (int)$filmEintrag['anzahl'] ?>×</span>
                </summary>
                <div class="prog-film__body">
                    <?php foreach ($filmEintrag['slots'] as $saalName => $slots) : ?>
                    <div class="prog-hall">
                        <span class="prog-hall__tag"><?= saal_farbchip((string)$saalName) ?></span>
                        <div class="ch-slot-list prog-hall__slots">
                            <?php foreach ($slots as $slot) : ?>
                            <a class="ch-slot prog-slot"
                               href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>"
                               title="<?= e(__t('Direkt zur Sitzwahl', 'Go to seat selection')) ?>">
                                <span class="prog-slot__time"><?= e(substr((string)$slot['screening_time'], 0, 5)) ?></span>
                                <?php if (($slot['SpecialName'] ?? '') !== '') : ?>
                                    <span class="ch-badge"><?= e((string)$slot['SpecialName']) ?></span>
                                <?php endif; ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <div class="prog-film__meta">
                        <span><?= e((string)$film['genre']) ?> · FSK ab <?= (int)$film['age_rating'] ?>
                            · <?= e((string)$film['duration']) ?></span>
                        <span>Ticket: <?= number_format((float)$film['price'], 2, ',', '.') ?>&nbsp;&euro;
                            · Loge: <?= number_format((float)$film['loge_price'], 2, ',', '.') ?>&nbsp;&euro;</span>
                        <?php $agg = $bewertungenByFilm[(int)$film['film_id']] ?? null; ?>
                        <?php if ($agg !== null) : ?>
                            <span class="ch-badge">★ <?= number_format((float)$agg['durchschnitt'], 1, ',', '.') ?>/5</span>
                        <?php endif; ?>
                    </div>
                    <?php if (($film['description'] ?? '') !== '') : ?>
                        <p class="ch-text-muted prog-film__desc"><?= e((string)$film['description']) ?></p>
                    <?php endif; ?>
                    <div class="prog-film__actions">
                        <a class="ch-btn ch-btn--primary"
                           href="<?= e(seite('screening', ['film' => (int)$film['film_id']])) ?>">
                            Alle Vorstellungen &amp; Termine
                        </a>
                        <a class="ch-btn"
                           href="<?= e(seite('film', ['film' => (int)$film['film_id']])) ?>">
                            Filmdetails
                        </a>
                    </div>
                </div>
            </details>
            <?php endforeach; ?>
        </div>
    </details>
    <?php endforeach; ?>
</div>
