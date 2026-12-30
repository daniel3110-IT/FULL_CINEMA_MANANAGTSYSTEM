<?php

/**
 * Controller: admin_display_config (Rev. 114) — Management Center ->
 * Marketing & Events -> Display-Konfigurator (Display Configurator).
 *
 * Part A — Individual display configuration:
 *   orientation (0/90/180/270), layout mode, scene playlist with
 *   durationSeconds, per-tile content module assignment.
 * Part B — Master configuration (multi-display rollout):
 *   CRUD templates, assign to 1..N displays, detach from master.
 *
 * RBAC: route gate admin_display_config => displays.configure; re-checked.
 */

declare(strict_types=1);

requireRecht('displays.configure');
require_once __DIR__ . '/../includes/device_registry.php';

$dispConfigErrors = [];
$dispConfigOk = '';

/** Validate/normalize a scenes JSON payload; null when invalid. */
function dispconfig_sanitize_scenes(string $json): ?string
{
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return null;
    }
    $clean = [];
    foreach ($decoded as $scene) {
        if (!is_array($scene)) {
            continue;
        }
        $layout = (string)($scene['layoutMode'] ?? 'fullscreen');
        if (!in_array($layout, display_layout_modes(), true)) {
            $layout = 'fullscreen';
        }
        $tiles = [];
        foreach ((array)($scene['tiles'] ?? []) as $i => $tile) {
            if (!is_array($tile)) {
                continue;
            }
            $module = (string)($tile['moduleType'] ?? 'cinema_schedule_detail');
            if (!in_array($module, display_module_types(), true)) {
                $module = 'cinema_schedule_detail';
            }
            $tiles[] = [
                'position' => (int)($tile['position'] ?? $i),
                'moduleType' => $module,
                'config' => is_array($tile['config'] ?? null) ? $tile['config'] : [],
            ];
        }
        if ($tiles === []) {
            $tiles[] = ['position' => 0, 'moduleType' => 'cinema_schedule_detail', 'config' => []];
        }
        $clean[] = [
            'id' => (string)($scene['id'] ?? ('scene_' . count($clean))),
            'name' => trim((string)($scene['name'] ?? 'Scene')) ?: 'Scene',
            'durationSeconds' => max(5, (int)($scene['durationSeconds'] ?? 30)),
            'layoutMode' => $layout,
            'tiles' => $tiles,
        ];
    }
    if ($clean === []) {
        return null;
    }
    return json_encode($clean, JSON_UNESCAPED_UNICODE) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'display_save') {
        $displayId = trim((string)($_POST['display_id'] ?? ''));
        $orientation = (int)($_POST['orientation'] ?? 0);
        $rawScenes = (string)($_POST['scenes_json'] ?? '[]');
        $san = dispconfig_sanitize_scenes($rawScenes);
        if ($displayId === '' || $san === null) {
            $dispConfigErrors[] = __t('Ungültige Display-Konfiguration.', 'Invalid display configuration.');
        } elseif (device_find_by_id($displayId) === null) {
            $dispConfigErrors[] = __t('Display nicht gefunden.', 'Display not found.');
        } else {
            $cfg = display_config_load($displayId);
            display_config_save($displayId, [
                'orientation' => $orientation,
                'active_master_config_id' => $cfg['active_master_config_id'] ?? null,
                'scenes_json' => $san,
            ]);
            audit('display_config_save', 'display', $displayId);
            $dispConfigOk = __t('Display-Konfiguration gespeichert.', 'Display configuration saved.');
        }
    }

    if ($aktion === 'display_detach') {
        $displayId = trim((string)($_POST['display_id'] ?? ''));
        if ($displayId !== '' && display_config_detach_master($displayId)) {
            audit('display_config_detach', 'display', $displayId);
            $dispConfigOk = __t(
                'Vom Master getrennt – Einzelkonfiguration aktiv.',
                'Detached from master – individual config active.'
            );
        } else {
            $dispConfigErrors[] = __t('Trennung fehlgeschlagen.', 'Detach failed.');
        }
    }

    if ($aktion === 'master_save') {
        $masterConfigId = (int)($_POST['master_id'] ?? 0);
        $masterName = trim((string)($_POST['master_name'] ?? ''));
        $masterDescription = trim((string)($_POST['master_description'] ?? ''));
        $orientation = (int)($_POST['master_orientation'] ?? 0);
        $rawScenes = (string)($_POST['master_scenes_json'] ?? '[]');
        $san = dispconfig_sanitize_scenes($rawScenes);
        if ($masterName === '' || $san === null) {
            $dispConfigErrors[] = __t(
                'Master-Name und Szenen sind erforderlich.',
                'Master name and scenes are required.'
            );
        } else {
            $newId = master_config_save(
                $masterConfigId, $masterName, $masterDescription, $orientation, $san
            );
            if ($newId !== null) {
                audit('master_config_save', 'master_config', (string)$newId);
                $dispConfigOk = __t('Master-Konfiguration gespeichert.', 'Master configuration saved.');
            } else {
                $dispConfigErrors[] = __t('Speichern fehlgeschlagen.', 'Save failed.');
            }
        }
    }

    if ($aktion === 'master_delete') {
        $mid = (int)($_POST['master_id'] ?? 0);
        if ($mid > 0 && master_config_delete($mid)) {
            audit('master_config_delete', 'master_config', (string)$mid);
            $dispConfigOk = __t('Master-Konfiguration gelöscht.', 'Master configuration deleted.');
        } else {
            $dispConfigErrors[] = __t('Löschen fehlgeschlagen.', 'Delete failed.');
        }
    }

    if ($aktion === 'master_assign') {
        $mid = (int)($_POST['master_id'] ?? 0);
        $assignIds = array_map('strval', (array)($_POST['display_ids'] ?? []));
        if ($mid <= 0 || $assignIds === []) {
            $dispConfigErrors[] = __t(
                'Master und mindestens ein Display auswählen.',
                'Select a master and at least one display.'
            );
        } elseif (master_config_find($mid) === null) {
            $dispConfigErrors[] = __t('Master-Konfiguration nicht gefunden.', 'Master configuration not found.');
        } else {
            $n = master_config_assign($mid, $assignIds);
            audit('master_config_assign', 'master_config', $mid . ' -> ' . $n . ' displays');
            $dispConfigOk = __t(
                'Master-Konfiguration ' . $n . ' Displays zugewiesen.',
                'Master configuration assigned to ' . $n . ' displays.'
            );
        }
    }
}

$displays = device_list_registered('DISPLAY');
foreach ($displays as &$d) {
    $d['config'] = display_config_load((string)$d['id']);
}
unset($d);

$masterConfigs = master_config_list();
foreach ($masterConfigs as &$mc) {
    $mc['assigned_displays'] = master_config_assigned_displays((int)$mc['id']);
}
unset($mc);

// Rev. 114 (follow-up): moved from the old signage page — "Playlist & Kampagnen"
// + "Design & Vorlagen (VectorCraft / PhotoCraft)" now live in the Display
// Configurator (Marketing & Events).
$dcPlaylist = [];
$dcCraftAssets = [];
try {
    $dcPlaylist = pdo()->query(
        'SELECT * FROM signage_playlist_items ORDER BY sort_order, id'
    )->fetchAll(PDO::FETCH_ASSOC);
    $dcCraftAssets = pdo()->query(
        'SELECT id, name, engine, target_channel, style_preset, asset_url, is_active_default
           FROM brand_craft_assets ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    // Pre-migration DB without signage tables -> empty lists.
}
$dcCsrf = csrf_token();

$renderView = true;
