<?php

/**
 * Rev. 63: Group booking / split-pay service (S9, Feature 3).
 *
 * Shared by app/api/v2.php and the member-center controller. Seat blocks
 * reuse the existing pessimistic hold (includes/seats_lock.php, 5-minute TTL)
 * and persist the chosen seats in GruppenSitz. State machine:
 *   offen → reserviert (Seats geblockt) → bezahlt (alle Anteile bezahlt)
 *   offen/reserviert → storniert (manual/admin follow-up)
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/seats_lock.php';

/** Generate a unique group code GRP-XXXXXX (retries on collision). */
function gruppe_code_erzeugen(): string
{
    $stmt = pdo()->prepare('SELECT COUNT(*) FROM GruppenBuchung WHERE Code = ?');
    for ($i = 0; $i < 8; $i++) {
        $code = 'GRP-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt->execute([$code]);
        if ((int)$stmt->fetchColumn() === 0) {
            return $code;
        }
    }
    return 'GRP-' . strtoupper(bin2hex(random_bytes(4)));
}

/** Create a group booking for a screening (creator joins, open slots invited). */
function gruppe_erstellen(int $benutzerId, int $auffuehrungId, int $anzahl, string $titel = ''): array
{
    $max = (int)konfiguration('gruppe_max_teilnehmer', '8');
    if ($anzahl < 2 || $anzahl > $max) {
        return ['ok' => false, 'msg' => 'Teilnehmerzahl muss zwischen 2 und ' . $max . ' liegen.'];
    }
    $stmt = pdo()->prepare(
        'SELECT a.ID_Auffuehrung, f.Preis, f.Titel
           FROM Auffuehrung a JOIN Film f ON f.ID_Film = a.ID_Film
          WHERE a.ID_Auffuehrung = ?'
    );
    $stmt->execute([$auffuehrungId]);
    $vo = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($vo === false) {
        return ['ok' => false, 'msg' => 'Vorstellung nicht gefunden.'];
    }
    $anteil = (float)$vo['Preis'];
    $gesamt = round($anteil * $anzahl, 2);
    $titel = mb_substr(trim($titel), 0, 120);
    if ($titel === '') {
        $titel = 'Gruppenkino: ' . (string)$vo['Titel'];
    }
    $stmt = pdo()->prepare('SELECT Name, Email FROM Benutzer WHERE ID_Benutzer = ?');
    $stmt->execute([$benutzerId]);
    $wer = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['Name' => 'Mitglied', 'Email' => null];
    $code = gruppe_code_erzeugen();
    try {
        pdo()->beginTransaction();
        pdo()->prepare(
            'INSERT INTO GruppenBuchung (ID_Ersteller, ID_Auffuehrung, Code, Titel, Status,
                                         GesamtBetrag)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$benutzerId, $auffuehrungId, $code, $titel, 'offen', $gesamt]);
        $gruppId = (int)pdo()->lastInsertId();
        $insTeil = pdo()->prepare(
            'INSERT INTO GruppenTeilnehmer (ID_Gruppe, ID_Benutzer, Name, Email, Anteil,
                                            Status, BeigetretenAm)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insTeil->execute([
            $gruppId, $benutzerId, (string)$wer['Name'], $wer['Email'],
            $anteil, 'beigetreten', date('Y-m-d H:i:s'),
        ]);
        for ($i = 1; $i < $anzahl; $i++) {
            $insTeil->execute([$gruppId, null, 'Offener Platz', null, $anteil, 'eingeladen', null]);
        }
        pdo()->commit();
    } catch (PDOException) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        return ['ok' => false, 'msg' => 'Gruppenbuchung konnte nicht angelegt werden.'];
    }
    audit('gruppe_erstellt', $code, $titel);
    return ['ok' => true, 'msg' => 'Gruppenbuchung erstellt.', 'code' => $code,
            'anteil' => $anteil, 'gesamt' => $gesamt];
}

/** Group details: booking row + participants + seat block (null when unknown). */
function gruppe_details(string $code): ?array
{
    $code = strtoupper(trim($code));
    $stmt = pdo()->prepare(
        'SELECT g.ID_Gruppe, g.ID_Ersteller, g.ID_Auffuehrung, g.Code, g.Titel,
                g.Status, g.GesamtBetrag, g.ErstelltAm,
                a.Datum, a.Uhrzeit, s.Name AS SaalName, f.Titel AS FilmTitel
           FROM GruppenBuchung g
           JOIN Auffuehrung a ON a.ID_Auffuehrung = g.ID_Auffuehrung
           LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
           LEFT JOIN Film f ON f.ID_Film = a.ID_Film
          WHERE g.Code = ?'
    );
    $stmt->execute([$code]);
    $gruppe = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($gruppe === false) {
        return null;
    }
    $stmt = pdo()->prepare(
        'SELECT ID_Teilnehmer, ID_Benutzer, Name, Anteil, Status, BeigetretenAm, BezahltAm
           FROM GruppenTeilnehmer WHERE ID_Gruppe = ? ORDER BY ID_Teilnehmer'
    );
    $stmt->execute([(int)$gruppe['ID_Gruppe']]);
    $teilnehmer = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = pdo()->prepare(
        'SELECT Reihe, Spalte FROM GruppenSitz WHERE ID_Gruppe = ? ORDER BY Reihe, Spalte'
    );
    $stmt->execute([(int)$gruppe['ID_Gruppe']]);
    $sitze = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $bezahlt = 0;
    foreach ($teilnehmer as $t) {
        if ((string)$t['Status'] === 'bezahlt') {
            $bezahlt++;
        }
    }
    $gesamt = count($teilnehmer);
    return [
        'gruppe'      => $gruppe,
        'teilnehmer'  => $teilnehmer,
        'sitze'       => $sitze,
        'anzahl'      => $gesamt,
        'bezahlt'     => $bezahlt,
        'aller_bezahlt' => $gesamt > 0 && $bezahlt >= $gesamt,
        'offen_betrag'  => round((float)$gruppe['GesamtBetrag'] / max(1, $gesamt)
            * ($gesamt - $bezahlt), 2),
    ];
}

/** Join a group booking (replaces one open placeholder slot). */
function gruppe_beitreten(int $benutzerId, string $code): array
{
    $d = gruppe_details($code);
    if ($d === null) {
        return ['ok' => false, 'msg' => 'Gruppe nicht gefunden.'];
    }
    $gruppe = $d['gruppe'];
    if (in_array((string)$gruppe['Status'], ['storniert', 'bezahlt'], true)) {
        return ['ok' => false, 'msg' => 'Dieser Gruppe kann nicht mehr beigetreten werden.'];
    }
    $gruppId = (int)$gruppe['ID_Gruppe'];
    $stmt = pdo()->prepare(
        'SELECT COUNT(*) FROM GruppenTeilnehmer WHERE ID_Gruppe = ? AND ID_Benutzer = ?'
    );
    $stmt->execute([$gruppId, $benutzerId]);
    if ((int)$stmt->fetchColumn() > 0) {
        return ['ok' => false, 'msg' => 'Du bist bereits Teilnehmer dieser Gruppe.'];
    }
    $stmt = pdo()->prepare(
        'SELECT ID_Teilnehmer FROM GruppenTeilnehmer
          WHERE ID_Gruppe = ? AND Status = ? AND ID_Benutzer IS NULL
          ORDER BY ID_Teilnehmer LIMIT 1'
    );
    $stmt->execute([$gruppId, 'eingeladen']);
    $platzId = $stmt->fetchColumn();
    if ($platzId === false) {
        return ['ok' => false, 'msg' => 'Die Gruppe ist voll.'];
    }
    $stmt = pdo()->prepare('SELECT Name FROM Benutzer WHERE ID_Benutzer = ?');
    $stmt->execute([$benutzerId]);
    $name = (string)($stmt->fetchColumn() ?: 'Mitglied');
    pdo()->prepare(
        'UPDATE GruppenTeilnehmer SET ID_Benutzer = ?, Name = ?, Status = ?, BeigetretenAm = ?
          WHERE ID_Teilnehmer = ?'
    )->execute([$benutzerId, $name, 'beigetreten', date('Y-m-d H:i:s'), (int)$platzId]);
    audit('gruppe_beigetreten', strtoupper(trim($code)), 'Teilnehmer #' . $benutzerId);
    return ['ok' => true, 'msg' => 'Gruppe beigetreten.', 'code' => $gruppe['Code']];
}

/**
 * Reserve a seat block for the group (creator only). Reuses the 5-minute
 * pessimistic hold (seats_lock.php) and persists the block in GruppenSitz;
 * status offen → reserviert. Idempotent when already reserved.
 */
function gruppe_sitze_reservieren(int $benutzerId, string $code): array
{
    $d = gruppe_details($code);
    if ($d === null) {
        return ['ok' => false, 'msg' => 'Gruppe nicht gefunden.'];
    }
    $gruppe = $d['gruppe'];
    if ((int)$gruppe['ID_Ersteller'] !== $benutzerId) {
        return ['ok' => false, 'msg' => 'Nur der Ersteller kann Sitze reservieren.'];
    }
    if ((string)$gruppe['Status'] === 'storniert') {
        return ['ok' => false, 'msg' => 'Die Gruppe wurde storniert.'];
    }
    if ($d['sitze'] !== []) {
        return ['ok' => true, 'msg' => 'Sitze sind bereits reserviert.', 'sitze' => $d['sitze']];
    }
    $gruppId = (int)$gruppe['ID_Gruppe'];
    $voId = (int)$gruppe['ID_Auffuehrung'];
    $anzahl = max(1, (int)$d['anzahl']);
    $stmt = pdo()->prepare('SELECT ID_Saal FROM Auffuehrung WHERE ID_Auffuehrung = ?');
    $stmt->execute([$voId]);
    $saalId = (int)$stmt->fetchColumn();
    // Occupied = booked seats + active holds + all group blocks of this screening.
    $belegt = [];
    $stmt = pdo()->prepare('SELECT Reihe, Spalte FROM Res_beinh_Platz WHERE ID_Auffuehrung = ?');
    $stmt->execute([$voId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
        $belegt[(int)$z['Reihe'] . '-' . (int)$z['Spalte']] = true;
    }
    foreach (array_keys(gesperrte_sitze_holen($voId)) as $schluessel) {
        $belegt[(string)$schluessel] = true;
    }
    $stmt = pdo()->prepare('SELECT Reihe, Spalte FROM GruppenSitz WHERE ID_Auffuehrung = ?');
    $stmt->execute([$voId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
        $belegt[(int)$z['Reihe'] . '-' . (int)$z['Spalte']] = true;
    }
    $stmt = pdo()->prepare('SELECT Reihe, Spalte FROM Platz WHERE ID_Saal = ? ORDER BY Reihe, Spalte');
    $stmt->execute([$saalId]);
    $frei = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $schluessel = (int)$p['Reihe'] . '-' . (int)$p['Spalte'];
        if (!isset($belegt[$schluessel])) {
            $frei[] = $schluessel;
        }
        if (count($frei) >= $anzahl) {
            break;
        }
    }
    if (count($frei) < $anzahl) {
        return ['ok' => false, 'msg' => 'Nicht genug freie Sitze im Saal.'];
    }
    $sperre = sitz_sperren($voId, $frei, $benutzerId);
    if ($sperre['already_locked'] !== []) {
        sitz_entsperren($voId, $sperre['locked']);
        return ['ok' => false, 'msg' => 'Sitze wurden gerade belegt – bitte erneut versuchen.'];
    }
    $sitze = [];
    $insSitz = pdo()->prepare(
        'INSERT IGNORE INTO GruppenSitz (ID_Gruppe, ID_Auffuehrung, Reihe, Spalte) VALUES (?, ?, ?, ?)'
    );
    foreach ($frei as $schluessel) {
        [$r, $c] = array_map('intval', explode('-', $schluessel));
        $insSitz->execute([$gruppId, $voId, $r, $c]);
        $sitze[] = ['Reihe' => $r, 'Spalte' => $c];
    }
    // Rev. 63: the block is permanent via GruppenSitz now (gruppen_blockierte_sitze())
    // -> release the temporary 5-minute hold so the seats show as booked, not held.
    sitz_entsperren($voId, $frei);
    pdo()->prepare(
        'UPDATE GruppenBuchung SET Status = ? WHERE ID_Gruppe = ? AND Status = ?'
    )->execute(['reserviert', $gruppId, 'offen']);
    audit('gruppe_sitze_reserviert', (string)$gruppe['Code'], count($sitze) . ' Sitze');
    return ['ok' => true, 'msg' => 'Sitze reserviert.', 'sitze' => $sitze];
}

/** Pay own share (simulated split-pay; flips group to bezahlt when complete). */
function gruppe_anteil_zahlen(int $benutzerId, string $code): array
{
    $d = gruppe_details($code);
    if ($d === null) {
        return ['ok' => false, 'msg' => 'Gruppe nicht gefunden.'];
    }
    if ((string)$d['gruppe']['Status'] === 'storniert') {
        return ['ok' => false, 'msg' => 'Die Gruppe wurde storniert.'];
    }
    $gruppId = (int)$d['gruppe']['ID_Gruppe'];
    $stmt = pdo()->prepare(
        'SELECT ID_Teilnehmer, Status, Anteil FROM GruppenTeilnehmer
          WHERE ID_Gruppe = ? AND ID_Benutzer = ?'
    );
    $stmt->execute([$gruppId, $benutzerId]);
    $teil = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($teil === false) {
        return ['ok' => false, 'msg' => 'Du bist nicht Teilnehmer dieser Gruppe.'];
    }
    if ((string)$teil['Status'] === 'bezahlt') {
        return ['ok' => true, 'msg' => 'Anteil ist bereits bezahlt.',
                'aller_bezahlt' => $d['aller_bezahlt']];
    }
    pdo()->prepare(
        'UPDATE GruppenTeilnehmer SET Status = ?, BezahltAm = ? WHERE ID_Teilnehmer = ?'
    )->execute(['bezahlt', date('Y-m-d H:i:s'), (int)$teil['ID_Teilnehmer']]);
    // Rev. 63 (open question 2): record the simulated share payment in the
    // Zahlung ledger (offline/simulation) so accounting sees the split-pay rows.
    try {
        pdo()->prepare(
            'INSERT INTO Zahlung (ID_Reservierung, Anbieter, Modus, TransaktionId, Betrag,
                                  Waehrung, Status, Grund)
             VALUES (NULL, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            'offline', 'simulation',
            $d['gruppe']['Code'] . '-T' . (int)$teil['ID_Teilnehmer'],
            (float)($teil['Anteil'] ?? 0), 'EUR', 'bestätigt',
            'Gruppenkino ' . $d['gruppe']['Code'] . ' – Anteil (Simulation)',
        ]);
    } catch (PDOException) {
        // Zahlung ledger optional (table missing) – split-pay still succeeds.
    }
    $d2 = gruppe_details($code);
    if ($d2 !== null && $d2['aller_bezahlt']) {
        pdo()->prepare(
            'UPDATE GruppenBuchung SET Status = ? WHERE ID_Gruppe = ? AND Status <> ?'
        )->execute(['bezahlt', $gruppId, 'storniert']);
    }
    audit('gruppe_anteil_bezahlt', (string)$d['gruppe']['Code'], 'Anteil simuliert beglichen');
    return [
        'ok' => true,
        'msg' => 'Anteil bezahlt (Simulation).',
        'aller_bezahlt' => (bool)($d2['aller_bezahlt'] ?? false),
    ];
}

/**
 * Seats blocked by active group bookings of a screening ("R-S" => true).
 * Used by the public seat map (controllers/seats.php) and the POS seat map
 * (controllers/admin_pos.php) so group blocks stay occupied until the group
 * is cancelled. Includes groups with status reserviert/bezahlt.
 * @return array<string,true>
 */
function gruppen_blockierte_sitze(int $auffuehrungId): array
{
    try {
        $stmt = pdo()->prepare(
            'SELECT gs.Reihe, gs.Spalte
               FROM GruppenSitz gs
               JOIN GruppenBuchung g ON g.ID_Gruppe = gs.ID_Gruppe
              WHERE gs.ID_Auffuehrung = ? AND g.Status IN (?, ?)'
        );
        $stmt->execute([$auffuehrungId, 'reserviert', 'bezahlt']);
        $blockiert = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
            $blockiert[(int)$z['Reihe'] . '-' . (int)$z['Spalte']] = true;
        }
        return $blockiert;
    } catch (PDOException) {
        return [];
    }
}


