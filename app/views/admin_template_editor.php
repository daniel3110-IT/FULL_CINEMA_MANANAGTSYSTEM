<?php

/**
 * Rev. 108: View admin_template_editor — text-only overlay editor (NO AI).
 * @var array<int,string> $templates
 * @var string $selected
 * @var string $fieldsJson
 * @var string $renderPreview
 * @var array<int,string> $erfolg
 * @var array<int,string> $fehler
 */

declare(strict_types=1);

if (empty($inAdminShell)) {
    echo '<h1 class="ch-title">' . e(__t('Template-Editor', 'Template Editor')) . '</h1>';
}
$sample = '[{"id":"title","x":60,"y":360,"width":720,"font_family":"arial","font_size":48,"color":"#ffd700","align":"center","text":"HORROR NIGHT"}]';
?>
<div class="ch-container ch-stack">
    <div class="ch-card" style="border:2px solid #ff2a5f;padding:.75rem">
        <strong>&#9888; <?= e(__t(
            'Text-Only-Editor — erzeugt oder verändert KEINE Bilder (kein KI/ComfyUI).',
            'Text-only editor — does NOT generate or modify images (no AI/ComfyUI).'
        )) ?></strong>
    </div>
    <?php foreach ($erfolg as $m): ?><p class="ch-ok"><?= e($m) ?></p><?php endforeach; ?>
    <?php foreach ($fehler as $m): ?><p class="ch-err"><?= e($m) ?></p><?php endforeach; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Basis-Templates', 'Base templates')) ?></h2>
        <?php if ($templates === []): ?>
            <p><?= e(__t('Keine Templates. Generator ausführen: app/tools/generate_cinema_poster_templates.php', 'No templates. Run generator: app/tools/generate_cinema_poster_templates.php')) ?></p>
        <?php else: ?>
            <ul>
                <?php foreach ($templates as $t): ?>
                    <li><a href="<?= e(seite('admin_template_editor') . '&template=' . rawurlencode($t)) ?>"><?= e($t) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <?php if ($selected !== ''): ?>
    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e($selected) ?></h2>
        <form method="post" class="ch-stack">
            <?= csrf_token() ?>
            <input type="hidden" name="template" value="<?= e($selected) ?>">
            <label><?= e(__t('Textfelder (JSON)', 'Text fields (JSON)')) ?>
                <textarea class="ch-input" name="fields_json" rows="6" spellcheck="false"><?= e($fieldsJson !== '' ? $fieldsJson : $sample) ?></textarea></label>
            <label><?= e(__t('Label', 'Label')) ?> <input class="ch-input" type="text" name="label" value="overlay"></label>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                <button class="ch-btn" type="submit" name="aktion" value="render"><?= e(__t('Vorschau', 'Preview')) ?></button>
                <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="save_overlay"><?= e(__t('Speichern', 'Save')) ?></button>
            </div>
        </form>
    </section>

    <?php if ($renderPreview !== ''): ?>
    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Vorschau', 'Preview')) ?></h2>
        <div style="background:#090A0F;padding:.5rem;overflow:auto"><?= $renderPreview /* rendered SVG (server-escaped text) */ ?></div>
    </section>
    <?php endif; ?>
    <?php endif; ?>

    <section class="ch-card">
        <h2 class="ch-subtitle"><?= e(__t('Nextcloud', 'Nextcloud')) ?></h2>
        <p><?= e(__t('Templates liegen unter app/media/templates/ und werden per Nextcloud-Sync bereitgestellt.', 'Templates live in app/media/templates/ and are provided via Nextcloud sync.')) ?></p>
    </section>
</div>
