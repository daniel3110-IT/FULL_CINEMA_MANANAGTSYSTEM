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
    $where = ' AND a.date >= CURDATE()';
    $params = [];
    if ($datum === 'heute') {
        $where = ' AND a.date = CURDATE()';
    } elseif ($datum === 'morgen') {
        $where = ' AND a.date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)';
    } elseif ($datum !== 'alle') {
        $where = ' AND a.date = ?';
        $params[] = $datum;
    }

    $filme = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT a.screening_id, a.date, a.screening_time, a.hall_id, a.film_id,
                    f.title, f.age_rating, f.duration, f.poster_url, s.name AS SaalName
               FROM screenings a
               LEFT JOIN films f ON f.film_id = a.film_id
               LEFT JOIN halls s ON s.hall_id = a.hall_id
              WHERE 1=1' . $where . '
              ORDER BY a.date, a.screening_time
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
            'SELECT hall_id, COUNT(*) AS n FROM seats GROUP BY hall_id'
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException) {
        $gesamtJeSaal = [];
    }
    if ($vorstellungen !== []) {
        $ids = array_map(static fn(array $v): int => (int)$v['screening_id'], $vorstellungen);
        $in = implode(',', array_fill(0, count($ids), '?'));
        try {
            $bStmt = pdo()->prepare(
                "SELECT screening_id, COUNT(*) AS n FROM reservation_seats
                  WHERE screening_id IN ($in) GROUP BY screening_id"
            );
            $bStmt->execute($ids);
            $belegtJe = $bStmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException) {
            $belegtJe = [];
        }
    }

    foreach ($vorstellungen as $v) {
        $filmId = (int)($v['film_id'] ?? 0);
        if (!isset($filme[$filmId])) {
            $filme[$filmId] = [
                'id' => $filmId,
                'titel' => (string)($v['title'] ?? '–'),
                'fsk' => (int)($v['age_rating'] ?? 0),
                'laenge' => (string)($v['duration'] ?? ''),
                'poster' => (string)($v['poster_url'] ?? ''),
                'vorstellungen' => [],
            ];
        }
        $gesamtSitze = (int)($gesamtJeSaal[(int)$v['hall_id']] ?? 0);
        $belegt = (int)($belegtJe[(int)$v['screening_id']] ?? 0);
        $auslastung = $gesamtSitze > 0 ? (int)round(100 * $belegt / $gesamtSitze) : 0;
        $ampel = $auslastung >= 85 ? 'rot' : ($auslastung >= 60 ? 'gelb' : 'gruen');
        $filme[$filmId]['vorstellungen'][] = [
            'id' => (int)$v['screening_id'],
            'datum' => (string)$v['date'],
            'uhrzeit' => substr((string)$v['screening_time'], 0, 5),
            'saalId' => (int)$v['hall_id'],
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
            'SELECT a.screening_id, a.date, a.screening_time, a.hall_id, a.film_id,
                    f.title, f.age_rating, f.duration, s.name AS SaalName
               FROM screenings a
               LEFT JOIN films f ON f.film_id = a.film_id
               LEFT JOIN halls s ON s.hall_id = a.hall_id
              WHERE a.screening_id = ?'
        );
        $stmt->execute([$screeningId]);
        $vorstellung = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($vorstellung === null) {
            return null;
        }
        $saalId = (int)$vorstellung['hall_id'];

        $klassen = pdo()->prepare(
            'SELECT p.seat_row, p.seat_column, p.seat_type, k.name AS KlasseName, k.price
               FROM seats p JOIN seat_classes k ON k.seat_class_id = p.seat_class_id
              WHERE p.hall_id = ? ORDER BY p.seat_row, p.seat_column'
        );
        $klassen->execute([$saalId]);
        $paarZuschlag = (float)konfiguration('paar_zuschlag', '0');

        $sitze = [];
        $maxReihe = 0;
        $maxSpalte = 0;
        while ($s = $klassen->fetch(PDO::FETCH_ASSOC)) {
            $reihe = (int)$s['seat_row'];
            $spalte = (int)$s['seat_column'];
            if ($reihe > $maxReihe) {
                $maxReihe = $reihe;
            }
            if ($spalte > $maxSpalte) {
                $maxSpalte = $spalte;
            }
            $preis = (float)$s['price'];
            if ((string)$s['seat_type'] === 'paar') {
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

        $bst = pdo()->prepare('SELECT seat_row, seat_column FROM reservation_seats WHERE screening_id = ?');
        $bst->execute([$screeningId]);
        while ($z = $bst->fetch(PDO::FETCH_ASSOC)) {
            $key = $z['seat_row'] . '-' . $z['seat_column'];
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
                'id' => (int)$vorstellung['screening_id'],
                'film' => (string)($vorstellung['title'] ?? '–'),
                'datum' => (string)$vorstellung['date'],
                'uhrzeit' => substr((string)$vorstellung['screening_time'], 0, 5),
                'saalId' => $saalId,
                'saal' => (string)($vorstellung['SaalName'] ?? ''),
                'fsk' => (int)($vorstellung['age_rating'] ?? 0),
                'laenge' => (string)($vorstellung['duration'] ?? ''),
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
            'SELECT id, category, name, size_label, price FROM snacks
              WHERE is_active = 1 ORDER BY category, name LIMIT 80'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        return [];
    }
}
