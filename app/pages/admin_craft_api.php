<?php

/**
 * Page "admin_craft" JSON API (Rev. 107) — protected VectorCraft & PhotoCraft
 * generators for the Management Center. Route guard enforces craft.generate.
 *
 * POST actions (?action=):
 *   generate-copy  {locale}                 → cheeky DE/EN slogans
 *   photocraft     {style,title,sub,badge}  → generated PhotoCraft SVG + asset row
 *   vectorcraft    {target,preset,title,sub,badge} → VectorCraft SVG + asset row
 *   activate       {id, target_channel}     → set as active default preset
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRecht('craft.generate');
require_once __DIR__ . '/../includes/craft_engine.php';

function craft_json(array $data, int $code = 200): never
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    craft_json(['ok' => false, 'error' => 'method_not_allowed'], 405);
}
csrf_verify($_POST['csrf_token'] ?? null);

$action = (string)($_POST['action'] ?? '');
$locale = ((string)($_POST['locale'] ?? 'de') === 'en') ? 'en' : 'de';

try {
    if ($action === 'generate-copy') {
        craft_json(['ok' => true, 'locale' => $locale, 'slogans' => craft_copy($locale)]);
    }

    // Map a display preset to the SVG style key.
    $styleMap = [
        'CARTOON_COMIC'   => 'comic',
        'RETRO_POSTER'    => 'retro',
        '3D_STYLIZED'     => '3d',
        'ULTRA_REALISTIC' => 'photo',
        'MINIMAL_THERMAL' => 'vector',
        'CORPORATE_CLEAN' => 'vector',
    ];
    $allowedPresets = array_keys($styleMap);
    $allowedTargets = ['DISPLAY_AD', 'TICKET_TEMPLATE', 'INVOICE_TEMPLATE', 'VOUCHER_FLYER', 'WEB_PROMO'];

    $title = trim((string)($_POST['title'] ?? 'CINEHAUS'));
    $sub   = trim((string)($_POST['sub'] ?? ''));
    $badge = trim((string)($_POST['badge'] ?? ''));
    $name  = trim((string)($_POST['name'] ?? $title)) ?: $title;

    if ($action === 'photocraft' || $action === 'vectorcraft') {
        $engine = $action === 'photocraft' ? 'PHOTOCRAFT' : 'VECTORCRAFT';
        $preset = (string)($_POST['style'] ?? $_POST['preset'] ?? 'CORPORATE_CLEAN');
        if (!in_array($preset, $allowedPresets, true)) {
            $preset = 'CORPORATE_CLEAN';
        }
        $target = (string)($_POST['target'] ?? ($engine === 'PHOTOCRAFT' ? 'DISPLAY_AD' : 'DISPLAY_AD'));
        if (!in_array($target, $allowedTargets, true)) {
            $target = 'DISPLAY_AD';
        }
        $styleKey = $styleMap[$preset] ?? 'vector';
        $dir = $engine === 'PHOTOCRAFT' ? 'photocraft' : 'vectorcraft';
        $slug = preg_replace('/[^a-z0-9]+/', '_', strtolower($name)) ?: 'craft';
        $file = 'gen_' . trim($slug, '_') . '_' . date('Ymd_His');
        $url = craft_save($dir, $file, [
            'style' => $styleKey,
            'title' => $title,
            'sub'   => $sub,
            'badge' => $badge,
        ]);
        if ($url === null) {
            craft_json(['ok' => false, 'error' => 'write_failed'], 500);
        }
        $cfg = json_encode([
            'style'    => $styleKey,
            'headline' => $title,
            'subline'  => $sub,
            'badge'    => $badge,
            'brand'    => 'CINEHAUS',
        ], JSON_UNESCAPED_UNICODE);
        pdo()->prepare(
            'INSERT INTO brand_craft_assets
               (name, engine, target_channel, style_preset, asset_url, template_markup, config_json, is_active_default)
             VALUES (?, ?, ?, ?, ?, NULL, ?, 0)'
        )->execute([$name, $engine, $target, $preset, $url, $cfg]);
        $id = (int)pdo()->lastInsertId();
        audit('craft_generate', $engine, $name . ' -> ' . $url);
        craft_json(['ok' => true, 'id' => $id, 'asset_url' => $url, 'engine' => $engine, 'target_channel' => $target, 'style_preset' => $preset]);
    }

    if ($action === 'activate') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            craft_json(['ok' => false, 'error' => 'missing_id'], 400);
        }
        $row = pdo()->prepare('SELECT target_channel FROM brand_craft_assets WHERE id = ?');
        $row->execute([$id]);
        $target = (string)($row->fetchColumn() ?: '');
        if ($target === '') {
            craft_json(['ok' => false, 'error' => 'unknown_asset'], 404);
        }
        // One active default preset per target channel.
        pdo()->prepare('UPDATE brand_craft_assets SET is_active_default = 0 WHERE target_channel = ?')
            ->execute([$target]);
        pdo()->prepare('UPDATE brand_craft_assets SET is_active_default = 1 WHERE id = ?')
            ->execute([$id]);
        audit('craft_activate', 'asset', $target . '#' . $id);
        craft_json(['ok' => true, 'target_channel' => $target]);
    }

    craft_json(['ok' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    error_log('admin_craft_api: ' . $e->getMessage());
    craft_json(['ok' => false, 'error' => 'server_error'], 500);
}