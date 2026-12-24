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
    'SELECT ID_Film, Titel, Genre, FSK, Preis, Format, Sprache, Premiere
     FROM Film WHERE Aktiv = 1 ORDER BY Titel'
)->fetchAll(PDO::FETCH_ASSOC);

// All upcoming screenings with hall and special reference.
// Rev. 11.1 (A3): list lounge halls only with a Special reference (events).
$voRes = pdo()->query(
    'SELECT a.ID_Auffuehrung, a.ID_Film, a.Datum, a.Uhrzeit,
            s.Name AS SaalName, s.Typ AS SaalTyp, sp.Name AS SpecialName
     FROM Auffuehrung a
     LEFT JOIN Saal s    ON s.ID_Saal = a.ID_Saal
     LEFT JOIN Special sp ON sp.ID = a.ID_Special
     WHERE a.Datum >= CURDATE()
       AND (s.Typ IS NULL OR s.Typ <> \'lounge\' OR a.ID_Special IS NOT NULL)
     ORDER BY a.Datum, a.Uhrzeit'
)->fetchAll(PDO::FETCH_ASSOC);
$slotsByFilm = [];
foreach ($voRes as $vo) {
    $slotsByFilm[(int)$vo['ID_Film']][] = $vo;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
