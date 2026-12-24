<?php
/** Rev. 85: 400 bilingual movies (Film 95000-95399) + 400 ImdbRecord rows. */
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
$dry = r85_flag('REV85_DRY');
if ($dry) { echo "[dry] would seed 400 films + 400 imdb records\\n"; return; }
r85_cleanup_band('ImdbRecord', 'ID_Film', 95000, 95399);
r85_cleanup_band('Film', 'ID_Film', 95000, 95399);
$adjDe = ['Dunkle','Letzte','Stille','Goldene','Verlorene','Ewige','Kalte','Wilde'];
$adjEn = ['Dark','Last','Silent','Golden','Lost','Eternal','Cold','Wild'];
$nounDe = ['Nacht','Ufer','Stimme','Reise','Grenze','Licht','Brücke','Stunde'];
$nounEn = ['Night','Shore','Voice','Journey','Border','Light','Bridge','Hour'];
$genres = ['Action','Drama','Sci-Fi','Komödie','Thriller','Animation','Horror','Romanze'];
$genresEn = ['Action','Drama','Sci-Fi','Comedy','Thriller','Animation','Horror','Romance'];
$fskPool = [0,6,12,16];
$frows = []; $irows = [];
for ($n = 0; $n < 400; $n++) {
    $i = $n % count($adjDe); $j = ($n * 3) % count($nounDe); $g = $n % count($genres);
    $num = sprintf('%03d', $n + 1);
    $titel = $adjDe[$i] . ' ' . $nounDe[$j] . ' ' . $num;
    $titelEn = $adjEn[$i] . ' ' . $nounEn[$j] . ' ' . $num;
    $fsk = $fskPool[$n % 4];
    $fmt = ($n % 5 === 0) ? '3D' : '2D';
    $sprache = ($n % 3 === 0) ? 'OV' : 'DE';
    $premiere = date('Y-m-d', strtotime('2026-01-01 +' . (($n * 2) % 700) . ' days'));
    $imdbId = sprintf('tt9%07d', 1000000 + $n);
    $frows[] = [95000 + $n, $titel, $genres[$g], $fsk, (90 + ($n % 60)) . ' Min',
               number_format(14.50 + ($n % 6), 2, '.', ''), number_format(9.50 + ($n % 5), 2, '.', ''),
               1, 'Kinofilm ' . $num . ' – ' . $adjDe[$i] . ' ' . $nounDe[$j], $fmt, $sprache, $premiere,
               $titelEn, 'Feature film ' . $num . ' – ' . $adjEn[$i] . ' ' . $nounEn[$j],
               $imdbId, $titelEn, 'FSK ' . $fsk, json_encode([$genresEn[$g]])];
    $irows[] = [$imdbId, $titel, $titelEn, $titelEn, 2020 + ($n % 8), 'FSK ' . $fsk, 90 + ($n % 60),
               json_encode([$genres[$g]]), json_encode([$genresEn[$g]]), 'Director ' . $num,
               'Handlung des Films ' . $num, 'Plot of the film ' . $num,
               number_format(5.5 + (($n * 7) % 35) / 10, 1, '.', ''), 95000 + $n];
}
r85_insert_chunked('INSERT INTO `Film` (`ID_Film`,`Titel`,`Genre`,`FSK`,`Laenge`,`LogenPreis`,`Preis`,`Aktiv`,`Beschreibung`,`Format`,`Sprache`,`Premiere`,`TitelEn`,`BeschreibungEn`,`ImdbId`,`OriginalTitle`,`Rated`,`GenreEn`)', $frows, 18, 25);
echo "[movies_imdb] films=400\\n";
r85_insert_chunked('INSERT INTO `ImdbRecord` (`ImdbId`,`TitleDe`,`TitleEn`,`OriginalTitle`,`Year`,`Rated`,`RuntimeMin`,`GenreDe`,`GenreEn`,`Director`,`PlotDe`,`PlotEn`,`Rating`,`ID_Film`)', $irows, 14, 40);
echo "[movies_imdb] imdb=400\\n";
