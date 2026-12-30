<?php
/** Rev. 85: hall tech features + bilingual descriptions (halls 1-15). */
declare(strict_types=1);
require_once __DIR__ . '/_common.php';
$dry = r85_flag('REV85_DRY');
$halls = [
  10 => ['2d,hearing_loop', 'Saal 10 – Standard', 'Hall 10 – standard'],
  11 => ['2d,dolby_atmos,hearing_loop,audio_description,closed_caption', 'Lounge 11', 'Lounge 11'],
  12 => ['2d,dolby_atmos,hearing_loop,audio_description,closed_caption', 'Lounge 12', 'Lounge 12'],
  13 => ['2d,dolby_atmos,hearing_loop,audio_description,closed_caption', 'Lounge 13', 'Lounge 13'],
  14 => ['2d,dolby_atmos,hearing_loop,audio_description,closed_caption', 'Lounge 14', 'Lounge 14'],
  15 => ['2d,3d,dbox', 'Club 15', 'Club 15'],
];
if ($dry) { echo "[dry] would update halls 1-15 tech\\n"; return; }
foreach ([1 => '2d,3d,dolby_atmos,dolby_vision', 2 => '2d', 3 => '2d', 4 => '2d', 5 => '2d', 6 => '2d',
          7 => '2d,3d,imax,dolby_atmos,4dx', 8 => '2d,dolby_atmos', 9 => '2d,dolby_atmos'] as $hid => $tf) {
    pdo()->prepare('UPDATE `halls` SET `tech_features` = ?, `description_de` = COALESCE(`description_de`, ?),
        `description_en` = COALESCE(`description_en`, ?) WHERE `hall_id` = ?')
        ->execute([$tf, 'Saal ' . $hid, 'Hall ' . $hid, $hid]);
}
foreach ($halls as $hid => [$tf, $de, $en]) {
    pdo()->prepare('INSERT IGNORE INTO `halls` (`hall_id`,`name`,`type`,`formats`) VALUES (?, ?, ?, ?)')
        ->execute([$hid, 'Saal ' . $hid, ($hid === 15 ? 'club' : ($hid >= 11 ? 'lounge' : 'klein')), ($hid === 15 ? '2D+3D' : '2D')]);
    pdo()->prepare('UPDATE `halls` SET `tech_features` = ?, `description_de` = ?, `description_en` = ? WHERE `hall_id` = ?')
        ->execute([$tf, $de, $en, $hid]);
}
echo "[hall_tech] halls updated\\n";
