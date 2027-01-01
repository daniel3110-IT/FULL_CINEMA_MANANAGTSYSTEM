<?php

/**
 * View: admin_integrations (Rev. 122, F-119) — integration flag manager.
 * Variables from controller: $intDatei, $intSchreibbar, $intAktuell,
 * $intDiff, $intFehler, $intBackups, $gespeichert.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Integration Flags (integrations.json)') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Flag-Datei</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Datei</th><td><code><?= e($intDatei !== '' ? $intDatei : '— nicht gefunden —') ?></code></td></tr>
            <tr><th>Schreibbar</th><td><?= $intSchreibbar ? '✅ ja' : '⛔ nein (read-only Mount)' ?></td></tr>
            <tr><th>Schema</th>
                <td><?= $intAktuell['ok'] ? '✅ gültig' : '⛔ ungültig: ' . e(implode(' ', $intAktuell['errors'])) ?></td></tr>
        </tbody>
    </table>
    <?php if ($gespeichert) : ?>
        <div class="ch-alert ch-alert--success" role="status">Gespeichert — Backup wurde angelegt.</div>
    <?php endif; ?>
    <?php foreach ($intFehler as $fehler) : ?>
        <div class="ch-alert ch-alert--error" role="alert"><?= e($fehler) ?></div>
    <?php endforeach; ?>
</section>

<?php if ($intAktuell['ok']) : ?>
<section class="ch-card">
    <h2 class="ch-card__title">Flags bearbeiten</h2>
    <form method="post" action="<?= e(seite('admin_integrations')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>Flag</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($intAktuell['flags'] as $name => $wert) : ?>
                    <tr>
                        <td><code><?= e((string)$name) ?></code></td>
                        <td>
                            <label>
                                <input type="checkbox" name="flags[<?= e((string)$name) ?>]" value="1"
                                    <?= $wert ? 'checked' : '' ?>>
                                <?= $wert ? 'ON' : 'OFF' ?>
                            </label>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="ch-text-muted">Ein Flag ohne Häkchen wird beim Speichern auf <code>false</code> gesetzt.</p>
        <button class="ch-btn" type="submit" name="aktion" value="preview">Diff-Vorschau</button>
        <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="save"
            <?= $intSchreibbar ? '' : 'disabled' ?>>Speichern (mit Backup)</button>
    </form>
</section>

<?php if ($intDiff !== []) : ?>
<section class="ch-card">
    <h2 class="ch-card__title">Vorschau: Änderungen (noch nicht gespeichert)</h2>
    <table class="ch-table">
        <thead><tr><th>Flag</th><th>Alt</th><th>Neu</th></tr></thead>
        <tbody>
        <?php foreach ($intDiff as $d) : ?>
            <tr>
                <td><code><?= e($d['name']) ?></code></td>
                <td><?= $d['from'] === null ? '—' : ($d['from'] ? 'ON' : 'OFF') ?></td>
                <td><?= $d['to'] ? 'ON' : 'OFF' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Backups &amp; Wiederherstellung</h2>
    <?php if ($intBackups === []) : ?>
        <p class="ch-text-muted">Noch keine Backups vorhanden.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Backup</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($intBackups as $bak) : ?>
                <tr>
                    <td><code><?= e($bak) ?></code></td>
                    <td>
                        <form method="post" action="<?= e(seite('admin_integrations')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="backup" value="<?= e($bak) ?>">
                            <button class="ch-btn ch-btn--small" type="submit" name="aktion" value="restore"
                                <?= $intSchreibbar ? '' : 'disabled' ?>>Wiederherstellen</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php endif; ?>
