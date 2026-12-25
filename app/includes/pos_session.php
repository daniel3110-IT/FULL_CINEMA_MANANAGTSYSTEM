<?php

/**
 * Rev. 60A (T2.6): KassenSession helpers — open, close and summarise a register session.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/** Open KassenSession of a cashier (or null). @return array<string,mixed>|null */
function pos_session_offen(int $benutzerId): ?array
{
    // Rev. 66: defensive PDO handling — KassenSession is created by
    // app/sql/11_slice01_schema_sync.sql on legacy databases.
    try {
        $stmt = pdo()->prepare(
            "SELECT * FROM pos_sessions WHERE member_id = ? AND status = 'offen' ORDER BY pos_session_id DESC LIMIT 1"
        );
        $stmt->execute([$benutzerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log('[pos_session] KassenSession degrade: ' . $e->getMessage());
        return null;
    }
}

/** Open a new session; returns the session id (0 when persistence failed). */
function pos_session_eroeffnen(int $benutzerId, float $startbestand): int
{
    try {
        $stmt = pdo()->prepare(
            "INSERT INTO pos_sessions (member_id, opening_balance, status) VALUES (?, ?, 'offen')"
        );
        $stmt->execute([$benutzerId, round($startbestand, 2)]);
        return (int)pdo()->lastInsertId();
    } catch (PDOException $e) {
        error_log('[pos_session] KassenSession insert failed: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Close the session; returns the per-payment-type summaries + Z-Report figures.
 * Rev. 67 (WP3): $nurEigene=false lets the accounting page (Admin/Buchhaltung)
 * close any open session; the default keeps the cashier's owner check.
 * Rev. 68 (Slice 2): optional $istBestand + $notiz persist the counted cash and
 * the discrepancy (Differenz = Ist - Soll; Soll = Startbestand + Bar).
 * @return array{bar_summe: float, karte_summe: float, bar_anzahl: int, karte_anzahl: int,
 *               startbestand: float, soll_bestand: float, ist_bestand: ?float, differenz: ?float}
 */
function pos_session_schliessen(
    int $sessionId,
    int $benutzerId,
    bool $nurEigene = true,
    ?float $istBestand = null,
    ?string $notiz = null
): array {
    $werte = [
        'bar_summe' => 0.0, 'karte_summe' => 0.0, 'bar_anzahl' => 0, 'karte_anzahl' => 0,
        'startbestand' => 0.0, 'soll_bestand' => 0.0, 'ist_bestand' => null, 'differenz' => null,
    ];
    // Rev. 66: defensive PDO handling — KassenSession/KassenZahlung are created
    // by app/sql/11_slice01_schema_sync.sql on legacy databases.
    try {
        $sql = 'SELECT * FROM pos_sessions WHERE pos_session_id = ?'
             . ($nurEigene ? ' AND member_id = ?' : '');
        $stmt = pdo()->prepare($sql);
        $stmt->execute($nurEigene ? [$sessionId, $benutzerId] : [$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($session === null) {
            return $werte;
        }
        $werte['startbestand'] = (float)$session['opening_balance'];
        $summen = pos_session_summen($sessionId);
        $werte['bar_summe'] = $summen['bar_summe'];
        $werte['karte_summe'] = $summen['karte_summe'];
        $werte['bar_anzahl'] = $summen['bar_anzahl'];
        $werte['karte_anzahl'] = $summen['karte_anzahl'];
        $werte['soll_bestand'] = round($werte['startbestand'] + $werte['bar_summe'], 2);
        $ist = $istBestand !== null ? round($istBestand, 2) : null;
        $werte['ist_bestand'] = $ist;
        $werte['differenz'] = $ist !== null ? round($ist - $werte['soll_bestand'], 2) : null;
        $notizText = $notiz !== null && trim($notiz) !== '' ? mb_substr(trim($notiz), 0, 255) : null;
        try {
            $upd = pdo()->prepare(
                "UPDATE pos_sessions
                    SET status = 'geschlossen', closed_at = NOW(),
                        actual_balance = ?, difference = ?, note = COALESCE(?, note)
                  WHERE pos_session_id = ?"
            );
            $upd->execute([$ist, $werte['differenz'], $notizText, $sessionId]);
        } catch (PDOException $e) {
            // Legacy DB without IstBestand/Differenz columns (migration 13 pending).
            error_log('[pos_session] Z-Report-Spalten fehlen (app/sql/13_pos_zreport_columns.sql importieren): '
                . $e->getMessage());
            $upd = pdo()->prepare(
                "UPDATE pos_sessions SET status = 'geschlossen', closed_at = NOW() WHERE pos_session_id = ?"
            );
            $upd->execute([$sessionId]);
        }
    } catch (PDOException $e) {
        error_log('[pos_session] KassenSession close degrade: ' . $e->getMessage());
    }
    return $werte;
}

/** A single KassenSession row (null when unknown) — Rev. 67 (WP3). */
function pos_session_holen(int $sessionId): ?array
{
    try {
        $stmt = pdo()->prepare('SELECT * FROM pos_sessions WHERE pos_session_id = ?');
        $stmt->execute([$sessionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log('[pos_session] Session lookup degrade: ' . $e->getMessage());
        return null;
    }
}

/** All open sessions with the cashier name (newest first) — Rev. 67 (WP3). */
function pos_sessions_offen(): array
{
    try {
        $stmt = pdo()->query(
            "SELECT ks.*, b.name AS BenutzerName, b.email AS BenutzerEmail
               FROM pos_sessions ks
               LEFT JOIN members b ON b.member_id = ks.member_id
              WHERE ks.status = 'offen'
              ORDER BY ks.pos_session_id DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[pos_session] offene Sessions degrade: ' . $e->getMessage());
        return [];
    }
}

/**
 * Payment-type summaries of one session (current ledger totals) — Rev. 67.
 * @return array{bar_summe: float, karte_summe: float, bar_anzahl: int, karte_anzahl: int}
 */
function pos_session_summen(int $sessionId): array
{
    $summen = ['bar_summe' => 0.0, 'karte_summe' => 0.0, 'bar_anzahl' => 0, 'karte_anzahl' => 0];
    try {
        $stmt = pdo()->prepare(
            "SELECT z.payment_method, COUNT(*) AS n, COALESCE(SUM(z.amount),0) AS s
             FROM pos_payments z
             JOIN pos_transactions t ON t.transaction_id = z.transaction_id
             WHERE t.pos_session_id = ? AND z.status <> 'fehlgeschlagen'
             GROUP BY z.payment_method"
        );
        $stmt->execute([$sessionId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
            if ((string)$z['payment_method'] === 'bar') {
                $summen['bar_summe'] = (float)$z['s'];
                $summen['bar_anzahl'] = (int)$z['n'];
            } elseif ((string)$z['payment_method'] === 'karte') {
                $summen['karte_summe'] = (float)$z['s'];
                $summen['karte_anzahl'] = (int)$z['n'];
            }
        }
        $summen['bar_summe'] = round($summen['bar_summe'], 2);
        $summen['karte_summe'] = round($summen['karte_summe'], 2);
    } catch (PDOException $e) {
        error_log('[pos_session] Session-Summen degrade: ' . $e->getMessage());
    }
    return $summen;
}

/** Payment ledger rows of one session (newest first) — Rev. 67 (WP3). */
function pos_session_kassenbuch(int $sessionId): array
{
    try {
        $stmt = pdo()->prepare(
            "SELECT z.payment_method, z.amount, z.change_returned, z.created_at, z.id
             FROM pos_payments z
             JOIN pos_transactions t ON t.transaction_id = z.transaction_id
             WHERE t.pos_session_id = ? AND z.status <> 'fehlgeschlagen'
             ORDER BY z.id DESC
             LIMIT 100"
        );
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[pos_session] Kassenbuch degrade: ' . $e->getMessage());
        return [];
    }
}

/**
 * All sessions (newest first) with cashier name, optional status filter.
 * Rev. 68 (Slice 2): accounting analytics source for the session table.
 * @return list<array<string,mixed>>
 */
function pos_sessions_alle(?string $status = null): array
{
    try {
        $sql = 'SELECT ks.*, b.name AS BenutzerName, b.email AS BenutzerEmail
                  FROM pos_sessions ks
                  LEFT JOIN members b ON b.member_id = ks.member_id';
        $params = [];
        if ($status === 'offen' || $status === 'geschlossen') {
            $sql .= ' WHERE ks.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY ks.pos_session_id DESC LIMIT 200';
        $stmt = pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[pos_session] alle Sessions degrade: ' . $e->getMessage());
        return [];
    }
}

/**
 * Storno totals of one session (sum + count) — Rev. 68 (Slice 2).
 * @return array{summe: float, anzahl: int}
 */
function pos_session_stornos(int $sessionId): array
{
    $res = ['summe' => 0.0, 'anzahl' => 0];
    try {
        $stmt = pdo()->prepare(
            "SELECT COUNT(*) AS n, COALESCE(SUM(t.gross_amount), 0) AS s
               FROM pos_transactions t
              WHERE t.pos_session_id = ? AND t.type = 'storno'"
        );
        $stmt->execute([$sessionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (is_array($row)) {
            $res['summe'] = round((float)$row['s'], 2);
            $res['anzahl'] = (int)$row['n'];
        }
    } catch (PDOException $e) {
        error_log('[pos_session] Storno-Summen degrade: ' . $e->getMessage());
    }
    return $res;
}

/**
 * Aggregated Z-Report overview of one session (KPI + closing figures) — Rev. 68.
 * Soll = Startbestand + Bar; Differenz = Ist - Soll (persisted on close).
 * @param array<string,mixed> $session KassenSession row
 * @return array<string,mixed>
 */
function pos_session_uebersicht(array $session): array
{
    $id = (int)$session['pos_session_id'];
    $summen = pos_session_summen($id);
    $stornos = pos_session_stornos($id);
    $start = round((float)$session['opening_balance'], 2);
    $soll = round($start + $summen['bar_summe'], 2);
    $ist = isset($session['actual_balance']) && $session['actual_balance'] !== null
        ? round((float)$session['actual_balance'], 2) : null;
    $diff = $ist !== null
        ? round($ist - $soll, 2)
        : (isset($session['difference']) && $session['difference'] !== null
            ? round((float)$session['difference'], 2) : null);
    return [
        'bar_summe'    => $summen['bar_summe'],
        'karte_summe'  => $summen['karte_summe'],
        'bar_anzahl'   => $summen['bar_anzahl'],
        'karte_anzahl' => $summen['karte_anzahl'],
        'storno_summe' => $stornos['summe'],
        'storno_anzahl' => $stornos['anzahl'],
        'startbestand' => $start,
        'soll_bestand' => $soll,
        'ist_bestand'  => $ist,
        'differenz'    => $diff,
    ];
}

/**
 * Individual receipts/transactions of one session (drill-down) — Rev. 68.
 * @return list<array<string,mixed>>
 */
function pos_session_belege(int $sessionId): array
{
    try {
        $stmt = pdo()->prepare(
            "SELECT t.transaction_id, t.gross_amount, t.type, t.created_at,
                    z.payment_method, z.id, r.booking_number
               FROM pos_transactions t
               JOIN pos_payments z ON z.transaction_id = t.transaction_id
               LEFT JOIN reservations r ON r.reservation_id = t.reservation_id
              WHERE t.pos_session_id = ?
              ORDER BY t.transaction_id DESC
              LIMIT 200"
        );
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[pos_session] Belege degrade: ' . $e->getMessage());
        return [];
    }
}

