<?php

/**
 * Controller: admin_specials (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_specials.php.
 * Admin-Interface: Specials & Deals (Rev. 8, Phase 4; Rev. 21: + Events).
 * - Create, edit, activate/deactivate – data basis is the
 *   shared table Special (category 'special', 'deal' or 'event');
 *   events can additionally be linked to a film (Special.ID_Film).
 *   Public pages (specials/deals) reflect the state immediately.
 * - The screening assignment itself runs via the Kinoplan
 *   (admin_schedule.php, Feld „Special/Deal").
 * - Every change is audited (AenderungsLog).
 */

declare(strict_types=1);

requireRolle('mgmt');

$fehler = [];
$erfolg = [];

// Rev. 21 (R1): films for the film link – MUST be defined before the POST block
// (validation runs against $filme).
require_once __DIR__ . '/../includes/season.php';   // Rev. 25: SAISON_LABELS/Konstanten
$filme = pdo()->query('SELECT ID_Film, Titel FROM Film WHERE Aktiv = 1 ORDER BY Titel')->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'anlegen' || $aktion === 'ändern') {
        $id           = (int)($_POST['id_special'] ?? 0);
        $name         = trim((string)($_POST['name'] ?? ''));
        $beschreibung = trim((string)($_POST['beschreibung'] ?? ''));
        $kategorie    = (string)($_POST['kategorie'] ?? 'special');
        // Rev. 21 (R1): film link (e.g. for one-off events like a premiere).
        $idFilm       = (int)($_POST['id_film'] ?? 0);
        // Rev. 25: season + target group for seasonal special screenings.
        $saison       = (string)($_POST['saison'] ?? '');
        $zielgruppe   = (string)($_POST['zielgruppe'] ?? 'alle');
        if ($saison !== '' && !array_key_exists($saison, SAISON_LABELS)) {
            $saison = '';
        }
        if (!in_array($zielgruppe, ['alle', 'kinder', 'familie', 'erwachsene'], true)) {
            $zielgruppe = 'alle';
        }
        $saisonWert = $saison !== '' ? $saison : null;   // NULL = keine Saison

        if ($name === '' || mb_strlen($name) > 100) {
            $fehler[] = __t('Bitte einen Namen (max. 100 Zeichen) angeben.', 'Please enter a name (max. 100 characters).');
        }
        if (!in_array($kategorie, ['special', 'deal', 'event'], true)) {
            $fehler[] = __t('Ungültige Kategorie (special, deal oder event).', 'Invalid category (special, deal or event).');
        }
        // Film link optional, but when set: active film must exist.
        $idFilmWert = null;
        if ($idFilm > 0) {
            $gueltig = false;
            foreach ($filme as $f) {
                if ((int)$f['ID_Film'] === $idFilm) {
                    $gueltig = true;
                    break;
                }
            }
            if (!$gueltig) {
                $fehler[] = __t('Ungültige Film-Auswahl.', 'Invalid film selection.');
            } else {
                $idFilmWert = $idFilm;
            }
        }

        if (!$fehler) {
            if ($aktion === 'anlegen') {
                $stmt = pdo()->prepare(
                    'INSERT INTO Special (Name, Beschreibung, Kategorie, ID_Film, Saison, Zielgruppe, Aktiv)
                     VALUES (?, ?, ?, ?, ?, ?, 1)'
                );
                $stmt->execute([$name, $beschreibung, $kategorie, $idFilmWert, $saisonWert, $zielgruppe]);
                audit(
                    'special_angelegt',
                    $name,
                    'Kategorie: ' . $kategorie . ($idFilmWert !== null ? ', Film #' . $idFilmWert : '')
                );
            } else {
                $stmt = pdo()->prepare(
                    'UPDATE Special SET Name = ?, Beschreibung = ?, Kategorie = ?, ID_Film = ?,
                            Saison = ?, Zielgruppe = ?
                     WHERE ID = ?'
                );
                $stmt->execute([$name, $beschreibung, $kategorie, $idFilmWert, $saisonWert, $zielgruppe, $id]);
                audit('special_geaendert', $name, '#' . $id);
            }
            $erfolg[] = __t('Special/Deal/Event gespeichert.', 'Special/deal/event saved.');
        }
    }

    if ($aktion === 'aktiv_toggle') {
        $id = (int)($_POST['id_special'] ?? 0);
        $stmt = pdo()->prepare('UPDATE Special SET Aktiv = 1 - Aktiv WHERE ID = ?');
        $stmt->execute([$id]);
        $stmt = pdo()->prepare('SELECT Name, Aktiv FROM Special WHERE ID = ?');
        $stmt->execute([$id]);
        $s = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        audit(
            'special_aktiv_geaendert',
            (string)($s['Name'] ?? '#' . $id),
            'Aktiv=' . (int)($s['Aktiv'] ?? 0)
        );
        $erfolg[] = __t('Status geändert.', 'Status changed.');
    }
}

$specials = pdo()->query(
    'SELECT sp.ID, sp.Name, sp.Beschreibung, sp.Kategorie, sp.Aktiv, sp.ID_Film,
            f.Titel AS FilmTitel,
            (SELECT COUNT(*) FROM Auffuehrung a
              WHERE a.ID_Special = sp.ID AND a.Datum >= CURDATE()) AS Vorstellungen
     FROM Special sp
     LEFT JOIN Film f ON f.ID_Film = sp.ID_Film
     ORDER BY sp.Kategorie, sp.Name'
)->fetchAll(PDO::FETCH_ASSOC);

$bearbeiten = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = pdo()->prepare('SELECT * FROM Special WHERE ID = ?');
    $stmt->execute([$id]);
    $bearbeiten = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
