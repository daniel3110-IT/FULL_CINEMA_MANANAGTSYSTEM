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
    $laenge = max(1, (int)($auffuehrung['Laenge'] ?? 0));
    $trailer = 15;
    if ($elapsedMin < $trailer) {
        return 'Trailer';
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
    if ($row === null || empty($row['GueltigBis'])) {
        return 'none';
    }
    $bis = strtotime((string)$row['GueltigBis']);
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
            'SELECT s.ID_Saal, s.Name, s.Typ, COUNT(p.Reihe) AS plaetze
               FROM Saal s
               LEFT JOIN Platz p ON p.ID_Saal = s.ID_Saal
              GROUP BY s.ID_Saal, s.Name, s.Typ
              ORDER BY s.ID_Saal'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    $jetzt = date('Y-m-d H:i:s');
    foreach ($hallen as $i => $saal) {
        $idSaal = (int)($saal['ID_Saal'] ?? 0);
        $hallen[$i]['film'] = '';
        $hallen[$i]['beginn'] = '';
        $hallen[$i]['timecode'] = '';
        $hallen[$i]['state'] = 'Standby';
        $hallen[$i]['sold'] = 0;
        $hallen[$i]['scanned'] = 0;
        try {
            $stmt = pdo()->prepare(
                'SELECT a.ID_Auffuehrung, a.Beginn, f.Titel, f.Laenge
                   FROM Auffuehrung a JOIN Film f ON f.ID_Film = a.ID_Film
                  WHERE a.ID_Saal = ? AND a.Beginn BETWEEN ? AND ?
                  ORDER BY a.Beginn LIMIT 1'
            );
            $stmt->execute([$idSaal, date('Y-m-d H:i:s', time() - 14400), $jetzt]);
            $vorstellung = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($vorstellung) {
                $beginn = (int)strtotime((string)$vorstellung['Beginn']);
                $elapsed = (int)floor((time() - $beginn) / 60);
                $hallen[$i]['film'] = (string)$vorstellung['Titel'];
                $hallen[$i]['beginn'] = substr((string)$vorstellung['Beginn'], 11, 5);
                $hallen[$i]['timecode'] = $elapsed . ' / ' . (int)$vorstellung['Laenge'] . ' min';
                $hallen[$i]['state'] = hall_state_derive($vorstellung, $elapsed);
                $stmt2 = pdo()->prepare(
                    'SELECT COUNT(*) AS gesamt,
                            SUM(CASE WHEN Status = ? THEN 1 ELSE 0 END) AS gescannt
                       FROM Reservierung WHERE ID_Auffuehrung = ?'
                );
                $stmt2->execute(['gescannt', (int)$vorstellung['ID_Auffuehrung']]);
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
            'SELECT k.ID_KDM, k.GueltigBis, f.Titel, s.Name AS SaalName
               FROM KDM k
               LEFT JOIN Film f ON f.ID_Film = k.ID_Film
               LEFT JOIN Saal s ON s.ID_Saal = k.ID_Saal
              ORDER BY k.GueltigBis ASC LIMIT 50'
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
            'SELECT s.ID_Sensor, s.ID_Saal, s.Temperatur, s.Co2, s.Luftfeuchte, s.Zeit,
                    sa.Name AS SaalName
               FROM SaalSensor s
               LEFT JOIN Saal sa ON sa.ID_Saal = s.ID_Saal
              WHERE s.ID_Sensor IN (
                    SELECT MAX(ID_Sensor) FROM SaalSensor GROUP BY ID_Saal
              )
              ORDER BY s.ID_Saal'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return [];
    }
    foreach ($rows as $i => $row) {
        $rows[$i]['co2_ampel'] = co2_level(
            $row['Co2'] !== null ? (int)$row['Co2'] : null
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
            'SELECT u.ID_Uebergabe, u.Zeit, u.Inhalt, u.Schicht, b.Name AS BenutzerName
               FROM BetriebsUebergabe u
               LEFT JOIN Benutzer b ON b.ID_Benutzer = u.ID_Benutzer
              ORDER BY u.Zeit DESC LIMIT ' . max(1, min(100, $limit))
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}

/**
 * Simulator matrix rows from dev_and_test/tools_dev/stack_registry.json.
 *
 * @return list<array<string,string>>
 */
function cinema_control_sim_matrix(): array
{
    $pfad = __DIR__ . '/../../dev_and_test/tools_dev/stack_registry.json';
    if (!is_file($pfad) || !is_readable($pfad)) {
        return [];
    }
    $json = json_decode((string)file_get_contents($pfad), true);
    if (!is_array($json) || !is_array($json['services'] ?? null)) {
        return [];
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
            'name'  => $id,
            'group' => (string)($svc['group'] ?? 'tools'),
            'port'  => $port,
            'url'   => $port !== '' ? 'http://127.0.0.1:' . $port . '/state' : '',
        ];
    }
    return $rows;
}
