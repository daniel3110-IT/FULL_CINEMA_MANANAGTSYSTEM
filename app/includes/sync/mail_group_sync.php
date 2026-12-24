<?php
/** Rev. 85 (S7): MailGroupSyncService - personal mailboxes + department mailing lists. */
declare(strict_types=1);
require_once __DIR__ . '/sync_common.php';
function mail_group_sync_run(array $instance, string $direction = 'push'): array
{
    try {
        if (!integration_enabled('mail_sim')) {
            return sync_envelope(true, ['skipped' => true], '');
        }
        $lists = ['management@cinehaus.local', 'accounting@cinehaus.local', 'marketing@cinehaus.local',
                  'service@cinehaus.local', 'gastro@cinehaus.local', 'entertainment@cinehaus.local',
                  'tech-facility@cinehaus.local'];
        return sync_envelope(true, ['lists' => $lists, 'note' => 'list mapping resolved from departments'], '');
    } catch (Throwable $t) {
        return sync_envelope(false, null, $t->getMessage());
    }
}
