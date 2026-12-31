<?php

/**
 * View: specials (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/specials.php).
 */

?>
<h1 class="ch-title">Specials</h1>
<p class="ch-text-muted ch-mb">
    Exklusive Vorführ-Formate im CINEHAUS – von der Preview-Vorpremiere bis zum Kinderkino.
</p>

<?php if ($specials === []) : ?>
    <div class="ch-empty">
        <span class="ch-empty__icon" aria-hidden="true"><?= icon('star') ?></span>
        <span class="ch-empty__titel"><?= e(__t(
            'Aktuell sind keine Specials angeboten.',
            'No specials on offer right now.'
        )) ?></span>
        <span class="ch-empty__text"><?= e(__t(
            'Neue Specials und Events werden hier angekündigt.',
            'New specials and events will be announced here.'
        )) ?></span>
    </div>
<?php else : ?>
    <div class="ch-grid ch-grid--filme">
        <?php foreach ($specials as $s) : ?>
        <article class="ch-card ch-card--film">
            <?php /* Rev. 14: generischer Special-Platzhalter, bis ein Special
                     ein eigenes Bild bekommt (media/movies/poster/). */ ?>
            <img class="ch-card__poster" src="media/movies/placeholderposter/special_placeholder.svg"
                 alt="Special: <?= e($s['name']) ?>" width="400" height="600" loading="lazy">
            <h2 class="ch-card__title"><?= icon('star') ?> <?= e($s['name']) ?></h2>
            <?php // Rev. 25: saisonale Special-Vorführungen mit Icon + Zielgruppe ?>
            <p class="ch-mb"><?= saison_badge($s['season'] ?? null, $s['target_group'] ?? 'alle') ?></p>
            <?php if ($s['description'] !== null) : ?>
                <p class="ch-text-muted"><?= e($s['description']) ?></p>
            <?php endif; ?>
            <p class="ch-mb">
                <span class="ch-badge"><?= (int)$s['Vorstellungen'] ?> Vorstellung<?= $s['Vorstellungen'] === 1 ? '' : 'en' ?></span>
            </p>
            <a class="ch-btn ch-btn--primary"
               href="<?= e(seite('program', ['special' => $s['id']])) ?>">
                Zum gefilterten Programm
            </a>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($events !== []) : ?>
    <h2 class="ch-subtitle">Einmalige Special-Vorführungen (Events)</h2>
    <p class="ch-text-muted ch-mb">
        Einmalige Vorführungen wie Community-Vorführungen oder Premiere – möglich im
        großen Saal, kleinen Saal und in den Luxus-Lounges. Jeweils verknüpft mit dem Film.
    </p>
    <div class="ch-grid ch-grid--filme">
        <?php foreach ($events as $ev) : ?>
        <article class="ch-card ch-card--film">
            <img class="ch-card__poster" src="media/movies/placeholderposter/special_placeholder.svg"
                 alt="Event: <?= e($ev['name']) ?>" width="400" height="600" loading="lazy">
            <h2 class="ch-card__title"><?= icon('star') ?> <?= e($ev['name']) ?></h2>
            <?php if ($ev['FilmTitel'] !== null && $ev['film_id'] !== null) : ?>
                <p class="ch-text-muted">Film:
                    <a href="<?= e(seite('film', ['film' => $ev['film_id']])) ?>"><?= e($ev['FilmTitel']) ?></a>
                </p>
            <?php endif; ?>
            <?php if ($ev['description'] !== null) : ?>
                <p class="ch-text-muted"><?= e($ev['description']) ?></p>
            <?php endif; ?>
            <p class="ch-mb">
                <span class="ch-badge"><?= (int)$ev['Vorstellungen'] ?> Vorstellung<?= (int)$ev['Vorstellungen'] === 1 ? '' : 'en' ?></span>
            </p>
            <a class="ch-btn ch-btn--primary"
               href="<?= e(seite('program', ['special' => $ev['id']])) ?>">
                Zum Event-Programm
            </a>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>