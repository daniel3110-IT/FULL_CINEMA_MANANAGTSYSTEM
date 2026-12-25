<?php

/**
 * Controller: admin_accounting_config (Rev. 73) — Admin-Interface → Externe Buchhaltung.
 * Configuration for external accounting/invoicing systems:
 *   - feature toggle (accounting_external_enabled, DEFAULT OFF)
 *   - API endpoints (accounting_external_api_url, accounting_invoice_api_endpoint)
 *   - API credential (accounting_external_api_key — encrypted, masked in the form)
 *   - export formats (CSV/JSON/DATEV-XML toggles) + DATEV column mapping (JSON)
 * Auth: route_guard() → seiten_recht_map()['admin_accounting_config'] = 'accounting.manage'
 * (mgmt-only; no employee role holds this right).
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/secrets.php';   // encrypted credential store

$fehler = [];
$meldungen = [];

/** Config value (idempotent upsert, same technique as admin_ai/admin_system). */
function accounting_config_speichern(string $schluessel, string $wert): void
{
    $stmt = pdo()->prepare(
        'INSERT INTO `configurations` (`key_name`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
    );
    $stmt->execute([$schluessel, $wert]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'accounting_config_speichern') {
        $apiUrl = trim((string)($_POST['accounting_external_api_url'] ?? ''));
        if ($apiUrl !== '' && filter_var($apiUrl, FILTER_VALIDATE_URL) === false) {
            $fehler[] = __t(
                'Bitte eine gültige API-Basis-URL angeben (Format http://host/path).',
                'Please enter a valid API base URL (format http://host/path).'
            );
        }
        $invoiceEndpoint = trim((string)($_POST['accounting_invoice_api_endpoint'] ?? ''));
        if ($invoiceEndpoint !== '' && filter_var($invoiceEndpoint, FILTER_VALIDATE_URL) === false) {
            $fehler[] = __t(
                'Bitte einen gültigen Rechnungs-API-Endpunkt angeben.',
                'Please enter a valid invoice API endpoint.'
            );
        }
        $mappingRoh = trim((string)($_POST['accounting_datev_mapping'] ?? ''));
        if ($mappingRoh === '') {
            $mappingRoh = '{}';
        }
        json_decode($mappingRoh);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $fehler[] = __t(
                'DATEV-Mapping ist kein gültiges JSON (z. B. {"Personalnummer":"pers_nr"}).',
                'DATEV mapping is not valid JSON (e.g. {"Personalnummer":"pers_nr"}).'
            );
        } elseif (mb_strlen($mappingRoh) > 4000) {
            $fehler[] = __t(
                'DATEV-Mapping ist zu lang (max. 4000 Zeichen).',
                'DATEV mapping is too long (max. 4000 characters).'
            );
        }
        if ($fehler === []) {
            $werte = [
                'accounting_external_enabled'   => isset($_POST['accounting_external_enabled']) ? '1' : '0',
                'accounting_export_csv'         => isset($_POST['accounting_export_csv']) ? '1' : '0',
                'accounting_export_json'        => isset($_POST['accounting_export_json']) ? '1' : '0',
                'accounting_export_datev_xml'   => isset($_POST['accounting_export_datev_xml']) ? '1' : '0',
                'accounting_external_api_url'   => mb_substr($apiUrl, 0, 255),
                'accounting_invoice_api_endpoint' => mb_substr($invoiceEndpoint, 0, 255),
                'accounting_datev_mapping'      => $mappingRoh,
            ];
            // Encrypted credential: only overwrite when a NEW (non-masked) key was sent.
            $keyFeld = (string)($_POST['accounting_external_api_key'] ?? '');
            if ($keyFeld !== '' && !str_starts_with($keyFeld, '••••')) {
                $werte['accounting_external_api_key'] = secret_verschluesseln(mb_substr($keyFeld, 0, 300));
            }
            foreach ($werte as $schluessel => $wert) {
                accounting_config_speichern($schluessel, $wert);
            }
            audit(
                'buchhaltung_extern_geaendert',
                'configurations',
                'aktiv=' . $werte['accounting_external_enabled']
                . ' csv=' . $werte['accounting_export_csv']
                . ' json=' . $werte['accounting_export_json']
                . ' datev=' . $werte['accounting_export_datev_xml']
                . (isset($werte['accounting_external_api_key']) ? ' key=aktualisiert' : '')
            );
            umleitung(seite('admin_accounting_config') . '&gespeichert=1');   // PRG: fresh config cache
        }
    }
}

// ------------------------------------------------------------------ View data
$acctAktiv   = konfiguration('accounting_external_enabled', '0') === '1';
$acctApiUrl  = konfiguration('accounting_external_api_url', '');
$acctApiKeyMask = secret_maskieren(
    secret_entschluesseln(konfiguration('accounting_external_api_key', ''))
);
$acctInvoiceEndpoint = konfiguration('accounting_invoice_api_endpoint', '');
$acctExportCsv = konfiguration('accounting_export_csv', '1') === '1';
$acctExportJson = konfiguration('accounting_export_json', '0') === '1';
$acctExportDatev = konfiguration('accounting_export_datev_xml', '1') === '1';
$acctMapping = konfiguration('accounting_datev_mapping', '{}');
$gespeichertFlag = isset($_GET['gespeichert']);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
