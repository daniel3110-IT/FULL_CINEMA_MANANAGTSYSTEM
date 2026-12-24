<?php

/**
 * Admin-Interface: Filme (Rev. 4, FR-4).
 * - mgmt role only (gatekeeper: requireRolle).
 * - "Delete" is a soft delete (Aktiv=0): inactive films disappear
 *   from the public programme, old reservations remain referable.
 * - Every change is audited (AenderungsLog).
 * - Rev. 22 (client feedback): In the active view there is now an
 *   explicit "Archive" button BELOW the delete button (moves
 *   the existing film to Aktiv=0 – NO new record is created).
 *   The archive view deliberately offers NO editing, only deletion
 *   (reactivation runs via the status field).
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/poster.php';   // Rev. 14: film_slug() für Upload-Namen

$fehler = [];
$erfolg = [];

// Rev. 21 (R2): active/archive view – default is the active programme.
$ansicht = (string)($_GET['ansicht'] ?? 'aktiv') === 'archiv' ? 'archiv' : 'aktiv';
$anzArchiv = (int)(pdo()->query('SELECT COUNT(*) AS n FROM Film WHERE Aktiv = 0')->fetch(PDO::FETCH_ASSOC)['n'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'anlegen' || $aktion === 'ändern') {
        $id        = (int)($_POST['id_film'] ?? 0);
        $titel     = trim((string)($_POST['titel'] ?? ''));
        $genre     = trim((string)($_POST['genre'] ?? ''));
        $fsk       = (int)($_POST['fsk'] ?? 0);
        $laenge    = trim((string)($_POST['laenge'] ?? ''));
        $preis     = (float)(str_replace(',', '.', (string)($_POST['preis'] ?? '0')));
        $logen     = (float)str_replace(',', '.', (string)($_POST['logen_preis'] ?? '0'));
        // Rev. 8 (Phase 4): additional fields for programme/premiere;
        // Rev. 24: Trailer-Felder entfernt, stattdessen englische Textfelder.
        $beschreibung = trim((string)($_POST['beschreibung'] ?? ''));
        $format     = (string)($_POST['format'] ?? '2D');
        $sprache    = (string)($_POST['sprache'] ?? 'DE');
        $premiere   = trim((string)($_POST['premiere'] ?? ''));
        // Rev. 11.1 (A4): echtes Poster (TMDB/Upload). Rev. 24 (i18n): EN-Texte.
        $titelEn       = trim((string)($_POST['titel_en'] ?? ''));
        $beschreibungEn = trim((string)($_POST['beschreibung_en'] ?? ''));
        $posterUrl  = trim((string)($_POST['poster_url'] ?? ''));

        if ($titel === '' || mb_strlen($titel) > 110) {
            $fehler[] = 'Bitte einen Titel (max. 110 Zeichen) angeben.';
        }
        if (mb_strlen($titelEn) > 110) {
            $fehler[] = 'Englischer Titel zu lang (max. 110 Zeichen).';
        }
        if ($fsk < 0 || $fsk > 100) {
            $fehler[] = 'Ungültige FSK-Angabe.';
        }
        if ($preis < 0 || $logen < 0) {
            $fehler[] = 'Preise dürfen nicht negativ sein.';
        }
        // Rev. 66 (Slice 5): IMAX variants supported (see app/sql/12_slice05_imax_format.sql).
        if (!in_array($format, ['2D', '3D', 'IMAX', '2D+IMAX', '3D+IMAX'], true)) {
            $fehler[] = 'Ungültiges Format (2D, 3D, IMAX, 2D+IMAX oder 3D+IMAX).';
        }
        if (!in_array($sprache, ['DE', 'OV'], true)) {
            $fehler[] = 'Ungültige Sprache (DE oder OV).';
        }
        if ($premiere !== '' && DateTime::createFromFormat('Y-m-d', $premiere) === false) {
            $fehler[] = 'Premieren-Datum muss JJJJ-MM-TT sein (oder leer lassen).';
        }
        if ($posterUrl !== '' && !filter_var($posterUrl, FILTER_VALIDATE_URL)) {
            $fehler[] = 'Poster-URL ist ungültig (oder leer lassen).';
        }
        // Rev. 12: poster upload (local storage) – real images only (max 5 MB).
        // A valid file is stored as media/movies/poster/film_<ID>.<ext> and
        // entered into PosterUrl (overriding any URL given otherwise).
        // Rev. 52 (S-05): SVG-Upload entfernt – SVG darf Skripte enthalten
        // (stored XSS via the cinema poster). The server creates placeholder SVGs.
        $erlaubtePosterMimes = [
            'image/jpeg'    => 'jpg',
            'image/png'     => 'png',
            'image/webp'    => 'webp',
            'image/avif'    => 'avif',
        ];
        $posterUploadOk = false;
        $posterUploadExt = null;
        $datei = $_FILES['poster_datei'] ?? null;
        if (is_array($datei) && (int)($datei['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ((int)$datei['error'] !== UPLOAD_ERR_OK) {
                $fehler[] = 'Poster-Upload fehlgeschlagen (Datei zu groß oder Übertragungsfehler).';
            } elseif ((int)$datei['size'] > 5 * 1024 * 1024) {
                $fehler[] = 'Poster-Datei zu groß (max. 5 MB).';
            } else {
                $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($datei['tmp_name']);
                $posterUploadExt = $erlaubtePosterMimes[$mime] ?? null;
                if ($posterUploadExt === null) {
                    $fehler[] = 'Nur Bilddateien als Poster erlaubt (JPG, PNG, WEBP, AVIF).';
                } else {
                    $posterUploadOk = true;
                }
            }
        }
        $premiereWert = $premiere === '' ? null : $premiere;

        if (!$fehler) {
            if ($aktion === 'anlegen') {
                $stmt = pdo()->prepare(
                    'INSERT INTO Film (Titel, Genre, FSK, Laenge, LogenPreis, Preis, Aktiv,
                            Beschreibung, Format, Sprache, Premiere, TitelEn, BeschreibungEn, PosterUrl)
                     VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?)'
                );
                // Types: title, genre, FSK, length, LogenPreis, Preis,
                //        Beschreibung, Format, Sprache, Premiere, TitelEn, BeschrEn, Poster
                $stmt->execute([
                    $titel,
                    $genre,
                    $fsk,
                    $laenge,
                    $logen,
                    $preis,
                    $beschreibung,
                    $format,
                    $sprache,
                    $premiereWert,
                    $titelEn,
                    $beschreibungEn,
                    $posterUrl,
                ]);
                // Rev. 14: move uploaded poster only after the INSERT
                // (Namenskonvention: <film-slug>_original.<ext>).
                if ($posterUploadOk) {
                    $zielRel = 'media/movies/poster/' . film_slug($titel) . '_original.' . $posterUploadExt;
                    if (move_uploaded_file($datei['tmp_name'], __DIR__ . '/../' . $zielRel)) {
                        // Rev. 46 (M-4): GD normalize (max 1200 px) + EXIF-strip.
                        poster_upload_verarbeiten(__DIR__ . '/../' . $zielRel, (string)$posterUploadExt);
                        $idNeu = (int)pdo()->lastInsertId();
                        $pStmt = pdo()->prepare('UPDATE Film SET PosterUrl = ? WHERE ID_Film = ?');
                        $pStmt->execute([$zielRel, $idNeu]);
                    } else {
                        $fehler[] = 'Poster-Datei konnte nicht gespeichert werden (Schreibrechte prüfen).';
                    }
                }
                audit('film_angelegt', $titel);
            } else {
                // Rev. 14: upload takes precedence over a URL set in the form;
                // storage to <film-slug>_original.<ext>.
                if ($posterUploadOk) {
                    $posterUrl = 'media/movies/poster/' . film_slug($titel) . '_original.' . $posterUploadExt;
                }
                $stmt = pdo()->prepare(
                    'UPDATE Film SET Titel = ?, Genre = ?, FSK = ?, Laenge = ?,
                            LogenPreis = ?, Preis = ?, Beschreibung = ?, Format = ?,
                            Sprache = ?, Premiere = ?, TitelEn = ?, BeschreibungEn = ?, PosterUrl = ?
                     WHERE ID_Film = ?'
                );
                $stmt->execute([
                    $titel,
                    $genre,
                    $fsk,
                    $laenge,
                    $logen,
                    $preis,
                    $beschreibung,
                    $format,
                    $sprache,
                    $premiereWert,
                    $titelEn,
                    $beschreibungEn,
                    $posterUrl,
                    $id,
                ]);
                if ($posterUploadOk && !move_uploaded_file($datei['tmp_name'], __DIR__ . '/../' . $posterUrl)) {
                    $fehler[] = 'Poster-Datei konnte nicht gespeichert werden (Schreibrechte prüfen).';
                }
                if ($posterUploadOk) {
                    // Rev. 46 (M-4): GD normalize (max 1200 px) + EXIF-strip.
                    poster_upload_verarbeiten(__DIR__ . '/../' . $posterUrl, (string)$posterUploadExt);
                }
                audit('film_geaendert', $titel, '#' . $id);
            }
            $erfolg[] = 'Film gespeichert.';
            // Rev. 46 (M-2): notify external systems (webhook event film_geaendert;
            // failed deliveries are queued with backoff by includes/webhooks.php).
            require_once __DIR__ . '/../includes/webhooks.php';
            webhook_ereignis('film_geaendert', ['film' => [
                'ID_Film' => $aktion === 'anlegen' ? (int)pdo()->lastInsertId() : (int)$id,
                'Titel'   => $titel,
                'Aktion'  => $aktion,
            ]]);
        }
    }

    if ($aktion === 'aktiv_toggle') {
        $id = (int)($_POST['id_film'] ?? 0);
        $stmt = pdo()->prepare('UPDATE Film SET Aktiv = 1 - Aktiv WHERE ID_Film = ?');
        $stmt->execute([$id]);
        $stmt = pdo()->prepare('SELECT Titel, Aktiv FROM Film WHERE ID_Film = ?');
        $stmt->execute([$id]);
        $f = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        $neu = (int)($f['Aktiv'] ?? 0);
        audit(
            'film_aktiv_geaendert',
            (string)($f['Titel'] ?? '#' . $id),
            'Aktiv=' . $neu
        );
        // Rev. 14 (Kundenwunsch): Poster-Dateien beim Aktivierungs-Wechsel
        // take along – deactivated/archived → to archiveposter/,
        // reactivated → back to media/movies/poster/.
        require_once __DIR__ . '/../includes/poster.php';
        $titelF = (string)($f['Titel'] ?? '');
        if ($neu === 0) {
            $n = poster_archivieren($id, $titelF);
            if ($n > 0) {
                audit('film_poster_archiviert', $titelF, $n . ' Datei(en) → archiveposter/');
            }
        } else {
            $n = poster_wiederherstellen($id, $titelF);
            if ($n > 0) {
                audit('film_poster_wiederhergestellt', $titelF, $n . ' Datei(en) ← archiveposter/');
            }
        }
        // Rev. 11 (A7): Meldung spricht Archivierungs-Sprache.
        $erfolg[] = $neu === 1
            ? 'Film reaktiviert (wieder im aktiven Programm; Poster zurückgeholt).'
            : 'Film archiviert (nicht mehr im öffentlichen Programm; Poster nach archiveposter/ verschoben; Reservierungen bleiben referenzierbar).';
    }

    // Rev. 11 (A7): final delete – only without referencing screenings
    // (reservations hang on screenings). Otherwise reject with a note
    // about archiving as an alternative.
    if ($aktion === 'film_loeschen') {
        $id = (int)($_POST['id_film'] ?? 0);
        $stmt = pdo()->prepare('SELECT Titel FROM Film WHERE ID_Film = ?');
        $stmt->execute([$id]);
        $film = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        if ($film === null) {
            $fehler[] = 'Film #' . $id . ' existiert nicht.';
        } else {
            $stmt = pdo()->prepare('SELECT COUNT(*) AS n FROM Auffuehrung WHERE ID_Film = ?');
            $stmt->execute([$id]);
            $referenzen = (int)($stmt->fetch(PDO::FETCH_ASSOC) ?: null)['n'];
            if ($referenzen > 0) {
                $fehler[] = '„' . $film['Titel'] . '“ kann nicht gelöscht werden: der Film ist in '
                          . $referenzen . " Vorstellung(en) eingeplant. Bitte erst archivieren "
                          . '(Status-Klick) und die Vorstellungen auflösen oder umbuchen.';
            } else {
                $stmt = pdo()->prepare('DELETE FROM Film WHERE ID_Film = ?');
                $stmt->execute([$id]);
                // Rev. 14 (client request): on final deletion also the
                // Poster-Dateien entfernen (<slug>_original.*, Platzhalter, Legacy).
                require_once __DIR__ . '/../includes/poster.php';
                $geloeschteDateien = poster_loeschen($id, (string)$film['Titel']);
                audit('film_geloescht', (string)$film['Titel'], '#' . $id);
                $erfolg[] = 'Film „' . $film['Titel'] . '“ endgültig gelöscht ('
                    . $geloeschteDateien . " Poster-Datei(en) entfernt).";
            }
        }
    }
    // Rev. 65 (OT-003): "Klassiker & Film-Kollektionen" — assignment lives
    // EXCLUSIVELY in the Management-Interface Filmarchiv (server-side truth).
    if ($aktion === 'archiv_klassiker_toggle') {
        $id = (int)($_POST['id_film'] ?? 0);
        $stmt = pdo()->prepare('SELECT Titel, is_classic FROM Film WHERE ID_Film = ?');
        $stmt->execute([$id]);
        $f = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($f === null) {
            $fehler[] = 'Film #' . $id . ' existiert nicht.';
        } else {
            $neu = ((int)$f['is_classic'] === 1) ? 0 : 1;
            pdo()->prepare('UPDATE Film SET is_classic = ? WHERE ID_Film = ?')
                ->execute([$neu, $id]);
            audit('film_klassiker', (string)$f['Titel'], 'is_classic=' . $neu);
            $erfolg[] = $neu === 1
                ? 'Film als Klassiker markiert.'
                : 'Klassiker-Markierung entfernt.';
        }
    }

    if ($aktion === 'archiv_koll_add') {
        $filmId = (int)($_POST['id_film'] ?? 0);
        $kollId = (int)($_POST['id_kollektion'] ?? 0);
        $sort = (int)($_POST['sortierung'] ?? 0);
        $okF = pdo()->prepare('SELECT COUNT(*) FROM Film WHERE ID_Film = ?');
        $okF->execute([$filmId]);
        $okK = pdo()->prepare('SELECT COUNT(*) FROM FilmKollektion WHERE ID_Kollektion = ?');
        $okK->execute([$kollId]);
        if ((int)$okF->fetchColumn() < 1 || (int)$okK->fetchColumn() < 1) {
            $fehler[] = 'Film oder Film-Kollektion ungültig.';
        } else {
            pdo()->prepare(
                'INSERT INTO KollektionFilm (ID_Kollektion, ID_Film, Sortierung)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE Sortierung = VALUES(Sortierung)'
            )->execute([$kollId, $filmId, $sort]);
            audit('archiv_kollektion_film', 'FilmKollektion#' . $kollId, 'Film #' . $filmId);
            $erfolg[] = 'Film der Film-Kollektion zugeordnet.';
        }
    }

    if ($aktion === 'archiv_koll_remove') {
        $filmId = (int)($_POST['id_film'] ?? 0);
        $kollId = (int)($_POST['id_kollektion'] ?? 0);
        pdo()->prepare(
            'DELETE FROM KollektionFilm WHERE ID_Kollektion = ? AND ID_Film = ?'
        )->execute([$kollId, $filmId]);
        audit('archiv_kollektion_film_entfernt', 'FilmKollektion#' . $kollId, 'Film #' . $filmId);
        $erfolg[] = 'Film aus der Film-Kollektion entfernt.';
    }

    // Rev. 66 (Slice 4): inline genre categorisation from the Filmarchiv table.
    if ($aktion === 'archiv_genre_set') {
        $id = (int)($_POST['id_film'] ?? 0);
        $genre = mb_substr(trim((string)($_POST['genre'] ?? '')), 0, 60);
        $stmt = pdo()->prepare('SELECT Titel FROM Film WHERE ID_Film = ?');
        $stmt->execute([$id]);
        $titel = (string)($stmt->fetchColumn() ?: '');
        if ($titel === '') {
            $fehler[] = 'Film #' . $id . ' existiert nicht.';
        } else {
            pdo()->prepare('UPDATE Film SET Genre = ? WHERE ID_Film = ?')
                ->execute([$genre, $id]);
            audit('film_genre_gesetzt', $titel, $genre);
            $erfolg[] = 'Genre für „' . $titel . '“ gespeichert.';
        }
    }

    // Rev. 66 (Slice 4): Film-Kollektionen are managed inside the Filmarchiv
    // (consolidated from the former standalone admin_collections page).
    if ($aktion === 'koll_erstellen') {
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
        $typ = (string)($_POST['typ'] ?? 'theme_week');
        $typen = ['theme_week', 'director_spotlight', 'genre_series', 'oscar_winners',
                  'restored_4k', 'special_event'];
        if ($name === '') {
            $fehler[] = 'Name der Film-Kollektion fehlt.';
        } elseif (!in_array($typ, $typen, true)) {
            $fehler[] = 'Ungültiger Kollektions-Typ.';
        } else {
            $stmt = pdo()->prepare('SELECT COUNT(*) FROM FilmKollektion WHERE Name = ?');
            $stmt->execute([$name]);
            if ((int)$stmt->fetchColumn() > 0) {
                $fehler[] = 'Eine Kollektion mit diesem Namen existiert bereits.';
            } else {
                pdo()->prepare(
                    'INSERT INTO FilmKollektion (Name, Typ, Aktiv) VALUES (?, ?, 1)'
                )->execute([$name, $typ]);
                audit('kollektion_erstellt', 'FilmKollektion#' . (int)pdo()->lastInsertId(), $name);
                $erfolg[] = 'Film-Kollektion „' . $name . '“ angelegt.';
            }
        }
    }

    if ($aktion === 'koll_aktiv') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        pdo()->prepare('UPDATE FilmKollektion SET Aktiv = 1 - Aktiv WHERE ID_Kollektion = ?')
            ->execute([$id]);
        audit('kollektion_status', 'FilmKollektion#' . $id);
        $erfolg[] = 'Kollektion-Status umgeschaltet.';
    }

    if ($aktion === 'koll_loeschen') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        pdo()->prepare('DELETE FROM FilmKollektion WHERE ID_Kollektion = ?')->execute([$id]);
        audit('kollektion_geloescht', 'FilmKollektion#' . $id);
        $erfolg[] = 'Film-Kollektion gelöscht.';
    }
}

// Rev. 21 (R2): view filter – archive shows only Aktiv = 0 (soft delete, A7).
// Rev. 65 (OT-003): "Klassiker & Film-Kollektionen" — sorting, grouping and
// filtering for the Film Archive management interface (prepared, backend-side).
// Rev. 66 (Slice 4): comprehensive archive search & filter bar — full-text
// search (title, director, cast, genre, description) + multi-criteria
// dropdowns (status, collection, genre, year, format, classics, sort order).
$archivFilter = [
    'status'     => $ansicht === 'archiv' ? 'archiviert' : 'aktiv',
    'klassiker'  => '',       // '' | 'ja' | 'nein'
    'kollektion' => 0,        // ID_Kollektion (0 = all)
    'sort'       => 'titel',  // titel | jahr | klassiker | kollektion
    'suche'      => '',       // full-text: title, director, cast, genre, description
    'genre'      => '',       // exact genre match
    'jahr'       => 0,        // release year (0 = all)
    'format'     => '',       // '' | '2D' | '3D'
];
if ($ansicht === 'archiv') {
    $st = (string)($_GET['status'] ?? '');
    $archivFilter['status'] = in_array($st, ['archiviert', 'aktiv', 'alle'], true)
        ? $st : 'archiviert';
    $kl = (string)($_GET['klassiker'] ?? '');
    $archivFilter['klassiker'] = in_array($kl, ['ja', 'nein'], true) ? $kl : '';
    $kk = filter_var($_GET['kollektion'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $archivFilter['kollektion'] = $kk === false ? 0 : (int)$kk;
    $so = (string)($_GET['sort'] ?? 'titel');
    $archivFilter['sort'] = in_array($so, ['titel', 'jahr', 'klassiker', 'kollektion'], true)
        ? $so : 'titel';
    $archivFilter['suche'] = mb_substr(trim((string)($_GET['suche'] ?? '')), 0, 100);
    $archivFilter['genre'] = mb_substr(trim((string)($_GET['genre'] ?? '')), 0, 60);
    $ja = filter_var($_GET['jahr'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $archivFilter['jahr'] = $ja === false ? 0 : (int)$ja;
    $fo = (string)($_GET['format'] ?? '');
    // Rev. 66 (Slice 5): IMAX variants included in the archive format filter.
    $archivFilter['format'] = in_array($fo, ['2D', '3D', 'IMAX', '2D+IMAX', '3D+IMAX'], true) ? $fo : '';
}
// Cast search joins FilmCastCrew/CastCrew — only when those tables exist
// (Rev. 46 migration may be missing on legacy databases).
$castSucheAktiv = false;
if ($ansicht === 'archiv' && $archivFilter['suche'] !== '') {
    try {
        pdo()->query('SELECT 1 FROM FilmCastCrew LIMIT 1');
        pdo()->query('SELECT 1 FROM CastCrew LIMIT 1');
        $castSucheAktiv = true;
    } catch (Throwable) {
        $castSucheAktiv = false;
    }
}
$archivSql = 'SELECT ID_Film, Titel, Genre, FSK, Laenge, Preis, LogenPreis, Aktiv,
                     Format, Sprache, Premiere, is_classic, Erscheinungsjahr, Regisseur
                FROM Film WHERE 1 = 1';
$archivParams = [];
if ($archivFilter['status'] !== 'alle') {
    $archivSql .= ' AND Aktiv = ?';
    $archivParams[] = $archivFilter['status'] === 'aktiv' ? 1 : 0;
}
if ($archivFilter['klassiker'] === 'ja') {
    $archivSql .= ' AND is_classic = 1';
} elseif ($archivFilter['klassiker'] === 'nein') {
    $archivSql .= ' AND is_classic = 0';
}
if ($archivFilter['kollektion'] > 0) {
    $archivSql .= ' AND ID_Film IN (SELECT kf0.ID_Film FROM KollektionFilm kf0'
        . ' WHERE kf0.ID_Kollektion = ?)';
    $archivParams[] = $archivFilter['kollektion'];
}
// Rev. 66 (Slice 4): full-text search (title, director, description, genre;
// cast only when the CastCrew tables exist).
if ($archivFilter['suche'] !== '') {
    $muster = '%' . $archivFilter['suche'] . '%';
    $sucheTeile = ['Titel LIKE ?', 'Regisseur LIKE ?', 'Beschreibung LIKE ?', 'Genre LIKE ?'];
    array_push($archivParams, $muster, $muster, $muster, $muster);
    if ($castSucheAktiv) {
        $sucheTeile[] = 'ID_Film IN (SELECT fc.ID_Film FROM FilmCastCrew fc'
            . ' JOIN CastCrew cc ON cc.ID_Person = fc.ID_Person WHERE cc.Name LIKE ?)';
        $archivParams[] = $muster;
    }
    $archivSql .= ' AND (' . implode(' OR ', $sucheTeile) . ')';
}
if ($archivFilter['genre'] !== '') {
    $archivSql .= ' AND Genre = ?';
    $archivParams[] = $archivFilter['genre'];
}
if ($archivFilter['jahr'] > 0) {
    $archivSql .= ' AND Erscheinungsjahr = ?';
    $archivParams[] = $archivFilter['jahr'];
}
if ($archivFilter['format'] !== '') {
    $archivSql .= ' AND Format = ?';
    $archivParams[] = $archivFilter['format'];
}
$archivOrder = [
    'titel'      => 'Titel ASC',
    'jahr'       => 'Erscheinungsjahr ASC, Titel ASC',
    'klassiker'  => 'is_classic DESC, Titel ASC',
    'kollektion' => '(SELECT COALESCE(MIN(kf1.Sortierung), 999999) FROM KollektionFilm kf1'
        . ' WHERE kf1.ID_Film = Film.ID_Film) ASC, Titel ASC',
];
$archivSql .= ' ORDER BY ' . $archivOrder[$archivFilter['sort']];
$archivStmt = pdo()->prepare($archivSql);
$archivStmt->execute($archivParams);
$filme = $archivStmt->fetchAll(PDO::FETCH_ASSOC);

// Rev. 65 (OT-003): collections for the archive filter + per-film badges.
$kollektionen = [];
$filmKollektionen = [];
try {
    $kollektionen = pdo()->query(
        'SELECT ID_Kollektion, Name, Aktiv, Typ FROM FilmKollektion ORDER BY Name'
    )->fetchAll(PDO::FETCH_ASSOC);
    if ($ansicht === 'archiv') {
        $stk = pdo()->query(
            'SELECT kf.ID_Film, kf.ID_Kollektion, k.Name
               FROM KollektionFilm kf JOIN FilmKollektion k ON k.ID_Kollektion = kf.ID_Kollektion
              ORDER BY k.Name'
        );
        foreach ($stk->fetchAll(PDO::FETCH_ASSOC) as $zk) {
            $filmKollektionen[(int)$zk['ID_Film']][] = $zk;
        }
    }
} catch (Throwable) {
    // Rev. 63 tables not migrated yet → filter lists stay empty, page usable.
}

// Rev. 66 (Slice 4): dropdown option lists for the archive filter bar
// (genres + release years actually present in the catalogue).
$genreOptionen = [];
$jahrOptionen = [];
if ($ansicht === 'archiv') {
    try {
        $genreOptionen = pdo()->query(
            "SELECT DISTINCT Genre FROM Film WHERE Genre <> '' ORDER BY Genre"
        )->fetchAll(PDO::FETCH_COLUMN);
        $jahrOptionen = pdo()->query(
            'SELECT DISTINCT Erscheinungsjahr FROM Film WHERE Erscheinungsjahr IS NOT NULL ORDER BY Erscheinungsjahr DESC'
        )->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable) {
        // Older DB without Erscheinungsjahr → dropdowns stay empty.
    }
}

// Bearbeitungsmodus?
$bearbeiten = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = pdo()->prepare('SELECT * FROM Film WHERE ID_Film = ?');
    $stmt->execute([$id]);
    $bearbeiten = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
