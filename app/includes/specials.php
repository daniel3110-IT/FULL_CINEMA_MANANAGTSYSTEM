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
 * (Special.film_id → film title) added.
 *
 * @param string $category 'special', 'deal' or 'event'
 * @return list<array{ID:int, Name:string, Beschreibung:?string, Kategorie:string,
 *                    Vorstellungen:int, film_id:?int, FilmTitel:?string}>
 */
function specials_aktive_mit_anzahl(string $kategorie): array
{
    if (!in_array($kategorie, ['special', 'deal', 'event'], true)) {
        throw new InvalidArgumentException('Ungültige Special-Kategorie.');
    }
    $stmt = pdo()->prepare(
        'SELECT sp.id, sp.name, sp.description, sp.category, sp.film_id,
                sp.season, sp.target_group,
                f.title AS FilmTitel,
                (SELECT COUNT(*) FROM screenings a
                  WHERE a.special_id = sp.id AND a.date >= CURDATE()) AS Vorstellungen
         FROM specials sp
         LEFT JOIN films f ON f.film_id = sp.film_id
         WHERE sp.is_active = 1 AND sp.category = ?
         ORDER BY sp.name'
    );
    $stmt->execute([$kategorie]);
    $res = $stmt;
    $liste = [];
    while ($zeile = $res->fetch(PDO::FETCH_ASSOC)) {
        $liste[] = [
            'id'            => (int)$zeile['id'],
            'name'          => (string)$zeile['name'],
            'description'  => $zeile['description'] !== null ? (string)$zeile['description'] : null,
            'category'     => (string)$zeile['category'],
            'Vorstellungen' => (int)$zeile['Vorstellungen'],
            'film_id'       => $zeile['film_id'] !== null ? (int)$zeile['film_id'] : null,
            'FilmTitel'     => $zeile['FilmTitel'] !== null ? (string)$zeile['FilmTitel'] : null,
        ];
    }
    return $liste;
}
