<?php
/**
 * Partial: admin_display_config — Tab 1 individual displays.
 * Rev. 115: split from admin_display_config.php (350-line file cap).
 */
declare(strict_types=1);
?>
<?php // ======================= TAB 1: individual displays ======================= ?>
<div data-dcfg-panel="individual">
    <?php if ($displays === []) : ?>
        <section class="ch-card">
            <p class="ch-muted">
                <?= e(__t(
                    'Noch keine registrierten Displays. Neue Displays über /display koppeln und unter '
                    . 'System & Infrastruktur → Geräte-Registrierung genehmigen.',
                    'No registered displays yet. Pair new displays via /display and approve them under '
                    . 'System & Infrastructure → Device Registration.'
                )) ?>
            </p>
        </section>
    <?php endif; ?>
    <?php foreach ($displays as $d) :
        $id = (string)$d['id'];
        $online = ($d['online'] ?? false) === true;
        $cfg = (array)$d['config'];
        $masterId = $cfg['active_master_config_id'] ?? null;
        $isMaster = $masterId !== null;
        ?>
        <section class="ch-card ch-mb" data-display-id="<?= e($id) ?>">
            <h2 class="ch-card__title">
                <?= e($id) ?>
                <span class="ch-badge"><?= e((string)($d['name'] ?? '')) ?></span>
                <span class="ch-badge<?= $online ? ' ch-badge--ok' : ' ch-badge--warn' ?>">
                    <?= $online ? e(__t('Online', 'Online')) : e(__t('Offline', 'Offline')) ?>
                </span>
                <?php if ($isMaster) : ?>
                    <span class="ch-badge ch-badge--warn">
                        <?= e(__t('Master-Konfiguration', 'Master configuration')) ?>
                        #<?= (int)$masterId ?>
                    </span>
                <?php else : ?>
                    <span class="ch-badge">
                        <?= e(__t('Individuelle Konfiguration', 'Individual configuration')) ?>
                    </span>
                <?php endif; ?>
            </h2>

            <?php if ($isMaster) : ?>
                <p class="ch-text-muted">
                    <?= e(__t(
                        'Dieses Display wird von einer Master-Konfiguration gesteuert. '
                        . 'Die Einzelkonfiguration bleibt gespeichert, ist aber nicht aktiv.',
                        'This display is controlled by a master configuration. '
                        . 'The individual configuration is kept but not active.'
                    )) ?>
                </p>
                <form method="post" class="ch-inline-form ch-mb">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="display_detach">
                    <input type="hidden" name="display_id" value="<?= e($id) ?>">
                    <button class="ch-btn ch-btn--small" type="submit">
                        <?= e(__t('Vom Master trennen', 'Detach from master')) ?>
                    </button>
                </form>
            <?php endif; ?>

            <form method="post" data-dcfg-form>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aktion" value="display_save">
                <input type="hidden" name="display_id" value="<?= e($id) ?>">
                <input type="hidden" name="scenes_json" value="" data-scenes-json>

                <label class="ch-field">
                    <span><?= e(__t('Ausrichtung / Rotation', 'Orientation / rotation')) ?></span>
                    <select class="ch-input" name="orientation">
                        <?php foreach ($dcOrientations as $deg => $lbl) : ?>
                            <option value="<?= (int)$deg ?>"
                                <?= (int)($cfg['orientation'] ?? 0) === $deg ? 'selected' : '' ?>>
                                <?= e($lbl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <h3 class="ch-card__title" style="margin-top:0.8rem;">
                    <?= e(__t('Szenen-Playlist', 'Scene playlist')) ?>
                </h3>
                <?php $dcScenesEditor(is_array($cfg['scenes'] ?? null) ? $cfg['scenes'] : []); ?>

                <button class="ch-btn ch-btn--primary" type="submit" style="margin-top:0.6rem;">
                    <?= e(__t('Display-Konfiguration speichern', 'Save display configuration')) ?>
                </button>
            </form>
        </section>
    <?php endforeach; ?>
</div>
