<?php

/** Phase II S2-003: merged screening schedule section (split from admin_schedule.php). */

declare(strict_types=1);

// ---- screening schedule (merged from admin_timeline, Rev. 48.10/58) ------
$wochenKey = md5(json_encode([$filterSaal, $filterFilm, $von]));
$vorfuehrungen = query_cache_holen(
    'schedule:timeline:' . $wochenKey,
    60,
    static function () use ($von, $bis, $filterSaal, $filterFilm): array {
        $wo = ['a.date BETWEEN ? AND ?'];
        $p = [$von, $bis];
        if ($filterSaal !== []) {
            $wo[] = 'a.hall_id IN (' . implode(',', array_fill(0, count($filterSaal), '?')) . ')';
            $p = array_merge($p, $filterSaal);
        }
        if ($filterFilm > 0) {
            $wo[] = 'a.film_id = ?';
            $p[] = $filterFilm;
        }
        $stmt = pdo()->prepare(
            'SELECT a.screening_id, a.hall_id, a.date, a.screening_time, f.title, f.duration
             FROM screenings a
             JOIN films f ON f.film_id = a.film_id
             JOIN halls s ON s.hall_id = a.hall_id
             WHERE ' . implode(' AND ', $wo) . '
             ORDER BY a.date, a.screening_time'
        );
        $stmt->execute($p);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
);

// Estimate runtime as minutes ("120 Minuten", "2 h 5" …); fallback 100 min.
$laufzeitMinuten = static function (string $laenge): int {
    $stunden = preg_match('/(\d{1,3})\s*h/i', $laenge, $m) ? (int)$m[1] : 0;
    $minuten = 0;
    if (preg_match('/(\d{1,3})\s*min/i', $laenge, $m)) {
        $minuten = (int)$m[1];
    } elseif ($stunden === 0 && preg_match('/^(\d{1,3})/', $laenge, $m)) {
        $minuten = (int)$m[1];
    }
    $min = $stunden * 60 + $minuten;
    return $min > 0 ? $min : 100;
};

$tagesBeginnMin = 9 * 60;    // Ansicht 9:00–24:00 Uhr
$tagesEndeMin   = 24 * 60;
$fensterMin     = $tagesEndeMin - $tagesBeginnMin;

$raster = [];
// Rev. 94: per-screening seat occupancy for the timeline hover tooltips.
$belegungJeScreening = [];
try {
    $bStmt = pdo()->prepare(
        'SELECT rs.screening_id, COUNT(*) AS n
           FROM reservation_seats rs
           JOIN screenings s ON s.screening_id = rs.screening_id
          WHERE s.date BETWEEN ? AND ?
          GROUP BY rs.screening_id'
    );
    $bStmt->execute([$von, $bis]);
    foreach ($bStmt->fetchAll(PDO::FETCH_ASSOC) as $bz) {
        $belegungJeScreening[(int)$bz['screening_id']] = (int)$bz['n'];
    }
} catch (Throwable) {
    $belegungJeScreening = [];
}
foreach ($vorfuehrungen as $v) {
    $startUhr = (int)substr((string)$v['screening_time'], 0, 2) * 60 + (int)substr((string)$v['screening_time'], 3, 2);
    // Rev. F069: dynamic cleaning buffer per hall (was hardcoded 15 min).
    $pufferMin = (int)($hallBufferById[(int)$v['hall_id']] ?? 15);
    $dauer = $laufzeitMinuten((string)$v['duration']) + $pufferMin;
    $raster[(int)$v['hall_id']][(string)$v['date']][] = [
        'id' => (int)$v['screening_id'], 'titel' => (string)$v['title'],
        'start' => $startUhr, 'ende' => $startUhr + $dauer, 'uhr' => (string)$v['screening_time'],
        'belegt' => $belegungJeScreening[(int)$v['screening_id']] ?? 0,
    ];
}

// Rev. 58: multi-hall badges — films running in more than one hall.
// Rev. 81: deterministic order (alphabetical) + extracted helper.
$filmSaalBadges = schedule_mehrsaal_badges($plan);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;

/** Phase II S2-003 (F-041): IDs of screenings sharing hall + date + time slot. */
function schedule_conflict_ids(array $plan): array
{
    $konfliktIds = [];
    $slotMap = [];
    foreach ($plan as $p) {
        $slotKey = (string)$p['date'] . '|' . substr((string)$p['screening_time'], 0, 5)
            . '|' . (string)($p['hall_id'] ?? '');
        $slotMap[$slotKey][] = (int)$p['screening_id'];
    }
    foreach ($slotMap as $slotIds) {
        if (count($slotIds) > 1) {
            foreach ($slotIds as $slotId) {
                $konfliktIds[$slotId] = true;
            }
        }
    }
    return $konfliktIds;
}
