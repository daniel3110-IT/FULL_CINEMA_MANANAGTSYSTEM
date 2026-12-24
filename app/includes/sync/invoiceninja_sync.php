<?php
/** Rev. 85 (S7): InvoiceNinjaSyncService - clients/invoices/payments, DATEV export. */
declare(strict_types=1);
require_once __DIR__ . '/sync_common.php';
require_once __DIR__ . '/../erp_client.php';
function invoiceninja_sync_run(array $instance, string $direction = 'push'): array
{
    try {
        if (!integration_enabled('erp_invoiceninja')) {
            return sync_envelope(true, ['skipped' => true], '');
        }
        $res = erp_client_request('invoiceninja', 'GET', '/api/v1/ping');
        return sync_envelope((bool)($res['ok'] ?? false), $res['data'] ?? null, (string)($res['error'] ?? ''));
    } catch (Throwable $t) {
        return sync_envelope(false, null, $t->getMessage());
    }
}
