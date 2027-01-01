<?php

/**
 * Controller: admin_device_tokens (Rev. 122, F-131) — Device API v2 pairing
 * tokens: issue, rotate (automated rotation window), revoke. Scoped
 * read-only tokens (default scope read_only).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/device_tokens.php';

$dtNeuToken = null;
$dtMeldung  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');
    if ($aktion === 'issue') {
        $deviceId = (int)($_POST['device_id'] ?? 0);
        if ($deviceId <= 0) {
            $dtMeldung = 'Ungültige device_id.';
        } else {
            $r = device_token_issue($deviceId, 'read_only');
            if ($r['ok']) {
                $dtNeuToken = $r['token'];   // shown exactly once
                audit('device_token_issued', 'device_tokens', 'device=' . $deviceId);
            } else {
                $dtMeldung = 'Token-Ausgabe fehlgeschlagen.';
            }
        }
    } elseif ($aktion === 'rotate') {
        $id = (int)($_POST['token_id'] ?? 0);
        if (device_token_rotate($id)) {
            audit('device_token_rotated', 'device_tokens', 'id=' . $id);
            $dtMeldung = 'Token rotiert (neues Ablaufdatum).';
        } else {
            $dtMeldung = 'Rotation fehlgeschlagen.';
        }
    } elseif ($aktion === 'revoke') {
        $id = (int)($_POST['token_id'] ?? 0);
        if (device_token_revoke($id)) {
            audit('device_token_revoked', 'device_tokens', 'id=' . $id);
            $dtMeldung = 'Token widerrufen.';
        } else {
            $dtMeldung = 'Widerruf fehlgeschlagen.';
        }
    }
}

$dtTokens   = device_tokens_list(100);
$renderView = true;
