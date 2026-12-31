<?php

/**
 * Rev. 97: 1-year all-auditorium screening schedule generator.
 *
 * Generates a complete, conflict-free daily programme for every hall in the
 * database for 365 days forward, mixing active films and archive films
 * (films.is_active = 0) — matinee → evening chain, zero overlapping slots.
 *
 * Idempotent: a hall/date that already has any screening is skipped, so the
 * generator can be re-run at any time to fill gaps only.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Parse a film duration string ("120 min", "2 h 5", "105") to minutes. */
function schedule_dauer_minuten(string $laenge): int
{
    $stunden = preg_match('/(\d{1,3})\s*h/i', $laenge, $m) ? (int)$m[1] : 0;
    $minuten = 0;
    if (preg_match('/(\d{1,3})\s*min/i', $laenge, $m)) {
        $minuten = (int)$m[1];
    } elseif ($stunden === 0 && preg_match('/^(\d{1,3})/', $laenge, $m)) {
        $minuten = (int)$m[1];
    }
    $min = $stunden * 60 + $minuten;
    return $min > 0 ? $min : 100;
}

/**
 * Generate the 1-year schedule across all halls.
 *
 * @param array{tage?:int,ab_datum?:string,trocken?:bool,max_pro_saal?:int} $opts
 * @return array{tage:int,hallen:int,angelegt:int,uebersprungen:int,trocken:bool}
 */
function schedule_1year_generieren(array $opts = []): array
{
    $tage = max(1, min(730, (int)($opts['tage'] ?? 365)));
    $abDatum = (string)($opts['ab_datum'] ?? date('Y-m-d'));
    $trocken = !empty($opts['trocken']);
    $maxProSaal = max(1, min(8, (int)($opts['max_pro_saal'] ?? 4)));

    // Rev. F069: only ACTIVE halls are schedulable; lane order = sort_order.
    $hallen = pdo()->query(
        "SELECT hall_id, name, type, formats, default_cleaning_buffer_minutes
           FROM halls WHERE status = 'active' ORDER BY sort_order ASC, hall_id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
    $filme = pdo()->query('SELECT film_id, title, format, duration, is_active FROM films ORDER BY film_id')
        ->fetchAll(PDO::FETCH_ASSOC);
    $specialIds = [];
    try {
        foreach (pdo()->query('SELECT id FROM specials WHERE is_active = 1 ORDER BY id')
                     ->fetchAll(PDO::FETCH_ASSOC) as $sp) {
            $specialIds[] = (int)$sp['id'];
        }
    } catch (Throwable) {
        $specialIds = [];
    }

    $stats = [
        'tage' => $tage, 'hallen' => count($hallen), 'angelegt' => 0,
        'uebersprungen' => 0, 'trocken' => $trocken,
    ];
    if ($hallen === [] || $filme === []) {
        return $stats;
    }

    $start = strtotime($abDatum . ' 00:00:00');
    if ($start === false) {
        $start = time();
    }
    $startTag = (int)floor($start / 86400);
    $badStmt = pdo()->prepare('SELECT COUNT(*) AS n FROM screenings WHERE hall_id = ? AND date = ?');
    $insStmt = pdo()->prepare(
        'INSERT INTO screenings (date, screening_time, hall_id, film_id, special_id) VALUES (?, ?, ?, ?, ?)'
    );

    foreach ($hallen as $halleIdx => $halle) {
        $hallId = (int)$halle['hall_id'];
        $istImax = (string)($halle['type'] ?? '') === 'imax';
        $istLounge = (string)($halle['type'] ?? '') === 'lounge';
        $kann3d = (string)($halle['formats'] ?? '2D') === '2D+3D';

        // Compatibility pool: IMAX films only in the IMAX hall, 3D films only
        // in 3D-capable halls; lounge halls receive an active special.
        $aktiv = [];
        $archiv = [];
        foreach ($filme as $f) {
            $fmt = (string)($f['format'] ?? '2D');
            $brauchtImax = in_array($fmt, ['IMAX', '2D+IMAX', '3D+IMAX'], true);
            $braucht3d = in_array($fmt, ['3D', '3D+IMAX'], true);
            if ($brauchtImax && !$istImax) { continue; }
            if ($braucht3d && !$kann3d) { continue; }
            if ((int)$f['is_active'] === 1) { $aktiv[] = $f; } else { $archiv[] = $f; }
        }
        if ($aktiv === [] && $archiv === []) {
            $aktiv = $filme;
        }

        for ($d = 0; $d < $tage; $d++) {
            $datum = date('Y-m-d', ($startTag + $d) * 86400);
            $badStmt->execute([$hallId, $datum]);
            $vorhanden = (int)(($badStmt->fetch(PDO::FETCH_ASSOC) ?: [])['n'] ?? 0);
            if ($vorhanden > 0) {
                $stats['uebersprungen']++;
                continue;
            }

            $uhrMin = 11 * 60;          // matinee start 11:00
            $endeGrenze = 23 * 60 + 30; // no screening may start after 23:30
            $slot = 0;
            while ($slot < $maxProSaal && $uhrMin < $endeGrenze) {
                // Mix: every third slot is an archive film when one exists.
                $pool = ($slot % 3 === 2 && $archiv !== []) ? $archiv : ($aktiv !== [] ? $aktiv : $archiv);
                $pick = $pool[($d * 7 + $halleIdx * 3 + $slot) % count($pool)];
                $dauer = schedule_dauer_minuten((string)($pick['duration'] ?? '100'));
                if ($uhrMin + $dauer > 24 * 60) {
                    break;
                }
                $uhrzeit = sprintf('%02d:%02d', intdiv($uhrMin, 60), $uhrMin % 60);
                $specialId = null;
                if ($istLounge && $specialIds !== []) {
                    $specialId = $specialIds[($d + $slot) % count($specialIds)];
                }
                if (!$trocken) {
                    $insStmt->execute([$datum, $uhrzeit, $hallId, (int)$pick['film_id'], $specialId]);
                }
                $stats['angelegt']++;
                // Rev. F069: dynamic hall cleaning buffer (was fixed 20 min).
                $pufferMin = (int)($halle['default_cleaning_buffer_minutes'] ?? 15);
                $uhrMin += $dauer + $pufferMin;   // no overlaps
                $slot++;
            }
        }
    }

    if (!$trocken) {
        try {
            require_once __DIR__ . '/query_cache.php';
            query_cache_invalidieren('schedule');
        } catch (Throwable) {
            // cache invalidation is best-effort
        }
    }
    return $stats;
}
