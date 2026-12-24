<?php

/**
 * View: archive (Rev. 45, G8-02 Pilot-Split) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/archive.php).
 */

declare(strict_types=1);

?>
<style>
/* Rev. 44 – Archiv-Badges (Klassiker / Filmreihe) */
.ch-badge--classic { background: linear-gradient(135deg,#f6d365,#fda085); color:#3a2500; font-weight:700; }
.ch-badge--series  { background:#1f3b73; color:#ffffff; font-weight:600; }
.ch-series-head .ch-card__title { display:flex; align-items:center; gap:0.6rem; }
</style>

<h1 class="ch-title">Filmarchiv</h1>
<p class="ch-text-muted ch-mb">
    Entdecken Sie unser Archiv: <strong>Klassiker</strong>, komplette
    <strong>Filmreihen</strong> und frühere Kinohighlights – sortiert, filterbar
    und klar gekennzeichnet.
</p>

<form class="ch-form ch-mb" method="get" action="index.php">
    <input type="hidden" name="seite" value="archive">
    <div class="ch-form-row">
        <div class="ch-field">
            <label class="ch-label" for="f-suche">Name / Titel / Filmreihe</label>
            <input class="ch-input" type="search" id="f-suche" name="suche" maxlength="110"
                   value="<?= e($filter['suche']) ?>" placeholder="z. B. Godfather, Matrix …">
        </div>
        <div class="ch-field">
            <label class="ch-label" for="f-typ">Typ</label>
            <select class="ch-input" id="f-typ" name="typ">
                <?php
                $typOptionen = [
                    'alle'     => 'Alle Archivfilme',
                    'classic'  => 'Nur Klassiker',
                    'serie'    => 'Nur Filmreihen',
                    'standard' => 'Standard-Archiv',
                ];
                foreach ($typOptionen as $wert => $label) : ?>
                    <option value="<?= e($wert) ?>" <?= $filter['typ'] === $wert ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="ch-form-row">
        <div class="ch-field">
            <label class="ch-label" for="f-genre">Genre</label>
            <select class="ch-input" id="f-genre" name="genre">
                <option value="">Alle Genres</option>
                <?php foreach ($genreListe as $g) : ?>
                    <option value="<?= e($g) ?>" <?= $filter['genre'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="f-reihe">Filmreihe</label>
            <select class="ch-input" id="f-reihe" name="reihe">
                <option value="">Alle Filmreihen</option>
                <?php foreach ($reihen as $r) : ?>
                    <option value="<?= (int)$r['ID_Reihe'] ?>" <?= (int)$filter['reihe'] === (int)$r['ID_Reihe'] ? 'selected' : '' ?>>
                        <?= e((string)$r['Name']) ?> (<?= (int)$r['teile'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ch-field">
            <label class="ch-label" for="f-jahr">Erscheinungsjahr</label>
            <input class="ch-input" type="number" id="f-jahr" name="jahr" min="1900" max="2100"
                   value="<?= $filter['jahr'] > 0 ? (int)$filter['jahr'] : '' ?>" placeholder="z. B. 1999">
        </div>
    </div>
    <p class="ch-stack-inline">
        <button class="ch-btn ch-btn--primary" type="submit">Filtern</button>
        <?php if ($hatFilter) : ?>
            <a class="ch-btn" href="<?= e(seite('archive')) ?>">Filter zurücksetzen</a>
        <?php endif; ?>
        <small class="ch-text-muted"><?= $anzahl ?> Film<?= $anzahl === 1 ? '' : 'e' ?> gefunden</small>
    </p>
</form>

<?php if ($aktiveReihe !== null) : ?>
    <section class="ch-card ch-mb ch-series-head">
        <h2 class="ch-card__title">
            <span class="ch-badge ch-badge--series">Filmreihe</span>
            <?= e((string)$aktiveReihe['Name']) ?>
        </h2>
        <p class="ch-text-muted">
            <?= (int)$aktiveReihe['teile'] ?> Teile – in chronologischer Reihenfolge
            (nach <code>series_order</code>) angezeigt.
        </p>
    </section>
<?php endif; ?>

<?php if ($filme === []) : ?>
    <p class="ch-card">Keine Filme für diese Filter gefunden.
        <?php if ($hatFilter) :
            ?>Bitte <a href="<?= e(seite('archive')) ?>">Filter zurücksetzen</a>.<?php
        endif; ?>
    </p>
<?php else : ?>
    <div class="ch-grid ch-grid--filme">
        <?php foreach ($filme as $film) : ?>
            <?php $poster = poster_pfad($film);
            $istSerie = !empty($film['series_id']); ?>
            <article class="ch-card ch-card--film">
                <?php if ($poster !== null) : ?>
                    <img class="ch-card__poster" src="<?= e($poster) ?>"
                         alt="Poster: <?= e((string)$film['Titel']) ?>" width="400" height="600"
                         loading="lazy" referrerpolicy="no-referrer">
                <?php else : ?>
                    <div class="ch-poster-ersatz" role="img" aria-label="Poster: <?= e((string)$film['Titel']) ?>">
                        <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$film['Titel'], 0, 1))) ?></span>
                    </div>
                <?php endif; ?>
                <h3 class="ch-card__title"><?= e((string)$film['Titel']) ?></h3>
                <p class="ch-mb">
                    <?php if ((int)$film['is_classic'] === 1) : ?>
                        <span class="ch-badge ch-badge--classic">★ Klassiker</span>
                    <?php endif; ?>
                    <?php if ($istSerie && !empty($film['series_name'])) : ?>
                        <span class="ch-badge ch-badge--series">
                            <?= e((string)$film['series_name']) ?> #<?= (int)$film['series_order'] ?>
                        </span>
                    <?php endif; ?>
                    <span class="ch-badge"><?= e((string)$film['Format']) ?></span>
                    <?php if ((int)$film['Erscheinungsjahr'] > 0) : ?>
                        <span class="ch-badge"><?= (int)$film['Erscheinungsjahr'] ?></span>
                    <?php endif; ?>
                </p>
                <?php if (($film['Beschreibung'] ?? '') !== '') : ?>
                    <p class="ch-text-muted"><?= e((string)$film['Beschreibung']) ?></p>
                <?php endif; ?>
                <ul class="ch-list ch-list--plain">
                    <li><?= e((string)$film['Genre']) ?> · FSK ab <?= (int)$film['FSK'] ?> · <?= e((string)$film['Laenge']) ?></li>
                    <?php if (($film['Regisseur'] ?? '') !== '') : ?>
                        <li>Regie: <?= e((string)$film['Regisseur']) ?></li>
                    <?php endif; ?>
                </ul>
                <?php if ($istSerie && !empty($film['series_id'])) : ?>
                    <a class="ch-btn ch-btn--small"
                       href="<?= e(seite('archive', ['reihe' => (int)$film['series_id']])) ?>">
                        Ganze Filmreihe ansehen
                    </a>
                <?php endif; ?>
                <a class="ch-btn ch-btn--small"
                   href="<?= e(seite('film', ['film' => (int)$film['ID_Film']])) ?>">
                    Filmdetails ansehen
                </a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
