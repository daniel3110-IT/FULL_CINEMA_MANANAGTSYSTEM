<?php
/**
 * Rev. 85 public JSON endpoint: movie search, editions, fan-shop catalog,
 * and the 4D/Atmos hall compatibility guard (POST, permission-gated).
 * Usage: ?seite=api_rev85&action=movies_search&q=...&lang=de|en
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/../includes/imdb_lookup.php';
require_once __DIR__ . '/../includes/hall_tech.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$action = (string)($_GET['action'] ?? '');
$lang = (string)($_GET['lang'] ?? '');
$lang = in_array($lang, ['de', 'en'], true) ? $lang : null;

$out = static function (int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if ($action === 'movies_search') {
    $q = (string)($_GET['q'] ?? '');
    $out(200, ['ok' => true, 'items' => movie_search_instant($q, $lang, 20)]);
}

if ($action === 'editions') {
    $rows = pdo()->query('SELECT edition_key, label_de, label_en, description_de, description_en, requires_hall_tech
                            FROM showtime_editions ORDER BY sort_order')->fetchAll(PDO::FETCH_ASSOC);
    $items = [];
    foreach ($rows as $r) {
        $items[] = [
            'key' => (string)$r['edition_key'],
            'label' => $lang === 'en' ? (string)$r['label_en'] : (string)$r['label_de'],
            'description' => $lang === 'en' ? (string)($r['description_en'] ?? '') : (string)($r['description_de'] ?? ''),
            'requiresHallTech' => $r['requires_hall_tech'],
        ];
    }
    $out(200, ['ok' => true, 'items' => $items]);
}

if ($action === 'fanshop') {
    $rows = pdo()->query('SELECT item_id, sku, category, name_de, name_en, price
                            FROM fanshop_items WHERE is_active = 1 ORDER BY category, item_id')->fetchAll(PDO::FETCH_ASSOC);
    $items = [];
    foreach ($rows as $r) {
        $items[] = [
            'id' => (int)$r['item_id'],
            'sku' => (string)$r['sku'],
            'category' => (string)$r['category'],
            'name' => ($lang === 'en' && !empty($r['name_en'])) ? (string)$r['name_en'] : (string)$r['name_de'],
            'price' => (float)$r['price'],
        ];
    }
    $out(200, ['ok' => true, 'items' => $items]);
}

if ($action === 'validate_edition' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hat_recht('pos.use') && !hat_rolle('mgmt')) {
        $out(403, ['ok' => false, 'error' => ['code' => 'forbidden', 'message' => 'Forbidden']]);
    }
    $edition = (string)($_POST['edition'] ?? '');
    $hall = (int)($_POST['hall'] ?? 0);
    $res = validate_edition_for_hall($edition, $hall);
    $out(($res['ok'] ?? false) ? 200 : 422, $res);
}

$out(400, ['ok' => false, 'error' => ['code' => 'bad_request', 'message' => 'Unknown action']]);
