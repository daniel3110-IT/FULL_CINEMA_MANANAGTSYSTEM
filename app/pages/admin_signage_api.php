<?php

/**
 * Page "admin_signage" JSON API (Rev. 107) — dispatched when ?api=1.
 * Protected: route_guard enforced `signage.manage`; re-check for defence in depth.
 * POST actions: claim, screen_save, sold_out, traffic, force_sync,
 *               playlist_save, playlist_delete.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRecht('signage.manage');

function sig_json(array $data, int $code = 200): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Rev. 114 (follow-up): remove a stored media file safely.
 * Only local files inside app/media/ are touched (no traversal, no external URLs).
 * Returns the removed relative path or '' when nothing was deleted.
 */
function signage_remove_local_asset(string $url): string
{
    $rel = ltrim(trim($url), '/');
    if ($rel === '' || str_contains($rel, '..') || !str_starts_with($rel, 'media/')) {
        return '';
    }
    $mediaBase = realpath(__DIR__ . '/../media');
    $path = realpath(__DIR__ . '/../' . $rel);
    if ($mediaBase === false || $path === false) {
        return '';
    }
    if (!str_starts_with($path, $mediaBase . DIRECTORY_SEPARATOR)) {
        return '';
    }
    if (is_file($path) && @unlink($path)) {
        return $rel;
    }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sig_json(['ok' => false, 'error' => 'method_not_allowed'], 405);
}
csrf_verify($_POST['csrf_token'] ?? null);

$action = (string)($_POST['action'] ?? '');

try {
    if ($action === 'claim') {
        $code = strtoupper(trim((string)($_POST['pairing_code'] ?? '')));
        if ($code === '') {
            sig_json(['ok' => false, 'error' => 'missing_code'], 400);
        }
        $stmt = pdo()->prepare(
            'UPDATE signage_screens SET is_paired = 1, sync_version = sync_version + 1
              WHERE pairing_code = ?'
        );
        $stmt->execute([$code]);
        if ($stmt->rowCount() < 1) {
            sig_json(['ok' => false, 'error' => 'unknown_code'], 404);
        }
        audit('signage_claim', 'screen', $code);
        sig_json(['ok' => true]);
    }

    if ($action === 'screen_save') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            sig_json(['ok' => false, 'error' => 'missing_id'], 400);
        }
        $modes = ['FOYER_SPLIT', 'BOX_OFFICE_COLS', 'AUDITORIUM_DOOR', 'CONCESSION_BOARD'];
        $oris  = ['LANDSCAPE', 'PORTRAIT'];
        $mode = in_array($_POST['layout_mode'] ?? '', $modes, true) ? (string)$_POST['layout_mode'] : 'FOYER_SPLIT';
        $ori  = in_array($_POST['orientation'] ?? '', $oris, true) ? (string)$_POST['orientation'] : 'LANDSCAPE';
        $aud  = (int)($_POST['auditorium_id'] ?? 0);
        pdo()->prepare(
            'UPDATE signage_screens
                SET name = ?, layout_mode = ?, orientation = ?, auditorium_id = ?,
                    lead_time_min = ?, grace_period_min = ?, ticker_text = ?,
                    is_paired = 1, sync_version = sync_version + 1
              WHERE id = ?'
        )->execute([
            trim((string)($_POST['name'] ?? 'Screen')) ?: 'Screen',
            $mode,
            $ori,
            $aud > 0 ? $aud : null,
            max(1, (int)($_POST['lead_time_min'] ?? 15)),
            max(0, (int)($_POST['grace_period_min'] ?? 10)),
            trim((string)($_POST['ticker_text'] ?? '')),
            $id,
        ]);
        audit('signage_screen_save', 'screen', (string)$id);
        sig_json(['ok' => true]);
    }

    if ($action === 'screen_delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            sig_json(['ok' => false, 'error' => 'missing_id'], 400);
        }
        pdo()->prepare('DELETE FROM signage_screens WHERE id = ?')->execute([$id]);
        audit('signage_screen_delete', 'screen', (string)$id);
        sig_json(['ok' => true]);
    }

    if ($action === 'sold_out') {
        $snackId = (int)($_POST['snack_id'] ?? 0);
        $so = (int)($_POST['sold_out'] ?? 0) === 1 ? 1 : 0;
        pdo()->prepare('UPDATE snacks SET is_sold_out = ? WHERE id = ?')->execute([$so, $snackId]);
        audit('signage_sold_out', 'snack', $snackId . '=' . $so);
        sig_json(['ok' => true]);
    }

    if ($action === 'traffic') {
        $aud = (int)($_POST['auditorium_id'] ?? 0);
        $open = (int)($_POST['doors_open'] ?? 0) === 1 ? 1 : 0;
        if ($aud <= 0) {
            sig_json(['ok' => false, 'error' => 'missing_auditorium'], 400);
        }
        pdo()->prepare(
            'INSERT INTO signage_admission_state (auditorium_id, doors_open) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE doors_open = VALUES(doors_open)'
        )->execute([$aud, $open]);
        audit('signage_traffic', 'auditorium', $aud . '=' . $open);
        sig_json(['ok' => true]);
    }

    if ($action === 'force_sync') {
        pdo()->query('UPDATE signage_screens SET sync_version = sync_version + 1');
        audit('signage_force_sync', 'signage', 'all');
        sig_json(['ok' => true]);
    }

    if ($action === 'playlist_delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('SELECT id, media_url, craft_asset_id FROM signage_playlist_items WHERE id = ?');
        $stmt->execute([$id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        pdo()->prepare('DELETE FROM signage_playlist_items WHERE id = ?')->execute([$id]);
        $removedFile = '';
        if (is_array($item)) {
            // Rev. 114 (follow-up): deleting a playlist entry also removes the
            // stored image behind it — the linked craft asset (DB row + file
            // under app/media/…) when no other playlist item references it.
            $assetId = (int)($item['craft_asset_id'] ?? 0);
            if ($assetId > 0) {
                $still = pdo()->prepare('SELECT COUNT(*) FROM signage_playlist_items WHERE craft_asset_id = ?');
                $still->execute([$assetId]);
                if ((int)$still->fetchColumn() === 0) {
                    $aStmt = pdo()->prepare('SELECT asset_url FROM brand_craft_assets WHERE id = ?');
                    $aStmt->execute([$assetId]);
                    $assetUrl = (string)($aStmt->fetchColumn() ?: '');
                    pdo()->prepare('DELETE FROM brand_craft_assets WHERE id = ?')->execute([$assetId]);
                    $removedFile = signage_remove_local_asset($assetUrl);
                }
            }
            $mediaUrl = trim((string)($item['media_url'] ?? ''));
            if ($mediaUrl !== '') {
                $ref1 = pdo()->prepare('SELECT COUNT(*) FROM signage_playlist_items WHERE media_url = ?');
                $ref1->execute([$mediaUrl]);
                $ref2 = pdo()->prepare('SELECT COUNT(*) FROM brand_craft_assets WHERE asset_url = ?');
                $ref2->execute([$mediaUrl]);
                if ((int)$ref1->fetchColumn() === 0 && (int)$ref2->fetchColumn() === 0) {
                    $removedFile = signage_remove_local_asset($mediaUrl);
                }
            }
        }
        audit('signage_playlist_delete', 'playlist',
            (string)$id . ($removedFile !== '' ? ' (file ' . $removedFile . ')' : ''));
        sig_json(['ok' => true]);
    }

    if ($action === 'playlist_save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '') {
            sig_json(['ok' => false, 'error' => 'missing_title'], 400);
        }
        $types = ['COMING_SOON', 'CONCESSION_AD', 'TRAILER_VIDEO', 'SPONSOR_SLIDE', 'CRAFT_CAMPAIGN'];
        $type = in_array($_POST['media_type'] ?? '', $types, true) ? (string)$_POST['media_type'] : 'SPONSOR_SLIDE';
        $url = trim((string)($_POST['media_url'] ?? '')) ?: null;
        $craftId = (int)($_POST['craft_asset_id'] ?? 0) ?: null;
        $dur = max(3, (int)($_POST['duration_sec'] ?? 10));
        if ($id > 0) {
            pdo()->prepare(
                'UPDATE signage_playlist_items
                    SET title = ?, media_type = ?, media_url = ?, craft_asset_id = ?, duration_sec = ?
                  WHERE id = ?'
            )->execute([$title, $type, $url, $craftId, $dur, $id]);
            sig_json(['ok' => true, 'id' => $id]);
        }
        pdo()->prepare(
            'INSERT INTO signage_playlist_items
               (title, media_type, media_url, craft_asset_id, duration_sec, is_active)
             VALUES (?, ?, ?, ?, ?, 1)'
        )->execute([$title, $type, $url, $craftId, $dur]);
        sig_json(['ok' => true, 'id' => (int)pdo()->lastInsertId()]);
    }

    sig_json(['ok' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    error_log('admin_signage_api: ' . $e->getMessage());
    sig_json(['ok' => false, 'error' => 'server_error'], 500);
}