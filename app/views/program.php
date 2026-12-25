<?php

/**
 * View: program (Rev. 45, G8-02 Pilot-Split) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/program.php).
 */

declare(strict_types=1);

?>
<h1 class="ch-title">
    <?= $special !== null ? 'Programm: ' . e($special['name']) : 'Aktuelles Programm' ?>
</h1>

<?php if ($special !== null) : ?>
    <p class="ch-text-muted ch-mb">
        <?= $special['category'] === 'deal' ? 'Deal' : 'specials' ?> „<?= e($special['name']) ?>“ –
        es werden nur die zugeordneten Vorstellungen angezeigt.
        <a href="<?= e(seite('program')) ?>">Alles anzeigen</a>
    </p>
<?php endif; ?>

<?php if ($special !== null && !empty($specialPersonen)) : ?>
    <p class="ch-text-muted ch-mb">
        Mit dabei:
        <?php foreach ($specialPersonen as $sp) : ?>
            <span class="ch-badge"><?= e((string)$sp['anzeige_name']) ?></span>
        <?php endforeach; ?>
    </p>
<?php endif; ?>

<?php // Rev. 66 (Slice 3): archive hint notice removed from the program page
      // (client request — the notice under "Aktuelles Programm" is not needed). ?>

<?php if ($premierungen !== [] && $special === null) : ?>
    <h2 class="ch-subtitle">Premieren – demnächst auf der Leinwand</h2>
    <?php foreach ($premierungen as $eintrag) :
        $film = $eintrag['film']; ?>
        <div class="ch-card ch-mb">
            <h3 class="ch-subsubtitle">
                <?= e($film['title']) ?> – Premiere am
                <?= e(date('d.m.Y', strtotime((string)$film['premiere_date']))) ?>
            </h3>
            <p class="ch-text-muted">Vorab-Vorstellungen – direkt in die Sitzwahl:</p>
            <?php if ($eintrag['slots'] === []) : ?>
                <p class="ch-text-muted">Für diesen Film sind noch keine Vorführungen terminiert.</p>
            <?php else : ?>
                <div class="ch-slot-list">
                    <?php foreach ($eintrag['slots'] as $slot) : ?>
                        <a class="ch-slot"
                           href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>">
                            <?= e(date('d.m.', strtotime((string)$slot['date']))) ?>
                            · <?= e(substr((string)$slot['screening_time'], 0, 5)) ?>
                            · <?= e($slot['SaalName'] ?? '?') ?>
                            · <?= e($film['format']) ?>
                            · <?= e($film['language']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<h2 class="ch-subtitle"><?= $special === null ? 'Im Kino' : 'Vorstellungen' ?></h2>
<?php if ($programm === []) : ?>
    <p>Aktuell sind keine Filme im Programm<?= $special !== null ? ' für dieses Special' : '' ?>.</p>
<?php else : ?>
    <div id="qf-programm">
    <?php if ($special === null) : ?>
        <div class="ch-qf" role="group" aria-label="<?= e(__t('Schnellfilter Programm', 'Quick program filter')) ?>">
            <div class="ch-qf__gruppe" role="group" aria-label="<?= e(__t('Tag', 'Day')) ?>">
                <span class="ch-qf__label"><?= e(__t('Tag', 'Day')) ?></span>
                <button type="button" class="ch-chip ch-qf__chip is-active" data-qf-tag="alle"
                        aria-pressed="true"><?= e(__t('Alle', 'All')) ?></button>
                <button type="button" class="ch-chip ch-qf__chip" data-qf-tag="heute"
                        aria-pressed="false"><?= e(__t('Heute', 'Today')) ?></button>
                <button type="button" class="ch-chip ch-qf__chip" data-qf-tag="morgen"
                        aria-pressed="false"><?= e(__t('Morgen', 'Tomorrow')) ?></button>
                <button type="button" class="ch-chip ch-qf__chip" data-qf-tag="wochenende"
                        aria-pressed="false"><?= e(__t('Wochenende', 'Weekend')) ?></button>
            </div>
            <div class="ch-qf__gruppe" role="group"
                 aria-label="<?= e(__t('Format / Fassung', 'Format / version')) ?>">
                <span class="ch-qf__label"><?= e(__t('Format', 'Format')) ?></span>
                <button type="button" class="ch-chip ch-qf__chip is-active" data-qf-version="alle"
                        aria-pressed="true"><?= e(__t('Alle', 'All')) ?></button>
                <button type="button" class="ch-chip ch-qf__chip" data-qf-version="OV"
                        aria-pressed="false">OV</button>
                <button type="button" class="ch-chip ch-qf__chip" data-qf-version="3D"
                        aria-pressed="false">3D</button>
                <?php // Rev. 66 (Slice 5): IMAX quick filter (matches IMAX / 2D+IMAX / 3D+IMAX) ?>
                <button type="button" class="ch-chip ch-qf__chip" data-qf-version="IMAX"
                        aria-pressed="false">IMAX</button>
            </div>
            <div class="ch-qf__gruppe" role="group" aria-label="<?= e(__t('Genre', 'Genre')) ?>">
                <label class="ch-qf__label" for="qf-genre"><?= e(__t('Genre', 'Genre')) ?></label>
                <select class="ch-input ch-qf__select" id="qf-genre">
                    <option value="alle"><?= e(__t('Alle Genres', 'All genres')) ?></option>
                    <?php foreach (($genreOptionen ?? []) as $genre) : ?>
                        <option value="<?= e($genre) ?>"><?= e($genre) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    <?php endif; ?>
    <div class="ch-grid ch-grid--filme">
        <?php foreach ($programm as $eintrag) :
            $film = $eintrag['film'];
            $filmGenres = implode('|', $eintrag['genres'] ?? []);
            $filmTage = implode(' ', $eintrag['tage'] ?? []); ?>
        <article class="ch-card ch-card--film"
                 data-format="<?= e((string)($film['format'] ?? '')) ?>"
                 data-sprache="<?= e((string)($film['language'] ?? '')) ?>"
                 data-genres="<?= e($filmGenres) ?>"
                 data-tage="<?= e($filmTage) ?>">
            <?php $poster = poster_pfad($film); ?>
            <?php if ($poster !== null) : ?>
                <img class="ch-card__poster" src="<?= e($poster) ?>"
                     alt="Poster: <?= e((string)$film['title']) ?>" width="400" height="600"
                     loading="lazy" referrerpolicy="no-referrer">
            <?php endif; ?>
            <h3 class="ch-card__title"><?= e($film['title']) ?></h3>
            <?php $agg = $bewertungenByFilm[(int)$film['film_id']] ?? null; ?>
            <?php if ($agg !== null) : ?>
                <p class="ch-text-muted ch-mb">
                    <span class="ch-badge">★ <?= number_format((float)$agg['durchschnitt'], 1, ',', '.') ?>/5</span>
                    <small><?= (int)$agg['anzahl'] ?> Bewertung<?= (int)$agg['anzahl'] === 1 ? '' : 'en' ?></small>
                </p>
            <?php endif; ?>
            <p class="ch-mb">
                <span class="ch-badge"><?= e($film['format']) ?></span>
                <span class="ch-badge"><?= e($film['language']) ?></span>
                <?php if ($film['premiere_date'] !== null && strtotime((string)$film['premiere_date']) > time()) : ?>
                    <span class="ch-badge ch-badge--ok">Premiere <?= e(date('d.m.Y', strtotime((string)$film['premiere_date']))) ?></span>
                <?php endif; ?>
            </p>
            <?php if (($film['description'] ?? '') !== '') : ?>
                <p class="ch-text-muted"><?= e($film['description']) ?></p>
            <?php endif; ?>
            <ul class="ch-list ch-list--plain">
                <li><?= e($film['genre']) ?> · FSK ab <?= (int)$film['age_rating'] ?> · <?= e($film['duration']) ?></li>
                <li>Ticket: <?= number_format((float)$film['price'], 2, ',', '.') ?>&nbsp;&euro;
                    · Loge: <?= number_format((float)$film['loge_price'], 2, ',', '.') ?>&nbsp;&euro;</li>
            </ul>
            <?php if ($eintrag['slots'] === []) : ?>
                <p class="ch-text-muted">Derzeit keine Vorstellungen terminiert.</p>
            <?php else : ?>
                <div class="ch-slot-list">
                    <?php foreach ($eintrag['slots'] as $slot) : ?>
                        <a class="ch-slot"
                           href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>"
                           title="Direkt zur Sitzwahl">
                            <?= e(date('d.m.', strtotime((string)$slot['date']))) ?>
                            · <?= e(substr((string)$slot['screening_time'], 0, 5)) ?>
                            · <?= e($slot['SaalName'] ?? '?') ?>
                            <?php if (($slot['SpecialName'] ?? '') !== '') : ?>
                                <span class="ch-badge"><?= e($slot['SpecialName']) ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <a class="ch-btn ch-btn--primary"
               href="<?= e(seite('screening', ['film' => (int)$film['film_id']])) ?>">
                Alle Vorstellungen &amp; Termine
            </a>
            <a class="ch-btn"
               href="<?= e(seite('film', ['film' => (int)$film['film_id']])) ?>">
                Filmdetails
            </a>
        </article>
        <?php endforeach; ?>
    </div>
    <?php if ($special === null) : ?>
    <script>
    /* Rev. 48.3 (master prompt §3.4): quick-filter for the "Im Kino" grid (no libraries). */
    (function () {
        var wurzel = document.getElementById('qf-programm');
        if (!wurzel) { return; }
        var karten = Array.prototype.slice.call(wurzel.querySelectorAll('.ch-card--film'));
        var zustand = { tag: 'alle', version: 'alle', genre: 'alle' };
        function anwenden() {
            karten.forEach(function (karte) {
                var tage = ' ' + (karte.getAttribute('data-tage') || '') + ' ';
                var genres = '|' + (karte.getAttribute('data-genres') || '') + '|';
                var tagOk = zustand.tag === 'alle' || tage.indexOf(' ' + zustand.tag + ' ') !== -1;
                var versionOk = zustand.version === 'alle' ||
                    (zustand.version === 'OV' && karte.getAttribute('data-sprache') === 'OV') ||
                    (zustand.version === '3D' && (karte.getAttribute('data-format') || '').indexOf('3D') !== -1) ||
                    (zustand.version === 'IMAX' && (karte.getAttribute('data-format') || '').indexOf('IMAX') !== -1);
                var genreOk = zustand.genre === 'alle' || genres.indexOf('|' + zustand.genre + '|') !== -1;
                karte.hidden = !(tagOk && versionOk && genreOk);
            });
        }
        function setzeKnopfgruppe(attr, knopf) {
            wurzel.querySelectorAll('[' + attr + ']').forEach(function (anderer) {
                var aktiv = anderer === knopf;
                anderer.classList.toggle('is-active', aktiv);
                anderer.setAttribute('aria-pressed', aktiv ? 'true' : 'false');
            });
            anwenden();
        }
        wurzel.querySelectorAll('[data-qf-tag]').forEach(function (knopf) {
            knopf.addEventListener('click', function () {
                zustand.tag = knopf.getAttribute('data-qf-tag');
                setzeKnopfgruppe('data-qf-tag', knopf);
            });
        });
        wurzel.querySelectorAll('[data-qf-version]').forEach(function (knopf) {
            knopf.addEventListener('click', function () {
                zustand.version = knopf.getAttribute('data-qf-version');
                setzeKnopfgruppe('data-qf-version', knopf);
            });
        });
        var genreFeld = document.getElementById('qf-genre');
        if (genreFeld) {
            genreFeld.addEventListener('change', function () {
                zustand.genre = genreFeld.value;
                anwenden();
            });
        }
    })();
    </script>
    <?php endif; ?>
    </div>
<?php endif; ?>
