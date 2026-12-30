<?php

/**
 * View: admin_api (G8-02 Phase 3) – reine Ausgabe.
 * Variables are provided by the controller (app/controllers/admin_api.php).
 */

declare(strict_types=1);

?>
<?php if (empty($inAdminShell)) :
    ?><h1 class="ch-title"><?= e(__t('Admin-Interface: API & Sync', 'Admin Interface: API & Sync')) ?></h1><?php
endif; ?>
<p class="ch-text-muted">
    <?= e(__t(
        'Externe Systeme (ERP, CRM, Kasse) greifen ausschließlich über die REST-API zu – nie direkt auf die Datenbank.',
        'External systems (ERP, CRM, POS) access data exclusively via the REST API – never directly via the database.'
    )) ?>
    <?= e(__t('Ausgehende Ereignisse laufen signiert per Webhook.', 'Outgoing events are delivered signed via webhook.')) ?>
</p>

<?php if ($webhookHinweis) : ?>
    <div class="ch-alert ch-alert--success" role="status"><?= e(__t('Webhook-Liste aktualisiert.', 'Webhook list updated.')) ?></div>
<?php endif; ?>
<?php foreach ($erfolg as $f) :
    ?><div class="ch-alert ch-alert--success" role="status"><?= e($f) ?></div><?php
endforeach; ?>
<?php foreach ($fehler as $f) :
    ?><div class="ch-alert ch-alert--error" role="alert"><?= e($f) ?></div><?php
endforeach; ?>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('REST-API v1 (Status)', 'REST API v1 (status)')) ?></h2>
    <p>
        <?= e(__t('Basis-URL:', 'Base URL:')) ?> <code><?= e($apiUrl) ?>?endpunkt=…</code><br>
        <?= e(__t('Token-Quelle: Env-Variable', 'Token source: env variable')) ?> <code><?= e($tokenEnv) ?></code> –
        <strong><?= $tokenBereit ? e(__t('konfiguriert ✓', 'configured ✓')) : e(__t('FEHLT (503, bis die Env-Variable gesetzt ist)', 'MISSING (503 until the env variable is set)')) ?></strong>.
        <?= e(__t('Der Token-Wert steht bewusst', 'The token value is deliberately')) ?> <em><?= e(__t('nicht', 'not')) ?></em>
        <?= e(__t('in der Datenbank.', 'stored in the database.')) ?>
        <?= e(__t('Pro IP sind maximal 300 Anfragen/Minute zulässig (Zugriffslog unten).', 'Max. 300 requests/minute per IP are allowed (access log below).')) ?>
    </p>
    <div class="ch-table-scroll">
        <table class="ch-table">
            <thead><tr><th><?= e(__t('Endpunkt', 'Endpoint')) ?></th><th><?= e(__t('Methode', 'Method')) ?></th><th><?= e(__t('Inhalt', 'Content')) ?></th></tr></thead>
            <tbody>
                <tr><td><code>health</code></td><td>GET</td><td><?= e(__t('Verbindungstest (Zweck/Status)', 'Connectivity test (purpose/status)')) ?></td></tr>
                <tr><td><code>filme</code></td><td>GET</td><td><?= e(__t('Aktives Filmprogramm', 'Active film program')) ?></td></tr>
                <tr><td><code>film?id=…</code></td><td>GET</td><td><?= e(__t('Filmdetail inkl. Poster-/Trailer-Links (Rev. 15)', 'Film details incl. poster/trailer links (Rev. 15)')) ?></td></tr>
                <tr><td><code>vorstellungen?von=JJJJ-MM-TT&amp;bis=…</code></td><td>GET</td><td><?= e(__t('Kinoplan (Standard: heute +14 Tage)', 'Cinema schedule (default: today +14 days)')) ?></td></tr>
                <tr><td><code>reservierungen?von=…&amp;bis=…</code></td><td>GET</td><td><?= e(__t('Buchungen (ohne Personen-Details)', 'Bookings (without personal details)')) ?></td></tr>
                <tr><td><code>umsatz?von=…&amp;bis=…</code></td><td>GET</td><td><?= e(__t('Tages-Umsatz (Bericht für Buchhaltung/ERP)', 'Daily revenue (report for accounting/ERP)')) ?></td></tr>
                <tr><td><code>lager</code></td><td>GET</td><td><?= e(__t('Snack-Sortiment (Warenwirtschaft)', 'Snack range (inventory)')) ?></td></tr>
                <tr><td><code>saele</code></td><td>GET</td><td><?= e(__t('Säle inkl. Plätze/Pärchensitze (Rev. 15)', 'Auditoriums incl. seats/couple seats (Rev. 15)')) ?></td></tr>
                <tr><td><code>specials</code></td><td>GET</td><td><?= e(__t('Aktive Specials/Deals inkl. Termine (Rev. 15)', 'Active specials/deals incl. dates (Rev. 15)')) ?></td></tr>
                <tr><td><code>gutscheine</code></td><td>GET</td><td><?= e(__t('Gutschein-Status (DSGVO-sicher, ohne Codes; Rev. 15)', 'Voucher status (GDPR-safe, without codes; Rev. 15)')) ?></td></tr>
                <tr><td><code>benutzer</code></td><td>GET</td><td><?= e(__t('DSGVO-konformer Kundenexport (nur mit Rechtsgrundlage!)', 'GDPR-compliant customer export (legal basis required!)')) ?></td></tr>
            </tbody>
        </table>
    </div>
    <p class="ch-text-muted">
        <?= e(__t('Beispiel:', 'Example:')) ?> <code>curl -H "X-API-Token: IHR_TOKEN" "<?= e($apiUrl) ?>?endpunkt=filme"</code>
    </p>
</section>

<section class="ch-card ch-mb">
    <h2 class="ch-card__title"><?= e(__t('Webhooks (ERP/CRM/Kassen-Sync)', 'Webhooks (ERP/CRM/POS sync)')) ?></h2>
    <p class="ch-text-muted">
        Event <code>reservierung_geaendert</code>: <?= e(__t(
            'jede geänderte/neue Reservierung wird per JSON-POST zugestellt, signiert mit',
            'every changed/new reservation is delivered via JSON POST, signed with'
        )) ?> <code>X-Cinehaus-Signatur</code> (HMAC-SHA256 <?= e(__t('über den Body; Geheimnis aus Env', 'over the body; secret from env')) ?> <code><?= e(trim(konfiguration('webhook_secret_env', 'KINO_WEBHOOK_SECRET'))) ?></code>
        – <?= $secretBereit ? e(__t('gesetzt ✓', 'set ✓')) : '<strong>' . e(__t('fehlt → POSTs werden unsigniert gesendet', 'missing → POSTs are sent unsigned')) . '</strong>' ?>).
        <?= e(__t('Versand per Cron:', 'Delivery via cron:')) ?> <code>php dev_and_test/tes_seed/webhook_cron.php</code> (<?= e(__t('z. B. alle 5 Minuten', 'e.g. every 5 minutes')) ?>).
    </p>
    <form class="ch-form" method="post" action="<?= e(seite('admin_api')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="webhook_hinzufuegen">
        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="wh-url"><?= e(__t('Neues Webhook-Ziel (http/https-URL)', 'New webhook target (http/https URL)')) ?></label>
                <input class="ch-input" id="wh-url" name="url" required maxlength="255"
                       placeholder="https://erp.example.org/cinehaus/webhook">
            </div>
        </div>
        <button class="ch-btn ch-btn--primary" type="submit"><?= icon('plus') ?><?= e(__t('Ziel anlegen', 'Create target')) ?></button>
    </form>

    <?php if (!$webhooks) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Webhook-Ziele konfiguriert.', 'No webhook targets configured yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th>#</th><th>URL</th><th>Status</th><th><?= e(__t('Erfolg/Fehler', 'Success/Errors')) ?></th><th></th></tr></thead>
                <tbody>
                <?php foreach ($webhooks as $w) : ?>
                    <tr>
                        <td><?= (int)$w['id'] ?></td>
                        <td><?= e($w['url']) ?></td>
                        <td><?= (int)$w['is_active'] === 1 ? e(__t('aktiv', 'active')) : e(__t('pausiert', 'paused')) ?></td>
                        <td><?= (int)$w['ok_laeufe'] ?> / <?= (int)$w['fehler_laeufe'] ?></td>
                        <td>
                            <form method="post" action="<?= e(seite('admin_api')) ?>" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="webhook_umschalten">
                                <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                <button class="ch-btn ch-btn--small" type="submit">
                                    <?= (int)$w['is_active'] === 1 ? e(__t('Pausieren', 'Pause')) : e(__t('Aktivieren', 'Activate')) ?></button>
                            </form>
                            <form method="post" action="<?= e(seite('admin_api')) ?>" style="display:inline"
                                  onsubmit="return confirm('<?= e(__t('Webhook-Ziel löschen?', 'Delete webhook target?')) ?>');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aktion" value="webhook_loeschen">
                                <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                                <button class="ch-btn ch-btn--small ch-btn--danger" type="submit"><?= icon('trash') ?><?= e(__t('Löschen', 'Delete')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form method="post" action="<?= e(seite('admin_api')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aktion" value="test_senden">
            <button class="ch-btn" type="submit"><?= e(__t('Test-Payload an alle aktiven Ziele senden', 'Send test payload to all active targets')) ?></button>
        </form>
    <?php endif; ?>
</section>

<section class="ch-card">
    <h2 class="ch-card__title"><?= e(__t('Letzte API-Zugriffe', 'Recent API accesses')) ?></h2>
    <?php if (!$apiLetzteZugriffe) : ?>
        <p class="ch-text-muted"><?= e(__t('Noch keine Zugriffe aufgezeichnet.', 'No accesses recorded yet.')) ?></p>
    <?php else : ?>
        <div class="ch-table-scroll">
            <table class="ch-table">
                <thead><tr><th><?= e(__t('Zeit', 'Time')) ?></th><th>IP</th><th><?= e(__t('Endpunkt', 'Endpoint')) ?></th><th><?= e(__t('Erfolg', 'Success')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($apiLetzteZugriffe as $z) : ?>
                    <tr>
                        <td><?= e($z['created_at']) ?></td>
                        <td><?= e($z['ip_address']) ?></td>
                        <td><?= e($z['endpoint']) ?></td>
                        <td><?= (int)$z['success'] === 1 ? e(__t('ja', 'yes')) : e(__t('nein', 'no')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="ch-text-muted">
        <?= e(__t('CSV-Exporte für Buchhaltung/Warenwirtschaft (Integrations-Muster 1):', 'CSV exports for accounting/inventory (integration pattern 1):')) ?>
        <code>php dev_and_test/tes_seed/csv_export.php umsatz 2026-12-01 2026-12-31 &gt; umsatz.csv</code>,
        <code>… csv_export.php lager &gt; lager.csv</code>,
        <code>… csv_export.php benutzer &gt; kunden.csv</code> (<?= e(__t('DSGVO beachten', 'observe GDPR')) ?>).
    </p>
</section>