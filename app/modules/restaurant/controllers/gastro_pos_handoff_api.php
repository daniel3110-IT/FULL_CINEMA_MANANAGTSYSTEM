<?php

/**
 * Controller: gastro_pos_handoff_api (Rev. 120, F-035) — one-click handover
 * from an occupied table (split/merge bill trigger, F-021) into a POS
 * quick-basket. Payment, tip presets (F-022) and TSE receipt generation
 * (F-007) stay strictly in the POS checkout (:8099) — this endpoint only
 * builds the basket token and redirects.
 *
 * RBAC: requireRecht('pos.use') (shared with the POS checkout).
 * POST only: aktion=handoff_to_pos, source=table|counter, source_id, split_bill
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gastro_control.php';
require_once __DIR__ . '/../../../includes/secrets.php';

requireRecht('pos.use');

function gastro_handoff_json(array $data, int $code = 200): never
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

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    gastro_handoff_json(['ok' => false, 'data' => null, 'error' => 'method_not_allowed'], 405);
}
csrf_verify($_POST['csrf_token'] ?? null);

$aktion = (string)($_POST['aktion'] ?? '');
if ($aktion !== 'handoff_to_pos') {
    gastro_handoff_json(['ok' => false, 'data' => null, 'error' => 'unknown_action'], 400);
}

$source = (string)($_POST['source'] ?? 'table');
$sourceId = (int)($_POST['source_id'] ?? 0);
$splitBill = ((string)($_POST['split_bill'] ?? '0') === '1');
if (!in_array($source, ['table', 'counter'], true) || $sourceId < 1) {
    gastro_handoff_json(['ok' => false, 'data' => null, 'error' => 'invalid_source'], 400);
}

$names = gastro_control_menu_names();
$items = [];

try {
    if ($source === 'table') {
        $stmt = pdo()->prepare(
            "SELECT items_json FROM gastro_orders
              WHERE reservation_id = ? AND status IN ('new', 'preparing', 'ready')
              ORDER BY created_at ASC"
        );
        $stmt->execute([$sourceId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $items = array_merge(
                $items,
                gastro_control_order_items((string)$row['items_json'], $names)
            );
        }
    } else {
        $stmt = pdo()->prepare('SELECT items_json FROM gastro_orders WHERE order_id = ?');
        $stmt->execute([$sourceId]);
        $json = $stmt->fetchColumn();
        if (is_string($json)) {
            $items = gastro_control_order_items($json, $names);
        }
    }
} catch (Throwable $e) {
    error_log('[gastro_pos_handoff_api] query: ' . $e->getMessage());
    gastro_handoff_json(['ok' => false, 'data' => null, 'error' => 'orders_unavailable'], 503);
}

if ($items === []) {
    gastro_handoff_json(['ok' => false, 'data' => null, 'error' => 'no_open_order_items'], 404);
}

$total = 0.0;
$basket = [];
foreach ($items as $it) {
    $qty = max(1, (int)$it['qty']);
    $unitPrice = round((float)$it['unit_price'], 2);
    $total += $unitPrice * $qty;
    $basket[] = [
        'item_id' => (int)($it['item_id'] ?? 0),
        'name' => (string)$it['name'],
        'qty' => $qty,
        'unit_price' => $unitPrice,
        'note' => (string)$it['note'],
    ];
}
$total = round($total, 2);

// Rev. 121 (F-036): warn before handover when recipe ingredients are low/critical.
$stockWarnings = gastro_handoff_stock_warnings($basket);

$payload = json_encode([
    'src' => $source,
    'id' => $sourceId,
    'split' => $splitBill ? 1 : 0,
    'total' => $total,
    't' => time(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$key = function_exists('secret_schluessel') ? secret_schluessel() : null;
$encoded = rtrim(strtr(base64_encode((string)$payload), '+/', '-_'), '=');
$basketToken = $key !== null
    ? $encoded . '.' . substr(hash_hmac('sha256', (string)$payload, $key), 0, 16)
    : $encoded;

$redirect = seite('admin_pos', [
    'gastro_basket' => $basketToken,
    'gastro_split' => $splitBill ? '1' : '0',
]);

audit(
    'gastro_pos_handoff',
    $source . '#' . $sourceId,
    ($splitBill ? 'split ' : 'merge ') . gastro_handoff_item_count($basket) . ' items · ' . number_format($total, 2, '.', '')
);

gastro_handoff_json([
    'ok' => true,
    'data' => [
        'basket_token' => $basketToken,
        'pos_url' => seite('admin_pos'),
        'redirect_target' => $redirect,
        'item_count' => gastro_handoff_item_count($basket),
        'total_netto' => $total,
        'split_bill' => $splitBill,
        'bar_module_active' => gastro_control_bar_active(),
        'stock_warnings' => $stockWarnings,
        'basket' => $basket,
    ],
    'error' => '',
]);

/** Total quantity of all basket lines (audit/detail helper). */
function gastro_handoff_item_count(array $basket): int
{
    $n = 0;
    foreach ($basket as $b) {
        $n += (int)($b['qty'] ?? 0);
    }
    return $n;
}

/**
 * Rev. 121 (F-036): stock warnings for the POS handover — basket items whose
 * recipe ingredients sit at or below the low-stock threshold (severity
 * critical when at/below threshold_critical). Empty list on legacy schemas.
 *
 * @param list<array<string,mixed>> $basket
 * @return list<array{item_id:int,item_name:string,ingredient_name:string,
 *                    current_qty:float,threshold_low:float,severity:string}>
 */
function gastro_handoff_stock_warnings(array $basket): array
{
    $itemNames = [];
    foreach ($basket as $b) {
        $id = (int)($b['item_id'] ?? 0);
        if ($id > 0) {
            $itemNames[$id] = (string)($b['name'] ?? '');
        }
    }
    if ($itemNames === []) {
        return [];
    }
    try {
        $in = implode(',', array_map('intval', array_keys($itemNames)));
        $stmt = pdo()->prepare(
            'SELECT menu_item_id, ingredient_name FROM gastro_recipes
              WHERE menu_item_id IN (' . $in . ')'
        );
        $stmt->execute();
        $recipe = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    if ($recipe === []) {
        return [];
    }
    $ingredientNames = [];
    foreach ($recipe as $r) {
        $ingredientNames[(string)$r['ingredient_name']] = true;
    }
    $placeholders = implode(',', array_fill(0, count($ingredientNames), '?'));
    try {
        $stmt = pdo()->prepare(
            'SELECT ingredient_name, current_qty, threshold_low, threshold_critical
               FROM gastro_stock
              WHERE ingredient_name IN (' . $placeholders . ')
                AND current_qty <= threshold_low'
        );
        $stmt->execute(array_keys($ingredientNames));
        $stock = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    $warnings = [];
    foreach ($recipe as $r) {
        foreach ($stock as $s) {
            if ((string)$s['ingredient_name'] !== (string)$r['ingredient_name']) {
                continue;
            }
            $qty = (float)$s['current_qty'];
            $warnings[] = [
                'item_id'         => (int)$r['menu_item_id'],
                'item_name'       => $itemNames[(int)$r['menu_item_id']] ?? '',
                'ingredient_name' => (string)$s['ingredient_name'],
                'current_qty'     => $qty,
                'threshold_low'   => (float)$s['threshold_low'],
                'severity'        => ($qty <= (float)$s['threshold_critical']) ? 'critical' : 'low',
            ];
        }
    }
    return $warnings;
}
