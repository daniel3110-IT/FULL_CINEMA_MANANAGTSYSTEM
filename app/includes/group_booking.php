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
    $stmt = pdo()->prepare('SELECT COUNT(*) FROM group_bookings WHERE code = ?');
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
        'SELECT a.screening_id, f.price, f.title
           FROM screenings a JOIN films f ON f.film_id = a.film_id
          WHERE a.screening_id = ?'
    );
    $stmt->execute([$auffuehrungId]);
    $vo = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($vo === false) {
        return ['ok' => false, 'msg' => 'Vorstellung nicht gefunden.'];
    }
    $anteil = (float)$vo['price'];
    $gesamt = round($anteil * $anzahl, 2);
    $titel = mb_substr(trim($titel), 0, 120);
    if ($titel === '') {
        $titel = 'Gruppenkino: ' . (string)$vo['title'];
    }
    $stmt = pdo()->prepare('SELECT name, email FROM members WHERE member_id = ?');
    $stmt->execute([$benutzerId]);
    $wer = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['name' => 'Mitglied', 'email' => null];
    $code = gruppe_code_erzeugen();
    try {
        pdo()->beginTransaction();
        pdo()->prepare(
            'INSERT INTO group_bookings (creator_member_id, screening_id, code, title, status,
                                         total_amount)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$benutzerId, $auffuehrungId, $code, $titel, 'offen', $gesamt]);
        $gruppId = (int)pdo()->lastInsertId();
        $insTeil = pdo()->prepare(
            'INSERT INTO group_participants (group_id, member_id, name, email, share_amount,
                                            status, joined_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insTeil->execute([
            $gruppId, $benutzerId, (string)$wer['name'], $wer['email'],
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
        'SELECT g.group_id, g.creator_member_id, g.screening_id, g.code, g.title,
                g.status, g.total_amount, g.created_at,
                a.date, a.screening_time, s.name AS SaalName, f.title AS FilmTitel
           FROM group_bookings g
           JOIN screenings a ON a.screening_id = g.screening_id
           LEFT JOIN halls s ON s.hall_id = a.hall_id
           LEFT JOIN films f ON f.film_id = a.film_id
          WHERE g.code = ?'
    );
    $stmt->execute([$code]);
    $gruppe = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($gruppe === false) {
        return null;
    }
    $stmt = pdo()->prepare(
        'SELECT id, member_id, name, share_amount, status, joined_at, paid_at
           FROM group_participants WHERE group_id = ? ORDER BY id'
    );
    $stmt->execute([(int)$gruppe['group_id']]);
    $teilnehmer = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = pdo()->prepare(
        'SELECT seat_row, seat_column FROM group_seats WHERE group_id = ? ORDER BY seat_row, seat_column'
    );
    $stmt->execute([(int)$gruppe['group_id']]);
    $sitze = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $bezahlt = 0;
    foreach ($teilnehmer as $t) {
        if ((string)$t['status'] === 'bezahlt') {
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
        'offen_betrag'  => round((float)$gruppe['total_amount'] / max(1, $gesamt)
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
    if (in_array((string)$gruppe['status'], ['storniert', 'bezahlt'], true)) {
        return ['ok' => false, 'msg' => 'Dieser Gruppe kann nicht mehr beigetreten werden.'];
    }
    $gruppId = (int)$gruppe['group_id'];
    $stmt = pdo()->prepare(
        'SELECT COUNT(*) FROM group_participants WHERE group_id = ? AND member_id = ?'
    );
    $stmt->execute([$gruppId, $benutzerId]);
    if ((int)$stmt->fetchColumn() > 0) {
        return ['ok' => false, 'msg' => 'Du bist bereits Teilnehmer dieser Gruppe.'];
    }
    $stmt = pdo()->prepare(
        'SELECT id FROM group_participants
          WHERE group_id = ? AND status = ? AND member_id IS NULL
          ORDER BY id LIMIT 1'
    );
    $stmt->execute([$gruppId, 'eingeladen']);
    $platzId = $stmt->fetchColumn();
    if ($platzId === false) {
        return ['ok' => false, 'msg' => 'Die Gruppe ist voll.'];
    }
    $stmt = pdo()->prepare('SELECT name FROM members WHERE member_id = ?');
    $stmt->execute([$benutzerId]);
    $name = (string)($stmt->fetchColumn() ?: 'Mitglied');
    pdo()->prepare(
        'UPDATE group_participants SET member_id = ?, name = ?, status = ?, joined_at = ?
          WHERE id = ?'
    )->execute([$benutzerId, $name, 'beigetreten', date('Y-m-d H:i:s'), (int)$platzId]);
    audit('gruppe_beigetreten', strtoupper(trim($code)), 'Teilnehmer #' . $benutzerId);
    return ['ok' => true, 'msg' => 'Gruppe beigetreten.', 'code' => $gruppe['code']];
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
    if ((int)$gruppe['creator_member_id'] !== $benutzerId) {
        return ['ok' => false, 'msg' => 'Nur der Ersteller kann Sitze reservieren.'];
    }
    if ((string)$gruppe['status'] === 'storniert') {
        return ['ok' => false, 'msg' => 'Die Gruppe wurde storniert.'];
    }
    if ($d['sitze'] !== []) {
        return ['ok' => true, 'msg' => 'Sitze sind bereits reserviert.', 'sitze' => $d['sitze']];
    }
    $gruppId = (int)$gruppe['group_id'];
    $voId = (int)$gruppe['screening_id'];
    $anzahl = max(1, (int)$d['anzahl']);
    $stmt = pdo()->prepare('SELECT hall_id FROM screenings WHERE screening_id = ?');
    $stmt->execute([$voId]);
    $saalId = (int)$stmt->fetchColumn();
    // Occupied = booked seats + active holds + all group blocks of this screening.
    $belegt = [];
    $stmt = pdo()->prepare('SELECT seat_row, seat_column FROM reservation_seats WHERE screening_id = ?');
    $stmt->execute([$voId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
        $belegt[(int)$z['seat_row'] . '-' . (int)$z['seat_column']] = true;
    }
    foreach (array_keys(gesperrte_sitze_holen($voId)) as $schluessel) {
        $belegt[(string)$schluessel] = true;
    }
    $stmt = pdo()->prepare('SELECT seat_row, seat_column FROM group_seats WHERE screening_id = ?');
    $stmt->execute([$voId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
        $belegt[(int)$z['seat_row'] . '-' . (int)$z['seat_column']] = true;
    }
    $stmt = pdo()->prepare('SELECT seat_row, seat_column FROM seats WHERE hall_id = ? ORDER BY seat_row, seat_column');
    $stmt->execute([$saalId]);
    $frei = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $schluessel = (int)$p['seat_row'] . '-' . (int)$p['seat_column'];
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
        'INSERT IGNORE INTO group_seats (group_id, screening_id, seat_row, seat_column) VALUES (?, ?, ?, ?)'
    );
    foreach ($frei as $schluessel) {
        [$r, $c] = array_map('intval', explode('-', $schluessel));
        $insSitz->execute([$gruppId, $voId, $r, $c]);
        $sitze[] = ['seat_row' => $r, 'seat_column' => $c];
    }
    // Rev. 63: the block is permanent via GruppenSitz now (gruppen_blockierte_sitze())
    // -> release the temporary 5-minute hold so the seats show as booked, not held.
    sitz_entsperren($voId, $frei);
    pdo()->prepare(
        'UPDATE group_bookings SET status = ? WHERE group_id = ? AND status = ?'
    )->execute(['reserviert', $gruppId, 'offen']);
    audit('gruppe_sitze_reserviert', (string)$gruppe['code'], count($sitze) . ' Sitze');
    return ['ok' => true, 'msg' => 'Sitze reserviert.', 'sitze' => $sitze];
}

/** Pay own share (simulated split-pay; flips group to bezahlt when complete). */
function gruppe_anteil_zahlen(int $benutzerId, string $code): array
{
    $d = gruppe_details($code);
    if ($d === null) {
        return ['ok' => false, 'msg' => 'Gruppe nicht gefunden.'];
    }
    if ((string)$d['gruppe']['status'] === 'storniert') {
        return ['ok' => false, 'msg' => 'Die Gruppe wurde storniert.'];
    }
    $gruppId = (int)$d['gruppe']['group_id'];
    $stmt = pdo()->prepare(
        'SELECT id, status, share_amount FROM group_participants
          WHERE group_id = ? AND member_id = ?'
    );
    $stmt->execute([$gruppId, $benutzerId]);
    $teil = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($teil === false) {
        return ['ok' => false, 'msg' => 'Du bist nicht Teilnehmer dieser Gruppe.'];
    }
    if ((string)$teil['status'] === 'bezahlt') {
        return ['ok' => true, 'msg' => 'Anteil ist bereits bezahlt.',
                'aller_bezahlt' => $d['aller_bezahlt']];
    }
    pdo()->prepare(
        'UPDATE group_participants SET status = ?, paid_at = ? WHERE id = ?'
    )->execute(['bezahlt', date('Y-m-d H:i:s'), (int)$teil['id']]);
    // Rev. 63 (open question 2): record the simulated share payment in the
    // Zahlung ledger (offline/simulation) so accounting sees the split-pay rows.
    try {
        pdo()->prepare(
            'INSERT INTO payments (reservation_id, provider, mode, transaction_id, amount,
                                  currency, status, reason)
             VALUES (NULL, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            'offline', 'simulation',
            $d['gruppe']['code'] . '-T' . (int)$teil['id'],
            (float)($teil['share_amount'] ?? 0), 'EUR', 'bestätigt',
            'Gruppenkino ' . $d['gruppe']['code'] . ' – Anteil (Simulation)',
        ]);
    } catch (PDOException) {
        // Zahlung ledger optional (table missing) – split-pay still succeeds.
    }
    $d2 = gruppe_details($code);
    if ($d2 !== null && $d2['aller_bezahlt']) {
        pdo()->prepare(
            'UPDATE group_bookings SET status = ? WHERE group_id = ? AND status <> ?'
        )->execute(['bezahlt', $gruppId, 'storniert']);
    }
    audit('gruppe_anteil_bezahlt', (string)$d['gruppe']['code'], 'Anteil simuliert beglichen');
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
            'SELECT gs.seat_row, gs.seat_column
               FROM group_seats gs
               JOIN group_bookings g ON g.group_id = gs.group_id
              WHERE gs.screening_id = ? AND g.status IN (?, ?)'
        );
        $stmt->execute([$auffuehrungId, 'reserviert', 'bezahlt']);
        $blockiert = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
            $blockiert[(int)$z['seat_row'] . '-' . (int)$z['seat_column']] = true;
        }
        return $blockiert;
    } catch (PDOException) {
        return [];
    }
}


