<?php

/**
 * Rev. 81: Gruppenkino inside "Mein Konto" (account tab `gruppenkino`).
 *
 * Wraps the shared group-booking service (includes/group_booking.php) and adds
 * the two account-only actions (Gruppenkino extended):
 *   • gruppe_verlassen   — participant leaves their slot (slot becomes
 *                          "Offener Platz" again; not possible once paid)
 *   • gruppe_stornieren  — creator cancels the group and releases the seat block
 *
 * The data loader feeds the tab view and the "Gruppenbuchungen" section of the
 * Buchungen & Reservierungen tab. Keeps controllers/account.php < 350 lines.
 */

declare(strict_types=1);

require_once __DIR__ . '/group_booking.php';

/** Account group actions (POST `aktion`): create · join · reserve · pay · leave · cancel. */
function account_gruppenkino_aktion(int $benutzerId, string $aktion): array
{
    $code = strtoupper(trim((string)($_POST['code'] ?? '')));

    if ($aktion === 'gruppe_anlegen') {
        $screeningId = (int)($_POST['auffuehrung'] ?? 0);
        $anzahl = max(2, min(20, (int)($_POST['anzahl'] ?? 4)));
        $titel = mb_substr(trim((string)($_POST['titel'] ?? '')), 0, 120);
        if ($screeningId < 1) {
            return [
                'ok' => false,
                'msg' => __t('Bitte eine Vorstellung wählen.', 'Please choose a screening.'),
                'code' => '',
            ];
        }
        $r = gruppe_erstellen($benutzerId, $screeningId, $anzahl, $titel);
        return [
            'ok' => (bool)$r['ok'],
            'msg' => (string)$r['msg'],
            'code' => (string)($r['code'] ?? ''),
        ];
    }
    if ($aktion === 'gruppe_beitreten') {
        $r = gruppe_beitreten($benutzerId, $code);
        return ['ok' => (bool)$r['ok'], 'msg' => (string)$r['msg'], 'code' => $code];
    }
    if ($aktion === 'gruppe_reservieren') {
        $r = gruppe_sitze_reservieren($benutzerId, $code);
        return ['ok' => (bool)$r['ok'], 'msg' => (string)$r['msg'], 'code' => $code];
    }
    if ($aktion === 'gruppe_zahlen') {
        $r = gruppe_anteil_zahlen($benutzerId, $code);
        return ['ok' => (bool)$r['ok'], 'msg' => (string)$r['msg'], 'code' => $code];
    }
    if ($aktion === 'gruppe_verlassen') {
        return account_gruppe_verlassen($benutzerId, $code);
    }
    if ($aktion === 'gruppe_stornieren') {
        return account_gruppe_stornieren($benutzerId, $code);
    }
    return ['ok' => false, 'msg' => __t('Unbekannte Aktion.', 'Unknown action.'), 'code' => $code];
}

/** Rev. 81: participant leaves a group — the slot becomes an open place again. */
function account_gruppe_verlassen(int $benutzerId, string $code): array
{
    $d = gruppe_details($code);
    if ($d === null) {
        return ['ok' => false, 'msg' => __t('Gruppe nicht gefunden.', 'Group not found.'), 'code' => $code];
    }
    $g = $d['gruppe'];
    if ((int)$g['ID_Ersteller'] === $benutzerId) {
        return [
            'ok' => false,
            'msg' => __t(
                'Als Ersteller:in kannst du die Gruppe nur stornieren.',
                'As the creator you can only cancel the group.'
            ),
            'code' => $code,
        ];
    }
    if ((string)$g['Status'] === 'storniert') {
        return [
            'ok' => false,
            'msg' => __t('Die Gruppe wurde storniert.', 'The group was cancelled.'),
            'code' => $code,
        ];
    }
    $stmt = pdo()->prepare(
        'SELECT ID_Teilnehmer, Status FROM GruppenTeilnehmer WHERE ID_Gruppe = ? AND ID_Benutzer = ?'
    );
    $stmt->execute([(int)$g['ID_Gruppe'], $benutzerId]);
    $teil = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($teil === false) {
        return [
            'ok' => false,
            'msg' => __t('Du bist nicht Teilnehmer:in dieser Gruppe.', 'You are not a participant of this group.'),
            'code' => $code,
        ];
    }
    if ((string)$teil['Status'] === 'bezahlt') {
        return [
            'ok' => false,
            'msg' => __t(
                'Bereits bezahlte Anteile können nicht zurückgegeben werden.',
                'Paid shares cannot be given back.'
            ),
            'code' => $code,
        ];
    }
    pdo()->prepare(
        'UPDATE GruppenTeilnehmer
            SET ID_Benutzer = NULL, Name = ?, Email = NULL, Status = ?, BeigetretenAm = NULL
          WHERE ID_Teilnehmer = ?'
    )->execute(['Offener Platz', 'eingeladen', (int)$teil['ID_Teilnehmer']]);
    audit('gruppe_verlassen', strtoupper(trim($code)), 'Teilnehmer #' . $benutzerId);
    return [
        'ok' => true,
        'msg' => __t('Gruppe verlassen – der Platz ist wieder frei.', 'Left the group – the slot is free again.'),
        'code' => $code,
    ];
}

/** Rev. 81: creator cancels the group — status storniert + seat block released. */
function account_gruppe_stornieren(int $benutzerId, string $code): array
{
    $d = gruppe_details($code);
    if ($d === null) {
        return ['ok' => false, 'msg' => __t('Gruppe nicht gefunden.', 'Group not found.'), 'code' => $code];
    }
    $g = $d['gruppe'];
    if ((int)$g['ID_Ersteller'] !== $benutzerId) {
        return [
            'ok' => false,
            'msg' => __t('Nur der Ersteller kann die Gruppe stornieren.', 'Only the creator can cancel the group.'),
            'code' => $code,
        ];
    }
    if ((string)$g['Status'] === 'storniert') {
        return [
            'ok' => true,
            'msg' => __t('Die Gruppe ist bereits storniert.', 'The group is already cancelled.'),
            'code' => $code,
        ];
    }
    if ($d['aller_bezahlt']) {
        return [
            'ok' => false,
            'msg' => __t(
                'Vollständig bezahlte Gruppen können nicht storniert werden.',
                'Fully paid groups cannot be cancelled.'
            ),
            'code' => $code,
        ];
    }
    $gruppId = (int)$g['ID_Gruppe'];
    pdo()->beginTransaction();
    try {
        pdo()->prepare('DELETE FROM GruppenSitz WHERE ID_Gruppe = ?')->execute([$gruppId]);
        pdo()->prepare('UPDATE GruppenBuchung SET Status = ? WHERE ID_Gruppe = ?')->execute(['storniert', $gruppId]);
        pdo()->commit();
    } catch (PDOException) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        return [
            'ok' => false,
            'msg' => __t('Die Gruppe konnte nicht storniert werden.', 'The group could not be cancelled.'),
            'code' => $code,
        ];
    }
    audit('gruppe_storniert', strtoupper(trim($code)), 'Ersteller #' . $benutzerId);
    return [
        'ok' => true,
        'msg' => __t('Gruppe storniert – die Sitze sind wieder frei.', 'Group cancelled – the seats are free again.'),
        'code' => $code,
    ];
}

/**
 * View data for the account tab and the bookings tab (Rev. 81):
 *   filme  — upcoming screenings grouped by film (create-group select)
 *   meine  — own groups (creator or participant) incl. participants + seat block
 *   code   — ?code=GRP-… (auto-opens that group after create/join/pay)
 */
function account_gruppenkino_daten(int $benutzerId, string $codeParam): array
{
    $filme = [];
    try {
        $zeilen = pdo()->query(
            'SELECT f.ID_Film, f.Titel, f.FSK, f.Laenge,
                    a.ID_Auffuehrung, a.Datum, a.Uhrzeit, s.Name AS SaalName
               FROM Auffuehrung a
               JOIN Film f ON f.ID_Film = a.ID_Film
               LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
              WHERE f.Aktiv = 1 AND a.Datum >= CURDATE()
              ORDER BY a.Datum, a.Uhrzeit LIMIT 80'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($zeilen as $z) {
            $fid = (int)$z['ID_Film'];
            if (!isset($filme[$fid])) {
                $filme[$fid] = [
                    'id' => $fid, 'titel' => (string)$z['Titel'],
                    'fsk' => (int)$z['FSK'], 'laenge' => (string)$z['Laenge'],
                    'vorstellungen' => [],
                ];
            }
            $filme[$fid]['vorstellungen'][] = [
                'id' => (int)$z['ID_Auffuehrung'],
                'datum' => (string)$z['Datum'], 'uhrzeit' => (string)$z['Uhrzeit'],
                'saal' => (string)($z['SaalName'] ?? '–'),
            ];
        }
    } catch (Throwable) {
        $filme = [];
    }

    $meine = [];
    $teilnehmerJeGruppe = [];
    $sitzeJeGruppe = [];
    try {
        $stmt = pdo()->prepare(
            'SELECT g.ID_Gruppe, g.ID_Ersteller, g.Code, g.Titel, g.Status, g.GesamtBetrag,
                    a.Datum, a.Uhrzeit, s.Name AS SaalName, f.Titel AS FilmTitel,
                    mt.Status AS MeinStatus, mt.Anteil AS MeinAnteil,
                    (SELECT COUNT(*) FROM GruppenTeilnehmer t WHERE t.ID_Gruppe = g.ID_Gruppe) AS Anzahl,
                    (SELECT COUNT(*) FROM GruppenTeilnehmer t2
                      WHERE t2.ID_Gruppe = g.ID_Gruppe AND t2.Status = ?) AS Bezahlt,
                    (SELECT COUNT(*) FROM GruppenSitz gs WHERE gs.ID_Gruppe = g.ID_Gruppe) AS SitzAnzahl
               FROM GruppenBuchung g
               JOIN Auffuehrung a ON a.ID_Auffuehrung = g.ID_Auffuehrung
               LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
               LEFT JOIN Film f ON f.ID_Film = a.ID_Film
               LEFT JOIN GruppenTeilnehmer mt ON mt.ID_Gruppe = g.ID_Gruppe AND mt.ID_Benutzer = ?
              WHERE g.ID_Ersteller = ?
                 OR EXISTS (SELECT 1 FROM GruppenTeilnehmer t3
                             WHERE t3.ID_Gruppe = g.ID_Gruppe AND t3.ID_Benutzer = ?)
              ORDER BY g.ID_Gruppe DESC LIMIT 20'
        );
        $stmt->execute(['bezahlt', $benutzerId, $benutzerId, $benutzerId]);
        $meine = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        $meine = [];
    }

    if ($meine !== []) {
        $ids = array_map(static fn (array $g): int => (int)$g['ID_Gruppe'], $meine);
        $platzhalter = implode(',', array_fill(0, count($ids), '?'));
        try {
            $stmt = pdo()->prepare(
                'SELECT ID_Gruppe, ID_Benutzer, Name, Anteil, Status
                   FROM GruppenTeilnehmer WHERE ID_Gruppe IN (' . $platzhalter . ')
                  ORDER BY ID_Teilnehmer'
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $t) {
                $teilnehmerJeGruppe[(int)$t['ID_Gruppe']][] = $t;
            }
            $stmt = pdo()->prepare(
                'SELECT ID_Gruppe, Reihe, Spalte FROM GruppenSitz
                  WHERE ID_Gruppe IN (' . $platzhalter . ') ORDER BY Reihe, Spalte'
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
                $sitzeJeGruppe[(int)$s['ID_Gruppe']][] = $s;
            }
        } catch (Throwable) {
            // Degrade gracefully — the group rows still render without details.
        }
        foreach ($meine as &$g) {
            $gid = (int)$g['ID_Gruppe'];
            $g['Teilnehmer'] = $teilnehmerJeGruppe[$gid] ?? [];
            $g['Sitze'] = $sitzeJeGruppe[$gid] ?? [];
        }
        unset($g);
    }

    return ['filme' => $filme, 'meine' => $meine, 'code' => $codeParam];
}

