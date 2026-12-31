<?php

/**
 * View: admin_pos_registry (Rev. 112) — POS Terminal Registry UI.
 * Uniform, standardized POS registration + pairing (mirrors seat-plan registry).
 *
 * @var array<int,array<string,mixed>> $posTerminals
 * @var array<int,string> $posFehler
 * @var string $posOk
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit
?>
<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header(__t('Kassen-Registry', 'POS Terminal Registry')) ?>
<?php endif; ?>

<?php if (!empty($posFehler)) : ?>
<div class="ch-alert ch-alert--error">
    <?php foreach ($posFehler as $f) : ?><p><?= e($f) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>
<?php if (!empty($posOk)) : ?>
<div class="ch-alert ch-alert--ok"><p><?= e($posOk) ?></p></div>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Neues POS-Terminal registrieren', 'Register new POS terminal')) ?></h2>
    <form method="post" class="ch-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="pos_save">
        <label class="ch-field">
            <span><?= e(__t('Name', 'Name')) ?></span>
            <input class="ch-input" type="text" name="name" required maxlength="100">
        </label>
        <label class="ch-field">
            <span><?= e(__t('Seriennummer', 'Serial number')) ?></span>
            <input class="ch-input" type="text" name="serial_number" maxlength="50">
        </label>
        <label class="ch-field">
            <span><?= e(__t('Standort / Kinosaal', 'Location / hall')) ?></span>
            <input class="ch-input" type="text" name="location_id" maxlength="50">
        </label>
        <label class="ch-field">
            <span><?= e(__t('Zone', 'Zone')) ?></span>
            <input class="ch-input" type="text" name="zone" value="default" maxlength="50">
        </label>
        <button class="ch-btn ch-btn--primary" type="submit">
            <?= e(__t('Terminal speichern', 'Save terminal')) ?>
        </button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Registrierte POS-Terminals', 'Registered POS terminals')) ?></h2>
    <?php if (empty($posTerminals)) : ?>
        <p class="ch-muted">
            <?= e(__t('Noch keine POS-Terminals registriert.', 'No POS terminals registered yet.')) ?>
        </p>
    <?php else : ?>
        <div class="ch-grid ch-grid--cards">
            <?php foreach ($posTerminals as $t) : ?>
                <article class="ch-card ch-card--item">
                    <h3 class="ch-card__title"><?= e((string)($t['name'] ?? '')) ?></h3>
                    <p class="ch-muted">
                        <?= e(__t('Serie', 'Serial')) ?>: <?= e((string)($t['serial_number'] ?? '—')) ?><br>
                        <?= e(__t('Standort', 'Location')) ?>: <?= e((string)($t['location_id'] ?? '—')) ?><br>
                        <?= e(__t('Zone', 'Zone')) ?>: <?= e((string)($t['zone'] ?? 'default')) ?><br>
                        <?= e(__t('Status', 'Status')) ?>: <?= e((string)($t['status'] ?? 'unpaired')) ?>
                    </p>
                    <form method="post" class="ch-inline-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= e((string)($t['id'] ?? '')) ?>">
                        <?php if (($t['status'] ?? 'unpaired') !== 'paired') : ?>
                            <button class="ch-btn ch-btn--small ch-btn--primary" type="submit"
                                    name="aktion" value="pos_pair">
                                <?= e(__t('Koppeln', 'Pair')) ?>
                            </button>
                        <?php endif; ?>
                        <button class="ch-btn ch-btn--small" type="submit"
                                name="aktion" value="pos_delete">
                            <?= e(__t('Entfernen', 'Remove')) ?>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
