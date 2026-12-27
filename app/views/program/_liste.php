<?php

/**
 * Partial: program/_liste.php (Rev. 107) — collapsible movie accordion cards.
 * Every film is a <details> element with a compact <summary> header (thumb,
 * title, badges, next showtime pills); the body holds date pills, slot
 * previews and a nested <details> drawer with the full schedule + specs.
 *
 * Variables: $filmKarten, $bewertungenByFilm (controllers/program.php).
 */

declare(strict_types=1);
?>
<div class="fp-toolbar" role="group"
     aria-label="<?= e(__t('Alle Karten ein-/ausklappen', 'Expand/collapse all cards')) ?>">
    <button type="button" class="ch-btn ch-btn--small" data-fp-all="open">
        <?= e(__t('Alle ausklappen', 'Expand all')) ?>
    </button>
    <button type="button" class="ch-btn ch-btn--small" data-fp-all="close">
        <?= e(__t('Alle einklappen', 'Collapse all')) ?>
    </button>
</div>

<div class="fp-cards" data-fp-cards>
<?php foreach (($filmKarten ?? []) as $karte) :
    $film = $karte['film'];
    $filmId = (int)$karte['filmId'];
    $poster = poster_pfad($film);
    $agg = $bewertungenByFilm[$filmId] ?? null;
    $groups = $karte['dateGroups'];
    $previewIndex = (int)$karte['previewIndex'];
    $genreStr = implode(', ', $karte['genres']);
    $suchtext = mb_strtolower(trim(implode(' ', [
        (string)($film['title'] ?? ''),
        (string)($film['title_en'] ?? ''),
        $genreStr,
        (string)($film['format'] ?? ''),
        (string)($film['language'] ?? ''),
    ])));
    $datesAttr = implode(' ', array_map(static fn(array $g): string => (string)$g['date'], $groups));
    $tageAttr = implode(' ', array_map(static function (array $g): string {
        $flags = [];
        if ($g['isHeute']) { $flags[] = 'heute'; }
        if ($g['isMorgen']) { $flags[] = 'morgen'; }
        if ($g['wochenende']) { $flags[] = 'wochenende'; }
        return implode(' ', $flags);
    }, $groups));
    $beschr = (string)($film['description'] ?? '');
    // Rev. 107: compact summary — next showtime pills come from the preview group.
    $previewGroup = $groups[$previewIndex] ?? null;
    $nextSlots = $previewGroup !== null ? array_slice($previewGroup['slots'], 0, 3) : [];
?>
<details class="fp-card fp-card--acc" data-fp-card data-fp-acc
         data-fp-title="<?= e($suchtext) ?>"
         data-fp-genres="<?= e(implode('|', $karte['genres'])) ?>"
         data-fp-format="<?= e((string)($film['format'] ?? '')) ?>"
         data-fp-language="<?= e((string)($film['language'] ?? '')) ?>"
         data-fp-fsk="<?= (int)($film['age_rating'] ?? 0) ?>"
         data-fp-halls="<?= e((string)$karte['hallFlags']) ?>"
         data-fp-dates="<?= e($datesAttr) ?>"
         data-fp-times="<?= e((string)$karte['zeitFlags']) ?>"
         data-fp-tage="<?= e($tageAttr) ?>"
         data-fp-count="<?= (int)$karte['slotCount'] ?>">
    <summary class="fp-card__summary">
        <span class="fp-card__thumb" aria-hidden="true">
            <?php if ($poster !== null) : ?>
                <img src="<?= e($poster) ?>" alt="" width="56" height="84" loading="lazy" decoding="async">
            <?php else : ?>
                <span class="fp-card__media-ersatz"><?= e(mb_strtoupper(mb_substr((string)$film['title'], 0, 1))) ?></span>
            <?php endif; ?>
        </span>
        <span class="fp-card__headline">
            <span class="fp-card__title"><?= e((string)$film['title']) ?></span>
            <span class="fp-card__meta">
                <span class="ch-badge">FSK <?= (int)($film['age_rating'] ?? 0) ?></span>
                <span class="ch-badge"><?= e((string)($film['format'] ?? '')) ?></span>
                <span class="ch-badge"><?= e((string)($film['language'] ?? '')) ?></span>
                <?php if ($agg !== null) : ?>
                    <span class="ch-badge">★ <?= number_format((float)$agg['durchschnitt'], 1, ',', '.') ?>/5</span>
                <?php endif; ?>
            </span>
            <?php if ($nextSlots !== []) : ?>
                <span class="fp-card__next" aria-label="<?= e(__t('Nächste Vorstellungen', 'Next showtimes')) ?>">
                    <?php foreach ($nextSlots as $slot) : ?>
                        <span class="fp-nextpill"><span class="fp-nextpill__time"><?= e(substr((string)($slot['screening_time'] ?? ''), 0, 5)) ?></span><span class="fp-nextpill__hall"><?= e((string)($slot['SaalName'] ?? '–')) ?></span></span>
                    <?php endforeach; ?>
                    <?php if ($previewGroup !== null && count($previewGroup['slots']) > count($nextSlots)) : ?>
                        <span class="fp-nextpill fp-nextpill--more">+<?= count($previewGroup['slots']) - count($nextSlots) ?></span>
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </span>
        <span class="fp-card__chevron" aria-hidden="true"></span>
    </summary>
    <a class="fp-card__media" href="<?= e(seite('film', ['film' => $filmId])) ?>" tabindex="-1" aria-hidden="true">
        <?php if ($poster !== null) : ?>
            <img src="<?= e($poster) ?>" alt="" width="200" height="300" loading="lazy" decoding="async">
        <?php else : ?>
            <span class="fp-card__media-ersatz"><?= e(mb_strtoupper(mb_substr((string)$film['title'], 0, 1))) ?></span>
        <?php endif; ?>
    </a>
    <div class="fp-card__body">
        <header class="fp-card__head">
            <h3 class="fp-card__title">
                <a href="<?= e(seite('film', ['film' => $filmId])) ?>"><?= e((string)$film['title']) ?></a>
            </h3>
            <p class="fp-card__meta">
                <span class="ch-badge">FSK <?= (int)($film['age_rating'] ?? 0) ?></span>
                <span class="ch-badge"><?= e((string)($film['format'] ?? '')) ?></span>
                <span class="ch-badge"><?= e((string)($film['language'] ?? '')) ?></span>
                <span class="ch-badge"><?= e((string)($film['duration'] ?? '')) ?></span>
                <?php if ($agg !== null) : ?>
                    <span class="ch-badge">★ <?= number_format((float)$agg['durchschnitt'], 1, ',', '.') ?>/5</span>
                <?php endif; ?>
            </p>
            <?php if ($genreStr !== '') : ?>
                <p class="fp-card__genres"><?= e($genreStr) ?></p>
            <?php endif; ?>
        </header>
        <?php if ($beschr !== '') : ?>
            <p class="fp-card__desc"><?= e(mb_strimwidth($beschr, 0, 170, '…')) ?></p>
        <?php endif; ?>

        <div class="fp-card__dates" role="group" aria-label="<?= e(__t('Datum wählen', 'Choose date')) ?>">
            <?php foreach ($groups as $gi => $g) : ?>
                <button type="button" class="fp-datepill<?= $gi === $previewIndex ? ' is-active' : '' ?>"
                        data-fp-date-pill="<?= e((string)$g['date']) ?>"
                        aria-pressed="<?= $gi === $previewIndex ? 'true' : 'false' ?>">
                    <?= e((string)$g['label']) ?>
                    <span class="fp-datepill__count"><?= count($g['slots']) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="fp-card__previews" data-fp-previews>
            <?php foreach ($groups as $gi => $g) :
                $preview = array_slice($g['slots'], 0, 6); ?>
                <div class="fp-preview" data-fp-preview="<?= e((string)$g['date']) ?>"<?= $gi === $previewIndex ? '' : ' hidden' ?>>
                    <?php foreach ($preview as $slot) :
                        $zeit = substr((string)($slot['screening_time'] ?? ''), 0, 5);
                        $frei = $slot['frei'] ?? null; ?>
                        <a class="fp-slot"
                           href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>">
                            <span class="fp-slot__time"><?= e($zeit) ?></span>
                            <span class="fp-slot__hall"><?= e((string)($slot['SaalName'] ?? '–')) ?></span>
                            <span class="fp-slot__fmt"><?= e((string)($film['format'] ?? '')) ?> / <?= e((string)($film['language'] ?? '')) ?></span>
                            <?php if ($frei !== null) : ?>
                                <span class="fp-slot__seats<?= (int)$frei <= 10 ? ' is-low' : '' ?>"><?= e(__t('noch', 'left')) ?> <?= (int)$frei ?> <?= e(__t('frei', 'seats')) ?></span>
                            <?php endif; ?>
                            <?php if (($slot['SpecialName'] ?? '') !== '') : ?>
                                <span class="fp-slot__special"><?= e((string)$slot['SpecialName']) ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                    <?php if (count($g['slots']) > 6) : ?>
                        <span class="fp-preview__more">+<?= count($g['slots']) - 6 ?> <?= e(__t('weitere – siehe Details', 'more – see details')) ?></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <details class="fp-drawer" data-fp-drawer>
            <summary class="fp-drawer__summary">
                <span class="fp-drawer__label"><?= e(__t('Mehr Termine & Filmdetails ein-/ausklappen', 'Toggle showtimes & details')) ?></span>
                <span class="fp-drawer__count"><?= (int)$karte['slotCount'] ?> <?= e(__t('Vorstellungen', 'screenings')) ?></span>
            </summary>
            <div class="fp-drawer__body">
                <?php foreach ($groups as $g) : ?>
                    <section class="fp-daygroup">
                        <h4 class="fp-daygroup__title"><?= e((string)$g['label']) ?> <span><?= e((string)$g['subLabel']) ?></span></h4>
                        <div class="fp-slotgrid">
                            <?php foreach ($g['slots'] as $slot) : ?>
                                <a class="fp-slot fp-slot--mini"
                                   href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>">
                                    <span class="fp-slot__time"><?= e(substr((string)($slot['screening_time'] ?? ''), 0, 5)) ?></span>
                                    <span class="fp-slot__hall"><?= e((string)($slot['SaalName'] ?? '–')) ?></span>
                                    <?php if (($slot['SpecialName'] ?? '') !== '') : ?>
                                        <span class="fp-slot__special"><?= e((string)$slot['SpecialName']) ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>

                <div class="fp-drawer__film">
                    <h4 class="fp-daygroup__title"><?= e(__t('Filmdetails & Technik', 'Film details & tech specs')) ?></h4>
                    <?php if ($beschr !== '') : ?>
                        <p class="fp-drawer__synopsis"><?= e($beschr) ?></p>
                    <?php endif; ?>
                    <dl class="fp-drawer__specs">
                        <dt><?= e(__t('Genre', 'Genre')) ?></dt><dd><?= e($genreStr !== '' ? $genreStr : '–') ?></dd>
                        <dt><?= e(__t('Laufzeit', 'Runtime')) ?></dt><dd><?= e((string)($film['duration'] ?? '–')) ?></dd>
                        <dt>FSK</dt><dd><?= e(__t('ab', 'from')) ?> <?= (int)($film['age_rating'] ?? 0) ?> <?= e(__t('Jahren', 'years')) ?></dd>
                        <dt><?= e(__t('Bild & Ton', 'Picture & sound')) ?></dt><dd><?= e((string)($film['format'] ?? '')) ?> · <?= e((string)($film['language'] ?? '')) ?></dd>
                        <dt><?= e(__t('Ticket', 'Ticket')) ?></dt><dd><?= number_format((float)($film['price'] ?? 0), 2, ',', '.') ?>&nbsp;&euro;</dd>
                        <dt><?= e(__t('Loge', 'Lounge')) ?></dt><dd><?= number_format((float)($film['loge_price'] ?? 0), 2, ',', '.') ?>&nbsp;&euro;</dd>
                    </dl>
                    <p class="fp-drawer__actions">
                        <a class="ch-btn ch-btn--primary" href="<?= e(seite('screening', ['film' => $filmId])) ?>">
                            <?= e(__t('Alle Vorstellungen & Termine', 'All showtimes & dates')) ?>
                        </a>
                        <a class="ch-btn" href="<?= e(seite('film', ['film' => $filmId])) ?>">
                            <?= e(__t('Filmdetails', 'Film details')) ?>
                        </a>
                    </p>
                </div>
            </div>
        </details>
    </div>
</details>
<?php endforeach; ?>
</div>

