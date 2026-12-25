<?php
/** Rev. 85: 60 bilingual fan-shop items (FanShopItem 1-60). */
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
$dry = r85_flag('REV85_DRY');
if ($dry) { echo "[dry] would seed 60 fan-shop items\\n"; return; }
r85_cleanup_band('fanshop_items', 'item_id', 1, 60);
$cats = ['apparel','collectibles','posters','drinkware','toys','giftcards','accessories'];
$base = ['CineHouse T-Shirt','Hoodie','Cap','Popcorn-Becher','Cola-Becher','Sammelfigur','Filmplakat A2','Gutscheinkarte','Trinkflasche','Schlüsselanhänger','Stofftasche','Postkarten-Set','3D-Brille','Notizbuch','Sticker-Set'];
$rows = [];
for ($n = 0; $n < 60; $n++) {
    $cat = $cats[$n % count($cats)]; $item = $base[$n % count($base)]; $num = sprintf('%03d', $n + 1);
    $rows[] = [1 + $n, 'FS-' . sprintf('%04d', $n + 1), $cat, mb_substr($item . ' ' . $num, 0, 160),
               mb_substr($item . ' ' . $num, 0, 160), 'Fan-Artikel ' . $num, 'Fan item ' . $num,
               number_format(6.90 + ($n % 15) * 1.5, 2, '.', ''), 50 + ($n % 50), 1];
}
r85_insert_chunked('INSERT INTO `fanshop_items` (`item_id`,`sku`,`category`,`name_de`,`name_en`,`description_de`,`description_en`,`price`,`stock`,`is_active`)', $rows, 10, 20);
echo "[fanshop] items=60\\n";
