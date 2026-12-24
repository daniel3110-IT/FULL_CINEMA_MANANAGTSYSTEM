<?php

/**
 * Specials-/Deals-Helfer (Rev. 8, Phase 2.2).
 *
 * Specials and deals share ONE data basis (table Special,
 * category 'special' or 'deal'). The screening counter counts only
 * future screenings (date >= CURDATE()).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/**
 * Active specials, deals or events incl. number of upcoming screenings.
 * Rev. 21 (R1): category 'event' (one-off screenings) + film link
 * (Special.ID_Film → film title) added.
 *
 * @param string $category 'special', 'deal' or 'event'
 * @return list<array{ID:int, Name:string, Beschreibung:?string, Kategorie:string,
 *                    Vorstellungen:int, ID_Film:?int, FilmTitel:?string}>
 */
function specials_aktive_mit_anzahl(string $kategorie): array
{
    if (!in_array($kategorie, ['special', 'deal', 'event'], true)) {
        throw new InvalidArgumentException('Ungültige Special-Kategorie.');
    }
    $stmt = pdo()->prepare(
        'SELECT sp.ID, sp.Name, sp.Beschreibung, sp.Kategorie, sp.ID_Film,
                sp.Saison, sp.Zielgruppe,
                f.Titel AS FilmTitel,
                (SELECT COUNT(*) FROM Auffuehrung a
                  WHERE a.ID_Special = sp.ID AND a.Datum >= CURDATE()) AS Vorstellungen
         FROM Special sp
         LEFT JOIN Film f ON f.ID_Film = sp.ID_Film
         WHERE sp.Aktiv = 1 AND sp.Kategorie = ?
         ORDER BY sp.Name'
    );
    $stmt->execute([$kategorie]);
    $res = $stmt;
    $liste = [];
    while ($zeile = $res->fetch(PDO::FETCH_ASSOC)) {
        $liste[] = [
            'ID'            => (int)$zeile['ID'],
            'Name'          => (string)$zeile['Name'],
            'Beschreibung'  => $zeile['Beschreibung'] !== null ? (string)$zeile['Beschreibung'] : null,
            'Kategorie'     => (string)$zeile['Kategorie'],
            'Vorstellungen' => (int)$zeile['Vorstellungen'],
            'ID_Film'       => $zeile['ID_Film'] !== null ? (int)$zeile['ID_Film'] : null,
            'FilmTitel'     => $zeile['FilmTitel'] !== null ? (string)$zeile['FilmTitel'] : null,
        ];
    }
    return $liste;
}
