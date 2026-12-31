<?php

/**
 * View: admin_erp_sync (Rev. 83 S17) — ERP sync monitor (read-only status,
 * connectivity test, recent ERP audit events). Variables: controller.
 */

declare(strict_types=1);
require_once __DIR__ . '/../core/ui/page_anatomy.php';   // Phase II S2-005 anatomy kit

?>

<?php if (empty($inAdminShell)) : ?>
<?= ch_page_header('ERP-Sync Monitor') ?>
<?php endif; ?>

<section class="ch-card">
    <h2 class="ch-card__title">ERP-Anbindung</h2>
    <nav class="ch-tabs" aria-label="ERP-Provider">
        <a class="ch-btn ch-btn--small<?= $erpProvider === 'dolibarr' ? ' ch-btn--primary' : '' ?>"
           href="<?= e(seite('admin_erp_sync', ['provider' => 'dolibarr'])) ?>">Dolibarr</a>
        <a class="ch-btn ch-btn--small<?= $erpProvider === 'invoiceninja' ? ' ch-btn--primary' : '' ?>"
           href="<?= e(seite('admin_erp_sync', ['provider' => 'invoiceninja'])) ?>">Invoice Ninja</a>
    </nav>
    <table class="ch-table">
        <tbody>
            <tr><th>Provider</th><td><code><?= e($erpProvider) ?></code></td></tr>
            <tr><th>Integration-Flag (<code><?= e($erpFlag) ?></code>)</th>
                <td><?= $erpAktiv ? '✅ aktiv' : '⛔ aus' ?></td></tr>
            <tr><th>API-Key</th>
                <td><?= $erpKeyOk
                    ? '✅ konfiguriert'
                    : '⛔ fehlt (DOLIBARR_API_KEY / INVOICE_NINJA_API_TOKEN in .env)' ?></td></tr>
            <tr><th>Basis-URL</th><td><code><?= e(erp_provider_base($erpProvider) ?: '—') ?></code></td></tr>
        </tbody>
    </table>
    <form method="post" action="<?= e(seite('admin_erp_sync', ['provider' => $erpProvider])) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="erp_status_test">
        <button class="ch-btn ch-btn--primary" type="submit">Verbindungstest</button>
    </form>
    <?php if ($erpTest !== null) : ?>
        <div class="ch-alert <?= $erpTest['ok'] ? 'ch-alert--success' : 'ch-alert--error' ?>" role="status">
            <?= $erpTest['ok'] ? 'Verbindung OK' : 'Fehler: ' . e((string)$erpTest['error']) ?>
        </div>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title">Letzte ERP-Ereignisse</h2>
    <?php if ($erpLog === []) : ?>
        <p class="ch-text-muted">Noch keine ERP-Ereignisse protokolliert.</p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>Aktion</th><th>Objekt</th><th>Detail</th></tr></thead>
                <tbody>
                <?php foreach ($erpLog as $zeile) : ?>
                    <tr>
                        <td><?= e((string)($zeile['action'] ?? '')) ?></td>
                        <td><?= e((string)($zeile['object'] ?? '')) ?></td>
                        <td><?= e((string)($zeile['detail'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="ch-text-muted">Katalog-Push per CLI:
        <code>php dev_and_test/tes_seed/erp_sync.php --provider=dolibarr --dry-run</code></p>
</section>
