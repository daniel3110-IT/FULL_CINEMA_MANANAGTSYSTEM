<?php

/**
 * Page "api_public_display" (Rev. 107): PUBLIC, unauthenticated Digital Signage
 * API for kiosk screens and website embedding. Dispatched before the layout so
 * the response is pure JSON; NO login, session, JWT or RBAC is required.
 *
 * Actions (?action=):
 *   pair_init    POST  create an unpaired screen + 6-char pairing code
 *   pair_status  GET   ?code=… poll until an admin claims the screen
 *   payload      GET   ?screen=<slug> sanitized display data (+ ping)
 *   web_promos   GET   active WEB_PROMO/DISPLAY_AD craft assets
 *
 * Privacy boundary: never returns ticket revenue, customer PII or internal
 * booking IDs — only public showtime / concession / playlist data.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Emit a JSON response and terminate. */
function pd_json(array $data, int $code = 200): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Resolve a localized film title (EN fallback DE). */
function pd_title(array $row, string $locale = 'en'): string
{
    if ($locale === 'en') {
        $en = trim((string)($row['title_en'] ?? ''));
        if ($en !== '') {
            return $en;
        }
    }
    return (string)($row['title'] ?? '');
}

$action = (string)($_GET['action'] ?? '');

try {
    // --- pair_init: create a new unpaired screen + pairing code --------------
    if ($action === 'pair_init') {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $slug = 'screen-' . strtolower($code);
        pdo()->prepare(
            'INSERT INTO signage_screens
               (name, slug, pairing_code, is_paired, layout_mode, orientation, sync_version)
             VALUES (?, ?, ?, 0, ?, ?, 1)'
        )->execute(['New Screen ' . $code, $slug, $code, 'FOYER_SPLIT', 'LANDSCAPE']);
        pd_json(['ok' => true, 'pairingCode' => $code, 'screenSlug' => $slug]);
    }

    // --- pair_status: poll until an admin claims the screen ------------------
    if ($action === 'pair_status') {
        $code = strtoupper(trim((string)($_GET['code'] ?? '')));
        if ($code === '') {
            pd_json(['ok' => false, 'error' => 'missing_code'], 400);
        }
        $stmt = pdo()->prepare(
            'SELECT slug, is_paired FROM signage_screens WHERE pairing_code = ? LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            pd_json(['ok' => false, 'error' => 'unknown_code'], 404);
        }
        pd_json([
            'ok'          => true,
            'paired'      => ((int)$row['is_paired'] === 1),
            'screenSlug'  => (string)$row['slug'],
        ]);
    }

    // --- web_promos: public active promo assets for website embedding --------
    if ($action === 'web_promos') {
        $stmt = pdo()->query(
            "SELECT id, name, engine, style_preset, asset_url, config_json
               FROM brand_craft_assets
              WHERE target_channel IN ('WEB_PROMO','DISPLAY_AD')
              ORDER BY id"
        );
        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $items[] = [
                'id'           => (int)$r['id'],
                'name'         => (string)$r['name'],
                'engine'       => (string)$r['engine'],
                'style_preset' => (string)$r['style_preset'],
                'asset_url'    => (string)$r['asset_url'],
                'config'       => json_decode((string)($r['config_json'] ?? ''), true) ?: null,
            ];
        }
        pd_json(['ok' => true, 'promos' => $items]);
    }

    // --- payload: sanitized display data for a screen (+ ping) ---------------
    if ($action === 'payload') {
        $slug = trim((string)($_GET['screen'] ?? ''));
        if ($slug === '') {
            pd_json(['ok' => false, 'error' => 'missing_screen'], 400);
        }
        $stmt = pdo()->prepare('SELECT * FROM signage_screens WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $screen = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($screen)) {
            pd_json(['ok' => false, 'error' => 'unknown_screen'], 404);
        }
        pdo()->prepare('UPDATE signage_screens SET last_ping_at = NOW() WHERE id = ?')
            ->execute([(int)$screen['id']]);

        // Halls + capacities.
        $hallNames = [];
        $hallKap = [];
        foreach (pdo()->query(
            'SELECT h.hall_id, h.name,
                    (SELECT COUNT(*) FROM seats s WHERE s.hall_id = h.hall_id) AS kap
               FROM halls h'
        )->fetchAll(PDO::FETCH_ASSOC) as $h) {
            $hallNames[(int)$h['hall_id']] = (string)$h['name'];
            $hallKap[(int)$h['hall_id']] = (int)$h['kap'];
        }

        // Occupancy counts (never IDs / PII).
        $occByScr = [];
        try {
            foreach (pdo()->query(
                'SELECT screening_id, COUNT(*) AS occ FROM reservation_seats GROUP BY screening_id'
            )->fetchAll(PDO::FETCH_ASSOC) as $o) {
                $occByScr[(int)$o['screening_id']] = (int)$o['occ'];
            }
        } catch (Throwable) {
            $occByScr = [];
        }

        // Today's showtimes.
        $today = date('Y-m-d');
        $shStmt = pdo()->prepare(
            'SELECT sc.screening_id, sc.screening_time, sc.hall_id, sc.film_id,
                    f.title, f.title_en, f.age_rating, f.duration, f.format, f.language, f.poster_url
               FROM screenings sc JOIN films f ON f.film_id = sc.film_id
              WHERE sc.date = ? AND f.is_active = 1
              ORDER BY sc.screening_time'
        );
        $shStmt->execute([$today]);
        require_once __DIR__ . '/../includes/poster.php';
        $showtimes = [];
        foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $poster = function_exists('poster_pfad') ? poster_pfad($r) : ($r['poster_url'] ?: null);
            $durMin = (int)preg_replace('/[^0-9]/', '', (string)$r['duration']);
            $start = substr((string)$r['screening_time'], 0, 5);
            $end = date('H:i', strtotime($today . ' ' . $start) + max(0, $durMin) * 60);
            $hallId = (int)$r['hall_id'];
            $kap = $hallKap[$hallId] ?? 0;
            $left = $kap > 0 ? max(0, $kap - ($occByScr[(int)$r['screening_id']] ?? 0)) : null;
            $traffic = $left === null ? 'unknown' : ($left === 0 ? 'sold_out' : ($left <= 10 ? 'low' : 'ok'));
            $showtimes[] = [
                'screening_id' => (int)$r['screening_id'],
                'film_id'      => (int)$r['film_id'],
                'title'        => pd_title($r),
                'poster'       => $poster,
                'fsk'          => (int)$r['age_rating'],
                'hall'         => $hallNames[$hallId] ?? '?',
                'hall_id'      => $hallId,
                'start'        => $start,
                'end'          => $end,
                'format'       => (string)$r['format'],
                'language'     => (string)$r['language'],
                'seats_left'   => $left,
                'traffic'      => $traffic,
            ];
        }
        // Concession items (real-time Sold-Out flag).
        $concessions = [];
        try {
            foreach (pdo()->query(
                'SELECT id, category, name, size_label, price, is_sold_out
                   FROM snacks WHERE is_active = 1 ORDER BY category, price'
            )->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $concessions[] = [
                    'id'          => (int)$c['id'],
                    'name'        => (string)$c['name'],
                    'category'    => (string)$c['category'],
                    'size_label'  => (string)($c['size_label'] ?? ''),
                    'price'       => (float)$c['price'],
                    'is_sold_out' => ((int)($c['is_sold_out'] ?? 0) === 1),
                ];
            }
        } catch (Throwable) {
            $concessions = [];
        }

        // Time-filtered active playlist (screen-assigned if any, else global).
        $now = date('H:i:s');
        $plIds = [];
        try {
            $jRes = pdo()->prepare(
                'SELECT playlist_item_id FROM signage_screen_playlists WHERE screen_id = ? ORDER BY sort_order'
            );
            $jRes->execute([(int)$screen['id']]);
            $plIds = array_map('intval', $jRes->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable) {
            $plIds = [];
        }
        $allPl = [];
        try {
            $plRes = pdo()->prepare(
                "SELECT p.id, p.title, p.media_type, p.media_url, p.duration_sec, a.asset_url
                   FROM signage_playlist_items p
              LEFT JOIN brand_craft_assets a ON a.id = p.craft_asset_id
                  WHERE p.is_active = 1
                    AND (p.active_from IS NULL OR p.active_from <= NOW())
                    AND (p.active_until IS NULL OR p.active_until >= NOW())
                    AND (p.daily_start_time IS NULL OR p.daily_start_time <= ?)
                    AND (p.daily_end_time IS NULL OR p.daily_end_time >= ?)
               ORDER BY p.sort_order, p.id"
            );
            $plRes->execute([$now, $now]);
            $allPl = $plRes->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable) {
            $allPl = [];
        }
        if ($plIds !== []) {
            $byId = [];
            foreach ($allPl as $p) {
                $byId[(int)$p['id']] = $p;
            }
            $ordered = [];
            foreach ($plIds as $pid) {
                if (isset($byId[$pid])) {
                    $ordered[] = $byId[$pid];
                }
            }
            $allPl = $ordered;
        }
        $playlist = [];
        foreach ($allPl as $p) {
            $playlist[] = [
                'id'           => (int)$p['id'],
                'title'        => (string)$p['title'],
                'media_type'   => (string)$p['media_type'],
                'media_url'    => (string)($p['media_url'] ?? ($p['asset_url'] ?? '')),
                'duration_sec' => (int)$p['duration_sec'],
            ];
        }

        // Phase II S4-009: up to 8 active lobby/preshow banner ads (21:9) for the
        // rotation (real marketing_ads rows, no PII, public media paths only).
        $ads = [];
        try {
            foreach (pdo()->query(
                "SELECT ad_id, title, media_path FROM marketing_ads
                  WHERE enabled = 1 AND type = 'banner'
                    AND (start_date IS NULL OR start_date <= CURDATE())
                    AND (end_date IS NULL OR end_date >= CURDATE())
                  ORDER BY priority DESC, ad_id LIMIT 8"
            )->fetchAll(PDO::FETCH_ASSOC) as $adRow) {
                $ads[] = [
                    'id'    => (int)$adRow['ad_id'],
                    'title' => (string)$adRow['title'],
                    'url'   => 'media/' . ltrim((string)$adRow['media_path'], '/'),
                ];
            }
        } catch (Throwable) {
            $ads = [];
        }
        $mascotOffline = is_file(
            __DIR__ . '/../media/marketing/mascots/runtime/cino_sleep_offline.png'
        ) ? 'media/marketing/mascots/runtime/cino_sleep_offline.png' : null;

        // Admission traffic light (per auditorium).
        $audId = isset($screen['auditorium_id']) ? (int)$screen['auditorium_id'] : 0;
        $doorsOpen = false;
        if ($audId > 0) {
            try {
                $aRes = pdo()->prepare('SELECT doors_open FROM signage_admission_state WHERE auditorium_id = ?');
                $aRes->execute([$audId]);
                $doorsOpen = ((int)($aRes->fetchColumn() ?: 0) === 1);
            } catch (Throwable) {
                $doorsOpen = false;
            }
            if ((int)$screen['doors_open_override'] === 1) {
                $doorsOpen = true;
            }
        }

        pd_json([
            'ok'           => true,
            'sync_version' => (int)$screen['sync_version'],
            'server_time'  => date('c'),
            'screen'       => [
                'name'             => (string)$screen['name'],
                'slug'             => (string)$screen['slug'],
                'layout_mode'      => (string)$screen['layout_mode'],
                'orientation'      => (string)$screen['orientation'],
                'auditorium_id'    => $audId ?: null,
                'lead_time_min'    => (int)$screen['lead_time_min'],
                'grace_period_min' => (int)$screen['grace_period_min'],
                'ticker_text'      => (string)($screen['ticker_text'] ?? ''),
            ],
            'admission'    => ['doors_open' => $doorsOpen, 'auditorium_id' => $audId ?: null],
            'showtimes'    => $showtimes,
            'concessions'  => $concessions,
            'playlist'     => $playlist,
            'ads'          => $ads,
            'mascot_offline' => $mascotOffline,
        ]);
    }

    // Unknown / missing action.
    pd_json(['ok' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    error_log('api_public_display error: ' . $e->getMessage());
    pd_json(['ok' => false, 'error' => 'server_error'], 500);
}