<?php

/**
 * View: admin_erp_cache (Rev. 122, F-118) — ERP cache health.
 * Variables: $cacheDateien, $cacheGesamtBytes, $cacheTtlSeconds, $cacheMeldung.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('ERP Cache Health (app/cache/dolibarr)') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">Cache-Übersicht</h2>
    <table class="ch-table">
        <tbody>
            <tr><th>Dateien</th><td><?= count($cacheDateien) ?></td></tr>
            <tr><th>Größe gesamt</th><td><?= number_format($cacheGesamtBytes / 1024, 1) ?> KB</td></tr>
            <tr><th>TTL-Fenster</th><td><?= (int)($cacheTtlSeconds / 3600) ?> h</td></tr>
        </tbody>
    </table>
    <?php if ($cacheMeldung !== '') : ?>
        <div class="ch-alert ch-alert--success" role="status"><?= e($cacheMeldung) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(seite('admin_erp_cache')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="ch-btn ch-btn--primary" type="submit" name="aktion" value="invalidate">
            Cache invalidieren (force)</button>
    </form>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Cache-Dateien</h2>
    <?php if ($cacheDateien === []) : ?>
        <p class="ch-text-muted">Cache ist leer.</p>
    <?php else : ?>
        <table class="ch-table">
            <thead><tr><th>Datei</th><th>Größe</th><th>Alter</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($cacheDateien as $c) : ?>
                <tr>
                    <td><code><?= e($c['name']) ?></code></td>
                    <td><?= number_format($c['size'] / 1024, 1) ?> KB</td>
                    <td><?= (int)($c['age'] / 60) ?> min</td>
                    <td><?= $c['stale'] ? '⚠️ stale' : '✅ frisch' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
