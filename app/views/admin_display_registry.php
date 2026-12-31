<?php

/**
 * View: admin_display_registry (Rev. 112) — Interactive Display Registry UI.
 * Per-display configuration: resolution/aspect ratio, view assignment,
 * kiosk lock idle timer and offline fallback URL.
 *
 * @var array<int,array<string,mixed>> $displayDevices
 * @var array<string,array{0:int,1:int}> $displayRatios
 * @var array<string,array{0:string,1:string}> $displayViews
 * @var array<int,string> $displayFehler
 * @var string $displayOk
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit
?>
<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Display-Registry', 'Display Registry')) ?>
<?php endif; ?>

<?php if (!empty($displayFehler)) : ?>
<div class="ch-alert ch-alert--error">
    <?php foreach ($displayFehler as $f) : ?><p><?= e($f) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>
<?php if (!empty($displayOk)) : ?>
<div class="ch-alert ch-alert--ok"><p><?= e($displayOk) ?></p></div>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Neues Display registrieren', 'Register new display')) ?></h2>
    <form method="post" class="ch-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="display_save">

        <label class="ch-field">
            <span><?= e(__t('Name', 'Name')) ?></span>
            <input class="ch-input" type="text" name="name" required maxlength="100">
        </label>
        <label class="ch-field">
            <span><?= e(__t('Typ', 'Type')) ?></span>
            <select class="ch-input" name="type">
                <option value="digital_signage">Digital Signage</option>
                <option value="touch_kiosk"><?= e(__t('Touch-Kiosk', 'Touch kiosk')) ?></option>
                <option value="info_terminal"><?= e(__t('Info-Terminal', 'Info terminal')) ?></option>
            </select>
        </label>
        <label class="ch-field">
            <span><?= e(__t('Seitenverhältnis', 'Aspect ratio')) ?></span>
            <select class="ch-input" name="aspect_ratio">
                <?php foreach ($displayRatios as $ratio => [$rw, $rh]) : ?>
                    <option value="<?= e($ratio) ?>">
                        <?= e($ratio) ?><?= ($rw > 0 ? ' (' . $rw . '×' . $rh . ')' : '') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="ch-field"><span><?= e(__t('Breite (px)', 'Width (px)')) ?></span>
            <input class="ch-input" type="number" name="resolution_w" min="1" placeholder="1920">
        </label>
        <label class="ch-field"><span><?= e(__t('Höhe (px)', 'Height (px)')) ?></span>
            <input class="ch-input" type="number" name="resolution_h" min="1" placeholder="1080">
        </label>
        <label class="ch-field">
            <span><?= e(__t('Ausrichtung', 'Orientation')) ?></span>
            <select class="ch-input" name="orientation">
                <option value="landscape"><?= e(__t('Querformat', 'Landscape')) ?></option>
                <option value="portrait"><?= e(__t('Hochformat', 'Portrait')) ?></option>
                <option value="ultrawide">Ultrawide</option>
            </select>
        </label>
        <label class="ch-field">
            <span><?= e(__t('Ansicht / Widget', 'View / widget')) ?></span>
            <select class="ch-input" name="assigned_view">
                <?php foreach ($displayViews as $viewKey => [$de, $en]) : ?>
                    <option value="<?= e($viewKey) ?>"><?= e(__t($de, $en)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="ch-field">
            <span><?= e(__t('Embed-URL (nur eigene URL)', 'Embed URL (custom view only)')) ?></span>
            <input class="ch-input" type="url" name="embed_url" maxlength="500" placeholder="https://…">
        </label>
        <label class="ch-field">
            <span><?= e(__t('Offline-Fallback-URL', 'Offline fallback URL')) ?></span>
            <input class="ch-input" type="url" name="offline_fallback_url" maxlength="500" placeholder="https://…">
        </label>
        <label class="ch-field">
            <span><?= e(__t('Kiosk-Lock Leerlauf (Sek., 0 = aus)', 'Kiosk lock idle seconds (0 = off)')) ?></span>
            <input class="ch-input" type="number" name="kiosk_lock_idle_sec" min="0" value="0">
        </label>
        <label class="ch-field ch-field--checkbox">
            <input type="checkbox" name="touch_enabled" value="1">
            <span><?= e(__t('Touch-Interaktion aktiv', 'Touch interaction enabled')) ?></span>
        </label>
        <label class="ch-field">
            <span><?= e(__t('Standort', 'Location')) ?></span>
            <input class="ch-input" type="text" name="location_id" maxlength="50">
        </label>
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Display speichern', 'Save display')) ?>
        </button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Registrierte Displays', 'Registered displays')) ?></h2>
    <?php if (empty($displayDevices)) : ?>
        <p class="ch-muted"><?= e(__t('Noch keine Displays registriert.', 'No displays registered yet.')) ?></p>
    <?php else : ?>
        <div class="ch-grid ch-grid--cards">
            <?php foreach ($displayDevices as $d) : ?>
                <article class="ch-card ch-card--item">
                    <h3 class="ch-card__title"><?= e((string)($d['name'] ?? '')) ?></h3>
                    <p class="ch-muted">
                        <?= e((string)($d['resolution_w'] ?? 1920)) ?>×<?= e((string)($d['resolution_h'] ?? 1080)) ?>
                        · <?= e((string)($d['orientation'] ?? 'landscape')) ?><br>
                        <?= e(__t('Ansicht', 'View')) ?>: <?= e((string)($d['assigned_view'] ?? '')) ?><br>
                        <?= e(__t('Touch', 'Touch')) ?>: <?= !empty($d['touch_enabled']) ? 'yes' : 'no' ?>
                        · Kiosk: <?= (int)($d['kiosk_lock_idle_sec'] ?? 0) ?>s
                    </p>
                    <form method="post" class="ch-inline-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= e((string)($d['id'] ?? '')) ?>">
                        <button class="ch-btn ch-btn--small" type="submit"
                                name="aktion" value="display_delete">
                            <?= e(__t('Entfernen', 'Remove')) ?>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
