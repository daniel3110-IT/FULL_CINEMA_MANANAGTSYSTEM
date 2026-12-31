<?php

/**
 * Controller: gastro_inventory_api (Rev. 120, F-035) — JSON endpoint for
 * inventory & costing master data (recipes, stock, margins). Pure JSON.
 * RBAC: requireRecht('gastro.admin') — master data is management-level.
 *
 * GET  ?seite=gastro_inventory_api&aktion=list
 * POST aktion=inventory_list | recipe_save | stock_save
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gastro_control.php';

requireRecht('gastro.admin');

function gastro_inv_json(array $data, int $code = 200): never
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

function gastro_inv_decimal(mixed $raw): ?float
{
    $str = trim(str_replace(',', '.', (string)$raw));
    if ($str === '' || !is_numeric($str)) {
        return null;
    }
    return (float)$str;
}

$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
$aktion = (string)($_POST['aktion'] ?? ($_GET['aktion'] ?? 'list'));

if ($method === 'GET') {
    if ($aktion !== 'list') {
        gastro_inv_json(['ok' => false, 'error' => 'unknown_action'], 400);
    }
    $inv = gastro_control_inventory();
    gastro_inv_json([
        'ok' => true,
        'items' => $inv['items'],
        'alerts' => $inv['alerts'],
        'stock' => $inv['stock'] ?? [],
        'low_margin_count' => $inv['low_margin_count'] ?? 0,
        'error' => '',
    ]);
}

csrf_verify($_POST['csrf_token'] ?? null);

if ($aktion === 'inventory_list') {
    $inv = gastro_control_inventory();
    gastro_inv_json([
        'ok' => true,
        'items' => $inv['items'],
        'alerts' => $inv['alerts'],
        'stock' => $inv['stock'] ?? [],
        'low_margin_count' => $inv['low_margin_count'] ?? 0,
        'error' => '',
    ]);
}

if ($aktion === 'recipe_save') {
    $menuItemId = (int)($_POST['menu_item_id'] ?? 0);
    $ingredient = trim((string)($_POST['ingredient_name'] ?? ''));
    $qty = gastro_inv_decimal($_POST['quantity'] ?? '');
    $unit = trim((string)($_POST['unit'] ?? 'g'));
    $cost = gastro_inv_decimal($_POST['cost_per_unit'] ?? '');
    if ($menuItemId < 1 || $ingredient === '' || $qty === null || $qty <= 0 || $cost === null || $cost < 0) {
        gastro_inv_json(['ok' => false, 'data' => null, 'error' => 'invalid_recipe_fields'], 400);
    }
    if ($unit === '') {
        $unit = 'g';
    }
    try {
        $stmt = pdo()->prepare('SELECT id FROM menu_items WHERE id = ?');
        $stmt->execute([$menuItemId]);
        if ((int)($stmt->fetchColumn() ?: 0) !== $menuItemId) {
            gastro_inv_json(['ok' => false, 'data' => null, 'error' => 'unknown_menu_item'], 404);
        }
        $stmt = pdo()->prepare(
            'INSERT INTO gastro_recipes (menu_item_id, ingredient_name, quantity, unit, cost_per_unit, portion_yield)
             VALUES (?, ?, ?, ?, ?, 1.00)'
        );
        $stmt->execute([
            $menuItemId,
            substr($ingredient, 0, 120),
            round($qty, 3),
            substr($unit, 0, 20),
            round($cost, 4),
        ]);
        $recipeId = (int)pdo()->lastInsertId();
    } catch (Throwable $e) {
        error_log('[gastro_inventory_api] recipe: ' . $e->getMessage());
        gastro_inv_json(['ok' => false, 'data' => null, 'error' => 'recipes_unavailable'], 503);
    }
    audit('gastro_recipe_save', '#' . $recipeId, 'menu_item ' . $menuItemId . ' ' . $ingredient);
    gastro_inv_json([
        'ok' => true,
        'data' => ['recipe_id' => $recipeId, 'menu_item_id' => $menuItemId],
        'error' => '',
    ], 201);
}

if ($aktion === 'stock_save') {
    $ingredient = trim((string)($_POST['ingredient_name'] ?? ''));
    $qty = gastro_inv_decimal($_POST['current_qty'] ?? '');
    $unit = trim((string)($_POST['unit'] ?? 'g'));
    $low = gastro_inv_decimal($_POST['threshold_low'] ?? '0') ?? 0.0;
    $critical = gastro_inv_decimal($_POST['threshold_critical'] ?? '0') ?? 0.0;
    if ($ingredient === '' || $qty === null || $qty < 0) {
        gastro_inv_json(['ok' => false, 'data' => null, 'error' => 'invalid_stock_fields'], 400);
    }
    if ($unit === '') {
        $unit = 'g';
    }
    try {
        $stmt = pdo()->prepare(
            'INSERT INTO gastro_stock
                (ingredient_name, current_qty, unit, threshold_low, threshold_critical,
                 last_restock_at, last_restock_qty)
             VALUES (?, ?, ?, ?, ?, NOW(), ?)
             ON DUPLICATE KEY UPDATE
                current_qty = VALUES(current_qty),
                unit = VALUES(unit),
                threshold_low = VALUES(threshold_low),
                threshold_critical = VALUES(threshold_critical),
                last_restock_at = NOW(),
                last_restock_qty = VALUES(last_restock_qty)'
        );
        $stmt->execute([
            substr($ingredient, 0, 120),
            round($qty, 3),
            substr($unit, 0, 20),
            round(max(0.0, $low), 3),
            round(max(0.0, $critical), 3),
            round($qty, 3),
        ]);
    } catch (Throwable $e) {
        error_log('[gastro_inventory_api] stock: ' . $e->getMessage());
        gastro_inv_json(['ok' => false, 'data' => null, 'error' => 'stock_unavailable'], 503);
    }
    audit('gastro_stock_save', $ingredient, 'qty ' . round($qty, 3) . ' ' . $unit);
    gastro_inv_json([
        'ok' => true,
        'data' => ['ingredient_name' => $ingredient, 'current_qty' => round($qty, 3)],
        'error' => '',
    ]);
}

gastro_inv_json(['ok' => false, 'error' => 'unknown_action'], 400);

