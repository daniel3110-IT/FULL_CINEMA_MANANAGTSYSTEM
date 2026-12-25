<?php

/**
 * Controller: seating_chart (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/seating_chart.php.
 * Seat plan (Rev. 20): SVG seat plans are generated via code
 * (tools/generate_halls.php → assets/img/cinema_assets/halls/hall_<ID>.svg) and come
 * directly from database consistency. All 9 halls of the new build:
 * 3 large (Rot = 2D+3D, Blau, Violett = IMAX 2D+3D), 4 small
 * (Grün/Gelb/Orange/Türkis) and 2 luxury lounges (Gold/Platin).
 */

$saele = pdo()->query('SELECT hall_id, name, type, formats FROM halls ORDER BY hall_id')->fetchAll(PDO::FETCH_ASSOC);

// Rev. 66 (Slice 5): centralized seating legend — seat categories (Sitzklasse)
// and couple surcharge; rendered ONCE for all halls in the view.
require_once __DIR__ . '/../includes/seating_legend.php';
$sitzklassen = pdo()->query(
    'SELECT name, color_hex FROM seat_classes ORDER BY price ASC'
)->fetchAll(PDO::FETCH_ASSOC);
$paarZuschlag = (float)konfiguration('paar_zuschlag', '0');

/** Hall type → plain text (Rev. 20: imax/lounge previously wrongly fell back to "small hall"). */
function saal_typ_label(string $typ): string
{
    return match ($typ) {
        'gross'  => 'großer Saal',
        'imax'   => 'IMAX-Saal',
        'lounge' => 'Luxus-Lounge',
        'club'   => 'Member Club',
        default  => 'kleiner Saal',
    };
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
