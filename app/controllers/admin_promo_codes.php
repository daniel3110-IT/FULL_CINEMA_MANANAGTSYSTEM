<?php

/**
 * Rev. 108: Controller admin_promo_codes — promo codes & deals.
 * RBAC: marketing.manage. Output: views/admin_promo_codes.php.
 */

declare(strict_types=1);

requireRecht('marketing.manage');
require_once __DIR__ . '/../includes/marketing_ads_lib.php';

$erfolg = [];
$fehler = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if (($_POST['aktion'] ?? '') === 'create') {
        $type = (string)($_POST['type'] ?? 'discount_pct');
        if (!in_array($type, ['discount_pct', 'discount_fixed', 'combo_deal', 'free_item', 'event_pass'], true)) {
            $type = 'discount_pct';
        }
        $code = trim((string)($_POST['code'] ?? ''));
        if ($code === '') {
            $code = marketing_generate_promo_code();
        }
        try {
            pdo()->prepare(
                'INSERT INTO promo_codes (code, campaign_id, type, value, usage_limit, valid_from, valid_until, target_genre, active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
            )->execute([
                mb_substr($code, 0, 32),
                ($_POST['campaign_id'] ?? '') !== '' ? (int)$_POST['campaign_id'] : null,
                $type,
                (float)($_POST['value'] ?? 0),
                ($_POST['usage_limit'] ?? '') !== '' ? (int)$_POST['usage_limit'] : null,
                ($_POST['valid_from'] ?? '') ?: null,
                ($_POST['valid_until'] ?? '') ?: null,
                (string)($_POST['target_genre'] ?? ''),
            ]);
            if (function_exists('audit')) {
                audit('promo_code_create', 'promo_codes', 'code=' . $code);
            }
            umleitung(seite('admin_promo_codes') . '&created=1');
        } catch (Throwable $e) {
            $fehler[] = $e->getMessage();
        }
    }
}

if (isset($_GET['created'])) {
    $erfolg[] = __t('Promo-Code erstellt.', 'Promo code created.');
}

$codes = [];
try {
    $codes = pdo()->query('SELECT * FROM promo_codes ORDER BY promo_id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $codes = [];
}
$renderView = true;
