<?php

/**
 * Partial: admin_films – remaining POST actions (aktiv_toggle, film_loeschen,
 * klassiker/kollektion/genre). Included inside the POST block of
 * controllers/admin_films.php (same scope: $aktion, $fehler, $erfolg).
 * Phase II S3-004 split — behavior identical.
 */

declare(strict_types=1);
    if ($aktion === 'aktiv_toggle') {
        $id = (int)($_POST['id_film'] ?? 0);
        $stmt = pdo()->prepare('UPDATE films SET is_active = 1 - is_active WHERE film_id = ?');
        $stmt->execute([$id]);
        $stmt = pdo()->prepare('SELECT title, is_active FROM films WHERE film_id = ?');
        $stmt->execute([$id]);
        $f = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        $neu = (int)($f['is_active'] ?? 0);
        audit(
            'film_aktiv_geaendert',
            (string)($f['title'] ?? '#' . $id),
            'Aktiv=' . $neu
        );
        // Rev. 14 (Kundenwunsch): Poster-Dateien beim Aktivierungs-Wechsel
        // take along – deactivated/archived → to archiveposter/,
        // reactivated → back to media/movies/poster/.
        require_once __DIR__ . '/../includes/poster.php';
        $titelF = (string)($f['title'] ?? '');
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
            : 'Film archiviert (nicht mehr im öffentlichen Programm; Poster nach '
                . 'archiveposter/ verschoben; Reservierungen bleiben referenzierbar).';
    }

    // Rev. 11 (A7): final delete – only without referencing screenings
    // (reservations hang on screenings). Otherwise reject with a note
    // about archiving as an alternative.
    if ($aktion === 'film_loeschen') {
        $id = (int)($_POST['id_film'] ?? 0);
        $stmt = pdo()->prepare('SELECT title FROM films WHERE film_id = ?');
        $stmt->execute([$id]);
        $film = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        if ($film === null) {
            $fehler[] = 'Film #' . $id . ' existiert nicht.';
        } else {
            $stmt = pdo()->prepare('SELECT COUNT(*) AS n FROM screenings WHERE film_id = ?');
            $stmt->execute([$id]);
            $referenzen = (int)($stmt->fetch(PDO::FETCH_ASSOC) ?: null)['n'];
            if ($referenzen > 0) {
                $fehler[] = '„' . $film['title'] . '“ kann nicht gelöscht werden: der Film ist in '
                          . $referenzen . " Vorstellung(en) eingeplant. Bitte erst archivieren "
                          . '(Status-Klick) und die Vorstellungen auflösen oder umbuchen.';
            } else {
                $stmt = pdo()->prepare('DELETE FROM films WHERE film_id = ?');
                $stmt->execute([$id]);
                // Rev. 14 (client request): on final deletion also the
                // Poster-Dateien entfernen (<slug>_original.*, Platzhalter, Legacy).
                require_once __DIR__ . '/../includes/poster.php';
                $geloeschteDateien = poster_loeschen($id, (string)$film['title']);
                audit('film_geloescht', (string)$film['title'], '#' . $id);
                $erfolg[] = 'Film „' . $film['title'] . '“ endgültig gelöscht ('
                    . $geloeschteDateien . " Poster-Datei(en) entfernt).";
            }
        }
    }
    // Rev. 65 (OT-003): "Klassiker & Film-Kollektionen" — assignment lives
    // EXCLUSIVELY in the Management-Interface Filmarchiv (server-side truth).
    if ($aktion === 'archiv_klassiker_toggle') {
        $id = (int)($_POST['id_film'] ?? 0);
        $stmt = pdo()->prepare('SELECT title, is_classic FROM films WHERE film_id = ?');
        $stmt->execute([$id]);
        $f = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($f === null) {
            $fehler[] = 'Film #' . $id . ' existiert nicht.';
        } else {
            $neu = ((int)$f['is_classic'] === 1) ? 0 : 1;
            pdo()->prepare('UPDATE films SET is_classic = ? WHERE film_id = ?')
                ->execute([$neu, $id]);
            audit('film_klassiker', (string)$f['title'], 'is_classic=' . $neu);
            $erfolg[] = $neu === 1
                ? 'Film als Klassiker markiert.'
                : 'Klassiker-Markierung entfernt.';
        }
    }

    if ($aktion === 'archiv_koll_add') {
        $filmId = (int)($_POST['id_film'] ?? 0);
        $kollId = (int)($_POST['id_kollektion'] ?? 0);
        $sort = (int)($_POST['sortierung'] ?? 0);
        $okF = pdo()->prepare('SELECT COUNT(*) FROM films WHERE film_id = ?');
        $okF->execute([$filmId]);
        $okK = pdo()->prepare('SELECT COUNT(*) FROM film_collections WHERE collection_id = ?');
        $okK->execute([$kollId]);
        if ((int)$okF->fetchColumn() < 1 || (int)$okK->fetchColumn() < 1) {
            $fehler[] = 'Film oder Film-Kollektion ungültig.';
        } else {
            pdo()->prepare(
                'INSERT INTO collection_films (collection_id, film_id, sort_order)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order)'
            )->execute([$kollId, $filmId, $sort]);
            audit('archiv_kollektion_film', 'FilmKollektion#' . $kollId, 'Film #' . $filmId);
            $erfolg[] = 'Film der Film-Kollektion zugeordnet.';
        }
    }

    if ($aktion === 'archiv_koll_remove') {
        $filmId = (int)($_POST['id_film'] ?? 0);
        $kollId = (int)($_POST['id_kollektion'] ?? 0);
        pdo()->prepare(
            'DELETE FROM collection_films WHERE collection_id = ? AND film_id = ?'
        )->execute([$kollId, $filmId]);
        audit('archiv_kollektion_film_entfernt', 'FilmKollektion#' . $kollId, 'Film #' . $filmId);
        $erfolg[] = 'Film aus der Film-Kollektion entfernt.';
    }

    // Rev. 66 (Slice 4): inline genre categorisation from the Filmarchiv table.
    if ($aktion === 'archiv_genre_set') {
        $id = (int)($_POST['id_film'] ?? 0);
        $genre = mb_substr(trim((string)($_POST['genre'] ?? '')), 0, 60);
        $stmt = pdo()->prepare('SELECT title FROM films WHERE film_id = ?');
        $stmt->execute([$id]);
        $titel = (string)($stmt->fetchColumn() ?: '');
        if ($titel === '') {
            $fehler[] = 'Film #' . $id . ' existiert nicht.';
        } else {
            pdo()->prepare('UPDATE films SET genre = ? WHERE film_id = ?')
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
            $stmt = pdo()->prepare('SELECT COUNT(*) FROM film_collections WHERE name = ?');
            $stmt->execute([$name]);
            if ((int)$stmt->fetchColumn() > 0) {
                $fehler[] = 'Eine Kollektion mit diesem Namen existiert bereits.';
            } else {
                pdo()->prepare(
                    'INSERT INTO film_collections (name, type, is_active) VALUES (?, ?, 1)'
                )->execute([$name, $typ]);
                audit('kollektion_erstellt', 'FilmKollektion#' . (int)pdo()->lastInsertId(), $name);
                $erfolg[] = 'Film-Kollektion „' . $name . '“ angelegt.';
            }
        }
    }

    if ($aktion === 'koll_aktiv') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        pdo()->prepare('UPDATE film_collections SET is_active = 1 - is_active WHERE collection_id = ?')
            ->execute([$id]);
        audit('kollektion_status', 'FilmKollektion#' . $id);
        $erfolg[] = 'Kollektion-Status umgeschaltet.';
    }

    if ($aktion === 'koll_loeschen') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        pdo()->prepare('DELETE FROM film_collections WHERE collection_id = ?')->execute([$id]);
        audit('kollektion_geloescht', 'FilmKollektion#' . $id);
        $erfolg[] = 'Film-Kollektion gelöscht.';
    }
