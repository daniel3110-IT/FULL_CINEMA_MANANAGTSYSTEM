<?php
/** Rev. 85: 20 bilingual news + 12 bilingual events. */
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
$dry = r85_flag('REV85_DRY');
if ($dry) { echo "[dry] would seed 20 news + 12 events\\n"; return; }
r85_cleanup_band('news', 'id', 6100, 6119);
r85_cleanup_band('specials', 'id', 100, 111);
$nrows = [];
for ($k = 0; $k < 20; $k++) {
    $i = sprintf('%02d', $k + 1);
    $nrows[] = [6100 + $k, 'Allgemein', 'CineHouse News ' . $i, 'Deutscher Nachrichtentext ' . $i,
                'CineHouse News ' . $i . ' (EN)', 'English news text ' . $i,
                date('Y-m-d H:i:s', strtotime('-1 day -' . $k . ' days')), null, 1];
}
r85_insert_chunked('INSERT INTO `news` (`id`,`category`,`title_de`,`text_de`,`title_en`,`text_en`,`published_at`,`valid_until`,`is_active`)', $nrows, 9, 10);
echo "[news_events] news=20\\n";
$erows = [];
for ($k = 0; $k < 12; $k++) {
    $i = sprintf('%02d', $k + 1);
    $erows[] = [100 + $k, 'CineHouse Event ' . $i, 'Event-Beschreibung ' . $i, 'event', null, 1,
                'CineHouse Event ' . $i . ' (EN)', 'Event description ' . $i];
}
r85_insert_chunked('INSERT INTO `specials` (`id`,`name`,`description`,`category`,`film_id`,`is_active`,`name_en`,`description_en`)', $erows, 8, 10);
echo "[news_events] events=12\\n";
