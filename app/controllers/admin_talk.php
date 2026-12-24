<?php

/**
 * Controller: admin_talk (Rev. 84 S6b) — Nextcloud Talk rooms & handovers.
 *
 * OPTIONAL integration (flag `talk`, default OFF): lists Talk rooms via the
 * OCS Spreed API, offers deep links (audio/video rooms) for shift handovers
 * and renders a graceful fallback when Talk is off or unreachable — the core
 * cinema/POS is never affected (decoupling blueprint).
 * RBAC: admin_talk => talk.use (roles 1/3/5/6 + mgmt short-circuit).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/talk_client.php';

$talkStatus = talk_status();
$talkRaeume = [];
foreach ($talkStatus['rooms'] as $raum) {
    if (!is_array($raum)) {
        continue;
    }
    $token = (string)($raum['token'] ?? '');
    $talkRaeume[] = [
        'name'  => (string)($raum['displayName'] ?? $raum['name'] ?? $token),
        'token' => $token,
        'link'  => talk_raum_link($token),
        'type'  => (int)($raum['type'] ?? 0),
    ];
}

// Rev. 84 (S6b): curated handover/floor channels from the Konfiguration key
// `talk_handover_rooms` — JSON list of {label, token} entries.
$talkHandover = [];
$rohHandover = json_decode((string)konfiguration('talk_handover_rooms', '[]'), true);
if (is_array($rohHandover)) {
    foreach ($rohHandover as $eintrag) {
        if (!is_array($eintrag)) {
            continue;
        }
        $token = (string)($eintrag['token'] ?? '');
        if ($token === '') {
            continue;
        }
        $talkHandover[] = [
            'label' => (string)($eintrag['label'] ?? $token),
            'link'  => talk_raum_link($token),
        ];
    }
}

$renderView = true;
