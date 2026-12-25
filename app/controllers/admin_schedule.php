<?php

/**
 * Controller: admin_schedule (G8-02 Phase 3 / Rev. 58 merged schedule).
 * Management interface: cinema programme + screening schedule (merged page).
 * - Create / edit a screening (time, hall, special) / delete.
 * - Server-side conflict check: same hall, same date+time → rejected
 *   (re-check before INSERT; UPDATE excludes the edited row).
 * - Rev. 58: top filters (halls checkboxes, film), edit-mode toggle, collapsible
 *   panels, multi-hall badges and a file query cache (tag `schedule`),
 *   invalidated on every write (Kinoplan + Zeitplan share the tag).
 */

declare(strict_types=1);

requireRolle('mgmt');

require_once __DIR__ . '/../includes/query_cache.php';
require_once __DIR__ . '/../includes/schedule_helpers.php';   // Rev. 81: sort + multi-hall badges

$fehler = [];
$erfolg = [];

$filme = pdo()->query('SELECT film_id, title, format FROM films WHERE is_active = 1 ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);
// Rev. 20 (A3): type + formats for the 3D/lounge validation (Saal.Formate new).
$saete = pdo()->query('SELECT hall_id, name, type, formats FROM halls ORDER BY hall_id')->fetchAll(PDO::FETCH_ASSOC);
// Rev. 8 (Phase 4): specials/deals assignable to a screening (Auffuehrung.special_id)
$specials = pdo()->query(
    'SELECT id, name, category FROM specials WHERE is_active = 1 ORDER BY category, name'
)->fetchAll(PDO::FETCH_ASSOC);

// Rev. 58: filter + view state (GET): ?saal[]=1&saal[]=3&film=5&modus=bearbeiten&woche=JJJJ-MM-TT
$filterSaal = array_values(array_filter(
    array_map(static fn ($v): int => (int)$v, (array)($_GET['saal'] ?? [])),
    static fn (int $v): bool => $v > 0
));
$filterFilm = max(0, (int)($_GET['film'] ?? 0));
$editModus = (string)($_GET['modus'] ?? '') === 'bearbeiten';

// Rev. 81: sort control at the top of the Kinoplan list (GET sort/dir, whitelisted —
// helper in includes/schedule_helpers.php keeps this controller under 350 lines).
$sortierung = schedule_sortierung();
$sortBy = $sortierung['by'];
$sortDir = $sortierung['dir'];
$orderSql = $sortierung['order'];

// Rev. 58: week base for the Gantt (merged from admin_timeline, Rev. 48.10).
$montag = strtotime('monday this week');
if (isset($_GET['woche'])) {
    $versuch = DateTime::createFromFormat('Y-m-d', (string)$_GET['woche']);
    if ($versuch !== false) {
        $montag = strtotime('monday this week', $versuch->getTimestamp());
    }
}
$sonntag = $montag + 6 * 86400;
$von = date('Y-m-d', $montag);
$bis = date('Y-m-d', $sonntag);
$saale = $saete;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'anlegen') {
        $idFilm  = (int)($_POST['id_film'] ?? 0);
        $idSaal  = (int)($_POST['id_saal'] ?? 0);
        $idSpecial = (int)($_POST['id_special'] ?? 0);
        $datum   = (string)($_POST['datum'] ?? '');
        $uhrzeit = (string)($_POST['uhrzeit'] ?? '');

        $d = DateTime::createFromFormat('Y-m-d', $datum);
        $u = DateTime::createFromFormat('H:i', $uhrzeit);
        if ($d === false || $u === false) {
            $fehler[] = __t('Datum (JJJJ-MM-TT) und Uhrzeit (HH:MM) sind Pflicht.', 'Date (YYYY-MM-DD) and time (HH:MM) are required.');
        }
        if ($idFilm <= 0 || $idSaal <= 0) {
            $fehler[] = __t('Film und Saal müssen gewählt werden.', 'Film and auditorium must be selected.');
        }
        // Special assignment optional, but when set: must be active.
        $idSpecialWert = null;
        if ($idSpecial > 0) {
            $gueltig = false;
            foreach ($specials as $sp) {
                if ((int)$sp['id'] === $idSpecial) {
                    $gueltig = true;
                    break;
                }
            }
            if (!$gueltig) {
                $fehler[] = __t('Ungültige Special-Auswahl.', 'Invalid special selection.');
            } else {
                $idSpecialWert = $idSpecial;
            }
        }
        // Rev. 20 (A3): format validation – 3D films run ONLY in the 3D-capable
        // halls (Saal.Formate = '2D+3D': Rot and IMAX hall Violett); the
        // luxury lounges (Gold/Platin) are reserved for special events.
        if (!$fehler && $idFilm > 0 && $idSaal > 0) {
            $filmFormat = '';
            foreach ($filme as $f) {
                if ((int)$f['film_id'] === $idFilm) {
                    $filmFormat = (string)$f['format'];
                    break;
                }
            }
            $saalZeile = null;
            foreach ($saete as $s) {
                if ((int)$s['hall_id'] === $idSaal) {
                    $saalZeile = $s;
                    break;
                }
            }
            if ($saalZeile !== null) {
                // Rev. 66 (Slice 5): IMAX film variants run only in the IMAX hall
                // (Saal.Typ = 'imax', i.e. Violett); 3D variants require 3D capability.
                $brauchtImax = in_array($filmFormat, ['IMAX', '2D+IMAX', '3D+IMAX'], true);
                $braucht3d   = in_array($filmFormat, ['3D', '3D+IMAX'], true);
                if ($brauchtImax && (string)($saalZeile['type'] ?? '') !== 'imax') {
                    $fehler[] = __t('IMAX-Filme laufen ausschließlich im IMAX-Saal „Violett“ – bitte diesen Saal wählen.', 'IMAX films only run in the IMAX auditorium “Violet” – please choose that auditorium.');
                }
                if ($braucht3d && (string)($saalZeile['formats'] ?? '2D') !== '2D+3D') {
                    $fehler[] = __t('3D-Filme laufen nur in den 3D-fähigen Sälen „Rot" und IMAX „Violett" – bitte einen anderen Saal wählen.', '3D films only run in the 3D-capable auditoriums “Red” and IMAX “Violet” – please choose another auditorium.');
                }
                if ((string)($saalZeile['type'] ?? '') === 'lounge' && $idSpecialWert === null) {
                    $fehler[] = __t('Die Luxus-Lounges (Gold/Platin) sind Special-Veranstaltungen vorbehalten – bitte ein Special/Deal zuordnen.', 'The luxury lounges (Gold/Platinum) are reserved for special events – please assign a special/deal.');
                }
            }
        }
        // Konflikt: gleicher Saal, gleiche Datum+Uhrzeit?
        if (!$fehler) {
            $stmt = pdo()->prepare(
                'SELECT COUNT(*) AS n FROM screenings WHERE hall_id = ? AND date = ? AND screening_time = ?'
            );
            $stmt->execute([$idSaal, $datum, $uhrzeit]);
            if ((int)($stmt->fetch(PDO::FETCH_ASSOC) ?: null)['n'] > 0) {
                $fehler[] = __t('Konflikt: Dieser Saal hat zur gewählten Zeit bereits eine Vorstellung.', 'Conflict: this auditorium already has a screening at the selected time.');
            }
        }
        if (!$fehler) {
            $stmt = pdo()->prepare(
                'INSERT INTO screenings (date, screening_time, hall_id, film_id, special_id)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$datum, $uhrzeit, $idSaal, $idFilm, $idSpecialWert]);
            audit(
                'vorstellung_angelegt',
                '#' . (int)pdo()->lastInsertId(),
                "$datum $uhrzeit, Film #$idFilm, Saal #$idSaal"
                . ($idSpecialWert !== null ? ", Special #$idSpecialWert" : '')
            );
            $erfolg[] = __t('Vorstellung wurde im Kinoplan angelegt.', 'Screening created in the cinema schedule.');
        }
    }

    if ($aktion === 'loeschen') {
        $id = (int)($_POST['id_auffuehrung'] ?? 0);
        // Delete only when no reservation is attached (FK would otherwise block).
        $stmt = pdo()->prepare('SELECT COUNT(*) AS n FROM reservations WHERE screening_id = ?');
        $stmt->execute([$id]);
        if ((int)($stmt->fetch(PDO::FETCH_ASSOC) ?: null)['n'] > 0) {
            $fehler[] = __t('Diese Vorstellung hat Reservierungen und kann nicht gelöscht werden.', 'This screening has reservations and cannot be deleted.');
        } else {
            $stmt = pdo()->prepare('DELETE FROM screenings WHERE screening_id = ?');
            $stmt->execute([$id]);
            audit('vorstellung_geloescht', '#' . $id);
            $erfolg[] = __t('Vorstellung gelöscht.', 'Screening deleted.');
        }
    }

    // Rev. 58: inline edit mode — update Uhrzeit, Saal and Special of one screening.
    if ($aktion === 'bearbeiten') {
        $id = (int)($_POST['id_auffuehrung'] ?? 0);
        $uhrzeit = (string)($_POST['uhrzeit'] ?? '');
        $idSaal = (int)($_POST['id_saal'] ?? 0);
        $idSpecial = (int)($_POST['id_special'] ?? 0);
        $u = DateTime::createFromFormat('H:i', $uhrzeit);
        if ($id <= 0 || $u === false || $idSaal <= 0) {
            $fehler[] = __t('Ungültige Eingaben für die Bearbeitung.', 'Invalid edit input.');
        } else {
            $stmt = pdo()->prepare('SELECT date FROM screenings WHERE screening_id = ?');
            $stmt->execute([$id]);
            $aktuell = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            $saalOk = false;
            foreach ($saete as $s) {
                if ((int)$s['hall_id'] === $idSaal) {
                    $saalOk = true;
                    break;
                }
            }
            $idSpecialWert = null;
            if ($idSpecial > 0) {
                foreach ($specials as $sp) {
                    if ((int)$sp['id'] === $idSpecial) {
                        $idSpecialWert = $idSpecial;
                        break;
                    }
                }
                if ($idSpecialWert === null) {
                    $fehler[] = __t('Ungültige Special-Auswahl.', 'Invalid special selection.');
                }
            }
            if ($aktuell === null) {
                $fehler[] = __t('Vorstellung nicht gefunden.', 'Screening not found.');
            } elseif (!$saalOk) {
                $fehler[] = __t('Ungültiger Saal.', 'Invalid auditorium.');
            }
            if (!$fehler) {
                $stmt = pdo()->prepare(
                    'SELECT COUNT(*) AS n FROM screenings
                     WHERE hall_id = ? AND date = ? AND screening_time = ? AND screening_id <> ?'
                );
                $stmt->execute([$idSaal, (string)$aktuell['date'], $uhrzeit, $id]);
                if ((int)($stmt->fetch(PDO::FETCH_ASSOC) ?: null)['n'] > 0) {
                    $fehler[] = __t(
                        'Konflikt: Dieser Saal hat zur gewählten Zeit bereits eine Vorstellung.',
                        'Conflict: this auditorium already has a screening at the selected time.'
                    );
                }
            }
            if (!$fehler) {
                $stmt = pdo()->prepare(
                    'UPDATE screenings SET screening_time = ?, hall_id = ?, special_id = ? WHERE screening_id = ?'
                );
                $stmt->execute([$uhrzeit, $idSaal, $idSpecialWert, $id]);
                audit('vorstellung_geaendert', '#' . $id, "Uhrzeit $uhrzeit, Saal #$idSaal");
                $erfolg[] = __t('Vorstellung aktualisiert.', 'Screening updated.');
            }
        }
    }

    // Rev. 97: "Generate 1-Year Schedule" — 365 days across ALL halls, mixing
    // active + archive films, conflict-free and idempotent.
    if ($aktion === 'generate_1year') {
        require_once __DIR__ . '/../includes/schedule_generator.php';
        try {
            $stats = schedule_1year_generieren(['tage' => 365]);
            $erfolg[] = __t('1-Jahres-Spielplan erzeugt: ', '1-year schedule generated: ')
                . (int)$stats['angelegt'] . ' ' . __t('Vorstellungen', 'screenings')
                . ' · ' . (int)$stats['uebersprungen'] . ' ' . __t('Saal-Tage übersprungen', 'hall-days skipped');
            audit('spielplan_1jahr_generiert', 'screenings', (int)$stats['angelegt'] . ' Vorstellungen');
        } catch (Throwable $ex) {
            $fehler[] = __t('Spielplan-Generierung fehlgeschlagen: ', 'Schedule generation failed: ')
                . $ex->getMessage();
        }
    }

    // Rev. 58: every successful schedule write invalidates the schedule cache
    // (Kinoplan list AND Zeitplan Gantt share the tag `schedule`).
    if ($erfolg !== []) {
        query_cache_invalidieren('schedule');
    }
}

// Rev. 58: cached reads (tag `schedule`, TTL 60 s) — writes above invalidate.
// Rev. 81: the sort state is part of the cache key (different order = different entry).
$filterKey = md5(json_encode([$filterSaal, $filterFilm, date('Y-m-d'), $sortBy, $sortDir]));
$plan = query_cache_holen(
    'schedule:list:' . $filterKey,
    60,
    static function () use ($filterSaal, $filterFilm, $orderSql): array {
        $wo = [];
        $p = [];
        if ($filterSaal !== []) {
            $wo[] = 'a.hall_id IN (' . implode(',', array_fill(0, count($filterSaal), '?')) . ')';
            $p = array_merge($p, $filterSaal);
        }
        if ($filterFilm > 0) {
            $wo[] = 'a.film_id = ?';
            $p[] = $filterFilm;
        }
        $stmt = pdo()->prepare(
            'SELECT a.screening_id, a.date, a.screening_time, a.hall_id, a.film_id, a.special_id,
                    s.name AS SaalName, f.title, sp.name AS SpecialName
             FROM screenings a
             LEFT JOIN halls s ON s.hall_id = a.hall_id
             LEFT JOIN films f ON f.film_id = a.film_id
             LEFT JOIN specials sp ON sp.id = a.special_id'
            . ($wo !== [] ? ' WHERE ' . implode(' AND ', $wo) : '')
            . ' ORDER BY ' . $orderSql . ' LIMIT 200'
        );
        $stmt->execute($p);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
);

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
    $dauer = $laufzeitMinuten((string)$v['duration']) + 15;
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
