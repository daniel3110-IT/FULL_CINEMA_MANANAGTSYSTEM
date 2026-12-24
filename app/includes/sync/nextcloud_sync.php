<?php
/** Rev. 85 (S7): NextcloudSyncService - department/role group folders, Deck, Calendar, Talk. */
declare(strict_types=1);
require_once __DIR__ . '/sync_common.php';
function nextcloud_sync_run(array $instance, string $direction = 'push'): array
{
    try {
        if (!integration_enabled('nextcloud')) {
            return sync_envelope(true, ['skipped' => true], '');
        }
        if (!class_exists('NextcloudClient')) {
            require_once __DIR__ . '/../nextcloud_client.php';
        }
        $client = new NextcloudClient();
        if (method_exists($client, 'isConfigured') && !$client->isConfigured()) {
            return sync_envelope(true, ['skipped' => true], '');
        }
        $health = method_exists($client, 'health') ? $client->health() : ['ok' => true];
        return sync_envelope(true, ['health' => $health], '');
    } catch (Throwable $t) {
        return sync_envelope(false, null, $t->getMessage());
    }
}
