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
            "SELECT * FROM KassenSession WHERE ID_Benutzer = ? AND Status = 'offen' ORDER BY ID_KassenSession DESC LIMIT 1"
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
            "INSERT INTO KassenSession (ID_Benutzer, Startbestand, Status) VALUES (?, ?, 'offen')"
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
        $sql = 'SELECT * FROM KassenSession WHERE ID_KassenSession = ?'
             . ($nurEigene ? ' AND ID_Benutzer = ?' : '');
        $stmt = pdo()->prepare($sql);
        $stmt->execute($nurEigene ? [$sessionId, $benutzerId] : [$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($session === null) {
            return $werte;
        }
        $werte['startbestand'] = (float)$session['Startbestand'];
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
                "UPDATE KassenSession
                    SET Status = 'geschlossen', GeschlossenAm = NOW(),
                        IstBestand = ?, Differenz = ?, Notiz = COALESCE(?, Notiz)
                  WHERE ID_KassenSession = ?"
            );
            $upd->execute([$ist, $werte['differenz'], $notizText, $sessionId]);
        } catch (PDOException $e) {
            // Legacy DB without IstBestand/Differenz columns (migration 13 pending).
            error_log('[pos_session] Z-Report-Spalten fehlen (app/sql/13_pos_zreport_columns.sql importieren): '
                . $e->getMessage());
            $upd = pdo()->prepare(
                "UPDATE KassenSession SET Status = 'geschlossen', GeschlossenAm = NOW() WHERE ID_KassenSession = ?"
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
        $stmt = pdo()->prepare('SELECT * FROM KassenSession WHERE ID_KassenSession = ?');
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
            "SELECT ks.*, b.Name AS BenutzerName, b.Email AS BenutzerEmail
               FROM KassenSession ks
               LEFT JOIN Benutzer b ON b.ID_Benutzer = ks.ID_Benutzer
              WHERE ks.Status = 'offen'
              ORDER BY ks.ID_KassenSession DESC"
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
            "SELECT z.Zahlungsart, COUNT(*) AS n, COALESCE(SUM(z.Betrag),0) AS s
             FROM KassenZahlung z
             JOIN KassenTransaktion t ON t.ID_KassenTransaktion = z.ID_KassenTransaktion
             WHERE t.ID_KassenSession = ? AND z.Status <> 'fehlgeschlagen'
             GROUP BY z.Zahlungsart"
        );
        $stmt->execute([$sessionId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
            if ((string)$z['Zahlungsart'] === 'bar') {
                $summen['bar_summe'] = (float)$z['s'];
                $summen['bar_anzahl'] = (int)$z['n'];
            } elseif ((string)$z['Zahlungsart'] === 'karte') {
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
            "SELECT z.Zahlungsart, z.Betrag, z.Rueckgeld, z.Zeit, z.ID_KassenZahlung
             FROM KassenZahlung z
             JOIN KassenTransaktion t ON t.ID_KassenTransaktion = z.ID_KassenTransaktion
             WHERE t.ID_KassenSession = ? AND z.Status <> 'fehlgeschlagen'
             ORDER BY z.ID_KassenZahlung DESC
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
        $sql = 'SELECT ks.*, b.Name AS BenutzerName, b.Email AS BenutzerEmail
                  FROM KassenSession ks
                  LEFT JOIN Benutzer b ON b.ID_Benutzer = ks.ID_Benutzer';
        $params = [];
        if ($status === 'offen' || $status === 'geschlossen') {
            $sql .= ' WHERE ks.Status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY ks.ID_KassenSession DESC LIMIT 200';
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
            "SELECT COUNT(*) AS n, COALESCE(SUM(t.BetragBrutto), 0) AS s
               FROM KassenTransaktion t
              WHERE t.ID_KassenSession = ? AND t.Typ = 'storno'"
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
    $id = (int)$session['ID_KassenSession'];
    $summen = pos_session_summen($id);
    $stornos = pos_session_stornos($id);
    $start = round((float)$session['Startbestand'], 2);
    $soll = round($start + $summen['bar_summe'], 2);
    $ist = isset($session['IstBestand']) && $session['IstBestand'] !== null
        ? round((float)$session['IstBestand'], 2) : null;
    $diff = $ist !== null
        ? round($ist - $soll, 2)
        : (isset($session['Differenz']) && $session['Differenz'] !== null
            ? round((float)$session['Differenz'], 2) : null);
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
            "SELECT t.ID_KassenTransaktion, t.BetragBrutto, t.Typ, t.ErstelltAm,
                    z.Zahlungsart, z.ID_KassenZahlung, r.BuchungsNummer
               FROM KassenTransaktion t
               JOIN KassenZahlung z ON z.ID_KassenTransaktion = t.ID_KassenTransaktion
               LEFT JOIN Reservierung r ON r.ID_Reservierung = t.ID_Reservierung
              WHERE t.ID_KassenSession = ?
              ORDER BY t.ID_KassenTransaktion DESC
              LIMIT 200"
        );
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[pos_session] Belege degrade: ' . $e->getMessage());
        return [];
    }
}

