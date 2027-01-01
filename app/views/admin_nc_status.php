<?php

/**
 * View: admin_nc_status (Rev. 122, F-107) — Nextcloud provisioning status.
 * Variables: $ncFlag, $ncConfigured, $ncBulkFlag, $ncHealth, $ncGruppen,
 * $ncMeldung, $ncLetzteEreignisse.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('Nextcloud Provisioning Status') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Status</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Integration-Flag (<code>nextcloud</code>)</th>
                <td><?= $ncFlag ? '✅ aktiv' : '⛔ aus' ?></td></tr>
            <tr><th>Provisioning-Flag (<code>nc_bulk_provision</code>)</th>
                <td><?= $ncBulkFlag ? '✅ aktiv' : '⛔ aus' ?></td></tr>
            <tr><th>Konfiguriert</th><td><?= $ncConfigured ? '✅ ja' : '⛔ nein' ?></td></tr>
            <tr><th>Health</th>
                <td><?= $ncHealth === null ? '—'
                    : ($ncHealth['ok'] ? '✅ ' . e((string)($ncHealth['detail'] ?? 'ok'))
                                       : '⛔ ' . e((string)($ncHealth['detail'] ?? ''))) ?></td></tr>
        </tbody>
    </table>
    <?php if (!$ncFlag) : ?>
        <div class="ch-alert" role="status">Nextcloud ist deaktiviert (Integration disabled) — Re-Run gesperrt.</div>
    <?php endif; ?>
    <?php if ($ncMeldung !== '') : ?>
        <div class="ch-alert" role="status"><?= e($ncMeldung) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(seite('admin_nc_status')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="provision_rerun"
            <?= $ncFlag ? '' : 'disabled' ?>>Provisioning-Re-Run</button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Gruppen / Team-Ordner</h2>
    <?php if ($ncGruppen === []) : ?>
        <p class="ch-text-muted">
            <?= $ncConfigured ? 'Keine Gruppen gemeldet.' : 'Nextcloud nicht konfiguriert — keine Daten.' ?>
        </p>
    <?php else : ?>
        <ul>
            <?php foreach ($ncGruppen as $gr) : ?>
                <li><code><?= e(is_string($gr) ? $gr : (string)($gr['id'] ?? $gr['name'] ?? '')) ?></code></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Letzte Provisioning-Ereignisse</h2>
    <?php if ($ncLetzteEreignisse === []) : ?>
        <p class="ch-text-muted">Keine Ereignisse.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Zeit</th><th>Aktion</th><th>Detail</th></tr></thead>
            <tbody>
            <?php foreach ($ncLetzteEreignisse as $ev) : ?>
                <tr>
                    <td><?= e((string)$ev['created_at']) ?></td>
                    <td><?= e((string)$ev['action']) ?></td>
                    <td><?= e((string)($ev['detail'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
