<?php

/**
 * Rev. 98: cinema shop merchandise service (POS counter sales + online shop
 * order requests). Single place for fanshop_items validation, VAT-inclusive
 * totals, atomic stock deduction and fanshop_orders/order_items logging.
 *
 * Contract (AGENT.md §6.4): functions return structured arrays and never throw.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Max quantity per merchandise item per sale/order. */
const POS_SHOP_MAX_MENGE = 10;

/**
 * Sanitise a posted cart map: item_id => quantity (clamped to 1..POS_SHOP_MAX_MENGE).
 *
 * @param mixed $roh
 * @return array<int,int>
 */
function pos_shop_bereinigen($roh): array
{
    if (!is_array($roh)) {
        return [];
    }
    $sauber = [];
    foreach ($roh as $id => $menge) {
        $id = (int)$id;
        $menge = (int)$menge;
        if ($id < 1 || $menge < 1) {
            continue;
        }
        $sauber[$id] = min($menge, POS_SHOP_MAX_MENGE);
    }
    return $sauber;
}

/** All active shop items for the POS station (degrades to [] on schema drift). */
function pos_shop_items(): array
{
    try {
        return pdo()->query(
            'SELECT item_id, sku, category, name_de, name_en, description_de, price, stock
               FROM fanshop_items WHERE is_active = 1 ORDER BY category, name_de'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('[pos_shop] items unavailable: ' . $e->getMessage());
        return [];
    }
}

/**
 * Server-side validation + totals for a shop cart (prices always from the DB).
 *
 * @param array<int,int> $mengen item_id => quantity
 * @return array{positionen: list<array<string,mixed>>, summe: float, netto: float,
 *               mwst: float, fehler: list<string>}
 */
function pos_shop_positionen(array $mengen): array
{
    $fehler = [];
    $positionen = [];
    $summe = 0.0;
    if ($mengen === []) {
        return ['positionen' => [], 'summe' => 0.0, 'netto' => 0.0, 'mwst' => 0.0, 'fehler' => []];
    }
    try {
        $ids = array_map('intval', array_keys($mengen));
        $platzhalter = implode(',', array_fill(0, count($ids), '?'));
        $stmt = pdo()->prepare(
            'SELECT item_id, sku, name_de, price, stock FROM fanshop_items
              WHERE is_active = 1 AND item_id IN (' . $platzhalter . ')'
        );
        $stmt->execute($ids);
        $katalog = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $katalog[(int)$row['item_id']] = $row;
        }
    } catch (Throwable $e) {
        return [
            'positionen' => [], 'summe' => 0.0, 'netto' => 0.0, 'mwst' => 0.0,
            'fehler' => ['Der Shop-Katalog ist derzeit nicht verfügbar.'],
        ];
    }
    foreach ($mengen as $id => $menge) {
        if (!isset($katalog[$id])) {
            $fehler[] = 'Ein Artikel ist nicht (mehr) im Sortiment (#' . $id . ').';
            continue;
        }
        $row = $katalog[$id];
        if ((int)$row['stock'] < $menge) {
            $fehler[] = sprintf(
                'Nicht genügend Bestand für "%s" (verfügbar: %d).',
                (string)$row['name_de'],
                (int)$row['stock']
            );
            continue;
        }
        $einzel = round((float)$row['price'], 2);
        $positionen[] = [
            'id'          => $id,
            'sku'         => (string)$row['sku'],
            'name'        => (string)$row['name_de'],
            'menge'       => $menge,
            'einzelpreis' => $einzel,
            'summe'       => round($einzel * $menge, 2),
        ];
        $summe += $einzel * $menge;
    }
    $summe = round($summe, 2);
    $netto = round($summe / 1.19, 2);          // prices are gross incl. 19 % VAT
    return [
        'positionen' => $positionen,
        'summe'      => $summe,
        'netto'      => $netto,
        'mwst'       => round($summe - $netto, 2),
        'fehler'     => $fehler,
    ];
}

/**
 * Persist one shop order (status: paid = POS sale with stock deduction,
 * open = online order request). Runs in a transaction.
 *
 * @return array{ok: bool, order_number: string, total: float, mwst: float, error: string}
 */
function pos_shop_order_anlegen(array $positionen, string $status, ?int $memberId = null): array
{
    $total = 0.0;
    foreach ($positionen as $pos) {
        $total += (float)$pos['summe'];
    }
    $total = round($total, 2);
    $mwst = round($total - round($total / 1.19, 2), 2);
    $orderNumber = 'SHOP-' . date('Ymd-His') . '-' . random_int(100, 999);
    try {
        pdo()->beginTransaction();
        $stmt = pdo()->prepare(
            'INSERT INTO fanshop_orders (order_number, member_id, status, total) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$orderNumber, $memberId, $status, number_format($total, 2, '.', '')]);
        $orderId = (int)pdo()->lastInsertId();
        $itemStmt = pdo()->prepare(
            'INSERT INTO fanshop_order_items (order_id, item_id, qty, unit_price) VALUES (?, ?, ?, ?)'
        );
        $stockStmt = pdo()->prepare(
            'UPDATE fanshop_items SET stock = stock - ? WHERE item_id = ? AND stock >= ?'
        );
        foreach ($positionen as $pos) {
            $itemStmt->execute([
                $orderId, (int)$pos['id'], (int)$pos['menge'],
                number_format((float)$pos['einzelpreis'], 2, '.', ''),
            ]);
            if ($status === 'paid') {
                $stockStmt->execute([(int)$pos['menge'], (int)$pos['id'], (int)$pos['menge']]);
                if ($stockStmt->rowCount() !== 1) {
                    pdo()->rollBack();
                    return [
                        'ok' => false, 'order_number' => '', 'total' => 0.0, 'mwst' => 0.0,
                        'error' => 'Bestand hat sich geändert — bitte Warenkorb prüfen.',
                    ];
                }
            }
        }
        pdo()->commit();
    } catch (Throwable $e) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        error_log('[pos_shop] order failed: ' . $e->getMessage());
        return ['ok' => false, 'order_number' => '', 'total' => 0.0, 'mwst' => 0.0,
                'error' => 'Der Verkauf konnte nicht gespeichert werden.'];
    }
    return ['ok' => true, 'order_number' => $orderNumber, 'total' => $total, 'mwst' => $mwst, 'error' => ''];
}

/** POS counter sale: validate + persist as paid + deduct stock + VAT breakdown. */
function pos_shop_verkauf_abschliessen(array $mengen, int $benutzerId): array
{
    $pruefung = pos_shop_positionen($mengen);
    if ($pruefung['fehler'] !== [] || $pruefung['positionen'] === []) {
        return [
            'ok' => false, 'order_number' => '', 'total' => 0.0, 'mwst' => 0.0,
            'error' => $pruefung['fehler'] !== []
                ? implode(' ', $pruefung['fehler'])
                : 'Kein Warenkorb aktiv – bitte Shop-Artikel auswählen.',
        ];
    }
    return pos_shop_order_anlegen($pruefung['positionen'], 'paid', null);
}

/** Online shop order request (status open, no stock deduction — pickup at counter). */
function pos_shop_bestellung_anlegen(array $mengen, ?int $memberId): array
{
    $pruefung = pos_shop_positionen($mengen);
    if ($pruefung['fehler'] !== [] || $pruefung['positionen'] === []) {
        return [
            'ok' => false, 'order_number' => '', 'total' => 0.0, 'mwst' => 0.0,
            'error' => $pruefung['fehler'] !== []
                ? implode(' ', $pruefung['fehler'])
                : 'Ihr Warenkorb ist leer.',
        ];
    }
    return pos_shop_order_anlegen($pruefung['positionen'], 'open', $memberId);
}
