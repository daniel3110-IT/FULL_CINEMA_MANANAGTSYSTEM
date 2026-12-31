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
            <?php
            /* Rev. 104: show at most 6 preview slots per premiere (the calendar
               spans a year) and link to the full screening list. */
            $premiereSlots = array_slice($eintrag['slots'], 0, 6);
            ?>
            <?php if ($premiereSlots === []) : ?>
                <p class="ch-text-muted">
                    Keine Vorab-Vorstellungen im gewählten Zeitraum –
                    <a href="<?= e(seite('screening', ['film' => (int)$film['film_id']])) ?>">alle Termine ansehen</a>.
                </p>
            <?php else : ?>
                <div class="ch-slot-list">
                    <?php foreach ($premiereSlots as $slot) : ?>
                        <a class="ch-slot"
                           href="<?= e(seite('seats', ['screening' => (int)$slot['screening_id']])) ?>">
                            <?= e(date('d.m.', strtotime((string)$slot['date']))) ?>
                            · <?= e(substr((string)$slot['screening_time'], 0, 5)) ?>
                            · <?= e($slot['SaalName'] ?? '?') ?>
                            · <?= e($film['format']) ?>
                            · <?= e($film['language']) ?>
                        </a>
                    <?php endforeach; ?>
                    <?php if (count($eintrag['slots']) > count($premiereSlots)) : ?>
                        <a class="ch-slot ch-slot--mehr"
                           href="<?= e(seite('screening', ['film' => (int)$film['film_id']])) ?>">
                            + <?= count($eintrag['slots']) - count($premiereSlots) ?> weitere im Zeitraum
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($special === null) : ?>
<section class="pf-bar" data-pf-bar aria-label="<?= e(__t('Suche und Filter', 'Search and filters')) ?>">
    <div class="pf-bar__row">
        <div class="pf-field pf-field--search">
            <label class="pf-label" for="pf-q"><?= e(__t('Film suchen', 'Search films')) ?></label>
            <div class="pf-search">
                <input class="ch-input pf-search__input" id="pf-q" type="search" name="pf_q"
                       placeholder="<?= e(__t('Titel, Genre, Stichwort …', 'Title, genre, keyword …')) ?>"
                       autocomplete="off">
                <button type="button" class="pf-search__clear" data-pf-clear hidden
                        aria-label="<?= e(__t('Suche löschen', 'Clear search')) ?>">×</button>
            </div>
        </div>
        <div class="pf-field">
            <label class="pf-label" for="pf-saal"><?= e(__t('Saal', 'Auditorium')) ?></label>
            <select class="ch-input pf-select" id="pf-saal">
                <option value="alle"><?= e(__t('Alle Säle', 'All auditoriums')) ?></option>
                <?php foreach (array_keys($filterSaelle ?? []) as $saalName) : ?>
                    <option value="<?= e((string)$saalName) ?>"><?= e((string)$saalName) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="pf-field">
            <label class="pf-label" for="pf-format"><?= e(__t('Format', 'Format')) ?></label>
            <select class="ch-input pf-select" id="pf-format">
                <option value="alle"><?= e(__t('Alle Formate', 'All formats')) ?></option>
                <?php foreach (array_keys($filterFormate ?? []) as $fmt) : ?>
                    <option value="<?= e((string)$fmt) ?>"><?= e((string)$fmt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="pf-field">
            <label class="pf-label" for="pf-sprache"><?= e(__t('Sprache', 'Language')) ?></label>
            <select class="ch-input pf-select" id="pf-sprache">
                <option value="alle"><?= e(__t('Alle Sprachen', 'All languages')) ?></option>
                <?php foreach (array_keys($filterSprachen ?? []) as $sprache) : ?>
                    <option value="<?= e((string)$sprache) ?>"><?= e((string)$sprache) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="pf-field">
            <label class="pf-label" for="pf-fsk">FSK</label>
            <select class="ch-input pf-select" id="pf-fsk">
                <option value="alle"><?= e(__t('Alle Altersfreigaben', 'All age ratings')) ?></option>
                <?php foreach (array_keys($filterFsk ?? []) as $fsk) : ?>
                    <option value="<?= (int)$fsk ?>">FSK <?= (int)$fsk ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="pf-bar__row pf-bar__row--pills">
        <div class="pf-group" role="group" aria-label="<?= e(__t('Tag', 'Day')) ?>">
            <span class="pf-label"><?= e(__t('Tag', 'Day')) ?></span>
            <button type="button" class="ch-chip pf-chip is-active" data-pf-date="alle" aria-pressed="true"><?= e(__t('Alle Tage', 'All days')) ?></button>
            <button type="button" class="ch-chip pf-chip" data-pf-date="heute" aria-pressed="false"><?= e(__t('Heute', 'Today')) ?></button>
            <button type="button" class="ch-chip pf-chip" data-pf-date="morgen" aria-pressed="false"><?= e(__t('Morgen', 'Tomorrow')) ?></button>
            <button type="button" class="ch-chip pf-chip" data-pf-date="wochenende" aria-pressed="false"><?= e(__t('Wochenende', 'Weekend')) ?></button>
            <?php $tagChips = 0; ?>
            <?php foreach (($filterTage ?? []) as $datum => $tagInfo) : ?>
                <?php if ($tagInfo['isHeute'] || $tagInfo['isMorgen'] || $tagChips >= 5) { continue; } ?>
                <?php $tagChips++; ?>
                <button type="button" class="ch-chip pf-chip" data-pf-date="<?= e((string)$datum) ?>" aria-pressed="false">
                    <?= e((string)$tagInfo['label']) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="pf-group" role="group" aria-label="<?= e(__t('Uhrzeit', 'Time of day')) ?>">
            <span class="pf-label"><?= e(__t('Uhrzeit', 'Time')) ?></span>
            <button type="button" class="ch-chip pf-chip is-active" data-pf-time="alle" aria-pressed="true"><?= e(__t('Alle Zeiten', 'All times')) ?></button>
            <button type="button" class="ch-chip pf-chip" data-pf-time="nachmittag" aria-pressed="false"><?= e(__t('Nachmittag (< 17:00)', 'Afternoon (< 17:00)')) ?></button>
            <button type="button" class="ch-chip pf-chip" data-pf-time="abend" aria-pressed="false"><?= e(__t('Abend (17:00–21:30)', 'Evening (17:00–21:30)')) ?></button>
            <button type="button" class="ch-chip pf-chip" data-pf-time="spaet" aria-pressed="false"><?= e(__t('Spätvorstellung (> 21:30)', 'Late show (> 21:30)')) ?></button>
        </div>
        <div class="pf-group" role="group" aria-label="<?= e(__t('Zeitraum', 'Period')) ?>">
            <span class="pf-label"><?= e(__t('Zeitraum', 'Period')) ?></span>
            <?php $zeitraumChips = [7 => __t('7 Tage', '7 days'), 14 => __t('14 Tage', '14 days'), 30 => __t('30 Tage', '30 days')]; ?>
            <?php foreach ($zeitraumChips as $tageWert => $tageText) : ?>
                <a class="ch-chip pf-chip<?= (int)$tage === $tageWert ? ' is-active' : '' ?>"
                   href="<?= e(seite('program', ['tage' => $tageWert])) ?>"
                   <?= (int)$tage === $tageWert ? 'aria-current="true"' : '' ?>><?= e($tageText) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <p class="pf-count" data-pf-count role="status" aria-live="polite"></p>
</section>
<?php endif; ?>

<h2 class="ch-subtitle"><?= $special === null ? 'Im Kino' : 'Vorstellungen' ?></h2>
<?php if ($programm === []) : ?>
    <div class="ch-empty">
        <span class="ch-empty__titel"><?= e(__t(
            'Aktuell sind keine Filme im Programm.',
            'No films in the programme right now.'
        )) ?><?= $special !== null ? ' ' . e(__t('(für dieses Special)', '(for this special)')) : '' ?></span>
        <span class="ch-empty__text"><?= e(__t(
            'Schau bald wieder vorbei – das Programm wird laufend aktualisiert.',
            'Check back soon – the programme is updated regularly.'
        )) ?></span>
    </div>
<?php else : ?>
    <div class="pf-empty" data-pf-empty hidden>
        <p><?= e(__t(
            'Keine Filme für diese Filterkombination gefunden.',
            'No films match this filter combination.'
        )) ?></p>
        <button type="button" class="ch-btn ch-btn--primary" data-pf-reset>
            <?= e(__t('Filter zurücksetzen', 'Reset filters')) ?>
        </button>
    </div>
    <?php // Rev. 105: movie cards (date-grouped previews + collapsed details drawer). ?>
    <?php require __DIR__ . '/program/_liste.php'; ?>
    <?php $pfJsVer = (int)(@filemtime(__DIR__ . '/../assets/js/program_filter.js') ?: 1); ?>
    <script type="module" src="assets/js/program_filter.js?v=<?= $pfJsVer ?>"></script>
<?php endif; ?>

