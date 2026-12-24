<?php

/**
 * Rev. 68 (Slice 1): POS showtime + seat map datasource helpers.
 * Shared by controllers/admin_pos.php (server-rendered initial state) and
 * controllers/admin_pos_api.php (AJAX endpoints) so both stay identical.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/seats_lock.php';
require_once __DIR__ . '/group_booking.php';

/** Normalise a date filter: heute | morgen | alle | YYYY-MM-DD. */
function pos_datum_normalisieren(string $datum): string
{
    if (in_array($datum, ['heute', 'morgen', 'alle'], true)) {
        return $datum;
    }
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum) ? $datum : 'heute';
}

/**
 * Movie cards with screenings + live occupancy for one date filter.
 * @return array{datum: string, filme: list<array<string,mixed>>}
 */
function pos_showtimes_filme(string $datum): array
{
    $datum = pos_datum_normalisieren($datum);
    $where = ' AND a.Datum >= CURDATE()';
    $params = [];
    if ($datum === 'heute') {
        $where = ' AND a.Datum = CURDATE()';
    } elseif ($datum === 'morgen') {
        $where = ' AND a.Datum = DATE_ADD(CURDATE(), INTERVAL 1 DAY)';
    } elseif ($datum !== 'alle') {
        $where = ' AND a.Datum = ?';
        $params[] = $datum;
    }

    $filme = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT a.ID_Auffuehrung, a.Datum, a.Uhrzeit, a.ID_Saal, a.ID_Film,
                    f.Titel, f.FSK, f.Laenge, f.PosterUrl, s.Name AS SaalName
               FROM Auffuehrung a
               LEFT JOIN Film f ON f.ID_Film = a.ID_Film
               LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
              WHERE 1=1' . $where . '
              ORDER BY a.Datum, a.Uhrzeit
              LIMIT 200'
        );
        $stmt->execute($params);
        $vorstellungen = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[pos_showtimes] showtimes degrade: ' . $e->getMessage());
        return ['datum' => $datum, 'filme' => []];
    }

    $gesamtJeSaal = [];
    $belegtJe = [];
    try {
        $gesamtJeSaal = pdo()->query(
            'SELECT ID_Saal, COUNT(*) AS n FROM Platz GROUP BY ID_Saal'
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException) {
        $gesamtJeSaal = [];
    }
    if ($vorstellungen !== []) {
        $ids = array_map(static fn(array $v): int => (int)$v['ID_Auffuehrung'], $vorstellungen);
        $in = implode(',', array_fill(0, count($ids), '?'));
        try {
            $bStmt = pdo()->prepare(
                "SELECT ID_Auffuehrung, COUNT(*) AS n FROM Res_beinh_Platz
                  WHERE ID_Auffuehrung IN ($in) GROUP BY ID_Auffuehrung"
            );
            $bStmt->execute($ids);
            $belegtJe = $bStmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException) {
            $belegtJe = [];
        }
    }

    foreach ($vorstellungen as $v) {
        $filmId = (int)($v['ID_Film'] ?? 0);
        if (!isset($filme[$filmId])) {
            $filme[$filmId] = [
                'id' => $filmId,
                'titel' => (string)($v['Titel'] ?? '–'),
                'fsk' => (int)($v['FSK'] ?? 0),
                'laenge' => (string)($v['Laenge'] ?? ''),
                'poster' => (string)($v['PosterUrl'] ?? ''),
                'vorstellungen' => [],
            ];
        }
        $gesamtSitze = (int)($gesamtJeSaal[(int)$v['ID_Saal']] ?? 0);
        $belegt = (int)($belegtJe[(int)$v['ID_Auffuehrung']] ?? 0);
        $auslastung = $gesamtSitze > 0 ? (int)round(100 * $belegt / $gesamtSitze) : 0;
        $ampel = $auslastung >= 85 ? 'rot' : ($auslastung >= 60 ? 'gelb' : 'gruen');
        $filme[$filmId]['vorstellungen'][] = [
            'id' => (int)$v['ID_Auffuehrung'],
            'datum' => (string)$v['Datum'],
            'uhrzeit' => substr((string)$v['Uhrzeit'], 0, 5),
            'saalId' => (int)$v['ID_Saal'],
            'saal' => (string)($v['SaalName'] ?? ''),
            'belegt' => $belegt,
            'gesamt' => $gesamtSitze,
            'auslastung' => $auslastung,
            'ampel' => $ampel,
        ];
    }

    return ['datum' => $datum, 'filme' => array_values($filme)];
}

/**
 * Full seat map of one screening (seat classes, prices, occupancy).
 * @return array<string,mixed>|null
 */
function pos_saalplan_laden(int $screeningId): ?array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT a.ID_Auffuehrung, a.Datum, a.Uhrzeit, a.ID_Saal, a.ID_Film,
                    f.Titel, f.FSK, f.Laenge, s.Name AS SaalName
               FROM Auffuehrung a
               LEFT JOIN Film f ON f.ID_Film = a.ID_Film
               LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
              WHERE a.ID_Auffuehrung = ?'
        );
        $stmt->execute([$screeningId]);
        $vorstellung = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($vorstellung === null) {
            return null;
        }
        $saalId = (int)$vorstellung['ID_Saal'];

        $klassen = pdo()->prepare(
            'SELECT p.Reihe, p.Spalte, p.Sitztyp, k.Name AS KlasseName, k.Preis
               FROM Platz p JOIN Sitzklasse k ON k.ID_Klasse = p.ID_Klasse
              WHERE p.ID_Saal = ? ORDER BY p.Reihe, p.Spalte'
        );
        $klassen->execute([$saalId]);
        $paarZuschlag = (float)konfiguration('paar_zuschlag', '0');

        $sitze = [];
        $maxReihe = 0;
        $maxSpalte = 0;
        while ($s = $klassen->fetch(PDO::FETCH_ASSOC)) {
            $reihe = (int)$s['Reihe'];
            $spalte = (int)$s['Spalte'];
            if ($reihe > $maxReihe) {
                $maxReihe = $reihe;
            }
            if ($spalte > $maxSpalte) {
                $maxSpalte = $spalte;
            }
            $preis = (float)$s['Preis'];
            if ((string)$s['Sitztyp'] === 'paar') {
                $preis += $paarZuschlag;
            }
            $sitze[$reihe . '-' . $spalte] = [
                'key' => $reihe . '-' . $spalte,
                'reihe' => $reihe,
                'spalte' => $spalte,
                'klasse' => (string)($s['KlasseName'] ?? 'Standard'),
                'preis' => round($preis, 2),
                'status' => 'frei',
            ];
        }

        $bst = pdo()->prepare('SELECT Reihe, Spalte FROM Res_beinh_Platz WHERE ID_Auffuehrung = ?');
        $bst->execute([$screeningId]);
        while ($z = $bst->fetch(PDO::FETCH_ASSOC)) {
            $key = $z['Reihe'] . '-' . $z['Spalte'];
            if (isset($sitze[$key])) {
                $sitze[$key]['status'] = 'belegt';
            }
        }
        foreach (array_keys(gesperrte_sitze_holen($screeningId)) as $gs) {
            if (isset($sitze[$gs]) && $sitze[$gs]['status'] === 'frei') {
                $sitze[$gs]['status'] = 'gesperrt';
            }
        }
        foreach (array_keys(gruppen_blockierte_sitze($screeningId)) as $gb) {
            if (isset($sitze[$gb])) {
                $sitze[$gb]['status'] = 'belegt';
            }
        }

        return [
            'screening' => [
                'id' => (int)$vorstellung['ID_Auffuehrung'],
                'film' => (string)($vorstellung['Titel'] ?? '–'),
                'datum' => (string)$vorstellung['Datum'],
                'uhrzeit' => substr((string)$vorstellung['Uhrzeit'], 0, 5),
                'saalId' => $saalId,
                'saal' => (string)($vorstellung['SaalName'] ?? ''),
                'fsk' => (int)($vorstellung['FSK'] ?? 0),
                'laenge' => (string)($vorstellung['Laenge'] ?? ''),
            ],
            'sitze' => array_values($sitze),
            'maxReihe' => $maxReihe,
            'maxSpalte' => $maxSpalte,
        ];
    } catch (PDOException $e) {
        error_log('[pos_showtimes] Saalplan degrade: ' . $e->getMessage());
        return null;
    }
}

/**
 * Active snack/concession catalogue (defensive; empty when table missing).
 * @return list<array<string,mixed>>
 */
function pos_snacks_laden(): array
{
    try {
        return pdo()->query(
            'SELECT ID, Kategorie, Name, Groesse, Preis FROM Snack
              WHERE Aktiv = 1 ORDER BY Kategorie, Name LIMIT 80'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}
