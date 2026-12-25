<?php

/**
 * View: home (Rev. 45, G8-02 Pilot-Split) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/home.php).
 */

declare(strict_types=1);

?>
<?php if ($hero === null) : ?>
    <h1 class="ch-title">Herzlich willkommen im CINEHAUS</h1>
    <p>Aktuell sind keine Filme im Programm.</p>
<?php else :
    $f = $hero['film'];
    $poster = poster_pfad($f); ?>
<!-- 2. Hero-Bühne -->
<section class="ch-hero" aria-label="Filmhighlight">
    <div class="ch-hero__poster">
        <?php if ($poster !== null) : ?>
            <img src="<?= e($poster) ?>" alt="Poster: <?= e((string)$f['title']) ?>" width="400" height="600"
                 referrerpolicy="no-referrer">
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
        <p class="ch-mb">
            <?php foreach (explode(',', (string)$f['genre']) as $genreTag) : ?>
                <span class="ch-badge"><?= e(trim($genreTag)) ?></span>
            <?php endforeach; ?>
            <span class="ch-badge"><?= e($f['format']) ?></span>
            <span class="ch-badge"><?= e($f['language']) ?></span>
        </p>
        <?php if (($f['description'] ?? '') !== '') : ?>
            <p class="ch-hero__text"><?= e((string)$f['description']) ?></p>
        <?php endif; ?>
        <?php if ((int)$f['age_rating'] >= 12) : ?>
            <p class="ch-filmdetail__warnung">
                <?= icon('warning') ?> Freigegeben ab <?= (int)$f['age_rating'] ?> Jahren
            </p>
        <?php endif; ?>
        <p>
            <a class="ch-btn ch-btn--primary"
               href="<?= e(seite('screening', ['film' => (int)$f['film_id']])) ?>">
                <?= icon('ticket') ?> Zu den Vorstellungen
            </a>
        </p>
    </div>
</section>
<?php endif; ?>

<!-- 3. Aktuelles Programm („Im Kino"): Poster-Galerie -->
<?php if ($filme !== []) : ?>
<section class="ch-mb" aria-labelledby="gtk-imkino">
    <h2 class="ch-subtitle" id="gtk-imkino">Im Kino</h2>
    <div class="ch-gallery" role="list">
        <?php foreach ($filme as $eintrag) :
            $f = $eintrag['film'];
            $poster = poster_pfad($f); ?>
            <a class="ch-gallery__item" role="listitem"
               href="<?= e(seite('film', ['film' => (int)$f['film_id']])) ?>">
                <?php if ($poster !== null) : ?>
                    <img src="<?= e($poster) ?>" alt="" width="400" height="600" loading="lazy"
                         referrerpolicy="no-referrer">
                <?php else : ?>
                    <span class="ch-poster-ersatz ch-poster-ersatz--klein" aria-hidden="true">
                        <span><?= e(mb_strtoupper(mb_substr((string)$f['title'], 0, 1))) ?></span>
                    </span>
                <?php endif; ?>
                <span class="ch-gallery__titel"><?= e((string)$f['title']) ?></span>
                <span class="ch-gallery__meta">
                    <?= e($f['format']) ?> · <?= e($f['language']) ?> ·
                    <?= count($eintrag['slots']) ?> Vorstellung<?= count($eintrag['slots']) === 1 ? '' : 'en' ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
    <p class="ch-mb">
        <a class="ch-btn" href="<?= e(seite('program')) ?>">Zur Programmübersicht</a>
    </p>
</section>
<?php endif; ?>

<!-- 4. Specials-Kacheln mit dynamischem Zähler -->
<section class="ch-mb" aria-labelledby="gtk-specials">
    <h2 class="ch-subtitle" id="gtk-specials">Specials</h2>
    <?php if ($specials === [] && $deals === []) : ?>
        <p class="ch-text-muted">Aktuell sind keine Specials oder Deals hinterlegt.</p>
    <?php else : ?>
        <div class="ch-grid ch-grid--filme">
            <?php foreach ($specials as $s) : ?>
                <article class="ch-card ch-card--film">
                    <h3 class="ch-card__title"><?= icon('star') ?> <?= e($s['name']) ?></h3>
                    <?php if ($s['description'] !== null) : ?>
                        <p class="ch-text-muted"><?= e($s['description']) ?></p>
                    <?php endif; ?>
                    <p class="ch-mb">
                        <span class="ch-badge"><?= (int)$s['Vorstellungen'] ?> Vorstellung<?= $s['Vorstellungen'] === 1 ? '' : 'en' ?></span>
                    </p>
                    <a class="ch-btn ch-btn--small"
                       href="<?= e(seite('program', ['special' => $s['id']])) ?>">Programm filtern</a>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($deals !== []) : ?>
            <p class="ch-mb">
                <a class="ch-btn" href="<?= e(seite('deals')) ?>"><?= icon('ticket') ?> Alle Deals &amp; Sparangebote</a>
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<!-- 5. Premieren-Bereich -->
<section class="ch-mb" aria-labelledby="gtk-premier">
    <h2 class="ch-subtitle" id="gtk-premier">Premieren</h2>
    <?php if ($kommendePremieren === []) : ?>
        <p class="ch-text-muted">Derzeit sind keine Premieren terminiert.</p>
    <?php else : ?>
        <?php foreach ($kommendePremieren as $eintrag) :
            $f = $eintrag['film']; ?>
            <div class="ch-card ch-mb">
                <h3 class="ch-subsubtitle">
                    <?= e((string)$f['title']) ?> – Premiere am
                    <?= e(date('d.m.Y', strtotime((string)$f['premiere_date']))) ?>
                    <?php // Rev. 64: 2027 release highlight badge (S16) ?>
                    <?php if ((int)date('Y', strtotime((string)$f['premiere_date'])) >= 2027) : ?>
                        <span class="ch-badge">Coming 2027</span>
                    <?php endif; ?>
                </h3>
                <?php if ($eintrag['slots'] === []) : ?>
                    <p class="ch-text-muted">Für diesen Film sind noch keine Vorführungen terminiert.</p>
                <?php else : ?>
                    <p class="ch-text-muted">Vorab-Vorstellungen – direkt in die Sitzwahl:</p>
                    <div class="ch-slot-list">
                        <?php foreach ($eintrag['slots'] as $slot) : ?>
                            <a class="ch-slot"
                               href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>">
                                <?= e(date('d.m.', strtotime((string)$slot['date']))) ?>
                                · <?= e(substr((string)$slot['screening_time'], 0, 5)) ?>
                                · <?= e($slot['SaalName'] ?? '?') ?>
                                · <?= e($f['format']) ?> · <?= e($f['language']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p>
                    <a href="<?= e(seite('film', ['film' => (int)$f['film_id']])) ?>">
                        Filmdetails
                    </a>
                </p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- 6. Service- & Zusatz-Teaser („Schon gewusst?") -->
<section aria-labelledby="gtk-service">
    <h2 class="ch-subtitle" id="gtk-service">Schon gewusst?</h2>
    <div class="ch-grid ch-grid--filme">
        <article class="ch-card ch-card--film">
            <h3 class="ch-card__title"><?= icon('popcorn') ?> Snacks &amp; Getränke</h3>
            <p class="ch-text-muted">
                Im <a href="<?= e(seite('combo')) ?>">Kombi-Builder</a> kombinierst du Tickets,
                Sitze, Snacks und Gutscheine – mit transparenter Gesamtsumme.
            </p>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('snacks')) ?>">Zur Speisekarte</a>
        </article>
        <article class="ch-card ch-card--film">
            <h3 class="ch-card__title"><?= icon('gift') ?> Gutscheine</h3>
            <p class="ch-text-muted">
                Betrag- oder Prozent-Gutscheine sicher generieren und im Checkout einlösen.
            </p>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('vouchers')) ?>">Zu den Gutscheinen</a>
        </article>
        <article class="ch-card ch-card--film">
            <h3 class="ch-card__title"><?= icon('seat') ?> Saalplan</h3>
            <p class="ch-text-muted">
                Sechs Säle, Pärchensitze mit Zuschlag – sieh dir die Pläne aller Säle an.
            </p>
            <a class="ch-btn ch-btn--small" href="<?= e(seite('seating_chart')) ?>">Zum Saalplan</a>
        </article>
    </div>
</section>

<?php
/* =========================================================================
   Rev. 48.3 (master prompt §3.4): replaced the flat placeholder illustrations
   (cinehaus_hero / bar_counter / fingerfood_plate SVGs) with cohesive dark-mode
   UI cards built from the ch-* design system (tokens only, no inline styles).
   ====================================================================== */
?>
<section class="ch-mb" aria-label="<?= __t('CINEHAUS willkommen', 'Welcome to CINEHAUS') ?>">
    <div class="ch-grid">
        <article class="ch-card">
            <h3 class="ch-card__title"><?= icon('film') ?> <?= __t('CINEHAUS Kino', 'CINEHAUS cinema') ?></h3>
            <p class="ch-text-muted">
                <?= __t(
                    'Sechs Säle, Premieren und Originalfassungen – Kino, Bar und Lounge unter einem Dach.',
                    'Six auditoriums, premieres and original versions – cinema, bar and lounge under one roof.'
                ) ?>
            </p>
        </article>
        <article class="ch-card">
            <h3 class="ch-card__title"><?= icon('drink') ?> <?= __t('CINEHAUS Bar', 'CINEHAUS bar') ?></h3>
            <p class="ch-text-muted">
                <?= __t(
                    'Cocktails, Longdrinks und Snacks – vor der Vorstellung oder in der Pause.',
                    'Cocktails, long drinks and snacks – before the show or during the intermission.'
                ) ?>
            </p>
        </article>
        <article class="ch-card">
            <h3 class="ch-card__title"><?= icon('popcorn') ?> <?= __t('Finger Food', 'Finger food') ?></h3>
            <p class="ch-text-muted">
                <?= __t(
                    'Frisch zubereitete Kleinigkeiten aus der Bar – perfekt für den Kinoabend.',
                    'Freshly prepared bites from the bar – perfect for a cinema evening.'
                ) ?>
            </p>
        </article>
    </div>
</section>
