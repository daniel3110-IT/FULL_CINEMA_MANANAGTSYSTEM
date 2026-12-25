<?php

/**
 * Controller: shop (Rev. 98) — public cinema merchandise & gift shop page.
 *
 * Catalog: unified gastronomy catalog scope "shop" (Dolibarr REST
 * "CineHouse_Shop" first, fanshop_items DB fallback). POST "shop_bestellung"
 * creates an online order request (fanshop_orders status open; prices and
 * stock are validated server-side via includes/pos_shop.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gastro_catalog.php';
require_once __DIR__ . '/../includes/pos_shop.php';

$shopFehler = [];
$shopOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');
    if ($aktion === 'shop_bestellung') {
        $mengen = pos_shop_bereinigen($_POST['shop_items'] ?? []);
        $memberId = benutzer_id() !== null ? (int)benutzer_id() : null;
        $ergebnis = pos_shop_bestellung_anlegen($mengen, $memberId);
        if ($ergebnis['ok']) {
            umleitung(seite('shop') . '&bestellt=1');
        }
        $shopFehler[] = (string)$ergebnis['error'];
    }
}

if (isset($_GET['bestellt'])) {
    $shopOk = __t(
        'Ihre Bestellanfrage ist eingegangen — bitte an der Kino-Theke abholen und bezahlen.',
        'Your order request was received — please pick up and pay at the cinema counter.'
    );
}

// Rev. 98: unified catalog scope "shop" (Dolibarr CineHouse_Shop → fanshop_items).
$gastroKatalog = gastro_catalog_load('shop');
$gastroPills   = gastro_scope_pills('shop');

$renderView = true;
