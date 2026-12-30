<?php

/**
 * View: admin_display_config (Rev. 114) — Display Configurator UI.
 * Tab 1: individual display configuration (orientation, layout, scenes,
 *        content modules per tile, master badge + detach).
 * Tab 2: master configuration templates (CRUD, assign to 1..N displays).
 *
 * Vars: $displays, $masterConfigs, $dispConfigErrors, $dispConfigOk.
 */

declare(strict_types=1);

/** Orientation options (degrees). */
$dcOrientations = [0 => '0°', 90 => '90°', 180 => '180°', 270 => '270°'];

/** Layout mode labels. */
$dcLayoutLabels = [
    'fullscreen' => __t('Vollbild (1 Slot)', 'Fullscreen (1 slot)'),
    '50_50_h'    => __t('50/50 horizontal', '50/50 horizontal'),
    '50_50_v'    => __t('50/50 vertikal', '50/50 vertical'),
    '70_30'      => __t('70/30 Fokus', '70/30 focus'),
    '3_tile'     => __t('3-Kachel-Dashboard', '3-tile dashboard'),
    '2x2'        => __t('2×2 Raster', '2×2 grid'),
];

/** Content module labels. */
$dcModuleLabels = [
    'cinema_schedule_detail'  => __t('Kino-Programm (Detail)', 'Cinema schedule (detail)'),
    'cinema_schedule_compact' => __t('Kino-Programm (kompakt)', 'Cinema schedule (compact)'),
    'advertisement'           => __t('Werbung (extern)', 'Advertisement (external)'),
    'cinema_promo'            => __t('Kino-Promotion', 'Cinema promo'),
    'interactive_touch_plan'  => __t('Interaktiver Touch-Plan', 'Interactive touch plan'),
];

/** Tiles per layout mode. */
$dcTileCount = ['fullscreen' => 1, '50_50_h' => 2, '50_50_v' => 2, '70_30' => 2, '3_tile' => 3, '2x2' => 4];

/** Render the JS-driven scene builder for a scenes array. */
$dcScenesEditor = static function (array $scenes) use ($dcLayoutLabels, $dcModuleLabels, $dcTileCount): void {
    ?>
    <div class="dispcfg-scenes" data-scenes-root>
        <div data-scenes-list>
        <?php foreach ($scenes as $si => $scene) :
            $layout = (string)($scene['layoutMode'] ?? 'fullscreen');
            $tileCount = $dcTileCount[$layout] ?? 1;
            $tiles = (array)($scene['tiles'] ?? []);
            ?>
            <fieldset class="ch-card ch-card--item dispcfg-scene" data-scene>
                <legend><?= e(__t('Szene', 'Scene')) ?> <span data-scene-num><?= $si + 1 ?></span></legend>
                <div class="ch-form-row">
                    <label class="ch-field">
                        <span><?= e(__t('Name', 'Name')) ?></span>
                        <input class="ch-input" type="text" data-field="name"
                               value="<?= e((string)($scene['name'] ?? 'Scene')) ?>" maxlength="80">
                    </label>
                    <label class="ch-field">
                        <span><?= e(__t('Dauer (Sekunden)', 'Duration (seconds)')) ?></span>
                        <input class="ch-input" type="number" data-field="durationSeconds" min="5" max="3600"
                               value="<?= (int)($scene['durationSeconds'] ?? 30) ?>">
                    </label>
                    <label class="ch-field">
                        <span><?= e(__t('Layout', 'Layout')) ?></span>
                        <select class="ch-input" data-field="layoutMode" data-tile-counts>
                            <?php foreach ($dcLayoutLabels as $lk => $ll) : ?>
                                <option value="<?= e($lk) ?>" <?= $layout === $lk ? 'selected' : '' ?>>
                                    <?= e($ll) ?> (<?= (int)($dcTileCount[$lk] ?? 1) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div class="ch-form-row dispcfg-tiles" data-tiles>
                    <?php for ($ti = 0; $ti < $tileCount; $ti++) :
                        $tile = $tiles[$ti] ?? ['moduleType' => 'cinema_schedule_detail'];
                        ?>
                        <label class="ch-field" data-tile>
                            <span><?= e(__t('Kachel', 'Tile')) ?> <?= $ti + 1 ?></span>
                            <select class="ch-input" data-tile-module>
                                <?php foreach ($dcModuleLabels as $mk => $ml) : ?>
                                    <option value="<?= e($mk) ?>"
                                        <?= (string)($tile['moduleType'] ?? '') === $mk ? 'selected' : '' ?>>
                                        <?= e($ml) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endfor; ?>
                </div>
                <button class="ch-btn ch-btn--small" type="button" data-scene-remove>
                    <?= e(__t('Szene entfernen', 'Remove scene')) ?>
                </button>
            </fieldset>
        <?php endforeach; ?>
        </div>
        <button class="ch-btn ch-btn--small" type="button" data-scene-add>
            <?= e(__t('Szene hinzufügen', 'Add scene')) ?>
        </button>
    </div>
    <?php
};
?>
<?php if (empty($inAdminShell)) : ?>
<h1 class="ch-title"><?= e(__t('Display-Konfigurator', 'Display Configurator')) ?></h1>
<?php endif; ?>

<?php if (!empty($dispConfigErrors)) : ?>
<div class="ch-alert ch-alert--error">
    <?php foreach ($dispConfigErrors as $f) : ?><p><?= e($f) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($dispConfigOk !== '') : ?>
<div class="ch-alert ch-alert--ok"><p><?= e($dispConfigOk) ?></p></div>
<?php endif; ?>

<div class="ch-tabs" data-dcfg-tabs>
    <button type="button" class="ch-btn ch-btn--small ch-btn--primary" data-dcfg-tab="individual">
        <?= e(__t('Displays (individuell)', 'Displays (individual)')) ?>
    </button>
    <button type="button" class="ch-btn ch-btn--small" data-dcfg-tab="master">
        <?= e(__t('Master-Konfigurationen', 'Master configurations')) ?>
    </button>
</div>

<?php // Rev. 115: split into partials (350-line file cap). ?>
<?php require __DIR__ . '/_display_config_individual.php'; ?>
<?php require __DIR__ . '/_display_config_master.php'; ?>
<?php require __DIR__ . '/_display_config_playlist.php'; ?>

<?php
$dcfgJsVer = (int)(@filemtime(__DIR__ . '/../assets/js/display_configurator.js') ?: 1);
?>
<script src="assets/js/display_configurator.js?v=<?= $dcfgJsVer ?>" defer></script>

<script>
<?php // Rev. 114 (follow-up): AJAX handler for the moved Playlist & Craft sections. ?>
(() => {
    const CSRF = <?= json_encode($dcCsrf) ?>;
    async function post(endpoint, data) {
        const body = new FormData();
        body.append('csrf_token', CSRF);
        Object.keys(data).forEach((k) => body.append(k, data[k]));
        const url = endpoint === 'craft' ? '?seite=admin_craft' : '?seite=admin_signage&api=1';
        const res = await fetch(url, { method: 'POST', body, credentials: 'same-origin' });
        return res.json();
    }
    document.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('[data-sig-post]');
        if (!btn) { return; }
        ev.preventDefault();
        const data = { action: btn.getAttribute('data-sig-post') };
        const form = btn.closest('[data-sig-form]');
        if (form) {
            new FormData(form).forEach((v, k) => { if (k !== 'action') { data[k] = v; } });
        }
        if (btn.dataset.id !== undefined) { data.id = btn.dataset.id; }
        btn.disabled = true;
        try {
            const r = await post(btn.dataset.endpoint || 'signage', data);
            if (r && r.ok) { location.reload(); }
            else { alert((r && r.error) || 'error'); }
        } catch (e) {
            alert('error');
        } finally {
            btn.disabled = false;
        }
    });
})();
</script>
