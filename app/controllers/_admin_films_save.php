<?php

/**
 * Partial: admin_films – POST action "anlegen | ändern" (film save incl.
 * poster upload + webhook event). Included inside the POST block of
 * controllers/admin_films.php (same scope: $aktion, $fehler, $erfolg).
 * Phase II S3-004 split — behavior identical.
 */

declare(strict_types=1);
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
                    'INSERT INTO films (title, genre, age_rating, duration, loge_price, price, is_active,
                            description, format, language, premiere_date, title_en, description_en, poster_url)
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
                // Rev. 14: move uploaded poster only after the INSERT.
                // Rev. 112: deterministic filename <movie_id>_<sanitized_slug>.<ext>
                // (prevents special-character path issues; web-optimised derivative).
                if ($posterUploadOk) {
                    $idNeu = (int)pdo()->lastInsertId();
                    $zielRel = MEDIA_MOVIES_POSTER_WEB . '/' . $idNeu . '_'
                        . film_slug($titel) . '.' . $posterUploadExt;
                    if (move_uploaded_file($datei['tmp_name'], __DIR__ . '/../' . $zielRel)) {
                        // Rev. 46 (M-4): GD normalize (max 1200 px) + EXIF-strip.
                        poster_upload_verarbeiten(__DIR__ . '/../' . $zielRel, (string)$posterUploadExt);
                        $pStmt = pdo()->prepare('UPDATE films SET poster_url = ? WHERE film_id = ?');
                        $pStmt->execute([$zielRel, $idNeu]);
                    } else {
                        $fehler[] = 'Poster-Datei konnte nicht gespeichert werden (Schreibrechte prüfen).';
                    }
                }
                audit('film_angelegt', $titel);
            } else {
                // Rev. 14: upload takes precedence over a URL set in the form.
                // Rev. 112: deterministic filename <movie_id>_<sanitized_slug>.<ext>.
                if ($posterUploadOk) {
                    $posterUrl = MEDIA_MOVIES_POSTER_WEB . '/' . $id . '_'
                        . film_slug($titel) . '.' . $posterUploadExt;
                }
                $stmt = pdo()->prepare(
                    'UPDATE films SET title = ?, genre = ?, age_rating = ?, duration = ?,
                            loge_price = ?, price = ?, description = ?, format = ?,
                            language = ?, premiere_date = ?, title_en = ?, description_en = ?, poster_url = ?
                     WHERE film_id = ?'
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
                'film_id' => $aktion === 'anlegen' ? (int)pdo()->lastInsertId() : (int)$id,
                'title'   => $titel,
                'action'  => $aktion,
            ]]);
        }
    }
