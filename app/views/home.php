<?php

/**
 * View: home (Rev. 105) — curated landing page: hero spotlight, compact
 * "Aktuell im Kino" grid (2:3 posters, today's next 3 showtimes, collapsed
 * details drawer) and a collapsible "Unsere Säle & Highlights" overview.
 * Variables: controllers/home.php ($hero, $filme, $heute).
 */

declare(strict_types=1);
?>
<?php if ($hero === null) : ?>
    <h1 class="ch-title">Herzlich willkommen im CINEHAUS</h1>
    <div class="ch-empty">
        <span class="ch-empty__icon" aria-hidden="true"><?= icon('film') ?></span>
        <span class="ch-empty__titel"><?= e(__t(
            'Aktuell sind keine Filme im Programm.',
            'No films in the programme right now.'
        )) ?></span>
        <span class="ch-empty__text"><?= e(__t(
            'Das neue Programm erscheint in Kürze.',
            'The new programme will be published shortly.'
        )) ?></span>
    </div>
<?php else :
    $f = $hero['film'];
    $poster = poster_pfad($f); ?>
<section class="ch-hero hs-hero" aria-label="Filmhighlight">
    <div class="ch-hero__poster">
        <?php if ($poster !== null) : ?>
            <img src="<?= e($poster) ?>" alt="Poster: <?= e((string)$f['title']) ?>" width="400" height="600"
                 loading="eager" decoding="async" referrerpolicy="no-referrer">
        <?php else : ?>
            <div class="ch-poster-ersatz" role="img" aria-label="Poster: <?= e((string)$f['title']) ?>">
                <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$f['title'], 0, 1))) ?></span>
            </div>
        <?php endif; ?>
    </div>
    <div class="ch-hero__info">
        <p class="ch-hero__kicker">
            <?php if ($f['premiere_date'] !== null && new DateTimeImmutable((string)$f['premiere_date']) > $heute) : ?>
                Premiere am <?= e(date('d.m.Y', strtotime((string)$f['premiere_date']))) ?> – Vorab-Vorstellungen laufen
            <?php else : ?>
                Highlight – jetzt in unseren Sälen
            <?php endif; ?>
        </p>
        <h1 class="ch-hero__titel"><?= e((string)$f['title']) ?></h1>
        <p class="hs-hero__badges">
            <?php foreach (explode(',', (string)$f['genre']) as $genreTag) : ?>
                <span class="ch-badge"><?= e(trim($genreTag)) ?></span>
            <?php endforeach; ?>
            <span class="ch-badge">FSK <?= (int)$f['age_rating'] ?></span>
            <span class="ch-badge"><?= e((string)$f['format']) ?></span>
            <span class="ch-badge"><?= e((string)$f['language']) ?></span>
            <span class="ch-badge"><?= e((string)$f['duration']) ?></span>
        </p>
        <?php if (($f['description'] ?? '') !== '') : ?>
            <p class="ch-hero__text"><?= e((string)$f['description']) ?></p>
        <?php endif; ?>
        <p class="hs-hero__cta">
            <a class="ch-btn ch-btn--primary"
               href="<?= e(seite('screening', ['film' => (int)$f['film_id']])) ?>">
                <?= icon('ticket') ?> <?= e(__t('Tickets sichern', 'Secure tickets')) ?>
            </a>
            <a class="ch-btn" href="<?= e(seite('program')) ?>"><?= e(__t('Ganzes Programm', 'Full programme')) ?></a>
        </p>
    </div>
</section>
<?php endif; ?>

<?php if ($filme !== []) : ?>
<section class="ch-mb" aria-labelledby="hs-imkino">
    <h2 class="ch-subtitle" id="hs-imkino"><?= e(__t('Aktuell im Kino', 'Now in the cinema')) ?></h2>
    <p class="hs-quickfilters" role="group" aria-label="<?= e(__t('Schnellfilter', 'Quick filters')) ?>">
        <a class="ch-chip hs-quickpill" href="<?= e(seite('program', ['pf_tag' => 'heute'])) ?>">
            <?= e(__t('Heute', 'Today')) ?>
        </a>
        <a class="ch-chip hs-quickpill" href="<?= e(seite('program', ['pf_tag' => 'morgen'])) ?>">
            <?= e(__t('Morgen', 'Tomorrow')) ?>
        </a>
        <a class="ch-chip hs-quickpill" href="<?= e(seite('program', ['pf_tag' => 'wochenende'])) ?>">
            <?= e(__t('Wochenende', 'Weekend')) ?>
        </a>
        <a class="ch-chip hs-quickpill" href="<?= e(seite('program', ['pf_zeit' => 'abend'])) ?>">
            <?= e(__t('Abend', 'Evening')) ?>
        </a>
        <a class="ch-chip hs-quickpill" href="<?= e(seite('program', ['pf_zeit' => 'spaet'])) ?>">
            <?= e(__t('Spätvorstellung', 'Late show')) ?>
        </a>
        <a class="ch-chip hs-quickpill" href="<?= e(seite('program', ['pf_sprache' => 'OV'])) ?>">OV</a>
        <a class="ch-chip hs-quickpill" href="<?= e(seite('program')) ?>">
            <?= e(__t('Ganzes Programm', 'Full programme')) ?>
        </a>
    </p>
    <div class="hs-grid">
        <?php foreach ($filme as $eintrag) :
            $f = $eintrag['film'];
            $filmId = (int)$f['film_id'];
            $poster = poster_pfad($f);
            $genres = array_values(array_filter(array_map('trim', explode(',', (string)$f['genre'])))); ?>
        <article class="hs-card">
            <a class="hs-card__media" href="<?= e(seite('film', ['film' => $filmId])) ?>"
               aria-label="Poster: <?= e((string)$f['title']) ?>">
                <?php if ($poster !== null) : ?>
                    <img src="<?= e($poster) ?>" alt="" width="240" height="360" loading="lazy"
                         decoding="async" referrerpolicy="no-referrer">
                <?php else : ?>
                    <span class="hs-card__media-ersatz" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$f['title'], 0, 1))) ?></span>
                <?php endif; ?>
            </a>
            <div class="hs-card__body">
                <h3 class="hs-card__title">
                    <a href="<?= e(seite('film', ['film' => $filmId])) ?>"><?= e((string)$f['title']) ?></a>
                </h3>
                <p class="hs-card__meta">
                    <span class="ch-badge">FSK <?= (int)$f['age_rating'] ?></span>
                    <span class="ch-badge"><?= e((string)$f['format']) ?></span>
                    <span class="ch-badge"><?= e((string)$f['language']) ?></span>
                </p>
                <p class="hs-card__sub">
                    <?= e(implode(' · ', array_slice($genres, 0, 2))) ?> · <?= e((string)$f['duration']) ?>
                </p>
                <?php if ($eintrag['naechste'] !== []) : ?>
                    <div class="hs-card__times" aria-label="<?= e(__t('Nächste Vorstellungen', 'Next showtimes')) ?>">
                        <?php foreach ($eintrag['naechste'] as $slot) : ?>
                            <a class="hs-time" href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>">
                                <span class="hs-time__clock"><?= e(substr((string)($slot['screening_time'] ?? ''), 0, 5)) ?></span>
                                <span class="hs-time__hall"><?= e((string)($slot['SaalName'] ?? '–')) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <p class="hs-card__none"><?= e(__t('Keine Vorstellung in den nächsten Tagen.', 'No screening in the coming days.')) ?></p>
                <?php endif; ?>

                <details class="hs-drawer">
                    <summary class="hs-drawer__summary">
                        <?= e(__t('Mehr Termine & Filmdetails ein-/ausklappen', 'Toggle showtimes & details')) ?>
                    </summary>
                    <div class="hs-drawer__body">
                        <?php if (($f['description'] ?? '') !== '') : ?>
                            <p class="hs-drawer__synopsis"><?= e((string)$f['description']) ?></p>
                        <?php endif; ?>
                        <dl class="hs-drawer__specs">
                            <dt><?= e(__t('Genre', 'Genre')) ?></dt><dd><?= e(implode(', ', $genres) ?: '–') ?></dd>
                            <dt><?= e(__t('Laufzeit', 'Runtime')) ?></dt><dd><?= e((string)$f['duration']) ?></dd>
                            <dt>FSK</dt><dd><?= (int)$f['age_rating'] ?></dd>
                            <dt><?= e(__t('Format', 'Format')) ?></dt><dd><?= e((string)$f['format']) ?> · <?= e((string)$f['language']) ?></dd>
                        </dl>
                        <?php if ($eintrag['heuteSlots'] !== []) : ?>
                            <p class="hs-drawer__label"><?= e(__t('Heute im Programm', 'Today in the programme')) ?></p>
                            <div class="hs-drawer__slots">
                                <?php foreach (array_slice($eintrag['heuteSlots'], 0, 8) as $slot) : ?>
                                    <a class="hs-time hs-time--mini" href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>">
                                        <span class="hs-time__clock"><?= e(substr((string)($slot['screening_time'] ?? ''), 0, 5)) ?></span>
                                        <span class="hs-time__hall"><?= e((string)($slot['SaalName'] ?? '–')) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <p class="hs-drawer__actions">
                            <a class="ch-btn ch-btn--primary" href="<?= e(seite('program')) ?>">
                                <?= e(__t('Alle Termine im Programm', 'All showtimes in the programme')) ?>
                            </a>
                            <a class="ch-btn" href="<?= e(seite('film', ['film' => $filmId])) ?>">
                                <?= e(__t('Filmdetails', 'Film details')) ?>
                            </a>
                        </p>
                    </div>
                </details>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <p class="ch-mb">
        <a class="ch-btn" href="<?= e(seite('program')) ?>"><?= e(__t('Zur Programmübersicht', 'To the programme overview')) ?></a>
    </p>
</section>
<?php endif; ?>

<details class="hs-highlights" open>
    <summary class="hs-highlights__summary">
        <span class="ch-subtitle"><?= e(__t('Unsere Säle & Highlights', 'Our auditoriums & highlights')) ?></span>
    </summary>
    <div class="hs-highlights__grid">
        <article class="hs-hl-card">
            <h3 class="hs-hl-card__title"><?= icon('seat') ?> <?= e(__t('Kinosäle', 'Auditoriums')) ?></h3>
            <p class="hs-hl-card__text">
                <?= e(__t(
                    'Neun Säle: drei große, vier kleine und zwei Luxus-Lounges – 2D, 3D und IMAX.',
                    'Nine auditoriums: three large, four small and two luxury lounges – 2D, 3D and IMAX.'
                )) ?>
            </p>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('galerie', ['tab' => 'kinosaele'])) ?>">
                <?= e(__t('Kinosäle ansehen', 'View auditoriums')) ?>
            </a>
        </article>
        <article class="hs-hl-card">
            <h3 class="hs-hl-card__title"><?= icon('star') ?> <?= e(__t('Luxus-Lounges Gold & Platin', 'Luxury lounges Gold & Platin')) ?></h3>
            <p class="hs-hl-card__text">
                <?= e(__t(
                    'Recliner-Sitze und Service am Platz – Special-Events vorbehalten.',
                    'Recliner seats and in-seat service – reserved for special events.'
                )) ?>
            </p>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('galerie', ['tab' => 'kinosaele'])) ?>">
                <?= e(__t('Lounges ansehen', 'View lounges')) ?>
            </a>
        </article>
        <article class="hs-hl-card">
            <h3 class="hs-hl-card__title"><?= icon('cocktail') ?> <?= e(__t('Restaurant & Bar & Lounge', 'Restaurant & Bar & Lounge')) ?></h3>
            <p class="hs-hl-card__text">
                <?= e(__t(
                    'Cinema-Dinner, Cocktails, Longdrinks, Popcorn und Finger Food – vor dem Film oder in der Pause.',
                    'Cinema dinners, cocktails, long drinks, popcorn and finger food – before the film or during the break.'
                )) ?>
            </p>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('galerie', ['tab' => 'gastronomie'])) ?>">
                <?= e(__t('Gastronomie ansehen', 'View gastronomy')) ?>
            </a>
        </article>
    </div>
</details>
