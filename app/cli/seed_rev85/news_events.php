<?php
/** Rev. 85: 20 bilingual news + 12 bilingual events. */
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
$dry = r85_flag('REV85_DRY');
if ($dry) { echo "[dry] would seed 20 news + 12 events\\n"; return; }
r85_cleanup_band('News', 'ID', 6100, 6119);
r85_cleanup_band('Special', 'ID', 100, 111);
$nrows = [];
for ($k = 0; $k < 20; $k++) {
    $i = sprintf('%02d', $k + 1);
    $nrows[] = [6100 + $k, 'Allgemein', 'CineHouse News ' . $i, 'Deutscher Nachrichtentext ' . $i,
                'CineHouse News ' . $i . ' (EN)', 'English news text ' . $i,
                date('Y-m-d H:i:s', strtotime('-1 day -' . $k . ' days')), null, 1];
}
r85_insert_chunked('INSERT INTO `News` (`ID`,`Kategorie`,`TitelDE`,`TextDE`,`TitelEN`,`TextEN`,`PubliziertAm`,`GueltigBis`,`Aktiv`)', $nrows, 9, 10);
echo "[news_events] news=20\\n";
$erows = [];
for ($k = 0; $k < 12; $k++) {
    $i = sprintf('%02d', $k + 1);
    $erows[] = [100 + $k, 'CineHouse Event ' . $i, 'Event-Beschreibung ' . $i, 'event', null, 1,
                'CineHouse Event ' . $i . ' (EN)', 'Event description ' . $i];
}
r85_insert_chunked('INSERT INTO `Special` (`ID`,`Name`,`Beschreibung`,`Kategorie`,`ID_Film`,`Aktiv`,`NameEn`,`BeschreibungEn`)', $erows, 8, 10);
echo "[news_events] events=12\\n";
