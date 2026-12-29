<?php

/**
 * Cinema Control Center helpers (Rev. 71, Slice S5).
 *
 * Server-side truth for the Live Operations tab
 * (SPEC_cinema_control_center.md §4): hall-state derivation, KDM traffic
 * lights, HVAC/CO₂ readings, the shift handover logbook and the simulator
 * matrix rows read from stack_registry.json (single source of truth).
 * Every helper degrades gracefully when optional tables are missing.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Derive the hall run state from a screening row + elapsed minutes. */
function hall_state_derive(array $auffuehrung, int $elapsedMin): string
{
    if ($elapsedMin < 0) {
        return 'Preset';
    }
    $laenge = max(1, (int)($auffuehrung['duration'] ?? 0));
    $trailer = 15;
    if ($elapsedMin < $trailer) {
        return 'trailer_url';
    }
    if ($elapsedMin < $trailer + $laenge - 10) {
        return 'Feature';
    }
    if ($elapsedMin < $trailer + $laenge) {
        return 'Credits';
    }
    return 'Cleaning';
}

/** KDM validity traffic light: green >14d, amber ≤14d, red expired/≤2d, none. */
function kdm_status(?array $row): string
{
    if ($row === null || empty($row['valid_until'])) {
        return 'none';
    }
    $bis = strtotime((string)$row['valid_until']);
    if ($bis === false) {
        return 'none';
    }
    $tage = ($bis - time()) / 86400.0;
    if ($tage <= 2) {
        return 'red';
    }
    if ($tage <= 14) {
        return 'amber';
    }
    return 'green';
}

/** CO₂ threshold class: <800 green, <1400 amber, ≥1400 red. */
function co2_level(?int $ppm): string
{
    if ($ppm === null) {
        return 'none';
    }
    if ($ppm < 800) {
        return 'green';
    }
    return $ppm < 1400 ? 'amber' : 'red';
}

/**
 * Hall tiles: Saal + current screening + derived state + attendance.
 *
 * @return list<array<string,mixed>>
 */
function cinema_control_halls(): array
{
    try {
        $hallen = pdo()->query(
            'SELECT s.hall_id, s.name, s.type, COUNT(p.seat_row) AS plaetze
               FROM halls s
               LEFT JOIN seats p ON p.hall_id = s.hall_id
              GROUP BY s.hall_id, s.name, s.type
              ORDER BY s.hall_id'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    $jetzt = date('Y-m-d H:i:s');
    foreach ($hallen as $i => $saal) {
        $idSaal = (int)($saal['hall_id'] ?? 0);
        $hallen[$i]['film'] = '';
        $hallen[$i]['beginn'] = '';
        $hallen[$i]['timecode'] = '';
        $hallen[$i]['state'] = 'Standby';
        $hallen[$i]['sold'] = 0;
        $hallen[$i]['scanned'] = 0;
        try {
            $stmt = pdo()->prepare(
                'SELECT a.screening_id, a.start_time, f.title, f.duration
                   FROM screenings a JOIN films f ON f.film_id = a.film_id
                  WHERE a.hall_id = ? AND a.start_time BETWEEN ? AND ?
                  ORDER BY a.start_time LIMIT 1'
            );
            $stmt->execute([$idSaal, date('Y-m-d H:i:s', time() - 14400), $jetzt]);
            $vorstellung = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($vorstellung) {
                $beginn = (int)strtotime((string)$vorstellung['start_time']);
                $elapsed = (int)floor((time() - $beginn) / 60);
                $hallen[$i]['film'] = (string)$vorstellung['title'];
                $hallen[$i]['beginn'] = substr((string)$vorstellung['start_time'], 11, 5);
                $hallen[$i]['timecode'] = $elapsed . ' / ' . (int)$vorstellung['duration'] . ' min';
                $hallen[$i]['state'] = hall_state_derive($vorstellung, $elapsed);
                $stmt2 = pdo()->prepare(
                    'SELECT COUNT(*) AS gesamt,
                            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS gescannt
                       FROM reservations WHERE screening_id = ?'
                );
                $stmt2->execute(['gescannt', (int)$vorstellung['screening_id']]);
                $zaehler = $stmt2->fetch(PDO::FETCH_ASSOC) ?: [];
                $hallen[$i]['sold'] = (int)($zaehler['gesamt'] ?? 0);
                $hallen[$i]['scanned'] = (int)($zaehler['gescannt'] ?? 0);
            }
        } catch (Throwable) {
            // optional tables missing → standby tile only
        }
    }
    return $hallen;
}

/**
 * KDM rows with traffic-light status (film/hall/validity).
 *
 * @return list<array<string,mixed>>
 */
function cinema_control_kdm(): array
{
    try {
        $rows = pdo()->query(
            'SELECT k.id, k.valid_until, f.title, s.name AS SaalName
               FROM kdm_keys k
               LEFT JOIN films f ON f.film_id = k.film_id
               LEFT JOIN halls s ON s.hall_id = k.hall_id
              ORDER BY k.valid_until ASC LIMIT 50'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    foreach ($rows as $i => $row) {
        $rows[$i]['ampel'] = kdm_status($row);
    }
    return $rows;
}

/**
 * Latest climate reading per hall (SaalSensor).
 *
 * @return list<array<string,mixed>>
 */
function cinema_control_hvac(): array
{
    try {
        $rows = pdo()->query(
            'SELECT s.id, s.hall_id, s.temperature, s.co2, s.humidity, s.created_at,
                    sa.name AS SaalName
               FROM hall_sensors s
               LEFT JOIN halls sa ON sa.hall_id = s.hall_id
              WHERE s.id IN (
                    SELECT MAX(id) FROM hall_sensors GROUP BY hall_id
              )
              ORDER BY s.hall_id'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    foreach ($rows as $i => $row) {
        $rows[$i]['co2_ampel'] = co2_level(
            $row['co2'] !== null ? (int)$row['co2'] : null
        );
    }
    return $rows;
}

/**
 * Shift handover logbook (BetriebsUebergabe), newest first.
 *
 * @return list<array<string,mixed>>
 */
function cinema_control_handover(int $limit = 20): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT u.id, u.created_at, u.content, u.shifts, b.name AS BenutzerName
               FROM shift_handovers u
               LEFT JOIN members b ON b.member_id = u.member_id
              ORDER BY u.created_at DESC LIMIT ' . max(1, min(100, $limit))
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/**
 * Simulator matrix rows — Rev. 106d: primary source is the ContainerControl
 * registry v2 (dev_and_test/cinema_containercontrol_py/container_registry.json
 * — the same data as the ContainerControl GUI: 36 simulation & test targets).
 * Rev. 106e (client order): the Matrix/Talk chat containers were REMOVED from
 * this matrix — only simulation & test targets (group "simulation") remain.
 *
 * Inside the app containers the registry is mounted read-only at
 * /etc/cinehaus/container_registry.json; a host LAMP install reads the repo
 * path directly. Legacy fallback (Rev. 71): tools_dev/stack_registry.json.
 *
 * @return list<array<string,string>>
 */
function cinema_control_sim_matrix(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $pfade = [
        '/etc/cinehaus/container_registry.json',
        __DIR__ . '/../../dev_and_test/cinema_containercontrol_py/container_registry.json',
        // Fallback snapshot in the bind-mounted app dir — effective immediately
        // (no container recreate needed).
        __DIR__ . '/../cache/container_registry.json',
    ];
    foreach ($pfade as $pfad) {
        if (!is_file($pfad) || !is_readable($pfad)) {
            continue;
        }
        $json = json_decode((string)file_get_contents($pfad), true);
        if (!is_array($json) || !is_array($json['services'] ?? null)) {
            continue;
        }
        $rows = [];
        foreach ($json['services'] as $svc) {
            $id = (string)($svc['id'] ?? '');
            $gruppe = (string)($svc['group'] ?? '');
            // Rev. 106e: ONLY simulation & test containers (no Matrix/Talk).
            $istSim = $gruppe === 'simulation' || str_starts_with($id, 'sim-');
            if (!$istSim) {
                continue;
            }
            $name = trim((string)($svc['container_name'] ?? ''));
            if ($name === '') {
                $name = $id;
            }
            if ($name === '') {
                continue;
            }
            $endpoint = (string)($svc['endpoint'] ?? '');
            $port = '';
            if (preg_match('/localhost:(\d+)/', $endpoint, $m) === 1) {
                $port = $m[1];
            }
            $rows[] = [
                'id'    => $id,
                'name'  => $name,
                'label' => (string)($svc['label'] ?? $name),
                'group' => (string)($svc['subgroup'] ?? ($gruppe !== '' ? $gruppe : 'sim')),
                'port'  => $port,
                'url'   => $port !== '' ? 'http://127.0.0.1:' . $port . '/state' : '',
                // Rev. 112: bundle functions (one container serves several functions).
                'functions' => is_array($svc['functions'] ?? null) ? $svc['functions'] : [],
            ];
        }
        if ($rows !== []) {
            return $cache = $rows;
        }
    }

    // --- Legacy fallback (Rev. 71): tools_dev/stack_registry.json -----------
    $pfad = __DIR__ . '/../../dev_and_test/tools_dev/stack_registry.json';
    if (!is_file($pfad) || !is_readable($pfad)) {
        return $cache = [];
    }
    $json = json_decode((string)file_get_contents($pfad), true);
    if (!is_array($json) || !is_array($json['services'] ?? null)) {
        return $cache = [];
    }
    $rows = [];
    foreach ($json['services'] as $svc) {
        $id = (string)($svc['id'] ?? '');
        if (!str_starts_with($id, 'sim-')) {
            continue;
        }
        $endpoint = (string)($svc['endpoint'] ?? '');
        $port = '';
        if (preg_match('/localhost:(\d+)/', $endpoint, $m) === 1) {
            $port = $m[1];
        }
        $rows[] = [
            'id'    => $id,
            'name'  => $id,
            'label' => (string)($svc['label'] ?? $id),
            'group' => (string)($svc['group'] ?? 'tools'),
            'port'  => $port,
            'url'   => $port !== '' ? 'http://127.0.0.1:' . $port . '/state' : '',
        ];
    }
    return $cache = $rows;
}
