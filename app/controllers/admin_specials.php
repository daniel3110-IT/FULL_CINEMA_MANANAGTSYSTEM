<?php

/**
 * Controller: admin_specials (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_specials.php.
 * Admin-Interface: Specials & Deals (Rev. 8, Phase 4; Rev. 21: + Events).
 * - Create, edit, activate/deactivate – data basis is the
 *   shared table Special (category 'special', 'deal' or 'event');
 *   events can additionally be linked to a film (Special.film_id).
 *   Public pages (specials/deals) reflect the state immediately.
 * - The screening assignment itself runs via the Kinoplan
 *   (admin_schedule.php, Feld „Special/Deal").
 * - Every change is audited (audit_log).
 */

declare(strict_types=1);

requireRolle('mgmt');

$fehler = [];
$erfolg = [];

// Rev. 21 (R1): films for the film link – MUST be defined before the POST block
// (validation runs against $filme).
require_once __DIR__ . '/../includes/season.php';   // Rev. 25: SAISON_LABELS/Konstanten
$filme = pdo()->query('SELECT film_id, title FROM films WHERE is_active = 1 ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);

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
        $saisonWert = $saison !== '' ? $saison : null;   // NULL = keine season

        if ($name === '' || mb_strlen($name) > 100) {
            $fehler[] = __t('Bitte einen Namen (max. 100 Zeichen) angeben.', 'Please enter a name (max. 100 characters).');
        }
        if (!in_array($kategorie, ['special', 'deal', 'event'], true)) {
            $fehler[] = __t(
                'Ungültige Kategorie (special, deal oder event).',
                'Invalid category (special, deal or event).'
            );
        }
        // films link optional, but when set: active film must exist.
        $idFilmWert = null;
        if ($idFilm > 0) {
            $gueltig = false;
            foreach ($filme as $f) {
                if ((int)$f['film_id'] === $idFilm) {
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
                    'INSERT INTO specials (name, description, category, film_id, season, target_group, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, 1)'
                );
                $stmt->execute([$name, $beschreibung, $kategorie, $idFilmWert, $saisonWert, $zielgruppe]);
                audit(
                    'special_angelegt',
                    $name,
                    'category: ' . $kategorie . ($idFilmWert !== null ? ', films #' . $idFilmWert : '')
                );
            } else {
                $stmt = pdo()->prepare(
                    'UPDATE specials SET name = ?, description = ?, category = ?, film_id = ?,
                            season = ?, target_group = ?
                     WHERE id = ?'
                );
                $stmt->execute([$name, $beschreibung, $kategorie, $idFilmWert, $saisonWert, $zielgruppe, $id]);
                audit('special_geaendert', $name, '#' . $id);
            }
            $erfolg[] = __t('Special/Deal/Event gespeichert.', 'Special/deal/event saved.');
        }
    }

    if ($aktion === 'aktiv_toggle') {
        $id = (int)($_POST['id_special'] ?? 0);
        $stmt = pdo()->prepare('UPDATE specials SET is_active = 1 - is_active WHERE id = ?');
        $stmt->execute([$id]);
        $stmt = pdo()->prepare('SELECT name, is_active FROM specials WHERE id = ?');
        $stmt->execute([$id]);
        $s = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        audit(
            'special_aktiv_geaendert',
            (string)($s['name'] ?? '#' . $id),
            'is_active=' . (int)($s['is_active'] ?? 0)
        );
        $erfolg[] = __t('Status geändert.', 'Status changed.');
    }
}

$specials = pdo()->query(
    'SELECT sp.id, sp.name, sp.description, sp.category, sp.is_active, sp.film_id,
            f.title AS FilmTitel,
            (SELECT COUNT(*) FROM screenings a
              WHERE a.special_id = sp.id AND a.date >= CURDATE()) AS Vorstellungen
     FROM specials sp
     LEFT JOIN films f ON f.film_id = sp.film_id
     ORDER BY sp.category, sp.name'
)->fetchAll(PDO::FETCH_ASSOC);

$bearbeiten = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = pdo()->prepare('SELECT * FROM specials WHERE id = ?');
    $stmt->execute([$id]);
    $bearbeiten = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;