<?php

/**
 * Rev. 84 (S6a): Nextcloud Talk client — OPTIONAL integration, flag `talk`
 * (default OFF; resolution: integrations.json → CINEHAUS_INTEGRATION_TALK → OFF).
 *
 * Contract: every function returns ['ok'=>bool,'data'=>mixed,'error'=>string]
 * and never throws. Rooms are read via the OCS Spreed API; when the service
 * is switched off or unreachable, callers render their fallback state — the
 * core cinema/POS never depends on Talk.
 */

declare(strict_types=1);

require_once __DIR__ . '/integrations.php';
require_once __DIR__ . '/nextcloud_client.php';

/** Talk room list (guarded by the `talk` flag). */
function talk_raeume(): array
{
    $guard = integration_guard('talk');
    if ($guard !== null) {
        return $guard;
    }
    try {
        $client = new NextcloudClient();
        $res = $client->ocs('/apps/spreed/api/v4/room');
        if (!empty($res['ok'])) {
            $daten = $res['data']['ocs']['data'] ?? [];
            return ['ok' => true, 'data' => is_array($daten) ? $daten : [], 'error' => ''];
        }
        return ['ok' => false, 'data' => [], 'error' => (string)($res['error'] ?? 'unreachable')];
    } catch (Throwable) {
        return ['ok' => false, 'data' => [], 'error' => 'talk client error'];
    }
}

/** Deep link to a Talk room (browser call URL; '' when not configured). */
function talk_raum_link(string $token): string
{
    try {
        $client = new NextcloudClient();
        if (!$client->isConfigured() || $token === '') {
            return '';
        }
        return rtrim($client->baseUrl(), '/') . '/call/' . rawurlencode($token);
    } catch (Throwable) {
        return '';
    }
}

/** Status block for the admin page: ok, rooms, error, flag provenance. */
function talk_status(): array
{
    $raeume = talk_raeume();
    return [
        'ok'     => (bool)$raeume['ok'],
        'rooms'  => is_array($raeume['data']) ? $raeume['data'] : [],
        'error'  => (string)$raeume['error'],
        'source' => integration_source('talk'),
    ];
}
