<?php

/**
 * CLI: signage_ctl.php (Rev. 108) — steuert das Kino-Display (Signage)-Admin
 * über die Kommandozeile (gleiche Operationen wie die Management-Center-GUI
 * `admin_signage`). Läuft im Web-Container (DB ist intern):
 *
 *   docker exec cinemagsys-public-web php cli/signage_ctl.php list
 *   docker exec cinemagsys-public-web php cli/signage_ctl.php claim ABC123
 *   docker exec cinemagsys-public-web php cli/signage_ctl.php sync
 *   docker exec cinemagsys-public-web php cli/signage_ctl.php screen-set foyer-main --layout=FOYER_SPLIT
 *   docker exec cinemagsys-public-web php cli/signage_ctl.php soldout 27 1
 *   docker exec cinemagsys-public-web php cli/signage_ctl.php traffic 1 1
 *   docker exec cinemagsys-public-web php cli/signage_ctl.php craft-generate photo --title="Popcorn!"
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/signage_ctl.php ...\n");
}

require __DIR__ . '/../../app/db.php';

$argv = $_SERVER['argv'] ?? [];
$cmd = (string)($argv[1] ?? 'help');
$opts = [];
foreach (array_slice($argv, 2) as $a) {
    if (preg_match('/^--([a-z0-9\-]+)=(.*)$/is', $a, $m)) {
        $opts[$m[1]] = $m[2];
    }
}
$opt = static fn(string $k, $d = null) => $opts[$k] ?? $d;
$out = static function (string $s): void { echo $s . "\n"; };

if (in_array($cmd, ['help', '-h', '--help'], true)) {
    $out("signage_ctl.php — Kino-Display (Signage) CLI");
    $out("  list                                           Screens + Zähler");
    $out("  claim <CODE>                                   Screen per Pairing-Code koppeln");
    $out("  sync [slug]                                    sync_version erhöhen (alle/1)");
    $out("  screen-set <slug> [--layout=.. --orientation=.. --aud=.. --lead=.. --grace=.. --ticker=.. --name=..]");
    $out("  playlist-list | playlist-add <title> [--type=.. --url=.. --craft=ID --duration=10 --sort=0] | playlist-del <id>");
    $out("  soldout-list | soldout <snack_id> <0|1>        Concession 'Ausverkauft'");
    $out("  traffic-list | traffic <aud> <0|1>             Einlass-Ampel (Säle)");
    $out("  craft-list | craft-generate <photo|vector> --title=.. [--sub=.. --badge=.. --style=.. --target=..] | craft-activate <id>");
    exit(0);
}

if ($cmd === 'list') {
    $screens = pdo()->query(
        'SELECT id, name, slug, is_paired, layout_mode, orientation, auditorium_id, sync_version, last_ping_at
           FROM signage_screens ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
    printf("%-4s %-18s %-7s %-16s %-10s %-5s %-4s %s\n",
        'ID', 'SLUG', 'PAIRED', 'LAYOUT', 'ORIENT', 'SYNC', 'AUD', 'LAST_PING');
    foreach ($screens as $s) {
        printf("%-4d %-18s %-7s %-16s %-10s %-5d %-4s %s\n",
            (int)$s['id'], (string)$s['slug'], ((int)$s['is_paired'] === 1 ? 'yes' : 'no'),
            (string)$s['layout_mode'], (string)$s['orientation'], (int)$s['sync_version'],
            $s['auditorium_id'] !== null ? (string)$s['auditorium_id'] : '-',
            (string)($s['last_ping_at'] ?? '-'));
    }
    $pc = (int)pdo()->query('SELECT COUNT(*) FROM signage_playlist_items')->fetchColumn();
    $ac = (int)pdo()->query('SELECT COUNT(*) FROM brand_craft_assets')->fetchColumn();
    $out("Playlist-Items: {$pc} · Craft-Assets: {$ac}");
    exit(0);
}

if ($cmd === 'claim') {
    $code = strtoupper(trim((string)($argv[2] ?? '')));
    if ($code === '') {
        fwrite(STDERR, "Usage: claim <CODE>\n");
        exit(1);
    }
    $st = pdo()->prepare('UPDATE signage_screens SET is_paired = 1, sync_version = sync_version + 1 WHERE pairing_code = ?');
    $st->execute([$code]);
    if ($st->rowCount() > 0) {
        $out("Screen mit Code {$code} gekoppelt.");
        exit(0);
    }
    fwrite(STDERR, "Code unbekannt: {$code}\n");
    exit(1);
}
if ($cmd === 'sync') {
    $slug = trim((string)($argv[2] ?? ''));
    if ($slug !== '') {
        $st = pdo()->prepare('UPDATE signage_screens SET sync_version = sync_version + 1 WHERE slug = ?');
        $st->execute([$slug]);
        $out("Sync-Bump für {$slug}: {$st->rowCount()} Screen(s).");
    } else {
        pdo()->exec('UPDATE signage_screens SET sync_version = sync_version + 1');
        $out('Sync-Bump für alle Screens.');
    }
    exit(0);
}

if ($cmd === 'screen-set') {
    $slug = trim((string)($argv[2] ?? ''));
    if ($slug === '') {
        fwrite(STDERR, "Usage: screen-set <slug> [--layout=.. --orientation=.. --aud=.. --lead=.. --grace=.. --ticker=.. --name=..]\n");
        exit(1);
    }
    $row = pdo()->prepare('SELECT * FROM signage_screens WHERE slug = ?');
    $row->execute([$slug]);
    $s = $row->fetch(PDO::FETCH_ASSOC);
    if (!is_array($s)) {
        fwrite(STDERR, "Unbekannter Screen: {$slug}\n");
        exit(1);
    }
    $modes = ['FOYER_SPLIT', 'BOX_OFFICE_COLS', 'AUDITORIUM_DOOR', 'CONCESSION_BOARD'];
    $layout = in_array($opt('layout', $s['layout_mode']), $modes, true) ? (string)$opt('layout', $s['layout_mode']) : (string)$s['layout_mode'];
    $ori = in_array($opt('orientation', $s['orientation']), ['LANDSCAPE', 'PORTRAIT'], true)
        ? (string)$opt('orientation', $s['orientation']) : (string)$s['orientation'];
    $aud = (int)$opt('aud', (int)($s['auditorium_id'] ?? 0));
    pdo()->prepare(
        'UPDATE signage_screens
            SET name = ?, layout_mode = ?, orientation = ?, auditorium_id = ?,
                lead_time_min = ?, grace_period_min = ?, ticker_text = ?, sync_version = sync_version + 1
          WHERE id = ?'
    )->execute([
        (string)$opt('name', $s['name']),
        $layout,
        $ori,
        $aud > 0 ? $aud : null,
        max(1, (int)$opt('lead', $s['lead_time_min'])),
        max(0, (int)$opt('grace', $s['grace_period_min'])),
        (string)$opt('ticker', (string)($s['ticker_text'] ?? '')),
        (int)$s['id'],
    ]);
    $out("Screen {$slug} aktualisiert.");
    exit(0);
}

if ($cmd === 'playlist-list') {
    $rows = pdo()->query(
        'SELECT id, title, media_type, media_url, craft_asset_id, duration_sec, sort_order, is_active
           FROM signage_playlist_items ORDER BY sort_order, id'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        printf("#%-4d %-4ds %-16s %-32s craft=%-5s url=%s\n",
            (int)$r['id'], (int)$r['duration_sec'], (string)$r['media_type'],
            mb_substr((string)$r['title'], 0, 32),
            $r['craft_asset_id'] !== null ? (string)$r['craft_asset_id'] : '-',
            (string)($r['media_url'] ?? '-'));
    }
    exit(0);
}

if ($cmd === 'playlist-add') {
    $title = trim((string)($argv[2] ?? ''));
    if ($title === '') {
        fwrite(STDERR, "Usage: playlist-add <title> [--type=.. --url=.. --craft=ID --duration=10 --sort=0]\n");
        exit(1);
    }
    $types = ['COMING_SOON', 'CONCESSION_AD', 'TRAILER_VIDEO', 'SPONSOR_SLIDE', 'CRAFT_CAMPAIGN'];
    $type = in_array($opt('type', 'SPONSOR_SLIDE'), $types, true) ? (string)$opt('type', 'SPONSOR_SLIDE') : 'SPONSOR_SLIDE';
    pdo()->prepare(
        'INSERT INTO signage_playlist_items
           (title, media_type, media_url, craft_asset_id, duration_sec, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, 1)'
    )->execute([
        $title, $type, (string)($opt('url') ?? '') ?: null,
        ((int)$opt('craft', 0)) ?: null,
        max(3, (int)$opt('duration', 10)),
        (int)$opt('sort', 0),
    ]);
    $out('Playlist-Item #' . pdo()->lastInsertId() . ' hinzugefügt.');
    exit(0);
}

if ($cmd === 'playlist-del') {
    $id = (int)($argv[2] ?? 0);
    $st = pdo()->prepare('DELETE FROM signage_playlist_items WHERE id = ?');
    $st->execute([$id]);
    $out("Gelöscht: {$st->rowCount()} Item(s).");
    exit(0);
}
if ($cmd === 'soldout-list') {
    $rows = pdo()->query('SELECT id, name, category, is_sold_out FROM snacks WHERE is_active = 1 ORDER BY category, name')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        printf("#%-4d %-10s %-30s %s\n", (int)$r['id'], (string)$r['category'], (string)$r['name'],
            ((int)$r['is_sold_out'] === 1) ? 'AUSVERKAUFT' : 'verfügbar');
    }
    exit(0);
}

if ($cmd === 'soldout') {
    $id = (int)($argv[2] ?? 0);
    $val = ((int)($argv[3] ?? 0)) === 1 ? 1 : 0;
    if ($id <= 0) {
        fwrite(STDERR, "Usage: soldout <snack_id> <0|1>\n");
        exit(1);
    }
    $st = pdo()->prepare('UPDATE snacks SET is_sold_out = ? WHERE id = ?');
    $st->execute([$val, $id]);
    $out("Snack #{$id} -> " . ($val === 1 ? 'AUSVERKAUFT' : 'verfügbar'));
    exit(0);
}

if ($cmd === 'traffic-list') {
    $rows = pdo()->query(
        'SELECT h.hall_id, h.name, COALESCE(a.doors_open, 0) AS doors_open
           FROM halls h LEFT JOIN signage_admission_state a ON a.auditorium_id = h.hall_id
          ORDER BY h.hall_id'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        printf("Saal %-2d %-10s Einlass: %s\n", (int)$r['hall_id'], (string)$r['name'],
            ((int)$r['doors_open'] === 1) ? 'OFFEN (grün)' : 'geschlossen (rot)');
    }
    exit(0);
}

if ($cmd === 'traffic') {
    $aud = (int)($argv[2] ?? 0);
    $open = ((int)($argv[3] ?? 0)) === 1 ? 1 : 0;
    if ($aud <= 0) {
        fwrite(STDERR, "Usage: traffic <auditorium_id> <0|1>\n");
        exit(1);
    }
    pdo()->prepare(
        'INSERT INTO signage_admission_state (auditorium_id, doors_open) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE doors_open = VALUES(doors_open)'
    )->execute([$aud, $open]);
    $out("Einlass-Ampel Saal {$aud} -> " . ($open === 1 ? 'OFFEN (grün)' : 'geschlossen (rot)'));
    exit(0);
}

if ($cmd === 'craft-list') {
    $rows = pdo()->query(
        'SELECT id, name, engine, target_channel, style_preset, asset_url, is_active_default
           FROM brand_craft_assets ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        printf("#%-4d %-11s %-16s %-16s %s%s\n", (int)$r['id'], (string)$r['engine'],
            (string)$r['target_channel'], (string)$r['style_preset'], (string)$r['asset_url'],
            ((int)$r['is_active_default'] === 1) ? '  ★ default' : '');
    }
    exit(0);
}

if ($cmd === 'craft-generate') {
    require_once __DIR__ . '/../../app/includes/craft_engine.php';
    $engine = strtolower((string)($argv[2] ?? 'photo'));
    $isPhoto = in_array($engine, ['photo', 'photocraft'], true);
    $title = (string)$opt('title', 'CINEHAUS');
    $sub = (string)$opt('sub', '');
    $badge = (string)$opt('badge', '');
    $styleMap = [
        'CARTOON_COMIC' => 'comic', 'RETRO_POSTER' => 'retro', '3D_STYLIZED' => '3d',
        'ULTRA_REALISTIC' => 'photo', 'MINIMAL_THERMAL' => 'vector', 'CORPORATE_CLEAN' => 'vector',
    ];
    $preset = (string)$opt('style', 'CORPORATE_CLEAN');
    if (!isset($styleMap[$preset])) {
        $preset = 'CORPORATE_CLEAN';
    }
    $target = (string)$opt('target', 'DISPLAY_AD');
    $dir = $isPhoto ? 'photocraft' : 'vectorcraft';
    $slugF = preg_replace('/[^a-z0-9]+/', '_', strtolower($title)) ?: 'craft';
    $file = 'cli_' . trim($slugF, '_') . '_' . date('Ymd_His');
    $url = craft_save($dir, $file, ['style' => $styleMap[$preset], 'title' => $title, 'sub' => $sub, 'badge' => $badge]);
    if ($url === null) {
        fwrite(STDERR, "Schreiben der Datei fehlgeschlagen.\n");
        exit(1);
    }
    $engineName = $isPhoto ? 'PHOTOCRAFT' : 'VECTORCRAFT';
    pdo()->prepare(
        'INSERT INTO brand_craft_assets
           (name, engine, target_channel, style_preset, asset_url, config_json, is_active_default)
         VALUES (?, ?, ?, ?, ?, ?, 0)'
    )->execute([
        $title, $engineName, $target, $preset, $url,
        json_encode(['style' => $styleMap[$preset], 'headline' => $title], JSON_UNESCAPED_UNICODE),
    ]);
    $out('Erzeugt: #' . pdo()->lastInsertId() . " {$engineName} {$url} (Ziel {$target})");
    exit(0);
}

if ($cmd === 'craft-activate') {
    $id = (int)($argv[2] ?? 0);
    $row = pdo()->prepare('SELECT target_channel FROM brand_craft_assets WHERE id = ?');
    $row->execute([$id]);
    $target = (string)($row->fetchColumn() ?: '');
    if ($target === '') {
        fwrite(STDERR, "Unbekanntes Asset: {$id}\n");
        exit(1);
    }
    pdo()->prepare('UPDATE brand_craft_assets SET is_active_default = 0 WHERE target_channel = ?')->execute([$target]);
    pdo()->prepare('UPDATE brand_craft_assets SET is_active_default = 1 WHERE id = ?')->execute([$id]);
    $out("Asset #{$id} ist jetzt aktiver Default für {$target}.");
    exit(0);
}

fwrite(STDERR, "Unbekannter Befehl: {$cmd} (siehe: signage_ctl.php help)\n");
exit(2);
