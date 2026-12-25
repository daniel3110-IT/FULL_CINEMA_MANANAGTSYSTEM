<?php

/**
 * Controller: admin_snacks (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_snacks.php.
 * Admin interface: snacks, drinks & menus (Rev. 8, Phase 4).
 * - Full CRUD: create/edit items & size tiers (ml/g, price,
 *   allergens). Edits take effect immediately in the frontend (menu) and
 *   Kombi-Builder – keine Hardcodes im Frontend.
 * - Soft delete (Aktiv = 0) for items with existing bookings;
 *   hard delete only for unused entries (Res_position check).
 * - Every change is audited (AenderungsLog).
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/snacks.php';

$fehler = [];
$erfolg = [];
$kategorien = snack_kategorien();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'anlegen' || $aktion === 'ändern') {
        $id           = (int)($_POST['id_snack'] ?? 0);
        $kategorie    = (string)($_POST['kategorie'] ?? '');
        $name         = trim((string)($_POST['name'] ?? ''));
        $beschreibung = trim((string)($_POST['beschreibung'] ?? ''));
        $groesse      = trim((string)($_POST['groesse'] ?? ''));
        $volumen      = ($_POST['volumen_ml'] ?? '') !== '' ? (int)$_POST['volumen_ml'] : null;
        $gewicht      = ($_POST['gewicht_g'] ?? '') !== '' ? (int)$_POST['gewicht_g'] : null;
        $preis        = (float)str_replace(',', '.', (string)($_POST['preis'] ?? '0'));
        $allergene    = trim((string)($_POST['allergene'] ?? ''));
        // Rev. 11.1 (A2): combo-capable = combinable in the combo builder.
        $kombifaehig  = isset($_POST['kombifaehig']) ? 1 : 0;

        if (!isset($kategorien[$kategorie])) {
            $fehler[] = __t('Ungültige Kategorie.', 'Invalid category.');
        }
        if ($name === '' || mb_strlen($name) > 100) {
            $fehler[] = __t('Bitte einen Namen (max. 100 Zeichen) angeben.', 'Please enter a name (max. 100 characters).');
        }
        if ($preis < 0 || $preis > 9999.99) {
            $fehler[] = __t('Ungültiger Preis (0 – 9999,99 €).', 'Invalid price (0 – 9999.99 €).');
        }
        if ($volumen !== null && ($volumen < 0 || $volumen > 10000)) {
            $fehler[] = __t('Ungültige Volumenangabe (0 – 10000 ml).', 'Invalid volume (0 – 10000 ml).');
        }
        if ($gewicht !== null && ($gewicht < 0 || $gewicht > 10000)) {
            $fehler[] = __t('Ungültige Gewichtsangabe (0 – 10000 g).', 'Invalid weight (0 – 10000 g).');
        }

        if (!$fehler) {
            if ($aktion === 'anlegen') {
                $stmt = pdo()->prepare(
                    'INSERT INTO snacks (category, name, description, size_label, volume_ml, weight_grams, price, allergens, is_active, combinable)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)'
                );
                $stmt->execute([
                    $kategorie,
                    $name,
                    $beschreibung,
                    $groesse,
                    $volumen,
                    $gewicht,
                    $preis,
                    $allergene,
                    $kombifaehig,
                ]);
                audit('snack_angelegt', $name, 'Kategorie: ' . $kategorie);
            } else {
                $stmt = pdo()->prepare(
                    'UPDATE snacks SET category = ?, name = ?, description = ?, size_label = ?,
                            volume_ml = ?, weight_grams = ?, price = ?, allergens = ?, combinable = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $kategorie,
                    $name,
                    $beschreibung,
                    $groesse,
                    $volumen,
                    $gewicht,
                    $preis,
                    $allergene,
                    $kombifaehig,
                    $id,
                ]);
                audit('snack_geaendert', $name, '#' . $id);
            }
            $erfolg[] = __t('Artikel gespeichert.', 'Item saved.');
        }
    }

    if ($aktion === 'aktiv_toggle') {
        $id = (int)($_POST['id_snack'] ?? 0);
        $stmt = pdo()->prepare('UPDATE snacks SET is_active = 1 - is_active WHERE id = ?');
        $stmt->execute([$id]);
        $stmt = pdo()->prepare('SELECT name, is_active FROM snacks WHERE id = ?');
        $stmt->execute([$id]);
        $s = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        audit(
            'snack_aktiv_geaendert',
            (string)($s['name'] ?? '#' . $id),
            'Aktiv=' . (int)($s['is_active'] ?? 0)
        );
        $erfolg[] = __t('Status geändert (Soft-Delete).', 'Status changed (soft delete).');
    }

    if ($aktion === 'hart_loeschen') {
        $id = (int)($_POST['id_snack'] ?? 0);
        // Hard delete ONLY for unused entries (no bookings).
        $stmt = pdo()->prepare('SELECT COUNT(*) AS n FROM reservation_items WHERE snack_id = ?');
        $stmt->execute([$id]);
        if ((int)($stmt->fetch(PDO::FETCH_ASSOC) ?: null)['n'] > 0) {
            $fehler[] = __t('Dieser Artikel hat Buchungen und kann nur deaktiviert (Soft-Delete) werden.', 'This item has bookings and can only be deactivated (soft delete).');
        } else {
            $stmt = pdo()->prepare('SELECT name FROM snacks WHERE id = ?');
            $stmt->execute([$id]);
            $name = (string)(($stmt->fetch(PDO::FETCH_ASSOC) ?: null)['name'] ?? '#' . $id);
            $stmt = pdo()->prepare('DELETE FROM snacks WHERE id = ?');
            $stmt->execute([$id]);
            audit('snack_geloescht', $name, 'Hard-Delete (unbenutzt)');
            $erfolg[] = __t('Artikel gelöscht.', 'Item deleted.');
        }
    }
}

$katsSql = "'" . implode("','", array_keys($kategorien)) . "'";
$snacks = pdo()->query(
    'SELECT id, category, name, description, size_label, volume_ml, weight_grams, price,
     allergens, is_active, combinable
     FROM snacks
     ORDER BY FIELD(category, ' . $katsSql . '), name, volume_ml, weight_grams'
)->fetchAll(PDO::FETCH_ASSOC);

// Bearbeitungsmodus?
$bearbeiten = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = pdo()->prepare('SELECT * FROM snacks WHERE id = ?');
    $stmt->execute([$id]);
    $bearbeiten = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
