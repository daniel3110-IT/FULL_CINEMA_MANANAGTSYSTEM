<?php

/**
 * View: film (Rev. 45, G8-02 Pilot-Split) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/film.php).
 */

declare(strict_types=1);

?>
<div class="ch-filmdetail">
    <div class="ch-filmdetail__poster">
        <?php if ($poster !== null) : ?>
            <img src="<?= e($poster) ?>"
                 alt="Poster: <?= e($anzeigeTitel) ?>" width="400" height="600"
                 loading="lazy" referrerpolicy="no-referrer">
        <?php else : ?>
            <div class="ch-poster-ersatz" role="img"
                 aria-label="Poster: <?= e($anzeigeTitel) ?>">
                <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($anzeigeTitel, 0, 1))) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div class="ch-filmdetail__info">
        <h1 class="ch-title"><?= e($anzeigeTitel) ?></h1>

        <p class="ch-mb">
            <span class="ch-badge"><?= e($film['format']) ?></span>
            <span class="ch-badge"><?= e($film['language']) ?></span>
            <?php if ($istArchivFilm) : ?>
                <span class="ch-badge ch-badge--series">Archivfilm – nicht im Programm</span>
            <?php endif; ?>
            <?php if ($premiereZukunft) : ?>
                <span class="ch-badge ch-badge--ok">Premiere am
                    <?= e(date('d.m.Y', strtotime((string)$film['premiere_date']))) ?></span>
            <?php endif; ?>
        </p>

        <?php if ((int)$film['age_rating'] >= 12) : ?>
            <p class="ch-filmdetail__warnung">
                <?= icon('warning') ?> Freigegeben ab <?= (int)$film['age_rating'] ?> Jahren –
                Bitte Ausweispflicht beachten.
            </p>
        <?php endif; ?>

        <p class="ch-text-muted">
            <?= e((string)$film['genre']) ?> · <?= e((string)$film['duration']) ?> ·
            Ticket <?= number_format((float)$film['price'], 2, ',', '.') ?>&nbsp;&euro; ·
            Loge <?= number_format((float)$film['loge_price'], 2, ',', '.') ?>&nbsp;&euro;
        </p>

        <?php if ($anzeigeBeschr !== '') : ?>
            <p><?= e($anzeigeBeschr) ?></p>
        <?php endif; ?>

        <p class="ch-text-muted">
            <?php if (($bewertung['anzahl'] ?? 0) > 0) : ?>
                <span class="ch-badge">★ <?= number_format((float)$bewertung['durchschnitt'], 1, ',', '.') ?>/5</span>
                <?= (int)$bewertung['anzahl'] ?> Bewertung<?= (int)$bewertung['anzahl'] === 1 ? '' : 'en' ?>
            <?php else : ?>
                Noch keine Bewertungen.
            <?php endif; ?>
            · <a href="<?= e(seite('write_review', ['film' => $filmId])) ?>">Film bewerten</a>
        </p>

        <p class="ch-stack-inline">
            <?php if ($vorstellungen !== []) : ?>
                <a class="ch-btn ch-btn--primary"
                   href="<?= e(seite('seats', ['screening' => (int)$vorstellungen[0]['screening_id']])) ?>">
                    <?= icon('seat') ?> nächsten Platz wählen
                </a>
            <?php endif; ?>
            <a class="ch-btn" href="<?= e(seite('combo')) ?>"><?= icon('popcorn') ?> Kombi-Builder</a>
            <a class="ch-btn" href="<?= e(seite('program')) ?>">Zurück zum Programm</a>
            <a class="ch-btn" href="<?= e(seite('archive', ['suche' => (string)$film['title']])) ?>">
                Im Filmarchiv suchen
            </a>
            <?php if ($filmReiheId > 0) : ?>
                <a class="ch-btn" href="<?= e(seite('archive', ['reihe' => $filmReiheId])) ?>">
                    Filmreihe im Archiv
                </a>
            <?php endif; ?>
        </p>
    </div>
</div>


<section aria-label="Vorstellungen">
    <h2 class="ch-subtitle">Diese Vorstellungen sind terminiert</h2>
    <?php if ($vorstellungen === []) : ?>
        <p class="ch-text-muted">Derzeit keine Vorstellungen terminiert.</p>
    <?php else : ?>
        <div class="ch-slot-list">
            <?php foreach ($vorstellungen as $vo) : ?>
                <a class="ch-slot"
                   href="<?= e(seite('seats', ['screening' => (int)$vo['screening_id']])) ?>"
                   title="Direkt zur Sitzwahl">
                    <?= e(date('d.m.', strtotime((string)$vo['date']))) ?>
                    · <?= e(substr((string)$vo['screening_time'], 0, 5)) ?>
                    · <?= e($vo['SaalName'] ?? '?') ?>
                    <?php if (($vo['SpecialName'] ?? '') !== '') : ?>
                        <span class="ch-badge"><?= e($vo['SpecialName']) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <p><a href="<?= e(seite('screening', ['film' => $filmId])) ?>">Alle Termine &amp; Details</a></p>
    <?php endif; ?>
</section>

<section aria-label="Cast und Crew">
    <h2 class="ch-subtitle">Cast &amp; Crew</h2>
    <?php if (empty($persoenlichkeiten)) : ?>
        <p class="ch-text-muted">Derzeit keine Persönlichkeiten hinterlegt.</p>
    <?php else : ?>
        <div class="ch-card ch-mb">
            <ul class="ch-list">
                <?php foreach ($persoenlichkeiten as $p) : ?>
                    <li>
                        <strong><?= e((string)$p['anzeige_name']) ?></strong>
                        <?php if ((string)$p['anzeige_rolle'] !== '') : ?>
                            <span class="ch-badge"><?= e((string)$p['anzeige_rolle']) ?></span>
                        <?php endif; ?>
                        <?php if ((string)$p['anzeige_beschreibung'] !== '') : ?>
                            <br><span class="ch-text-muted"><?= e((string)$p['anzeige_beschreibung']) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</section>

<section aria-label="Rezensionen">
    <h2 class="ch-subtitle">Rezensionen zu diesem Film</h2>
    <?php if ($rezensionen === []) : ?>
        <p class="ch-text-muted">
            Noch keine Rezensionen zu diesem Film.
            <a href="<?= e(seite('write_review', ['film' => $filmId])) ?>">Rezension schreiben</a>
        </p>
    <?php else : ?>
        <?php foreach ($rezensionen as $rez) : ?>
            <article class="ch-card ch-mb">
                <p class="ch-mb">
                    <strong><?= e((string)($rez['name'] ?? 'Anonym')) ?></strong>
                    <?php if ($rez['rating'] !== null) : ?>
                        <span class="ch-badge"><?= (int)$rez['rating'] ?>/5</span>
                    <?php endif; ?>
                    <?php if (!empty($rez['created_at'])) : ?>
                        <small class="ch-text-muted">
                            <?= e(date('d.m.Y', strtotime((string)$rez['created_at']))) ?>
                        </small>
                    <?php endif; ?>
                </p>
                <p><?= e((string)$rez['text']) ?></p>
            </article>
        <?php endforeach; ?>
        <p><a href="<?= e(seite('reviews')) ?>">Alle Rezensionen</a></p>
    <?php endif; ?>
</section>