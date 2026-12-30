<?php

/**
 * CLI: display campaign seed (Rev. 108) — 10 "Kimni und Falk" + cinema
 * self-promotion display ads (1920×1080) + manifest + signage registration.
 *
 * Call:  php dev_and_test/tes_seed/seed_display_campaign.php
 *
 * Writes deterministic SVG sources into app/media/ads/ (rasterised to PNG via
 * VectorCraft CLI on the host — same basenames), writes
 * app/media/display_campaign_manifest.json, and registers the ads:
 *   brand_craft_assets      IDs 7301–7310 (target_channel DISPLAY_AD)
 *   signage_playlist_items  IDs 7311–7320 (CRAFT_CAMPAIGN, duration 10 s)
 *   foyer screen 7201 assignment (sort_order 100–109)
 * Idempotent: re-running regenerates the files and upserts the rows.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only: php cli/seed_display_campaign.php\n");
}

require __DIR__ . '/../../app/db.php';
require __DIR__ . '/display_campaign_art.php';
require __DIR__ . '/display_campaign_scenes.php';

try {
    pdo()->query('SELECT 1 AS ok');
} catch (Throwable $t) {
    fwrite(STDERR, 'DB connection failed: ' . $t->getMessage() . "\n");
    exit(1);
}

$adsDir = dirname(__DIR__, 2) . '/app' . '/media/ads';
if (!is_dir($adsDir)) {
    @mkdir($adsDir, 0775, true);
}

// [seq, basename, category, style, engine, style_preset, sceneFn, title, subline, badge, tools]
$campaign = [
    [1, '01_kimni_falk_cartoon_classic', 'brand', 'cartoon', 'VECTORCRAFT', 'CARTOON_COMIC', 'dca_scene_01',
        'Kimni und Falk – Cartoon Klassiker', 'Das Kino-Duo im Cartoon-Klassiker', 'CARTOON', ['VectorCraft']],
    [2, '02_cinema_selfpromo_cartoon_snacks', 'selfpromo', 'cartoon', 'VECTORCRAFT', 'CARTOON_COMIC', 'dca_scene_02',
        'Popcorn & Snack-Bar – Cartoon', 'Frisches Popcorn, kühle Drinks, Snack-Bar', 'SNACKS', ['VectorCraft']],
    [3, '03_kimni_falk_comic_popart', 'brand', 'comic', 'VECTORCRAFT', 'CARTOON_COMIC', 'dca_scene_03',
        'Kimni und Falk – Comic Pop-Art', 'Kino-Comic #1 – Bold Pop-Art', 'POP-ART', ['VectorCraft']],
    [4, '04_cinema_selfpromo_comic_blockbuster', 'selfpromo', 'comic', 'VECTORCRAFT', 'CARTOON_COMIC', 'dca_scene_04',
        'Blockbuster Movie Nights – Comic', 'Große Leinwand, großer Sound', 'COMIC', ['VectorCraft', 'PhotoCraft']],
    [5, '05_kimni_falk_hybrid_cartoon_in_reality', 'hybrid', 'hybrid', 'PHOTOCRAFT', 'CARTOON_COMIC', 'dca_scene_05',
        'Kimni und Falk – Hybrid Foyer', 'Cartoon-Duo in der Kino-Realität', 'HYBRID', ['VectorCraft', 'PhotoCraft']],
    [6, '06_cinema_selfpromo_hybrid_reality_comic_fx', 'hybrid', 'hybrid', 'PHOTOCRAFT', '3D_STYLIZED', 'dca_scene_06',
        'Großes Kino. Ganz nah. – Hybrid', 'Kino-Erlebnis mit Comic-FX', 'HYBRID', ['PhotoCraft', 'VectorCraft']],
    [7, '07_kimni_falk_semi_realistic_cinematic', 'brand', 'semi_realistic',
        'PHOTOCRAFT', '3D_STYLIZED', 'dca_scene_07',
        'Kimni und Falk – Semi-Realistic Cinematic', 'Ein Filmabend der Extraklasse',
        'CINEMATIC', ['PhotoCraft', 'VectorCraft']],
    [8, '08_cinema_selfpromo_lifelike_vip_lounge', 'selfpromo', 'lifelike',
        'PHOTOCRAFT', 'ULTRA_REALISTIC', 'dca_scene_08',
        'VIP Lounge – Lifelike', 'Recliner-Sitze, Tisch-Service, Bar',
        'LIFELIKE', ['PhotoCraft', 'VectorCraft']],
    [9, '09_kimni_falk_lifelike_cinema_scene', 'brand', 'lifelike',
        'PHOTOCRAFT', 'ULTRA_REALISTIC', 'dca_scene_09',
        'Kimni und Falk – 35mm Kino-Szene', 'Ein Abend im Kino · 35mm',
        '35MM', ['PhotoCraft', 'VectorCraft']],
    [10, '10_cinema_and_brand_ultrarealistic_flagship', 'flagship', 'flagship',
        'PHOTOCRAFT', 'ULTRA_REALISTIC', 'dca_scene_10',
        'Kimni und Falk × CINEHAUS – Flagship', 'Gemeinsam großes Kino – Co-Brand',
        '8K', ['PhotoCraft', 'VectorCraft']],
];

$svgHead = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
    . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1920 1080" width="1920" height="1080" '
    . 'role="img" aria-label="%s">' . "\n";

$manifestAssets = [];
$svgCount = 0;
foreach ($campaign as [$seq, $base, $category, $style, $engine, $preset, $sceneFn, $title, $subline, $badge, $tools]) {
    $svg = sprintf($svgHead, dca_esc($title)) . dca_defs() . "\n" . $sceneFn() . "\n</svg>\n";
    file_put_contents($adsDir . '/' . $base . '.svg', $svg);
    $svgCount++;
    $manifestAssets[] = [
        'seq' => $seq, 'category' => $category, 'style' => $style,
        'file' => $base . '.png', 'source' => $base . '.svg', 'web_path' => 'media/ads/' . $base . '.png',
        'engine' => $engine, 'style_preset' => $preset, 'tools' => $tools,
        'title' => $title, 'subline' => $subline, 'badge' => $badge, 'duration_sec' => 10,
        'brand_craft_asset_id' => 7300 + $seq, 'playlist_item_id' => 7310 + $seq,
        'width' => 1920, 'height' => 1080,
    ];
}

// --- Manifest (app/media/display_campaign_manifest.json) ---------------------
$manifest = [
    'campaign'     => 'cinehaus_display_campaign_2026',
    'rev'          => 108,
    'brand'        => 'CINEHAUS',
    'co_brand'     => 'Kimni und Falk',
    'generated_by' => 'dev_and_test/tes_seed/seed_display_campaign.php',
    'renderer'     => 'VectorCraft CLI (flatpak ai.storyteller.vectorcraft convert --width 1920)',
    'resolution'   => ['width' => 1920, 'height' => 1080, 'aspect' => '16:9', 'safe_margin_px' => 96],
    'formats'      => ['source' => 'svg', 'display' => 'png'],
    'screen'       => ['id' => 7201, 'slug' => 'foyer-main'],
    'loop_seconds' => count($manifestAssets) * 10,
    'assets'       => $manifestAssets,
];
file_put_contents(
    dirname(__DIR__, 2) . '/app' . '/media/display_campaign_manifest.json',
    json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
);

// --- DB registration ----------------------------------------------------------
$pdo = pdo();
$pdo->beginTransaction();
try {
    $assetStmt = $pdo->prepare(
        'INSERT INTO brand_craft_assets
           (id, name, engine, target_channel, style_preset, asset_url, template_markup, config_json, is_active_default)
         VALUES (?, ?, ?, \'DISPLAY_AD\', ?, ?, NULL, ?, 0)
         ON DUPLICATE KEY UPDATE
           name = VALUES(name), engine = VALUES(engine), target_channel = VALUES(target_channel),
           style_preset = VALUES(style_preset), asset_url = VALUES(asset_url), config_json = VALUES(config_json)'
    );
    $plStmt = $pdo->prepare(
        'INSERT INTO signage_playlist_items
           (id, title, media_type, media_url, craft_asset_id, duration_sec, sort_order, is_active)
         VALUES (?, ?, \'CRAFT_CAMPAIGN\', NULL, ?, 10, ?, 1)
         ON DUPLICATE KEY UPDATE title = VALUES(title), media_type = VALUES(media_type),
           craft_asset_id = VALUES(craft_asset_id), duration_sec = VALUES(duration_sec),
           sort_order = VALUES(sort_order), is_active = VALUES(is_active)'
    );
    $pdo->prepare(
        'INSERT INTO signage_screens
           (id, name, slug, is_paired, layout_mode, orientation, lead_time_min, grace_period_min,
            ticker_text, sync_version)
         VALUES (7201, ?, ?, 1, ?, ?, 15, 10, ?, 1)
         ON DUPLICATE KEY UPDATE name = VALUES(name), layout_mode = VALUES(layout_mode),
           orientation = VALUES(orientation), ticker_text = VALUES(ticker_text)'
    )->execute(['Foyer Main Screen', 'foyer-main', 'FOYER_SPLIT', 'LANDSCAPE',
        'Willkommen im CINEHAUS – Popcorn & Getränke an der Concession!']);
    $join = $pdo->prepare(
        'INSERT INTO signage_screen_playlists (screen_id, playlist_item_id, sort_order) VALUES (7201, ?, ?)
         ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order)'
    );
    foreach ($manifestAssets as $a) {
        $cfg = json_encode([
            'style' => $a['style'], 'headline' => $a['title'], 'subline' => $a['subline'],
            'badge' => $a['badge'], 'brand' => 'CINEHAUS', 'co_brand' => 'Kimni und Falk',
            'tools' => $a['tools'], 'resolution' => '1920x1080',
            'campaign' => 'cinehaus_display_campaign_2026',
        ], JSON_UNESCAPED_UNICODE);
        $assetStmt->execute([
            $a['brand_craft_asset_id'], $a['title'], $a['engine'], $a['style_preset'],
            $a['web_path'], $cfg,
        ]);
        $plStmt->execute([
            $a['playlist_item_id'], $a['title'], $a['brand_craft_asset_id'], 100 + $a['seq'],
        ]);
        $join->execute([$a['playlist_item_id'], 100 + $a['seq']]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'seed_display_campaign: DB registration failed: ' . $e->getMessage() . "\n"
        . "Hint: Rev. 107 signage schema missing? -> sudo mariadb -u root < app/sql/cinehausdb.sql\n");
    exit(1);
}

echo "display campaign SVGs written: {$svgCount} -> app/media/ads/\n";
echo "manifest: app/media/display_campaign_manifest.json\n";
echo "registered: brand_craft_assets 7301-7310 + playlist items 7311-7320 -> screen 7201 (foyer-main)\n";
echo "PNG render (host): vectorcraft-cli convert <svg> <png> --width 1920\n";
echo "\n--- seed_display_campaign completed ---\n";
