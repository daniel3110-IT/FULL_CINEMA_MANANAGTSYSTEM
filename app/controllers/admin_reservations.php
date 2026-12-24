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
    'SELECT a.ID_Auffuehrung, a.Datum, a.Uhrzeit, s.Name AS SaalName, f.Titel
     FROM Auffuehrung a
     LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
     LEFT JOIN Film f ON f.ID_Film = a.ID_Film
     ORDER BY a.Datum, a.Uhrzeit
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
        'SELECT a.Datum, a.Uhrzeit, a.ID_Saal, f.Titel
         FROM Auffuehrung a LEFT JOIN Film f ON f.ID_Film = a.ID_Film
         WHERE a.ID_Auffuehrung = ?'
    );
    $stmt->execute([$gewaehlt]);
    $info = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
    if ($info !== null) {
        $titel = (string)($info['Titel'] ?? '');
        $idSaal = (int)($info['ID_Saal'] ?? 0);

        $stmt = pdo()->prepare(
            'SELECT p.Reihe, p.Spalte FROM Platz p WHERE p.ID_Saal = ? ORDER BY p.Reihe, p.Spalte'
        );
        $stmt->execute([$idSaal]);
        $res = $stmt;
        while ($z = $res->fetch(PDO::FETCH_ASSOC)) {
            $grid[(int)$z['Reihe']][] = (int)$z['Spalte'];
        }

        $stmt = pdo()->prepare(
            'SELECT rbp.Reihe, rbp.Spalte FROM Res_beinh_Platz rbp WHERE rbp.ID_Auffuehrung = ?'
        );
        $stmt->execute([$gewaehlt]);
        $res = $stmt;
        while ($b = $res->fetch(PDO::FETCH_ASSOC)) {
            $belegt[$b['Reihe'] . '-' . $b['Spalte']] = true;
        }

        $reservierungen = pdo()->prepare(
            'SELECT r.ID_Reservierung, r.Name, r.Mail, r.Anzahl, r.Status, r.ID_Benutzer,
                    r.GesamtPreis, g.Code AS GutscheinCode,
                    (SELECT GROUP_CONCAT(CONCAT(p.Reihe, \'-\', p.Spalte) ORDER BY p.Reihe, p.Spalte SEPARATOR \', \')
                       FROM Res_beinh_Platz p WHERE p.ID_Reservierung = r.ID_Reservierung) AS Sitze,
                    (SELECT GROUP_CONCAT(CONCAT(s.Name, \' \', rp.Anzahl, \'×\') SEPARATOR \', \')
                       FROM Res_position rp JOIN Snack s ON s.ID = rp.ID_Snack
                      WHERE rp.ID_Reservierung = r.ID_Reservierung) AS Snacks
             FROM Reservierung r
             LEFT JOIN Gutschein g ON g.ID = r.ID_Gutschein
            WHERE r.ID_Auffuehrung = ? ORDER BY r.ID_Reservierung'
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
    'SELECT DISTINCT r.ID_Benutzer, b.Email
     FROM Reservierung r
     JOIN Benutzer b ON b.ID_Benutzer = r.ID_Benutzer
     WHERE r.ID_Benutzer IS NOT NULL
     ORDER BY b.Email'
)->fetchAll(PDO::FETCH_ASSOC);

$gewaehlterBenutzer = (int)($_GET['benutzer'] ?? 0);
$benutzerBuchungen = null;
if ($gewaehlterBenutzer > 0) {
    $stmt = pdo()->prepare(
        'SELECT r.ID_Reservierung, a.Datum, a.Uhrzeit, f.Titel,
                r.Name, r.Anzahl, r.Status, r.GesamtPreis, g.Code AS GutscheinCode,
                (SELECT GROUP_CONCAT(CONCAT(p.Reihe, \'-\', p.Spalte) ORDER BY p.Reihe, p.Spalte SEPARATOR \', \')
                   FROM Res_beinh_Platz p WHERE p.ID_Reservierung = r.ID_Reservierung) AS Sitze,
                (SELECT GROUP_CONCAT(CONCAT(s.Name, \' \', rp.Anzahl, \'×\') SEPARATOR \', \')
                   FROM Res_position rp JOIN Snack s ON s.ID = rp.ID_Snack
                  WHERE rp.ID_Reservierung = r.ID_Reservierung) AS Snacks
         FROM Reservierung r
         LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = r.ID_Auffuehrung
         LEFT JOIN Film f ON f.ID_Film = a.ID_Film
         LEFT JOIN Gutschein g ON g.ID = r.ID_Gutschein
        WHERE r.ID_Benutzer = ?
        ORDER BY r.ID_Reservierung DESC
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
    $wo[] = '(r.Name LIKE ? OR r.Mail LIKE ? OR CAST(r.ID_Reservierung AS CHAR) LIKE ?)';
    $like = '%' . $fSuche . '%';
    $whereParams[] = $like;
    $whereParams[] = $like;
    $whereParams[] = $like;
}
if ($fStatus !== '') {
    $wo[] = 'r.Status = ?';
    $whereParams[] = $fStatus;
}
if ($fVon !== '') {
    $wo[] = 'a.Datum >= ?';
    $whereParams[] = $fVon;
}
if ($fBis !== '') {
    $wo[] = 'a.Datum <= ?';
    $whereParams[] = $fBis;
}
$whereSql = $wo !== [] ? ' WHERE ' . implode(' AND ', $wo) : '';

$anzStmt = pdo()->prepare(
    'SELECT COUNT(*) AS n FROM Reservierung r
     LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = r.ID_Auffuehrung' . $whereSql
);
$anzStmt->execute($whereParams);
$gesamtRes = (int)($anzStmt->fetch(PDO::FETCH_ASSOC)['n'] ?? 0);
$maxSeite = max(1, (int)ceil($gesamtRes / $proSeite));
$seiteNr = min($seiteNr, $maxSeite);
$offset = ($seiteNr - 1) * $proSeite;

$listenStmt = pdo()->prepare(
    'SELECT r.ID_Reservierung, r.Name, r.Mail, r.Anzahl, r.Status, r.GesamtPreis,
            a.Datum, a.Uhrzeit, s.Name AS SaalName, f.Titel
     FROM Reservierung r
     LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = r.ID_Auffuehrung
     LEFT JOIN Saal s ON s.ID_Saal = a.ID_Saal
     LEFT JOIN Film f ON f.ID_Film = a.ID_Film' . $whereSql
    . ' ORDER BY r.ID_Reservierung DESC LIMIT ' . $proSeite . ' OFFSET ' . $offset
);
$listenStmt->execute($whereParams);
$alleReservierungen = $listenStmt->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
