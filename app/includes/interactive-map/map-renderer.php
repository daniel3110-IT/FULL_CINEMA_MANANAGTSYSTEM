<?php

/**
 * Rev. 109: Unified interactive map renderer — CINEHAUS Frankfurt.
 *
 * One renderer for three presentation modes:
 *   'visitor'  — public gallery map (galerie → Lageplan), visitor redaction
 *   'employee' — full facility map (gallery_vector_map / facility_map /
 *                admin_site_map) incl. UG -3 … 3. OG + security layers
 *   'display'  — public cinema screen / digital signage mode (auto floor cycle)
 *
 * Usage: imap_render(['mode' => 'employee']);
 */

declare(strict_types=1);

require_once __DIR__ . '/map-data.php';
require_once __DIR__ . '/map-bus-sim.php';

/** Bilingual helper with graceful fallback when i18n is not loaded. */
function imap_t(string $de, string $en): string
{
    return function_exists('__t') ? __t($de, $en) : $de;
}

/** Escape helper (uses the project e() when available). */
function imap_e(string $value): string
{
    return function_exists('e') ? e($value) : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Localized labels for dynamic map codes (Rev. 109): inspector category /
 * access badge + detail & design toggles. Uses the shared i18n dictionaries
 * (`t_dict`) so a language switch DE <-> EN translates everything.
 * @return array<string,array<string,string>>
 */
function imap_map_labels(): array
{
    $d = static function (string $group, string $key): string {
        return function_exists('t_dict') ? t_dict($group, $key) : $key;
    };
    $out = ['cat' => [], 'acc' => [], 'detail' => [], 'theme' => []];
    foreach (['hall', 'gastro', 'wc', 'service', 'outdoor', 'mobility', 'tech'] as $k) {
        $out['cat'][$k] = $d('imap_category', $k);
    }
    foreach (['public', 'vip', 'staff', 'technical', 'mgmt', 'redacted'] as $k) {
        $out['acc'][$k] = $d('imap_access', $k);
    }
    foreach (['low', 'std', 'high'] as $k) {
        $out['detail'][$k] = $d('imap_detail', $k);
    }
    foreach (['dark', 'light'] as $k) {
        $out['theme'][$k] = $d('imap_theme', $k);
    }
    return $out;
}

/**
 * Render the complete interactive map component (toolbar, canvas, inspector,
 * legend, payload and script chain).
 *
 * @param array{mode?:string} $opts
 */
function imap_render(array $opts = []): void
{
    $mode = (string)($opts['mode'] ?? 'visitor');
    if (!in_array($mode, ['visitor', 'employee', 'display'], true)) {
        $mode = 'visitor';
    }
    $isEmployee = $mode === 'employee';
    $data = imap_map_data($isEmployee);
    $data['display'] = $mode === 'display';
    $data['labels'] = imap_map_labels();
    $data['sim'] = imap_bus_sim_payload();   // Rev. 111: sim-map-transit container bridge
    $busOn = !empty($data['sim']['enabled']);

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    $base = __DIR__ . '/../../assets/interactive-map/';
    $cssV  = (int)(@filemtime($base . 'css/map-base.css') ?: 1);
    $icoV  = (int)(@filemtime($base . 'js/map-icons.js') ?: 1);
    $layV  = (int)(@filemtime($base . 'js/map-layers.js') ?: 1);
    $coreV = (int)(@filemtime($base . 'js/map-core.js') ?: 1);
    $uiV   = (int)(@filemtime($base . 'js/map-ui.js') ?: 1);
    $cssXV = (int)(@filemtime($base . 'css/map-extra.css') ?: 1);
    $audV  = (int)(@filemtime($base . 'js/map-audio.js') ?: 1);
    $busV  = (int)(@filemtime($base . 'js/map-bus.js') ?: 1);
    $setV  = (int)(@filemtime($base . 'js/map-settings.js') ?: 1);
    $detLbl = $data['labels']['detail'] ?? ['low' => 'Low', 'std' => 'Std', 'high' => 'High'];

    $filters = [
        'all'      => ['Alle', 'All'],
        'hall'     => ['Säle', 'Auditoria'],
        'gastro'   => ['Gastro', 'Gastronomy'],
        'wc'       => ['WC', 'WC'],
        'service'  => ['Service', 'Service'],
        'outdoor'  => ['Außen', 'Outdoor'],
        'mobility' => ['Mobilität', 'Mobility'],
    ];
?>
<link rel="stylesheet" href="assets/interactive-map/css/map-base.css?v=<?= $cssV ?>">
<link rel="stylesheet" href="assets/interactive-map/css/map-extra.css?v=<?= $cssXV ?>">
<div class="imap-root<?= $mode === 'display' ? ' imap-root--display' : '' ?>"
     data-imap-root data-imap-mode="<?= imap_e($mode) ?>">

    <div class="imap-toolbar" role="toolbar"
         aria-label="<?= imap_e(imap_t('Kartensteuerung', 'Map controls')) ?>">
        <div class="imap-group" data-imap-floorbar role="group"
             aria-label="<?= imap_e(imap_t('Etage', 'Floor')) ?>"></div>
        <div class="imap-group" role="group" aria-label="<?= imap_e(imap_t('Zoom', 'Zoom')) ?>">
            <button type="button" class="imap-btn" data-imap-zoom="in"
                    aria-label="<?= imap_e(imap_t('Vergrößern', 'Zoom in')) ?>">+</button>
            <button type="button" class="imap-btn" data-imap-zoom="out"
                    aria-label="<?= imap_e(imap_t('Verkleinern', 'Zoom out')) ?>">&minus;</button>
            <button type="button" class="imap-btn" data-imap-reset>
                <?= imap_e(imap_t('Zurücksetzen', 'Reset')) ?>
            </button>
            <button type="button" class="imap-btn" data-imap-icons aria-pressed="true">
                <?= imap_e(imap_t('Icons', 'Icons')) ?>
            </button>
            <button type="button" class="imap-btn" data-imap-detail aria-pressed="false">
                <?= imap_e(imap_t('Detail', 'Detail')) ?>
            </button>
            <button type="button" class="imap-btn" data-imap-labels aria-pressed="true">
                <?= imap_e(imap_t('Labels', 'Labels')) ?>
            </button>
            <button type="button" class="imap-btn" data-imap-theme aria-pressed="false">
                <?= imap_e(imap_t('Design', 'Design')) ?>
            </button>
            <button type="button" class="imap-btn" data-imap-display>
                <?= imap_e(imap_t('Display-Ansicht', 'Display mode')) ?>
            </button>
            <button type="button" class="imap-btn" data-imap-audio-mute aria-pressed="false">
                <?= imap_e(imap_t('Ton', 'Sound')) ?>
            </button>
            <button type="button" class="imap-btn" data-imap-settings-open>
                &#9881; <?= imap_e(imap_t('Einstellungen', 'Settings')) ?>
            </button>
        </div>
        <div class="imap-group" role="group"
             aria-label="<?= imap_e(imap_t('Filter', 'Quick filters')) ?>">
            <?php foreach ($filters as $fKey => $fLbl) : ?>
                <button type="button"
                        class="imap-btn<?= $fKey === 'all' ? ' is-active' : '' ?>"
                        data-imap-filter="<?= imap_e($fKey) ?>">
                    <?= imap_e(imap_t($fLbl[0], $fLbl[1])) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <?php
        $busHint = imap_t(
            'ÖPNV-Simulation (Bus · Shuttle · Taxi · S-Bahn · U-Bahn) läuft nur über den Sim-Container sim-map-transit (Profil sim).',
            'Public transport simulation (bus · shuttle · taxi · S-Bahn · U-Bahn) runs only through the sim container sim-map-transit (profile sim).'
        );
        $busOff = $busOn ? '' : ' disabled';
        $transitLines = [
            'bus'     => ['Bus', 'Bus'],
            'shuttle' => ['Shuttle', 'Shuttle'],
            'taxi'    => ['Taxi', 'Taxi'],
            'sbahn'   => ['S-Bahn', 'S-Bahn'],
            'ubahn'   => ['U-Bahn', 'U-Bahn'],
        ];
        ?>
        <div class="imap-group imap-bus-panel<?= $busOn ? '' : ' is-offline' ?>" role="group"
             title="<?= $busOn ? '' : imap_e($busHint) ?>"
             aria-label="<?= imap_e(imap_t('ÖPNV-Simulation (Bus · Shuttle · Taxi · S-Bahn · U-Bahn)', 'Public transport simulation (bus · shuttle · taxi · S-Bahn · U-Bahn)')) ?>">
            <span class="imap-transit-lines" role="group"
                  aria-label="<?= imap_e(imap_t('Verkehrsmittel', 'Transport mode')) ?>">
                <?php foreach ($transitLines as $tKey => $tLbl) : ?>
                    <button type="button"
                            class="imap-btn imap-btn--chip<?= $tKey === 'bus' ? ' is-active' : '' ?>"
                            data-imap-transit-line="<?= imap_e($tKey) ?>">
                        <?= imap_e(imap_t($tLbl[0], $tLbl[1])) ?>
                    </button>
                <?php endforeach; ?>
            </span>
            <span class="imap-bus-status" data-imap-bus-status><?= imap_e($busOn
                ? imap_t('Bus bereit', 'Bus idle at depot')
                : imap_t('Sim-Container aus', 'Sim container off')) ?></span>
            <span class="imap-bus-count" title="<?= imap_e(imap_t('Fahrgäste', 'Passengers')) ?>">
                &#128100; <b data-imap-bus-count>0</b>
            </span>
            <button type="button" class="imap-btn" data-imap-bus="dispatch"<?= $busOff ?>>
                <?= imap_e(imap_t('Bus rufen', 'Dispatch bus')) ?>
            </button>
            <button type="button" class="imap-btn" data-imap-bus="doors"<?= $busOff ?>>
                <span data-imap-bus-label="open"><?= imap_e(imap_t('Türen öffnen', 'Open doors')) ?></span>
                <span data-imap-bus-label="close" hidden><?= imap_e(imap_t('Türen schließen', 'Close doors')) ?></span>
            </button>
            <button type="button" class="imap-btn" data-imap-bus="depart"<?= $busOff ?>>
                <?= imap_e(imap_t('Abfahren', 'Depart')) ?>
            </button>
        </div>
        <?php if ($isEmployee) : ?>
        <div class="imap-group imap-sec" role="group"
             aria-label="<?= imap_e(imap_t('Sicherheits-Layer (Personal)', 'Security layers (staff)')) ?>">
            <label><input type="checkbox" data-imap-sec="assembly" checked> <?= imap_e(imap_t('Sammelpunkte', 'Assembly points')) ?></label>
            <label><input type="checkbox" data-imap-sec="gate" checked> <?= imap_e(imap_t('Tore', 'Gates')) ?></label>
            <label><input type="checkbox" data-imap-sec="lock" checked> <?= imap_e(imap_t('Schleusen', 'Locks')) ?></label>
            <label><input type="checkbox" data-imap-sec="core" checked> <?= imap_e(imap_t('F90 / Aufzüge', 'F90 / lifts')) ?></label>
            <label><input type="checkbox" data-imap-sec="escape" checked> <?= imap_e(imap_t('Fluchtwege', 'Escape routes')) ?></label>
        </div>
        <?php endif; ?>
    </div>

    <div class="imap-workspace">
        <div class="imap-viewport" data-imap-viewport>
            <svg class="imap-svg" data-imap-svg viewBox="0 0 250 180"
                 preserveAspectRatio="xMidYMid meet" role="img"
                 aria-label="<?= imap_e(imap_t(
                     'Interaktiver Lageplan CINEHAUS Frankfurt',
                     'CINEHAUS Frankfurt interactive site map'
                 )) ?>"></svg>
        </div>
        <aside class="imap-inspector" data-imap-inspector hidden
               aria-label="<?= imap_e(imap_t('Raum-Inspektor', 'Room inspector')) ?>">
            <button type="button" class="imap-inspector__close" data-imap-close
                    aria-label="<?= imap_e(imap_t('Schließen', 'Close')) ?>">&times;</button>
            <h3 class="imap-inspector__title" data-imap-insp-title></h3>
            <div class="imap-inspector__badge" data-imap-insp-badge></div>
            <dl class="imap-inspector__facts" data-imap-insp-facts></dl>
        </aside>
    </div>

    <div class="imap-legend" role="list"
         aria-label="<?= imap_e(imap_t('Legende', 'Legend')) ?>">
        <?php foreach ($data['legend'] as $ico => $lbl) : ?>
            <span class="imap-legend__item" role="listitem">
                <span class="imap-legend__ico" data-imap-legend-icon="<?= imap_e((string)$ico) ?>" aria-hidden="true"></span>
                <span><?= imap_e(imap_t((string)$lbl[0], (string)$lbl[1])) ?></span>
            </span>
        <?php endforeach; ?>
    </div>

    <p class="imap-hint">
        <?= imap_e(imap_t(
            'Raum anklicken für Details · Ziehen zum Verschieben · Mausrad oder +/− zum Zoomen · Tasten: + − 0 Pfeile.',
            'Click a room for details · drag to pan · wheel or +/− to zoom · keys: + − 0 arrows.'
        )) ?>
    </p>

    <button type="button" class="imap-exit" data-imap-exit hidden>
        <?= imap_e(imap_t('Display-Ansicht beenden', 'Exit display mode')) ?>
    </button>

    <div class="imap-settings" data-imap-settings hidden>
        <div class="imap-settings__backdrop" data-imap-settings-close></div>
        <aside class="imap-settings__panel" role="dialog" aria-modal="true"
               aria-label="<?= imap_e(imap_t('Einstellungen', 'Settings')) ?>">
            <header class="imap-settings__head">
                <strong>&#9881; <?= imap_e(imap_t('Einstellungen', 'Settings')) ?></strong>
                <button type="button" class="imap-settings__close" data-imap-settings-close
                        aria-label="<?= imap_e(imap_t('Schließen', 'Close')) ?>">&times;</button>
            </header>
            <section class="imap-settings__section">
                <h4><?= imap_e(imap_t('Darstellung', 'Display')) ?></h4>
                <label class="imap-settings__row"><input type="checkbox" data-imap-set="labels" checked> <?= imap_e(imap_t('Labels', 'Labels')) ?></label>
                <label class="imap-settings__row"><input type="checkbox" data-imap-set="grid" checked> <?= imap_e(imap_t('Raster (10 m)', 'Grid (10 m)')) ?></label>
                <label class="imap-settings__row"><input type="checkbox" data-imap-set="icons" checked> <?= imap_e(imap_t('Icons', 'Icons')) ?></label>
                <label class="imap-settings__row"><input type="checkbox" data-imap-set="theme"> <?= imap_e(imap_t('OpenTopo-Design', 'OpenTopo design')) ?></label>
                <div class="imap-settings__row">
                    <span><?= imap_e(imap_t('Detail', 'Detail')) ?></span>
                    <span class="imap-seg">
                        <?php foreach (['low', 'std', 'high'] as $dKey) : ?>
                            <button type="button" class="imap-btn" data-imap-detail-set="<?= imap_e($dKey) ?>">
                                <?= imap_e((string)($detLbl[$dKey] ?? $dKey)) ?>
                            </button>
                        <?php endforeach; ?>
                    </span>
                </div>
            </section>
            <?php if ($isEmployee) : ?>
            <section class="imap-settings__section">
                <h4><?= imap_e(imap_t('Ebenen (Personal)', 'Layers (staff)')) ?></h4>
                <?php
                $secLbl = [
                    'assembly' => ['Sammelpunkte', 'Assembly points'],
                    'gate'     => ['Tore', 'Gates'],
                    'lock'     => ['Schleusen', 'Locks'],
                    'core'     => ['F90 / Aufzüge', 'F90 / lifts'],
                    'escape'   => ['Fluchtwege', 'Escape routes'],
                ];
                foreach ($secLbl as $sKey => $sLbl) : ?>
                    <label class="imap-settings__row">
                        <input type="checkbox" data-imap-set-layer="<?= imap_e($sKey) ?>" checked>
                        <?= imap_e(imap_t($sLbl[0], $sLbl[1])) ?>
                    </label>
                <?php endforeach; ?>
            </section>
            <?php endif; ?>
            <section class="imap-settings__section">
                <h4><?= imap_e(imap_t('Audio', 'Audio')) ?></h4>
                <label class="imap-settings__row"><input type="checkbox" data-imap-set="mute"> <?= imap_e(imap_t('Ton aus', 'Mute')) ?></label>
                <label class="imap-settings__row">
                    <?= imap_e(imap_t('Lautstärke', 'Volume')) ?>
                    <input type="range" min="0" max="100" value="60" data-imap-set="volume">
                    <span class="imap-vol" data-imap-vol-label>60%</span>
                </label>
            </section>
            <section class="imap-settings__section">
                <h4><?= imap_e(imap_t('Ansicht', 'View')) ?></h4>
                <button type="button" class="imap-btn" data-imap-settings-reset>
                    <?= imap_e(imap_t('Zoom zurücksetzen', 'Reset zoom')) ?>
                </button>
            </section>
        </aside>
    </div>

    <script id="imap-data" type="application/json"><?= $json ?></script>
    <script src="assets/interactive-map/js/map-icons.js?v=<?= $icoV ?>" defer></script>
    <script src="assets/interactive-map/js/map-layers.js?v=<?= $layV ?>" defer></script>
    <script src="assets/interactive-map/js/map-core.js?v=<?= $coreV ?>" defer></script>
    <script src="assets/interactive-map/js/map-audio.js?v=<?= $audV ?>" defer></script>
    <script src="assets/interactive-map/js/map-bus.js?v=<?= $busV ?>" defer></script>
    <script src="assets/interactive-map/js/map-settings.js?v=<?= $setV ?>" defer></script>
    <script src="assets/interactive-map/js/map-ui.js?v=<?= $uiV ?>" defer></script>
</div>
<?php
}

