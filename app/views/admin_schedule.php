<?php

/**
 * View: admin_schedule (G8-02 Phase 3 / Rev. 58 merged schedule).
 * Variables are provided by the controller (app/controllers/admin_schedule.php).
 * Rev. 58: merged cinema programme + screening schedule page — collapsible panels,
 * persistent top filter bar (halls/films), edit-mode toggle with inline row
 * editing and multi-hall badges. Panel open-state persists via localStorage.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

$basisGet = [];
if ($filterSaal !== []) {
    $basisGet['saal'] = $filterSaal;
}
if ($filterFilm > 0) {
    $basisGet['film'] = $filterFilm;
}
// Rev. 81: keep the chosen sort state in week navigation / edit-mode links.
if ($sortBy !== 'datum') {
    $basisGet['sort'] = $sortBy;
}
if ($sortDir === 'DESC') {
    $basisGet['dir'] = 'desc';
}
$sortOptionen = [
    'datum'   => __t('Datum', 'Date'),
    'uhrzeit' => __t('Uhrzeit', 'Time'),
    'saal'    => __t('Saal', 'Auditorium'),
    'film'    => __t('Film', 'Film'),
    'special' => __t('Special/Deal', 'Special/deal'),
];
$wocheVor = date('Y-m-d', strtotime('-7 days', $montag));
$wocheNach = date('Y-m-d', strtotime('+7 days', $montag));
$loeschFrage = e(__t('Vorstellung löschen?', 'Delete screening?'));
?>
<?php if (empty($inAdminShell)) :
    ?><?= ch_page_header(__t('Management-Interface: Kinoplan & Zeitplan', 'Management Interface: Cinema schedule & timeline')) ?><?php
endif; ?>

<?= ch_page_feedback([], implode(' · ', $fehler), implode(' · ', $erfolg)) ?>

<?php if ($saete === []) : // Rev. F069: empty state — zero halls (two-mode-init). ?>
<section class="ch-empty-state ch-card">
    <p><?= e(__t('Keine Säle konfiguriert – der Spielplan benötigt mindestens einen Saal.', 'No halls configured – the schedule requires at least one hall.')) ?>
    <?php if (hat_recht('halls.manage') || hat_rolle('mgmt')) : ?><a class="ch-btn ch-btn--primary" href="<?= e(seite('admin_halls')) ?>"><?= e(__t('Säle verwalten', 'Manage halls')) ?></a><?php endif; ?></p>
</section>
<?php endif; ?>

<?php // Rev. 97: 1-year schedule generator — all halls, active + archive films. ?>
<form class="ch-filterbar" method="post" action="<?= e(seite('admin_schedule')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="aktion" value="generate_1year">
    <div class="ch-field">
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('1-Jahres-Spielplan erzeugen (alle Säle)', 'Generate 1-year schedule (all halls)')) ?>
        </button>
        <span class="ch-pos-sub"><?= e(__t(
            '365 Tage · aktive + Archiv-Filme · konfliktfrei · idempotent',
            '365 days · active + archive films · conflict-free · idempotent'
        )) ?></span>
    </div>
</form>

<?php // Rev. 58: persistent top filter bar — halls + film, applies to BOTH panels. ?>
<form class="ch-filterbar" method="get" action="index.php" role="search">
    <input type="hidden" name="seite" value="admin_schedule">
    <?php if ($editModus) : ?><input type="hidden" name="modus" value="bearbeiten"><?php endif; ?>
    <?php // Rev. 94: compact horizontal auditorium filter chips (replaces the
          // tall vertical checkbox list); the Filtern button sits inline right. ?>
    <div class="ch-field ch-filterbar__saele">
        <span class="ch-label"><?= e(__t('Säle', 'Auditoriums')) ?></span>
        <div class="ch-chips" role="group" aria-label="<?= e(__t('Säle filtern', 'Filter auditoriums')) ?>">
            <?php foreach ($saete as $s) : ?>
                <label class="ch-chip">
                    <input type="checkbox" name="saal[]" value="<?= (int)$s['hall_id'] ?>"
                        <?= in_array((int)$s['hall_id'], $filterSaal, true) ? 'checked' : '' ?>>
                    <span><?= e($s['name']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="plan-film"><?= e(__t('Film', 'Film')) ?></label>
        <select class="ch-input" id="plan-film" name="film">
            <option value="0"><?= e(__t('Alle Filme', 'All films')) ?></option>
            <?php foreach ($filme as $f) : ?>
                <option value="<?= (int)$f['film_id'] ?>" <?= $filterFilm === (int)$f['film_id'] ? 'selected' : '' ?>>
                    <?= e($f['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php // Rev. 81: sort control at the top (applies to the Kinoplan list). ?>
    <div class="ch-field">
        <label class="ch-label" for="plan-sort"><?= e(__t('Sortieren nach', 'Sort by')) ?></label>
        <select class="ch-input" id="plan-sort" name="sort">
            <?php foreach ($sortOptionen as $sKey => $sLabel) : ?>
                <option value="<?= e((string)$sKey) ?>" <?= $sortBy === $sKey ? 'selected' : '' ?>>
                    <?= e($sLabel) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="ch-field">
        <label class="ch-label" for="plan-dir"><?= e(__t('Reihenfolge', 'Order')) ?></label>
        <select class="ch-input" id="plan-dir" name="dir">
            <option value="asc" <?= $sortDir !== 'DESC' ? 'selected' : '' ?>>
                ↑ <?= e(__t('aufsteigend', 'ascending')) ?>
            </option>
            <option value="desc" <?= $sortDir === 'DESC' ? 'selected' : '' ?>>
                ↓ <?= e(__t('absteigend', 'descending')) ?>
            </option>
        </select>
    </div>
    <button class="ch-btn ch-btn--primary" type="submit"><?= icon('info') ?> <?= e(__t('Filtern', 'Filter')) ?></button>
    <a class="ch-btn" href="<?= e(seite('admin_schedule')) ?>"><?= e(__t('Zurücksetzen', 'Reset')) ?></a>
    <?php // Rev. 58: Edit-Mode toggle (inline row editing). ?>
    <?php if ($editModus) : ?>
        <a class="ch-btn" href="<?= e(seite('admin_schedule', $basisGet)) ?>"><?= e(__t('Bearbeiten beenden', 'End editing')) ?></a>
    <?php else : ?>
        <a class="ch-btn" href="<?= e(seite('admin_schedule', $basisGet + ['modus' => 'bearbeiten'])) ?>"><?= icon('ticket') ?> <?= e(__t('Bearbeitungsmodus', 'Edit mode')) ?></a>
    <?php endif; ?>
</form>

<?php // Rev. 94: the cramped inline "Mehrsaal-Filme" list became a toggleable
      // "Farblegende anzeigen" popover with a responsive 3–4 column grid. ?>
<?php if ($filmSaalBadges !== []) : ?>
    <details class="ch-legend">
        <summary class="ch-btn ch-btn--small">
            <?= icon('info') ?> <?= e(__t('Farblegende anzeigen', 'Show colour legend')) ?>
        </summary>
        <ul class="ch-legend__grid"
            aria-label="<?= e(__t('Filme in mehreren Sälen', 'Films in multiple auditoriums')) ?>">
            <?php foreach ($filmSaalBadges as $fb) : ?>
                <li class="ch-legend__item">
                    <span class="ch-badge"><?= e($fb['titel']) ?></span>
                    <small class="ch-text-muted">
                        <?= count($fb['saele']) ?> <?= e(__t('Säle', 'halls')) ?>
                        (<?= e(implode(', ', $fb['saele'])) ?>)
                    </small>
                </li>
            <?php endforeach; ?>
        </ul>
    </details>
<?php endif; ?>

<?php // Panel 1: Kinoplan (collapsible accordion). ?>
<details id="kinoplan" class="ch-card ch-mb ch-details-card" open>
    <summary><?= e(__t('Kinoplan', 'Cinema schedule')) ?> (<?= count($plan) ?>)</summary>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Neue Vorstellung', 'New screening')) ?></h2>
    <form class="ch-form" method="post" action="<?= e(seite('admin_schedule')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="anlegen">
        <div class="ch-field"><label class="ch-label"><?= e(__t('Film', 'Film')) ?></label>
            <select class="ch-input" name="id_film" required>
                <?php foreach ($filme as $f) : ?>
                    <option value="<?= (int)$f['film_id'] ?>"><?= e($f['title']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="ch-field"><label class="ch-label"><?= e(__t('Saal', 'Auditorium')) ?></label>
            <select class="ch-input" name="id_saal" required>
                <?php foreach ($saete as $s) : ?>
                    <option value="<?= (int)$s['hall_id'] ?>"><?= e($s['name']) ?>
                        (<?= match ((string)$s['type']) {
                            'imax'   => 'IMAX · 2D+3D',
                            'lounge' => 'Luxus-Lounge · nur Events',
                            'gross'  => (string)($s['formats'] ?? '2D') === '2D+3D' ? 'groß · 2D+3D' : 'groß',
                            default  => 'klein',
                         } ?>)</option>
                <?php endforeach; ?>
            </select></div>
        <div class="ch-field"><label class="ch-label">
            <?= e(__t('Special/Deal (optional)', 'Special/deal (optional)')) ?></label>
            <select class="ch-input" name="id_special">
                <option value="0"><?= e(__t('– ohne –', '– none –')) ?></option>
                <?php foreach ($specials as $sp) : ?>
                    <option value="<?= (int)$sp['id'] ?>">
                        <?= match ($sp['category']) {
                            'deal' => 'Deal', 'event' => 'event', default => 'specials'
                        } ?>: <?= e($sp['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select></div>
        <div class="ch-field"><label class="ch-label"><?= e(__t('Datum', 'Date')) ?></label>
            <input class="ch-input" type="date" name="datum" required></div>
        <div class="ch-field"><label class="ch-label"><?= e(__t('Uhrzeit', 'Time')) ?></label>
            <input class="ch-input" type="time" name="uhrzeit" required></div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?>
            <?= e(__t('Im Kinoplan anlegen', 'Create in cinema schedule')) ?></button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Vorstellungen', 'Screenings')) ?> (<?= count($plan) ?>)</h2>
    <?php if (!$plan) : ?>
        <div class="ch-empty">
            <span class="ch-empty__icon" aria-hidden="true"><?= icon('calendar') ?></span>
            <span class="ch-empty__titel"><?= e(__t('Noch keine Vorstellungen.', 'No screenings yet.')) ?></span>
            <span class="ch-empty__text">
                <?= e(__t(
                    'Lege oben im Formular die erste Vorstellung an.',
                    'Create the first screening with the form above.'
                )) ?>
            </span>
        </div>
    <?php else : ?>
        <?php $konfliktIds = schedule_conflict_ids($plan); // Phase II S2-003 (F-041) ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr>
                    <th><?= e(__t('Datum', 'Date')) ?></th><th><?= e(__t('Uhrzeit', 'Time')) ?></th>
                    <th><?= e(__t('Saal', 'Auditorium')) ?></th><th>Film</th>
                    <th><?= e(__t('Special/Deal', 'Special/deal')) ?></th><th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($plan as $p) : ?>
                    <tr<?= $editModus ? '' : ' draggable="true" data-sid="' . (int)$p['screening_id']
                        . '" data-hall="' . (int)($p['hall_id'] ?? 0) . '" class="ch-sched-row"' ?>>
                        <td><?= e($p['date']) ?></td>
                        <?php if ($editModus) : ?>
                            <td colspan="4">
                                <form class="ch-form ch-form--inline" method="post"
                                      action="<?= e(seite('admin_schedule', $basisGet + ['modus' => 'bearbeiten'])) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="bearbeiten">
                                    <input type="hidden" name="id_auffuehrung" value="<?= (int)$p['screening_id'] ?>">
                                    <div class="ch-field">
                                        <label class="ch-label"><?= e(__t('Uhrzeit', 'Time')) ?></label>
                                        <input class="ch-input" type="time" name="uhrzeit"
                                               value="<?= e(substr((string)$p['screening_time'], 0, 5)) ?>" required>
                                    </div>
                                    <div class="ch-field">
                                        <label class="ch-label"><?= e(__t('Saal', 'Auditorium')) ?></label>
                                        <select class="ch-input" name="id_saal" required>
                                            <?php foreach ($saete as $s) : ?>
                                                <option value="<?= (int)$s['hall_id'] ?>"
                                                    <?= (int)$p['hall_id'] === (int)$s['hall_id'] ? 'selected' : '' ?>>
                                                    <?= e($s['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="ch-field">
                                        <label class="ch-label"><?= e(__t('Special/Deal', 'Special/deal')) ?></label>
                                        <select class="ch-input" name="id_special">
                                            <option value="0"><?= e(__t('– ohne –', '– none –')) ?></option>
                                            <?php foreach ($specials as $sp) : ?>
                                                <option value="<?= (int)$sp['id'] ?>"
                                                    <?= (int)($p['special_id'] ?? 0) === (int)$sp['id']
                                                        ? 'selected' : '' ?>>
                                                    <?= e($sp['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button class="ch-btn ch-btn--small ch-btn--primary" type="submit">
                                        <?= e(__t('Speichern', 'Save')) ?>
                                    </button>
                                    <a class="ch-btn ch-btn--small" href="<?= e(seite('admin_schedule', $basisGet)) ?>">
                                        <?= e(__t('Abbrechen', 'Cancel')) ?>
                                    </a>
                                </form>
                                <small class="ch-text-muted"><?= e((string)($p['title'] ?? '–')) ?></small>
                            </td>
                            <td>
                                <form method="post"
                                      action="<?= e(seite('admin_schedule', $basisGet + ['modus' => 'bearbeiten'])) ?>"
                                      onsubmit="return confirm('<?= $loeschFrage ?>');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="loeschen">
                                    <input type="hidden" name="id_auffuehrung" value="<?= (int)$p['screening_id'] ?>">
                                    <button class="ch-btn ch-btn--small ch-btn--danger" type="submit">
                                        <?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?>
                                    </button>
                                </form>
                            </td>
                        <?php else : ?>
                            <td><?= e($p['screening_time']) ?><?php
                                if (isset($konfliktIds[(int)$p['screening_id']])) : ?>
                                <span class="ch-badge ch-badge--konflikt"><?= e(__t('Konflikt', 'Conflict')) ?></span>
                            <?php endif; ?></td>
                            <td><?= e($p['SaalName'] ?? '–') ?></td>
                            <td><?= e($p['title'] ?? '–') ?></td>
                            <td><?= ($p['SpecialName'] ?? '') !== '' ? e($p['SpecialName']) : '–' ?></td>
                            <td>
                                <form method="post" action="<?= e(seite('admin_schedule')) ?>"
                                      onsubmit="return confirm('<?= $loeschFrage ?>');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aktion" value="loeschen">
                                    <input type="hidden" name="id_auffuehrung" value="<?= (int)$p['screening_id'] ?>">
                                    <button class="ch-btn ch-btn--small ch-btn--danger" type="submit">
                                        <?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?>
                                    </button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
</details>

<?php // Panel 2: Vorführungs-Zeitplan (collapsible; merged from admin_timeline, Rev. 58). ?>
<details id="zeitplan" class="ch-card ch-details-card">
    <summary>
        <?= e(__t('Vorführungs-Zeitplan', 'Screening schedule')) ?>
        (<?= e(date('d.m.', $montag)) ?>–<?= e(date('d.m.Y', $sonntag)) ?>)
    </summary>
    <p class="ch-stack-inline ch-mb">
        <a class="ch-btn" href="<?= e(seite('admin_schedule', $basisGet + ['woche' => $wocheVor])) ?>">
            ← <?= e(__t('Vorwoche', 'Previous week')) ?></a>
        <strong><?= e(date('d.m.', $montag)) ?>–<?= e(date('d.m.Y', $sonntag)) ?></strong>
        <a class="ch-btn" href="<?= e(seite('admin_schedule', $basisGet + ['woche' => $wocheNach])) ?>">
            <?= e(__t('Folgewoche', 'Next week')) ?> →</a>
        <a class="ch-btn" href="<?= e(seite('admin_schedule', $basisGet)) ?>">
            <?= e(__t('Diese Woche', 'This week')) ?></a>
    </p>
    <?php require __DIR__ . '/_schedule_timeline.php'; ?>
</details>

<script>
/* Rev. 58: persist the accordion state (localStorage = frontend state cache). */
(function () {
    ['kinoplan', 'zeitplan'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) { return; }
        try {
            var saved = localStorage.getItem('ch_sched_' + id);
            if (saved === '1') { el.open = true; }
            if (saved === '0') { el.open = false; }
        } catch (e) { /* storage blocked — defaults apply */ }
        el.addEventListener('toggle', function () {
            try { localStorage.setItem('ch_sched_' + id, el.open ? '1' : '0'); } catch (e) {}
        });
    });
    if (window.location.hash === '#zeitplan') {
        var ziel = document.getElementById('zeitplan');
        if (ziel) { ziel.open = true; ziel.scrollIntoView(); }
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/pricing_simulator.php'; pricing_simulator_render(); ?>
<?php require_once __DIR__ . '/../includes/schedule_dnd_script.php'; // Phase II S2-003 (F-039) ?>
