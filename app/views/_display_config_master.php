<?php
/**
 * Partial: admin_display_config — Tab 2 master configurations.
 * Rev. 115: split from admin_display_config.php (350-line file cap).
 */
declare(strict_types=1);
?>
<?php // ======================= TAB 2: master configurations ==================== ?>
<?php
$editMaster = null;
$editMasterId = (int)($_GET['edit'] ?? 0);
if ($editMasterId > 0) {
    foreach ($masterConfigs as $mc) {
        if ((int)$mc['id'] === $editMasterId) {
            $editMaster = $mc;
            break;
        }
    }
}
$masterFormScenes = is_array($editMaster['scenes'] ?? null)
    ? $editMaster['scenes']
    : (json_decode(display_default_scenes_json(), true) ?: []);
?>
<div data-dcfg-panel="master" hidden>
    <section class="ch-card ch-mb">
        <h2 class="ch-card__title">
            <?= $editMaster !== null
                ? e(__t('Master-Konfiguration bearbeiten', 'Edit master configuration'))
                : e(__t('Neue Master-Konfiguration', 'New master configuration')) ?>
        </h2>
        <p class="ch-text-muted">
            <?= e(__t(
                'Wiederverwendbare Vorlage (Ausrichtung, Szenen, Layouts, Kachel-Module) für den '
                . 'Rollout auf 1 bis N Displays. Eine Zuweisung überschreibt die aktive Konfiguration.',
                'Reusable template (orientation, scenes, layouts, tile modules) for rollout to '
                . '1 to N displays. An assignment overrides the active configuration.'
            )) ?>
        </p>
        <form method="post" data-dcfg-form>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="master_save">
            <input type="hidden" name="master_id" value="<?= (int)($editMaster['id'] ?? 0) ?>">
            <input type="hidden" name="master_scenes_json" value="" data-scenes-json>

            <div class="ch-form-row">
                <label class="ch-field">
                    <span><?= e(__t('Name', 'Name')) ?></span>
                    <input class="ch-input" type="text" name="master_name" required maxlength="100"
                           value="<?= e((string)($editMaster['name'] ?? '')) ?>">
                </label>
                <label class="ch-field">
                    <span><?= e(__t('Ausrichtung', 'Orientation')) ?></span>
                    <select class="ch-input" name="master_orientation">
                        <?php foreach ($dcOrientations as $deg => $lbl) : ?>
                            <option value="<?= (int)$deg ?>"
                                <?= (int)($editMaster['orientation'] ?? 0) === $deg ? 'selected' : '' ?>>
                                <?= e($lbl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <label class="ch-field">
                <span><?= e(__t('Beschreibung', 'Description')) ?></span>
                <textarea class="ch-input" name="master_description" rows="2"><?= e(
                    (string)($editMaster['description'] ?? '')
                ) ?></textarea>
            </label>

            <h3 class="ch-card__title" style="margin-top:0.8rem;">
                <?= e(__t('Szenen-Playlist', 'Scene playlist')) ?>
            </h3>
            <?php $dcScenesEditor($masterFormScenes); ?>

            <button class="ch-btn ch-btn--primary" type="submit" style="margin-top:0.6rem;">
                <?= e(__t('Master-Konfiguration speichern', 'Save master configuration')) ?>
            </button>
            <?php if ($editMaster !== null) : ?>
                <a class="ch-btn" href="<?= e(seite('admin_display_config')) ?>">
                    <?= e(__t('Abbrechen', 'Cancel')) ?>
                </a>
            <?php endif; ?>
        </form>
    </section>

    <?php if ($masterConfigs === []) : ?>
        <section class="ch-card">
            <p class="ch-muted">
                <?= e(__t('Noch keine Master-Konfigurationen angelegt.', 'No master configurations created yet.')) ?>
            </p>
        </section>
    <?php endif; ?>

    <?php foreach ($masterConfigs as $mc) :
        $mid = (int)$mc['id'];
        $assigned = (array)($mc['assigned_displays'] ?? []);
        ?>
        <section class="ch-card ch-mb" data-master-id="<?= $mid ?>">
            <h2 class="ch-card__title">
                <?= e((string)$mc['name']) ?>
                <span class="ch-badge">#<?= $mid ?></span>
                <span class="ch-badge"><?= (int)($mc['orientation'] ?? 0) ?>°</span>
                <span class="ch-badge">
                    <?= count((array)($mc['scenes'] ?? [])) ?> <?= e(__t('Szenen', 'scenes')) ?>
                </span>
                <span class="ch-badge">
                    <?= count($assigned) ?> <?= e(__t('Displays', 'displays')) ?>
                </span>
            </h2>
            <?php if (trim((string)($mc['description'] ?? '')) !== '') : ?>
                <p class="ch-text-muted"><?= e((string)$mc['description']) ?></p>
            <?php endif; ?>
            <?php if ($assigned !== []) : ?>
                <p class="ch-muted">
                    <?= e(__t('Zugewiesen an', 'Assigned to')) ?>:
                    <?= e(implode(', ', $assigned)) ?>
                </p>
            <?php endif; ?>

            <?php if ($displays !== []) : ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="master_assign">
                    <input type="hidden" name="master_id" value="<?= $mid ?>">
                    <p class="ch-muted" style="margin:0.4rem 0;">
                        <?= e(__t('Displays zuweisen (1 bis N):', 'Assign displays (1 to N):')) ?>
                    </p>
                    <div class="ch-stack-inline" style="flex-wrap:wrap;gap:0.6rem;">
                        <?php foreach ($displays as $d) :
                            $did = (string)$d['id'];
                            $checked = in_array($did, $assigned, true);
                            ?>
                            <label class="ch-muted" style="display:inline-flex;gap:0.3rem;align-items:center;">
                                <input type="checkbox" name="display_ids[]" value="<?= e($did) ?>"
                                    <?= $checked ? 'checked' : '' ?>>
                                <?= e($did) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <button class="ch-btn ch-btn--small ch-btn--primary" type="submit" style="margin-top:0.5rem;">
                        <?= e(__t('Zuweisen', 'Assign')) ?>
                    </button>
                </form>
            <?php endif; ?>

            <div class="ch-stack-inline" style="margin-top:0.6rem;flex-wrap:wrap;">
                <a class="ch-btn ch-btn--small"
                   href="<?= e(seite('admin_display_config', ['edit' => $mid]) . '#master') ?>">
                    <?= e(__t('Bearbeiten', 'Edit')) ?>
                </a>
                <form method="post" class="ch-inline-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aktion" value="master_delete">
                    <input type="hidden" name="master_id" value="<?= $mid ?>">
                    <button class="ch-btn ch-btn--small" type="submit">
                        <?= e(__t('Löschen', 'Delete')) ?>
                    </button>
                </form>
            </div>
        </section>
    <?php endforeach; ?>
</div>
