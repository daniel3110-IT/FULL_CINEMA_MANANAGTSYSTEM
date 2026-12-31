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
$anzArchiv = (int)(pdo()->query('SELECT COUNT(*) AS n FROM films WHERE is_active = 0')->fetch(PDO::FETCH_ASSOC)['n'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    // Phase II S3-004: split POST handlers (same scope: $aktion, $fehler, $erfolg).
    require __DIR__ . '/_admin_films_save.php';
    require __DIR__ . '/_admin_films_actions.php';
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
    'kollektion' => 0,        // collection_id (0 = all)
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
        pdo()->query('SELECT 1 FROM film_cast_crew LIMIT 1');
        pdo()->query('SELECT 1 FROM cast_crew LIMIT 1');
        $castSucheAktiv = true;
    } catch (Throwable) {
        $castSucheAktiv = false;
    }
}
$archivSql = 'SELECT film_id, title, genre, age_rating, duration, price, loge_price, is_active,
                     format, language, premiere_date, is_classic, release_year, director
                FROM films WHERE 1 = 1';
$archivParams = [];
if ($archivFilter['status'] !== 'alle') {
    $archivSql .= ' AND is_active = ?';
    $archivParams[] = $archivFilter['status'] === 'aktiv' ? 1 : 0;
}
if ($archivFilter['klassiker'] === 'ja') {
    $archivSql .= ' AND is_classic = 1';
} elseif ($archivFilter['klassiker'] === 'nein') {
    $archivSql .= ' AND is_classic = 0';
}
if ($archivFilter['kollektion'] > 0) {
    $archivSql .= ' AND film_id IN (SELECT kf0.film_id FROM collection_films kf0'
        . ' WHERE kf0.collection_id = ?)';
    $archivParams[] = $archivFilter['kollektion'];
}
// Rev. 66 (Slice 4): full-text search (title, director, description, genre;
// cast only when the CastCrew tables exist).
if ($archivFilter['suche'] !== '') {
    $muster = '%' . $archivFilter['suche'] . '%';
    $sucheTeile = ['title LIKE ?', 'director LIKE ?', 'description LIKE ?', 'genre LIKE ?'];
    array_push($archivParams, $muster, $muster, $muster, $muster);
    if ($castSucheAktiv) {
        $sucheTeile[] = 'film_id IN (SELECT fc.film_id FROM film_cast_crew fc'
            . ' JOIN cast_crew cc ON cc.person_id = fc.person_id WHERE cc.name LIKE ?)';
        $archivParams[] = $muster;
    }
    $archivSql .= ' AND (' . implode(' OR ', $sucheTeile) . ')';
}
if ($archivFilter['genre'] !== '') {
    $archivSql .= ' AND genre = ?';
    $archivParams[] = $archivFilter['genre'];
}
if ($archivFilter['jahr'] > 0) {
    $archivSql .= ' AND release_year = ?';
    $archivParams[] = $archivFilter['jahr'];
}
if ($archivFilter['format'] !== '') {
    $archivSql .= ' AND format = ?';
    $archivParams[] = $archivFilter['format'];
}
$archivOrder = [
    'titel'      => 'title ASC',
    'jahr'       => 'release_year ASC, title ASC',
    'klassiker'  => 'is_classic DESC, title ASC',
    'kollektion' => '(SELECT COALESCE(MIN(kf1.sort_order), 999999) FROM collection_films kf1'
        . ' WHERE kf1.film_id = films.film_id) ASC, title ASC',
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
        'SELECT collection_id, name, is_active, type FROM film_collections ORDER BY name'
    )->fetchAll(PDO::FETCH_ASSOC);
    if ($ansicht === 'archiv') {
        $stk = pdo()->query(
            'SELECT kf.film_id, kf.collection_id, k.name
               FROM collection_films kf JOIN film_collections k ON k.collection_id = kf.collection_id
              ORDER BY k.name'
        );
        foreach ($stk->fetchAll(PDO::FETCH_ASSOC) as $zk) {
            $filmKollektionen[(int)$zk['film_id']][] = $zk;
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
            "SELECT DISTINCT genre FROM films WHERE genre <> '' ORDER BY genre"
        )->fetchAll(PDO::FETCH_COLUMN);
        $jahrOptionen = pdo()->query(
            'SELECT DISTINCT release_year FROM films WHERE release_year IS NOT NULL ORDER BY release_year DESC'
        )->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable) {
        // Older DB without Erscheinungsjahr → dropdowns stay empty.
    }
}

// Bearbeitungsmodus?
$bearbeiten = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = pdo()->prepare('SELECT * FROM films WHERE film_id = ?');
    $stmt->execute([$id]);
    $bearbeiten = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
