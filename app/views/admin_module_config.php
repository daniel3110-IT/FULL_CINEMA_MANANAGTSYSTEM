<?php

/**
 * View: admin_module_config (Slice P5) — module on/off list.
 * Variables come from the controller (app/controllers/admin_module_config.php).
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit
?>
<?php if (empty($inAdminShell)): ?>
    <?= ch_page_header(__t('Modul-Konfiguration', 'Module configuration')) ?>
<?php endif; ?>

<p class="ch-text-muted">
    <?= e(__t(
        'Erweiterungs-Module zur Laufzeit aktivieren/deaktivieren. Deaktivieren blendet Routen, '
            . 'Menüpunkte und Rechte aus — vorhandene Daten bleiben erhalten.',
        'Activate/deactivate extension modules at runtime. Deactivating hides routes, '
            . 'menu entries and permissions — existing data is preserved.'
    )) ?>
</p>

<?= ch_page_feedback([], implode(' · ', $fehler), $okMeldung) ?>

<?php if (!$modulTabelleOk): ?>
    <div class="ch-alert ch-alert--error" role="alert">
        <?= e(__t(
            'Die Tabelle `modules` fehlt — Modul-Status kann nicht gespeichert werden.',
            'The `modules` table is missing — module state cannot be saved.'
        )) ?>
        <?= e(__t('Einmal als root einspielen:', 'Import once as root:')) ?>
        <code>database/schema/99_modules_table.sql</code>
        <form method="post" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="ensure_table">
            <button class="ch-btn ch-btn--primary" type="submit">
                <?= e(__t('Tabelle `modules` jetzt anlegen', 'Create the `modules` table now')) ?>
            </button>
        </form>
    </div>
<?php endif; ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Module', 'Modules')) ?> (<?= count($module) ?>)</h2>
    <table class="ch-table">
        <thead>
            <tr>
                <th><?= e(__t('Modul', 'Module')) ?></th>
                <th><?= e(__t('Schlüssel', 'Key')) ?></th>
                <th><?= e(__t('Beschreibung', 'Description')) ?></th>
                <th><?= e(__t('Routen', 'Routes')) ?></th>
                <th><?= e(__t('Status', 'Status')) ?></th>
                <th><?= e(__t('Aktion', 'Action')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($module as $m): ?>
            <tr>
                <td>
                    <strong><?= e($m['display_name']) ?></strong><br>
                    <small class="ch-text-muted">v<?= e($m['version']) ?></small>
                </td>
                <td><code><?= e($m['module_key']) ?></code></td>
                <td><?= e($m['description']) ?></td>
                <td><?= e((string)count($m['routes'])) ?></td>
                <td>
                    <?php if (!empty($m['is_active'])): ?>
                        <span class="ch-badge ch-badge--ok"><?= e(__t('aktiv', 'active')) ?></span>
                    <?php else: ?>
                        <span class="ch-badge"><?= e(__t('inaktiv', 'inactive')) ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($modulTabelleOk): ?>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aktion" value="toggle">
                            <input type="hidden" name="module_key" value="<?= e($m['module_key']) ?>">
                            <?php if (!empty($m['is_active'])): ?>
                                <input type="hidden" name="ziel" value="off">
                                <button class="ch-btn ch-btn--danger" type="submit">
                                    <?= e(__t('Deaktivieren', 'Deactivate')) ?>
                                </button>
                            <?php else: ?>
                                <input type="hidden" name="ziel" value="on">
                                <button class="ch-btn ch-btn--primary" type="submit">
                                    <?= e(__t('Aktivieren', 'Activate')) ?>
                                </button>
                            <?php endif; ?>
                        </form>
                    <?php else: ?>
                        <span class="ch-text-muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
