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
    <p>Aktuell sind keine Specials angeboten.</p>
<?php else : ?>
    <div class="ch-grid ch-grid--filme">
        <?php foreach ($specials as $s) : ?>
        <article class="ch-card ch-card--film">
            <?php /* Rev. 14: generischer Special-Platzhalter, bis ein Special
                     ein eigenes Bild bekommt (media/movies/poster/). */ ?>
            <img class="ch-card__poster" src="media/movies/poster/special_placeholder.svg"
                 alt="Special: <?= e($s['Name']) ?>" width="400" height="600" loading="lazy">
            <h2 class="ch-card__title"><?= icon('star') ?> <?= e($s['Name']) ?></h2>
            <?php // Rev. 25: saisonale Special-Vorführungen mit Icon + Zielgruppe ?>
            <p class="ch-mb"><?= saison_badge($s['Saison'] ?? null, $s['Zielgruppe'] ?? 'alle') ?></p>
            <?php if ($s['Beschreibung'] !== null) : ?>
                <p class="ch-text-muted"><?= e($s['Beschreibung']) ?></p>
            <?php endif; ?>
            <p class="ch-mb">
                <span class="ch-badge"><?= (int)$s['Vorstellungen'] ?> Vorstellung<?= $s['Vorstellungen'] === 1 ? '' : 'en' ?></span>
            </p>
            <a class="ch-btn ch-btn--primary"
               href="<?= e(seite('program', ['special' => $s['ID']])) ?>">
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
            <img class="ch-card__poster" src="media/movies/poster/special_placeholder.svg"
                 alt="Event: <?= e($ev['Name']) ?>" width="400" height="600" loading="lazy">
            <h2 class="ch-card__title"><?= icon('star') ?> <?= e($ev['Name']) ?></h2>
            <?php if ($ev['FilmTitel'] !== null && $ev['ID_Film'] !== null) : ?>
                <p class="ch-text-muted">Film:
                    <a href="<?= e(seite('film', ['film' => $ev['ID_Film']])) ?>"><?= e($ev['FilmTitel']) ?></a>
                </p>
            <?php endif; ?>
            <?php if ($ev['Beschreibung'] !== null) : ?>
                <p class="ch-text-muted"><?= e($ev['Beschreibung']) ?></p>
            <?php endif; ?>
            <p class="ch-mb">
                <span class="ch-badge"><?= (int)$ev['Vorstellungen'] ?> Vorstellung<?= (int)$ev['Vorstellungen'] === 1 ? '' : 'en' ?></span>
            </p>
            <a class="ch-btn ch-btn--primary"
               href="<?= e(seite('program', ['special' => $ev['ID']])) ?>">
                Zum Event-Programm
            </a>
        </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>