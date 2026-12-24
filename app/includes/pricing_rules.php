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
            'SELECT a.ID_Film, a.ID_Saal, a.Uhrzeit FROM Auffuehrung a WHERE a.ID_Auffuehrung = ?'
        );
        $stmt->execute([$auffuehrungId]);
        $scr = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($scr)) {
            return $basisPreis;
        }
        $uhrzeitVal = (string)($scr['Uhrzeit'] ?? $uhrzeit);

        $rulesStmt = pdo()->prepare(
            'SELECT Multiplikator, RabattBetrag
               FROM Preisregel
              WHERE Aktiv = 1
                AND (ID_Film IS NULL OR ID_Film = ?)
                AND (ID_Saal IS NULL OR ID_Saal = ?)
                AND (Wochentag IS NULL OR Wochentag = ?)
                AND (UhrzeitVon IS NULL OR ? >= UhrzeitVon)
                AND (UhrzeitBis IS NULL OR ? <= UhrzeitBis)
              ORDER BY ((ID_Film IS NOT NULL) + (ID_Saal IS NOT NULL)
                        + (Wochentag IS NOT NULL) + (UhrzeitVon IS NOT NULL)) DESC,
                       ID_Regel ASC'
        );
        $rulesStmt->execute([
            (int)($scr['ID_Film'] ?? 0),
            (int)($scr['ID_Saal'] ?? 0),
            (string)$wt,
            $uhrzeitVal,
            $uhrzeitVal,
        ]);

        $preis = $basisPreis;
        while ($rule = $rulesStmt->fetch(PDO::FETCH_ASSOC)) {
            $mult = (float)$rule['Multiplikator'];
            $rabatt = $rule['RabattBetrag'] !== null ? (float)$rule['RabattBetrag'] : 0.0;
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
            'SELECT pr.*, f.Titel AS FilmTitel, s.Name AS SaalName
               FROM Preisregel pr
               LEFT JOIN Film f ON f.ID_Film = pr.ID_Film
               LEFT JOIN Saal s ON s.ID_Saal = pr.ID_Saal
              ORDER BY pr.Aktiv DESC, pr.Name'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}

/** Create a new pricing rule. Returns the new rule ID. */
function preisregel_erstellen(array $data): int
{
    $stmt = pdo()->prepare(
        'INSERT INTO Preisregel
           (Name, ID_Film, ID_Saal, Wochentag, UhrzeitVon, UhrzeitBis, Multiplikator, RabattBetrag, Aktiv)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $filmId = !empty($data['ID_Film']) ? (int)$data['ID_Film'] : null;
    $saalId = !empty($data['ID_Saal']) ? (int)$data['ID_Saal'] : null;
    $wochentag = !empty($data['Wochentag']) ? (string)$data['Wochentag'] : null;
    $uhrzeitVon = !empty($data['UhrzeitVon']) ? (string)$data['UhrzeitVon'] : null;
    $uhrzeitBis = !empty($data['UhrzeitBis']) ? (string)$data['UhrzeitBis'] : null;
    $mult = (float)($data['Multiplikator'] ?? 1.00);
    $rabatt = (isset($data['RabattBetrag']) && $data['RabattBetrag'] !== '') ? (float)$data['RabattBetrag'] : null;
    $aktiv = !empty($data['Aktiv']) ? 1 : 0;

    $stmt->execute([
        (string)$data['Name'], $filmId, $saalId, $wochentag,
        $uhrzeitVon, $uhrzeitBis, $mult, $rabatt, $aktiv,
    ]);
    $id = (int)pdo()->lastInsertId();
    audit('pricing_rule_create', 'Preisregel#' . $id, (string)$data['Name']);
    return $id;
}

/** Update an existing pricing rule. */
function preisregel_aktualisieren(int $id, array $data): void
{
    $stmt = pdo()->prepare(
        'UPDATE Preisregel
            SET Name = ?, ID_Film = ?, ID_Saal = ?, Wochentag = ?,
                UhrzeitVon = ?, UhrzeitBis = ?, Multiplikator = ?, RabattBetrag = ?, Aktiv = ?
          WHERE ID_Regel = ?'
    );
    $filmId = !empty($data['ID_Film']) ? (int)$data['ID_Film'] : null;
    $saalId = !empty($data['ID_Saal']) ? (int)$data['ID_Saal'] : null;
    $wochentag = !empty($data['Wochentag']) ? (string)$data['Wochentag'] : null;
    $uhrzeitVon = !empty($data['UhrzeitVon']) ? (string)$data['UhrzeitVon'] : null;
    $uhrzeitBis = !empty($data['UhrzeitBis']) ? (string)$data['UhrzeitBis'] : null;
    $mult = (float)($data['Multiplikator'] ?? 1.00);
    $rabatt = (isset($data['RabattBetrag']) && $data['RabattBetrag'] !== '') ? (float)$data['RabattBetrag'] : null;
    $aktiv = !empty($data['Aktiv']) ? 1 : 0;

    $stmt->execute([
        (string)$data['Name'], $filmId, $saalId, $wochentag,
        $uhrzeitVon, $uhrzeitBis, $mult, $rabatt, $aktiv, $id,
    ]);
    audit('pricing_rule_update', 'Preisregel#' . $id, (string)$data['Name']);
}

/** Delete a pricing rule. */
function preisregel_loeschen(int $id): void
{
    $stmt = pdo()->prepare('SELECT Name FROM Preisregel WHERE ID_Regel = ?');
    $stmt->execute([$id]);
    $name = (string)($stmt->fetch(PDO::FETCH_ASSOC)['Name'] ?? '');
    pdo()->prepare('DELETE FROM Preisregel WHERE ID_Regel = ?')->execute([$id]);
    audit('pricing_rule_delete', 'Preisregel#' . $id, $name);
}
