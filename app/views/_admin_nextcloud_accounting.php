<?php

/**
 * Partial: Admin-Interface → Externe Services → Externe Buchhaltung
 * (extracted from admin_nextcloud.php – Phase II S2-005 split, keeps the host
 * view under the 350-line cap).
 * Variables (from app/controllers/admin_nextcloud.php): $acctAktiv,
 * $acctSyncLetzte, $acctApiUrl, $acctApiKeyMask, $acctInvoiceEndpoint,
 * $acctExportCsv, $acctExportJson, $acctExportDatev, $acctMapping.
 */

declare(strict_types=1);
?>
<details class="ch-card ch-mb" id="svc-buchhaltung">
    <summary class="ch-card__title"><?= e(__t(
        'Externe Buchhaltung – Export & Sync',
        'External accounting – export & sync'
    )) ?></summary>
    <p class="ch-text-muted"><small><?= e(__t(
        'Die externe Anbindung ist standardmäßig AUS. Der Kernbetrieb (Kasse, Buchungen, Exporte) '
        . 'funktioniert unabhängig davon. Zugangsdaten werden verschlüsselt gespeichert.',
        'The external connection is OFF by default. Core operation (POS, bookings, exports) '
        . 'works independently. Credentials are stored encrypted.'
    )) ?></small></p>
    <p class="ch-text-muted"><small>
        <?= e(__t('Letzter manueller Sync:', 'Last manual sync:')) ?>
        <strong><?= e($acctSyncLetzte !== '' ? $acctSyncLetzte : '–') ?></strong>
    </small></p>

    <form class="ch-form" method="post" action="<?= e(seite('admin_nextcloud')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="externe_buchhaltung_speichern">

        <div class="ch-field">
            <label>
                <input type="checkbox" name="accounting_external_enabled" value="1"
                    <?= $acctAktiv ? 'checked' : '' ?>>
                <strong><?= e(__t(
                    'Externe Buchhaltungs-/Rechnungsanbindung aktivieren',
                    'Enable external accounting/invoicing connection'
                )) ?></strong>
            </label>
            <br><small class="ch-text-muted"><?= e(__t(
                'Feature-Toggle (Default: AUS).',
                'Feature toggle (default: OFF).'
            )) ?></small>
        </div>

        <div class="ch-form-row">
            <div class="ch-field">
                <label class="ch-label" for="acct-api-url"><?= e(__t(
                    'API-Basis-URL des Buchhaltungssystems',
                    'Accounting system API base URL'
                )) ?></label>
                <input class="ch-input" id="acct-api-url" type="url" name="accounting_external_api_url"
                       value="<?= e($acctApiUrl) ?>" maxlength="255"
                       placeholder="https://accounting.example/api/v1">
            </div>
            <div class="ch-field">
                <label class="ch-label" for="acct-api-key"><?= e(__t(
                    'API-Key (verschlüsselt gespeichert)',
                    'API key (stored encrypted)'
                )) ?></label>
                <input class="ch-input" id="acct-api-key" type="password" name="accounting_external_api_key"
                       value="<?= e($acctApiKeyMask) ?>" autocomplete="off" maxlength="300">
                <small class="ch-text-muted"><?= e(__t(
                    'Leer/maskiert lassen = bestehenden Key behalten.',
                    'Leave empty/masked to keep the existing key.'
                )) ?></small>
            </div>
        </div>

        <div class="ch-field">
            <label class="ch-label" for="acct-invoice-api"><?= e(__t(
                'Rechnungs-API-Endpunkt (optional)',
                'Invoice API endpoint (optional)'
            )) ?></label>
            <input class="ch-input" id="acct-invoice-api" type="url" name="accounting_invoice_api_endpoint"
                   value="<?= e($acctInvoiceEndpoint) ?>" maxlength="255"
                   placeholder="https://accounting.example/api/v1/invoices">
        </div>

        <fieldset>
            <legend><strong><?= e(__t('Exportformate', 'Export formats')) ?></strong></legend>
            <label><input type="checkbox" name="accounting_export_csv" value="1"
                          <?= $acctExportCsv ? 'checked' : '' ?>>
                CSV (DATEV-kompatible Spalten, Semikolon, UTF-8 BOM)</label><br>
            <label><input type="checkbox" name="accounting_export_json" value="1"
                          <?= $acctExportJson ? 'checked' : '' ?>> JSON</label><br>
            <label><input type="checkbox" name="accounting_export_datev_xml" value="1"
                          <?= $acctExportDatev ? 'checked' : '' ?>> DATEV-kompatibles XML</label>
        </fieldset>

        <div class="ch-field">
            <label class="ch-label" for="acct-datev-mapping"><?= e(__t(
                'DATEV-Spaltenmapping (JSON)',
                'DATEV column mapping (JSON)'
            )) ?></label>
            <textarea class="ch-input" id="acct-datev-mapping" name="accounting_datev_mapping"
                      rows="5" spellcheck="false"><?= e($acctMapping) ?></textarea>
            <small class="ch-text-muted"><?= e(__t(
                'Optional: Zuordnung DATEV-Feld → interner Schlüssel, z. B. '
                . '{"Personalnummer":"pers_nr","Kostenstelle":"kst"}.',
                'Optional: mapping DATEV field → internal key, e.g. '
                . '{"Personalnummer":"pers_nr","Kostenstelle":"kst"}.'
            )) ?></small>
        </div>

        <button class="ch-btn ch-btn--primary" type="submit"><?= e(__t('Speichern', 'Save')) ?></button>
    </form>

    <?php // Sync trigger ?>
    <form method="post" action="<?= e(seite('admin_nextcloud')) ?>" style="margin-top:.75rem;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="aktion" value="buchhaltung_sync_trigger">
        <button class="ch-btn" type="submit"><?= icon('gauge') ?> <?= e(__t(
            'Export/Sync jetzt auslösen',
            'Trigger export/sync now'
        )) ?></button>
    </form>
</details>
