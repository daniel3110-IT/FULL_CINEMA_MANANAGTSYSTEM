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
    if ((int)$g['creator_member_id'] === $benutzerId) {
        return [
            'ok' => false,
            'msg' => __t(
                'Als Ersteller:in kannst du die Gruppe nur stornieren.',
                'As the creator you can only cancel the group.'
            ),
            'code' => $code,
        ];
    }
    if ((string)$g['status'] === 'storniert') {
        return [
            'ok' => false,
            'msg' => __t('Die Gruppe wurde storniert.', 'The group was cancelled.'),
            'code' => $code,
        ];
    }
    $stmt = pdo()->prepare(
        'SELECT id, status FROM group_participants WHERE group_id = ? AND member_id = ?'
    );
    $stmt->execute([(int)$g['group_id'], $benutzerId]);
    $teil = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($teil === false) {
        return [
            'ok' => false,
            'msg' => __t('Du bist nicht Teilnehmer:in dieser Gruppe.', 'You are not a participant of this group.'),
            'code' => $code,
        ];
    }
    if ((string)$teil['status'] === 'bezahlt') {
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
        'UPDATE group_participants
            SET member_id = NULL, name = ?, email = NULL, status = ?, joined_at = NULL
          WHERE id = ?'
    )->execute(['Offener Platz', 'eingeladen', (int)$teil['id']]);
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
    if ((int)$g['creator_member_id'] !== $benutzerId) {
        return [
            'ok' => false,
            'msg' => __t('Nur der Ersteller kann die Gruppe stornieren.', 'Only the creator can cancel the group.'),
            'code' => $code,
        ];
    }
    if ((string)$g['status'] === 'storniert') {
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
    $gruppId = (int)$g['group_id'];
    pdo()->beginTransaction();
    try {
        pdo()->prepare('DELETE FROM group_seats WHERE group_id = ?')->execute([$gruppId]);
        pdo()->prepare('UPDATE group_bookings SET status = ? WHERE group_id = ?')->execute(['storniert', $gruppId]);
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
            'SELECT f.film_id, f.title, f.age_rating, f.duration,
                    a.screening_id, a.date, a.screening_time, s.name AS SaalName
               FROM screenings a
               JOIN films f ON f.film_id = a.film_id
               LEFT JOIN halls s ON s.hall_id = a.hall_id
              WHERE f.is_active = 1 AND a.date >= CURDATE()
              ORDER BY a.date, a.screening_time LIMIT 80'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($zeilen as $z) {
            $fid = (int)$z['film_id'];
            if (!isset($filme[$fid])) {
                $filme[$fid] = [
                    'id' => $fid, 'titel' => (string)$z['title'],
                    'fsk' => (int)$z['age_rating'], 'laenge' => (string)$z['duration'],
                    'vorstellungen' => [],
                ];
            }
            $filme[$fid]['vorstellungen'][] = [
                'id' => (int)$z['screening_id'],
                'datum' => (string)$z['date'], 'uhrzeit' => (string)$z['screening_time'],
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
            'SELECT g.group_id, g.creator_member_id, g.code, g.title, g.status, g.total_amount,
                    a.date, a.screening_time, s.name AS SaalName, f.title AS FilmTitel,
                    mt.status AS MeinStatus, mt.share_amount AS MeinAnteil,
                    (SELECT COUNT(*) FROM group_participants t WHERE t.group_id = g.group_id) AS quantity,
                    (SELECT COUNT(*) FROM group_participants t2
                      WHERE t2.group_id = g.group_id AND t2.status = ?) AS Bezahlt,
                    (SELECT COUNT(*) FROM group_seats gs WHERE gs.group_id = g.group_id) AS SitzAnzahl
               FROM group_bookings g
               JOIN screenings a ON a.screening_id = g.screening_id
               LEFT JOIN halls s ON s.hall_id = a.hall_id
               LEFT JOIN films f ON f.film_id = a.film_id
               LEFT JOIN group_participants mt ON mt.group_id = g.group_id AND mt.member_id = ?
              WHERE g.creator_member_id = ?
                 OR EXISTS (SELECT 1 FROM group_participants t3
                             WHERE t3.group_id = g.group_id AND t3.member_id = ?)
              ORDER BY g.group_id DESC LIMIT 20'
        );
        $stmt->execute(['bezahlt', $benutzerId, $benutzerId, $benutzerId]);
        $meine = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        $meine = [];
    }

    if ($meine !== []) {
        $ids = array_map(static fn (array $g): int => (int)$g['group_id'], $meine);
        $platzhalter = implode(',', array_fill(0, count($ids), '?'));
        try {
            $stmt = pdo()->prepare(
                'SELECT group_id, member_id, name, share_amount, status
                   FROM group_participants WHERE group_id IN (' . $platzhalter . ')
                  ORDER BY id'
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $t) {
                $teilnehmerJeGruppe[(int)$t['group_id']][] = $t;
            }
            $stmt = pdo()->prepare(
                'SELECT group_id, seat_row, seat_column FROM group_seats
                  WHERE group_id IN (' . $platzhalter . ') ORDER BY seat_row, seat_column'
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
                $sitzeJeGruppe[(int)$s['group_id']][] = $s;
            }
        } catch (Throwable) {
            // Degrade gracefully — the group rows still render without details.
        }
        foreach ($meine as &$g) {
            $gid = (int)$g['group_id'];
            $g['Teilnehmer'] = $teilnehmerJeGruppe[$gid] ?? [];
            $g['Sitze'] = $sitzeJeGruppe[$gid] ?? [];
        }
        unset($g);
    }

    return ['filme' => $filme, 'meine' => $meine, 'code' => $codeParam];
}

