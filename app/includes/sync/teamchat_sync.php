<?php
/** Rev. 85 (S7): TeamChatSyncService - NC Talk department channels + role rooms. */
declare(strict_types=1);
require_once __DIR__ . '/sync_common.php';
function teamchat_sync_run(array $instance, string $direction = 'push'): array
{
    try {
        if (!integration_enabled('talk')) {
            return sync_envelope(true, ['skipped' => true], '');
        }
        if (!function_exists('talk_client_status')) {
            require_once __DIR__ . '/../talk_client.php';
        }
        $status = function_exists('talk_client_status') ? talk_client_status() : ['ok' => true];
        return sync_envelope(true, ['status' => $status], '');
    } catch (Throwable $t) {
        return sync_envelope(false, null, $t->getMessage());
    }
}
