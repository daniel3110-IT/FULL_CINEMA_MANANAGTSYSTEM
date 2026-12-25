<?php

/**
 * Controller: combo (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/combo.php.
 * Kombi-Builder-Einstieg (Rev. 8, Phase 2.4).
 *
 * End-to-end booking flow:
 *   film + screening (here) → free seat selection incl. couple seats,
 *   freely combinable snacks/drinks and voucher deduction (page "sitze"
 *   with modus=kombi) → transparent total
 *   (tickets + couple surcharge + snacks − voucher).
 *
 * Luxor principle "Weg A": every screening is a directly clickable slot –
 * without detour through intermediate pages.
 */

require_once __DIR__ . '/../includes/snacks.php';

$filmeRes = pdo()->query(
    'SELECT film_id, title, genre, age_rating, price, format, language, premiere_date
     FROM films WHERE is_active = 1 ORDER BY title'
)->fetchAll(PDO::FETCH_ASSOC);

// All upcoming screenings with hall and special reference.
// Rev. 11.1 (A3): list lounge halls only with a Special reference (events).
$voRes = pdo()->query(
    'SELECT a.screening_id, a.film_id, a.date, a.screening_time,
            s.name AS SaalName, s.type AS SaalTyp, sp.name AS SpecialName
     FROM screenings a
     LEFT JOIN halls s    ON s.hall_id = a.hall_id
     LEFT JOIN specials sp ON sp.id = a.special_id
     WHERE a.date >= CURDATE()
       AND (s.type IS NULL OR s.type <> \'lounge\' OR a.special_id IS NOT NULL)
     ORDER BY a.date, a.screening_time'
)->fetchAll(PDO::FETCH_ASSOC);
$slotsByFilm = [];
foreach ($voRes as $vo) {
    $slotsByFilm[(int)$vo['film_id']][] = $vo;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
