<?php

/**
 * Rev. 53 (P3-1): Dynamic pricing rules (demand-based ticket pricing).
 *
 * Rule chain at checkout: base seat price → pair surcharge → dynamic rule(s)
 * → member discount → voucher. Rules match by film, hall, weekday and/or time
 * window; most specific rules apply first. Each rule multiplies and then
 * subtracts a fixed discount. Table: Preisregel (see app/sql/cinehausdb.sql).
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/**
 * Compute the dynamically adjusted price for one seat.
 * Returns $basisPreis unchanged when no rule matches or the table is missing.
 */
function dynamischen_preis_berechnen(float $basisPreis, int $auffuehrungId, int $wochentag, string $uhrzeit): float
{
    // weekday: PHP date('N') → 1=Mo … 7=So ; DB enum: mo..so
    $wochentagMap = [1 => 'mo', 2 => 'di', 3 => 'mi', 4 => 'do', 5 => 'fr', 6 => 'sa', 7 => 'so'];
    $wt = $wochentagMap[$wochentag] ?? null;

    try {
        $stmt = pdo()->prepare(
            'SELECT a.film_id, a.hall_id, a.screening_time FROM screenings a WHERE a.screening_id = ?'
        );
        $stmt->execute([$auffuehrungId]);
        $scr = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($scr)) {
            return $basisPreis;
        }
        $uhrzeitVal = (string)($scr['screening_time'] ?? $uhrzeit);

        $rulesStmt = pdo()->prepare(
            'SELECT multiplier, discount_amount
               FROM pricing_rules
              WHERE is_active = 1
                AND (film_id IS NULL OR film_id = ?)
                AND (hall_id IS NULL OR hall_id = ?)
                AND (weekday IS NULL OR weekday = ?)
                AND (time_from IS NULL OR ? >= time_from)
                AND (time_to IS NULL OR ? <= time_to)
              ORDER BY ((film_id IS NOT NULL) + (hall_id IS NOT NULL)
                        + (weekday IS NOT NULL) + (time_from IS NOT NULL)) DESC,
                       id ASC'
        );
        $rulesStmt->execute([
            (int)($scr['film_id'] ?? 0),
            (int)($scr['hall_id'] ?? 0),
            (string)$wt,
            $uhrzeitVal,
            $uhrzeitVal,
        ]);

        $preis = $basisPreis;
        while ($rule = $rulesStmt->fetch(PDO::FETCH_ASSOC)) {
            $mult = (float)$rule['multiplier'];
            $rabatt = $rule['discount_amount'] !== null ? (float)$rule['discount_amount'] : 0.0;
            $preis = $preis * $mult - $rabatt;
        }
        return round(max(0.0, $preis), 2);
    } catch (PDOException) {
        // Preisregel table missing → no dynamic pricing, keep the base price.
        return $basisPreis;
    }
}

/** Load all pricing rules (admin list, with film/hall names). */
function preisregeln_laden(): array
{
    try {
        return pdo()->query(
            'SELECT pr.*, f.title AS FilmTitel, s.name AS SaalName
               FROM pricing_rules pr
               LEFT JOIN films f ON f.film_id = pr.film_id
               LEFT JOIN halls s ON s.hall_id = pr.hall_id
              ORDER BY pr.is_active DESC, pr.name'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}

/** Create a new pricing rule. Returns the new rule ID. */
function preisregel_erstellen(array $data): int
{
    $stmt = pdo()->prepare(
        'INSERT INTO pricing_rules
           (name, film_id, hall_id, weekday, time_from, time_to, multiplier, discount_amount, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $filmId = !empty($data['film_id']) ? (int)$data['film_id'] : null;
    $saalId = !empty($data['hall_id']) ? (int)$data['hall_id'] : null;
    $wochentag = !empty($data['weekday']) ? (string)$data['weekday'] : null;
    $uhrzeitVon = !empty($data['time_from']) ? (string)$data['time_from'] : null;
    $uhrzeitBis = !empty($data['time_to']) ? (string)$data['time_to'] : null;
    $mult = (float)($data['multiplier'] ?? 1.00);
    $rabatt = (isset($data['discount_amount']) && $data['discount_amount'] !== '')
        ? (float)$data['discount_amount'] : null;
    $aktiv = !empty($data['is_active']) ? 1 : 0;

    $stmt->execute([
        (string)$data['name'], $filmId, $saalId, $wochentag,
        $uhrzeitVon, $uhrzeitBis, $mult, $rabatt, $aktiv,
    ]);
    $id = (int)pdo()->lastInsertId();
    audit('pricing_rule_create', 'Preisregel#' . $id, (string)$data['name']);
    return $id;
}

/** Update an existing pricing rule. */
function preisregel_aktualisieren(int $id, array $data): void
{
    $stmt = pdo()->prepare(
        'UPDATE pricing_rules
            SET name = ?, film_id = ?, hall_id = ?, weekday = ?,
                time_from = ?, time_to = ?, multiplier = ?, discount_amount = ?, is_active = ?
          WHERE id = ?'
    );
    $filmId = !empty($data['film_id']) ? (int)$data['film_id'] : null;
    $saalId = !empty($data['hall_id']) ? (int)$data['hall_id'] : null;
    $wochentag = !empty($data['weekday']) ? (string)$data['weekday'] : null;
    $uhrzeitVon = !empty($data['time_from']) ? (string)$data['time_from'] : null;
    $uhrzeitBis = !empty($data['time_to']) ? (string)$data['time_to'] : null;
    $mult = (float)($data['multiplier'] ?? 1.00);
    $rabatt = (isset($data['discount_amount']) && $data['discount_amount'] !== '')
        ? (float)$data['discount_amount'] : null;
    $aktiv = !empty($data['is_active']) ? 1 : 0;

    $stmt->execute([
        (string)$data['name'], $filmId, $saalId, $wochentag,
        $uhrzeitVon, $uhrzeitBis, $mult, $rabatt, $aktiv, $id,
    ]);
    audit('pricing_rule_update', 'Preisregel#' . $id, (string)$data['name']);
}

/** Delete a pricing rule. */
function preisregel_loeschen(int $id): void
{
    $stmt = pdo()->prepare('SELECT name FROM pricing_rules WHERE id = ?');
    $stmt->execute([$id]);
    $name = (string)($stmt->fetch(PDO::FETCH_ASSOC)['name'] ?? '');
    pdo()->prepare('DELETE FROM pricing_rules WHERE id = ?')->execute([$id]);
    audit('pricing_rule_delete', 'Preisregel#' . $id, $name);
}
