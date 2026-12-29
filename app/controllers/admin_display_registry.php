<?php

/**
 * Controller: admin_display_registry (Rev. 112) — Interactive Display Registry
 * (1:n): digital signage + touch/info kiosks with resolution/aspect config,
 * view assignment, kiosk lock idle timer and offline fallback URL.
 *
 * RBAC: route gate admin_display_registry => containers.manage (fail-closed).
 */

declare(strict_types=1);

requireRecht('containers.manage');
require_once __DIR__ . '/../includes/pos_display_registry.php';

$displayFehler = [];
$displayOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'display_save') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            $displayFehler[] = __t('Name ist erforderlich.', 'Name is required.');
        } else {
            $ratio = (string)($_POST['aspect_ratio'] ?? '16:9');
            $ratios = pos_display_aspect_ratios();
            $defaults = $ratios[$ratio] ?? $ratios['16:9'];
            $w = (int)($_POST['resolution_w'] ?? 0) ?: (int)$defaults[0];
            $h = (int)($_POST['resolution_h'] ?? 0) ?: (int)$defaults[1];
            $record = [
                'id' => pos_display_registry_slug($name),
                'name' => $name,
                'type' => (string)($_POST['type'] ?? 'digital_signage'),
                'aspect_ratio' => $ratio,
                'resolution_w' => $w,
                'resolution_h' => $h,
                'orientation' => (string)($_POST['orientation'] ?? 'landscape'),
                'touch_enabled' => isset($_POST['touch_enabled']) ? 1 : 0,
                'kiosk_lock_idle_sec' => max(0, (int)($_POST['kiosk_lock_idle_sec'] ?? 0)),
                'assigned_view' => (string)($_POST['assigned_view'] ?? 'besucher'),
                'embed_url' => trim((string)($_POST['embed_url'] ?? '')),
                'offline_fallback_url' => trim((string)($_POST['offline_fallback_url'] ?? '')),
                'location_id' => trim((string)($_POST['location_id'] ?? '')),
                'status' => 'offline',
            ];
            pos_display_registry_upsert('displays', $record);
            audit('display_registry_save', 'display', 'display saved: ' . $record['id']);
            $displayOk = __t('Display gespeichert.', 'Display saved.');
        }
    }

    if ($aktion === 'display_delete') {
        $id = (string)($_POST['id'] ?? '');
        pos_display_registry_delete('displays', $id);
        audit('display_registry_delete', 'display', 'deleted: ' . $id);
        $displayOk = __t('Display entfernt.', 'Display removed.');
    }
}

$displayDevices = pos_display_registry_load('displays');
$displayRatios = pos_display_aspect_ratios();
$displayViews = pos_display_view_targets();
$renderView = true;
