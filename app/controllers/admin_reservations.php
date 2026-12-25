<?php

/**
 * Controller: admin_reservations (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_reservations.php.
 * Admin-Interface: Reservierte Sitze pro Vorstellung einsehen (Rev. 4, FR-4).
 * - Choose screening via dropdown (?auffuehrung=… optionally prefilled)
 * - Seat plan READ-ONLY (same CSS classes as the public seat plan)
 * - additionally: reservation list (name, email, count, status)
 * - Rev. 30 (client order): also for role 'mitarbeiter' (visitor service)
 */

declare(strict_types=1);

requireRolle('mitarbeiter');

$vorstellungen = pdo()->query(
    'SELECT a.screening_id, a.date, a.screening_time, s.name AS SaalName, f.title
     FROM screenings a
     LEFT JOIN halls s ON s.hall_id = a.hall_id
     LEFT JOIN films f ON f.film_id = a.film_id
     ORDER BY a.date, a.screening_time
     LIMIT 300'
)->fetchAll(PDO::FETCH_ASSOC);

$gewaehlt = (int)($_GET['screening'] ?? 0);
$grid = [];
$belegt = [];
$titel = '';
$idSaal = 0;
$resListe = null;

if ($gewaehlt > 0) {
    $stmt = pdo()->prepare(
        'SELECT a.date, a.screening_time, a.hall_id, f.title
         FROM screenings a LEFT JOIN films f ON f.film_id = a.film_id
         WHERE a.screening_id = ?'
    );
    $stmt->execute([$gewaehlt]);
    $info = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
    if ($info !== null) {
        $titel = (string)($info['title'] ?? '');
        $idSaal = (int)($info['hall_id'] ?? 0);

        $stmt = pdo()->prepare(
            'SELECT p.seat_row, p.seat_column FROM seats p WHERE p.hall_id = ? ORDER BY p.seat_row, p.seat_column'
        );
        $stmt->execute([$idSaal]);
        $res = $stmt;
        while ($z = $res->fetch(PDO::FETCH_ASSOC)) {
            $grid[(int)$z['seat_row']][] = (int)$z['seat_column'];
        }

        $stmt = pdo()->prepare(
            'SELECT rbp.seat_row, rbp.seat_column FROM reservation_seats rbp WHERE rbp.screening_id = ?'
        );
        $stmt->execute([$gewaehlt]);
        $res = $stmt;
        while ($b = $res->fetch(PDO::FETCH_ASSOC)) {
            $belegt[$b['seat_row'] . '-' . $b['seat_column']] = true;
        }

        $reservierungen = pdo()->prepare(
            'SELECT r.reservation_id, r.name, r.mail, r.quantity, r.status, r.member_id,
                    r.total_price, g.code AS GutscheinCode,
                    (SELECT GROUP_CONCAT(CONCAT(p.seat_row, \'-\', p.seat_column)
                        ORDER BY p.seat_row, p.seat_column SEPARATOR \', \')
                       FROM reservation_seats p WHERE p.reservation_id = r.reservation_id) AS Sitze,
                    (SELECT GROUP_CONCAT(CONCAT(s.name, \' \', rp.quantity, \'×\') SEPARATOR \', \')
                       FROM reservation_items rp JOIN snacks s ON s.id = rp.snack_id
                      WHERE rp.reservation_id = r.reservation_id) AS Snacks
             FROM reservations r
             LEFT JOIN vouchers g ON g.id = r.voucher_id
            WHERE r.screening_id = ? ORDER BY r.reservation_id'
        );
        $reservierungen->execute([$gewaehlt]);
        $resListe = $reservierungen->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ---------------------------------------------------------------------------
// Rev. 8 (Phase 4): admin overview PER USER (film, seats, snacks,
// Gutschein, Summe). Auswahl per Dropdown, Prepared Statement.
// ---------------------------------------------------------------------------
$benutzerMitBuchungen = pdo()->query(
    'SELECT DISTINCT r.member_id, b.email
     FROM reservations r
     JOIN members b ON b.member_id = r.member_id
     WHERE r.member_id IS NOT NULL
     ORDER BY b.email'
)->fetchAll(PDO::FETCH_ASSOC);

$gewaehlterBenutzer = (int)($_GET['benutzer'] ?? 0);
$benutzerBuchungen = null;
if ($gewaehlterBenutzer > 0) {
    $stmt = pdo()->prepare(
        'SELECT r.reservation_id, a.date, a.screening_time, f.title,
                r.name, r.quantity, r.status, r.total_price, g.code AS GutscheinCode,
                (SELECT GROUP_CONCAT(CONCAT(p.seat_row, \'-\', p.seat_column)
                    ORDER BY p.seat_row, p.seat_column SEPARATOR \', \')
                   FROM reservation_seats p WHERE p.reservation_id = r.reservation_id) AS Sitze,
                (SELECT GROUP_CONCAT(CONCAT(s.name, \' \', rp.quantity, \'×\') SEPARATOR \', \')
                   FROM reservation_items rp JOIN snacks s ON s.id = rp.snack_id
                  WHERE rp.reservation_id = r.reservation_id) AS Snacks
         FROM reservations r
         LEFT JOIN screenings a ON a.screening_id = r.screening_id
         LEFT JOIN films f ON f.film_id = a.film_id
         LEFT JOIN vouchers g ON g.id = r.voucher_id
        WHERE r.member_id = ?
        ORDER BY r.reservation_id DESC
        LIMIT 100'
    );
    $stmt->execute([$gewaehlterBenutzer]);
    $benutzerBuchungen = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------------------------------------------------------------------------
// Rev. 58: flat, searchable overview of ALL reservations (default view).
// Filters: free-text (name/email/#id), status, date range (Vorstellungsdatum),
// pagination 50 per page. The classic per-screening / per-user views stay
// available as collapsible sections in the view.
// ---------------------------------------------------------------------------
$fSuche = trim((string)($_GET['q'] ?? ''));
$fStatus = (string)($_GET['status'] ?? '');
$fVon = (string)($_GET['von'] ?? '');
$fBis = (string)($_GET['bis'] ?? '');
$seiteNr = max(1, (int)($_GET['seite_nr'] ?? 1));
$proSeite = 50;

if (!in_array($fStatus, ['reserviert', 'abgeholt', 'storniert'], true)) {
    $fStatus = '';
}
$datumRe = '/^\d{4}-\d{2}-\d{2}$/';
if (!preg_match($datumRe, $fVon)) {
    $fVon = '';
}
if (!preg_match($datumRe, $fBis)) {
    $fBis = '';
}

$wo = [];
$whereParams = [];
if ($fSuche !== '') {
    $wo[] = '(r.name LIKE ? OR r.mail LIKE ? OR CAST(r.reservation_id AS CHAR) LIKE ?)';
    $like = '%' . $fSuche . '%';
    $whereParams[] = $like;
    $whereParams[] = $like;
    $whereParams[] = $like;
}
if ($fStatus !== '') {
    $wo[] = 'r.status = ?';
    $whereParams[] = $fStatus;
}
if ($fVon !== '') {
    $wo[] = 'a.date >= ?';
    $whereParams[] = $fVon;
}
if ($fBis !== '') {
    $wo[] = 'a.date <= ?';
    $whereParams[] = $fBis;
}
$whereSql = $wo !== [] ? ' WHERE ' . implode(' AND ', $wo) : '';

$anzStmt = pdo()->prepare(
    'SELECT COUNT(*) AS n FROM reservations r
     LEFT JOIN screenings a ON a.screening_id = r.screening_id' . $whereSql
);
$anzStmt->execute($whereParams);
$gesamtRes = (int)($anzStmt->fetch(PDO::FETCH_ASSOC)['n'] ?? 0);
$maxSeite = max(1, (int)ceil($gesamtRes / $proSeite));
$seiteNr = min($seiteNr, $maxSeite);
$offset = ($seiteNr - 1) * $proSeite;

$listenStmt = pdo()->prepare(
    'SELECT r.reservation_id, r.name, r.mail, r.quantity, r.status, r.total_price,
            a.date, a.screening_time, s.name AS SaalName, f.title
     FROM reservations r
     LEFT JOIN screenings a ON a.screening_id = r.screening_id
     LEFT JOIN halls s ON s.hall_id = a.hall_id
     LEFT JOIN films f ON f.film_id = a.film_id' . $whereSql
    . ' ORDER BY r.reservation_id DESC LIMIT ' . $proSeite . ' OFFSET ' . $offset
);
$listenStmt->execute($whereParams);
$alleReservierungen = $listenStmt->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
