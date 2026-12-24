<?php

/**
 * Controller: admin_collections (Rev. 63, Pillar D) — curated film collections
 * CRUD + KollektionFilm link management. Permission: films.manage
 * (mgmt / program planning). View: views/admin_collections.php.
 */

declare(strict_types=1);

requireRolle('mgmt');

$meldung = isset($_GET['meldung']) ? (string)$_GET['meldung'] : null;
$status = (string)($_GET['status'] ?? '');
$typen = ['theme_week', 'director_spotlight', 'genre_series', 'oscar_winners',
    'restored_4k', 'special_event'];

$weiter = static function (bool $ok, string $msg, int $bearbeiten = 0): void {
    umleitung(seite('admin_collections')
        . ($bearbeiten > 0 ? '&bearbeiten=' . $bearbeiten : '')
        . '&status=' . ($ok ? 'ok' : 'fehler')
        . '&meldung=' . rawurlencode($msg));
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'koll_erstellen' || $aktion === 'koll_speichern') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
        $nameEn = mb_substr(trim((string)($_POST['name_en'] ?? '')), 0, 120);
        $typ = (string)($_POST['typ'] ?? 'theme_week');
        $besch = trim((string)($_POST['beschreibung'] ?? ''));
        $beschEn = trim((string)($_POST['beschreibung_en'] ?? ''));
        $aktiv = !empty($_POST['aktiv']) ? 1 : 0;
        if ($name === '') {
            $weiter(false, 'Name fehlt.', $id);
        }
        if (!in_array($typ, $typen, true)) {
            $weiter(false, 'Ungültiger Kollektions-Typ.', $id);
        }
        $stmt = pdo()->prepare(
            'SELECT COUNT(*) FROM FilmKollektion WHERE Name = ? AND ID_Kollektion <> ?'
        );
        $stmt->execute([$name, $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $weiter(false, 'Eine Kollektion mit diesem Namen existiert bereits.', $id);
        }
        if ($aktion === 'koll_speichern' && $id > 0) {
            pdo()->prepare(
                'UPDATE FilmKollektion SET Name = ?, NameEn = ?, Beschreibung = ?,
                        BeschreibungEn = ?, Typ = ?, Aktiv = ? WHERE ID_Kollektion = ?'
            )->execute([
                $name, $nameEn !== '' ? $nameEn : null,
                $besch !== '' ? $besch : null, $beschEn !== '' ? $beschEn : null,
                $typ, $aktiv, $id,
            ]);
            audit('kollektion_geaendert', 'FilmKollektion#' . $id, $name);
            $weiter(true, 'Kollektion gespeichert.', $id);
        }
        pdo()->prepare(
            'INSERT INTO FilmKollektion (Name, NameEn, Beschreibung, BeschreibungEn, Typ, Aktiv)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $name, $nameEn !== '' ? $nameEn : null,
            $besch !== '' ? $besch : null, $beschEn !== '' ? $beschEn : null,
            $typ, $aktiv,
        ]);
        $neuId = (int)pdo()->lastInsertId();
        audit('kollektion_erstellt', 'FilmKollektion#' . $neuId, $name);
        $weiter(true, 'Kollektion angelegt.', $neuId);
    }

    if ($aktion === 'koll_aktiv') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        pdo()->prepare(
            'UPDATE FilmKollektion SET Aktiv = 1 - Aktiv WHERE ID_Kollektion = ?'
        )->execute([$id]);
        audit('kollektion_status', 'FilmKollektion#' . $id);
        $weiter(true, 'Status umgeschaltet.');
    }

    if ($aktion === 'koll_loeschen') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        pdo()->prepare('DELETE FROM FilmKollektion WHERE ID_Kollektion = ?')->execute([$id]);
        audit('kollektion_geloescht', 'FilmKollektion#' . $id);
        $weiter(true, 'Kollektion gelöscht.');
    }

    if ($aktion === 'koll_film_add') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        $filmId = (int)($_POST['film'] ?? 0);
        $sort = (int)($_POST['sortierung'] ?? 0);
        $notiz = mb_substr(trim((string)($_POST['notiz'] ?? '')), 0, 200);
        $stmt = pdo()->prepare('SELECT COUNT(*) FROM Film WHERE ID_Film = ?');
        $stmt->execute([$filmId]);
        if ($id < 1 || (int)$stmt->fetchColumn() < 1) {
            $weiter(false, 'Film oder Kollektion ungültig.', $id);
        }
        pdo()->prepare(
            'INSERT INTO KollektionFilm (ID_Kollektion, ID_Film, Sortierung, Notiz)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE Sortierung = VALUES(Sortierung), Notiz = VALUES(Notiz)'
        )->execute([$id, $filmId, $sort, $notiz !== '' ? $notiz : null]);
        audit('kollektion_film', 'FilmKollektion#' . $id, 'Film #' . $filmId);
        $weiter(true, 'Film verknüpft.', $id);
    }

    if ($aktion === 'koll_film_remove') {
        $id = (int)($_POST['id_kollektion'] ?? 0);
        $filmId = (int)($_POST['film'] ?? 0);
        pdo()->prepare(
            'DELETE FROM KollektionFilm WHERE ID_Kollektion = ? AND ID_Film = ?'
        )->execute([$id, $filmId]);
        audit('kollektion_film_entfernt', 'FilmKollektion#' . $id, 'Film #' . $filmId);
        $weiter(true, 'Verknüpfung entfernt.', $id);
    }
}

// --- GET data -----------------------------------------------------------------
$bearbeitenId = (int)($_GET['bearbeiten'] ?? 0);
$kollektionen = pdo()->query(
    'SELECT k.ID_Kollektion, k.Name, k.Typ, k.Aktiv,
            (SELECT COUNT(*) FROM KollektionFilm kf
              WHERE kf.ID_Kollektion = k.ID_Kollektion) AS Filmanzahl
       FROM FilmKollektion k ORDER BY k.ID_Kollektion'
)->fetchAll(PDO::FETCH_ASSOC);
$bearbeiten = null;
$bearbeitenFilme = [];
if ($bearbeitenId > 0) {
    $stmt = pdo()->prepare('SELECT * FROM FilmKollektion WHERE ID_Kollektion = ?');
    $stmt->execute([$bearbeitenId]);
    $bearbeiten = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($bearbeiten !== null) {
        $stmt = pdo()->prepare(
            'SELECT kf.ID_Film, kf.Sortierung, kf.Notiz, f.Titel, f.Genre
               FROM KollektionFilm kf JOIN Film f ON f.ID_Film = kf.ID_Film
              WHERE kf.ID_Kollektion = ? ORDER BY kf.Sortierung, f.Titel'
        );
        $stmt->execute([$bearbeitenId]);
        $bearbeitenFilme = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
$alleFilme = pdo()->query('SELECT ID_Film, Titel FROM Film ORDER BY Titel')
    ->fetchAll(PDO::FETCH_ASSOC);

$renderView = true;
