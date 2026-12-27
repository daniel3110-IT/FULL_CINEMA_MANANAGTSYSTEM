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
    <?php // Rev. 101: collapsible day → film → hall accordion list (partial keeps this file < 350 lines). ?>
    <?php require __DIR__ . '/program/_liste.php'; ?>
    <?php // Rev. 101: the script also wires the expand/collapse-all buttons, so it
          // runs for special-filtered views too (quick-filter chips simply do
          // not exist there). ?>
    <script>
    /* Rev. 101: collapsible programme — expand/collapse all + quick filter.
       Day chips filter the day groups (data-prog-tag), version/genre chips
       filter the films inside (data-format/-sprache/-genres); day groups
       without a visible film are hidden. No libraries. */
    (function () {
        var wurzel = document.getElementById('qf-programm');
        if (!wurzel) { return; }
        var tage = Array.prototype.slice.call(wurzel.querySelectorAll('[data-prog-day]'));
        var zustand = { tag: 'alle', version: 'alle', genre: 'alle' };
        function anwenden() {
            var filterAktiv = zustand.version !== 'alle' || zustand.genre !== 'alle';
            tage.forEach(function (tagEl) {
                var tagFlags = ' ' + (tagEl.getAttribute('data-prog-tag') || '') + ' ';
                var tagOk = zustand.tag === 'alle' || tagFlags.indexOf(' ' + zustand.tag + ' ') !== -1;
                var sichtbar = 0;
                tagEl.querySelectorAll('[data-prog-film]').forEach(function (filmEl) {
                    var versionOk = zustand.version === 'alle' ||
                        (zustand.version === 'OV' && filmEl.getAttribute('data-sprache') === 'OV') ||
                        (zustand.version === '3D' && (filmEl.getAttribute('data-format') || '').indexOf('3D') !== -1) ||
                        (zustand.version === 'IMAX' && (filmEl.getAttribute('data-format') || '').indexOf('IMAX') !== -1);
                    var genres = '|' + (filmEl.getAttribute('data-genres') || '') + '|';
                    var genreOk = zustand.genre === 'alle' || genres.indexOf('|' + zustand.genre + '|') !== -1;
                    var zeige = versionOk && genreOk;
                    filmEl.hidden = !zeige;
                    if (zeige) { sichtbar++; }
                });
                tagEl.hidden = !tagOk || (filterAktiv && sichtbar === 0);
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
        wurzel.querySelectorAll('[data-prog-all]').forEach(function (knopf) {
            knopf.addEventListener('click', function () {
                var oeffnen = knopf.getAttribute('data-prog-all') === 'open';
                wurzel.querySelectorAll('details[data-prog-day], details[data-prog-film]').forEach(function (d) {
                    d.open = oeffnen;
                });
            });
        });
    })();
    </script>
    </div>
<?php endif; ?>
