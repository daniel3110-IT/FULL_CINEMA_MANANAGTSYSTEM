<?php

/**
 * Controller: gruppenkino (Rev. 80) — public Gruppenkino route.
 *
 * Universal access: guests (session-based code, redeemable at the box office),
 * logged-in users (with or without CineClub membership) and POS.
 * Uses the shared group booking service (includes/group_booking.php).
 * No auth gate: the route is public (see app/index.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/group_booking.php';

$benutzerId = benutzer_id();   // null for guests
$fehler = [];
$meldungen = [];
$gruppe = null;
$codeParam = strtoupper(trim((string)($_GET['code'] ?? '')));

// Rev. 81: Gruppenkino lives in "Mein Konto" (?seite=account&tab=gruppenkino) now.
// Logged-in visitors are redirected there (the code is passed along); the public
// route stays for guests (guest code → redeem at the box office). POST stays here
// so legacy forms keep working.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $benutzerId !== null) {
    $gkZiel = seite('account') . '&tab=gruppenkino';
    if ($codeParam !== '') {
        $gkZiel .= '&code=' . rawurlencode($codeParam);
    }
    umleitung($gkZiel);
}

// --- POST: create / join / reserve / pay ------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'gruppe_anlegen') {
        $screeningId = (int)($_POST['auffuehrung'] ?? 0);
        $anzahl = max(2, min(20, (int)($_POST['anzahl'] ?? 4)));
        $titel = mb_substr(trim((string)($_POST['titel'] ?? '')), 0, 120);
        if ($screeningId < 1) {
            $fehler[] = __t('Bitte eine Vorstellung wählen.', 'Please choose a screening.');
        } elseif ($benutzerId !== null) {
            $r = gruppe_erstellen($benutzerId, $screeningId, $anzahl, $titel);
            if ($r['ok']) {
                umleitung(seite('gruppenkino') . '&code=' . rawurlencode((string)$r['code']));
            }
            $fehler[] = (string)$r['msg'];
        } else {
            // Guest: session-based code — complete at the box office or after login.
            $code = 'GRP-' . strtoupper(bin2hex(random_bytes(3)));
            $_SESSION['gruppe_guest'] = [
                'code' => $code, 'screening' => $screeningId,
                'anzahl' => $anzahl, 'titel' => $titel,
            ];
            $meldungen[] = __t(
                'Gruppe vorbereitet (Gast). Code: ',
                'Group prepared (guest). Code: '
            ) . $code . ' – ' . __t(
                'bitte an der Kasse einlösen oder nach dem Login abschließen.',
                'please redeem at the box office or complete after login.'
            );
        }
    }

    if ($aktion === 'gruppe_beitreten' && $benutzerId !== null) {
        $code = (string)($_POST['code'] ?? '');
        $r = gruppe_beitreten($benutzerId, $code);
        if ($r['ok']) {
            umleitung(seite('gruppenkino') . '&code=' . rawurlencode(strtoupper(trim($code))));
        }
        $fehler[] = (string)$r['msg'];
    }
    if ($aktion === 'gruppe_reservieren' && $benutzerId !== null) {
        $code = (string)($_POST['code'] ?? '');
        $r = gruppe_sitze_reservieren($benutzerId, $code);
        if ($r['ok']) {
            umleitung(seite('gruppenkino') . '&code=' . rawurlencode(strtoupper(trim($code))));
        }
        $fehler[] = (string)$r['msg'];
    }
    if ($aktion === 'gruppe_zahlen' && $benutzerId !== null) {
        $code = (string)($_POST['code'] ?? '');
        $r = gruppe_anteil_zahlen($benutzerId, $code);
        if ($r['ok']) {
            umleitung(seite('gruppenkino') . '&code=' . rawurlencode(strtoupper(trim($code))));
        }
        $fehler[] = (string)$r['msg'];
    }
    if ($aktion === 'gruppe_beitreten' && $benutzerId === null) {
        $fehler[] = __t(
            'Bitte anmelden, um einer Gruppe beizutreten — oder den Code an der Kasse vorzeigen.',
            'Please log in to join a group — or show the code at the box office.'
        );
    }
}

// --- View data: upcoming screenings grouped by film -------------------------
$gruppenFilme = [];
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
        if (!isset($gruppenFilme[$fid])) {
            $gruppenFilme[$fid] = [
                'id' => $fid, 'titel' => (string)$z['title'],
                'fsk' => (int)$z['age_rating'], 'laenge' => (string)$z['duration'],
                'vorstellungen' => [],
            ];
        }
        $gruppenFilme[$fid]['vorstellungen'][] = [
            'id' => (int)$z['screening_id'],
            'datum' => (string)$z['date'], 'uhrzeit' => (string)$z['screening_time'],
            'saal' => (string)($z['SaalName'] ?? '–'),
        ];
    }
} catch (Throwable) {
    $gruppenFilme = [];
}

$meineGruppen = [];
if ($benutzerId !== null) {
    try {
        $stmt = pdo()->prepare(
            'SELECT DISTINCT g.code, g.title, g.status, g.total_amount
               FROM group_bookings g
               LEFT JOIN group_participants t ON t.group_id = g.group_id
              WHERE g.creator_member_id = ? OR t.member_id = ?
              ORDER BY g.group_id DESC LIMIT 20'
        );
        $stmt->execute([$benutzerId, $benutzerId]);
        $meineGruppen = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $meineGruppen = [];
    }
}

if ($codeParam !== '') {
    $gruppe = gruppe_details($codeParam);
}

$renderView = true;
