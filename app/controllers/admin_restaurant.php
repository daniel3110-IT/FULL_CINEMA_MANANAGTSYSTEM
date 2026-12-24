<?php

/**
 * Controller: admin_restaurant (Rev. 84 S2c) — gastronomy & restaurant mgmt.
 *
 * Menu CRUD (create + active toggle), menu plan create, table reservation
 * status workflow, kitchen status toggle. RBAC: admin_restaurant =>
 * restaurant.manage (mgmt short-circuit; seeded for Theaterleitung + Bar &
 * Snacks). All writes: CSRF + server validation + audit.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/gastronomy.php';

$restFehler = [];
$restOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'kueche_toggle') {
        $neu = konfiguration('gastro_kitchen_open', '1') === '1' ? '0' : '1';
        $stmt = pdo()->prepare(
            "UPDATE Konfiguration SET Wert = ? WHERE Schlüssel = 'gastro_kitchen_open'"
        );
        $stmt->execute([$neu]);
        audit('gastro_kueche_status', 'gastro_kitchen_open', $neu === '1' ? 'offen' : 'geschlossen');
        umleitung(seite('admin_restaurant') . '&ok=1');
    }

    if ($aktion === 'menuitem_speichern') {
        $kategorie = (string)($_POST['category'] ?? '');
        $name      = trim((string)($_POST['name'] ?? ''));
        $nameEn    = trim((string)($_POST['name_en'] ?? ''));
        $desc      = trim((string)($_POST['description'] ?? ''));
        $descEn    = trim((string)($_POST['description_en'] ?? ''));
        $dietary   = trim((string)($_POST['dietary'] ?? ''));
        $allergene = trim((string)($_POST['allergens'] ?? ''));
        $preis     = (float)str_replace(',', '.', (string)($_POST['price'] ?? '0'));
        $inSeat    = isset($_POST['in_seat']) ? 1 : 0;
        $dietList  = array_values(array_filter(
            array_map('trim', explode(',', $dietary)),
            static fn(string $f): bool => in_array($f, ['vegetarian', 'vegan', 'gluten_free'], true)
        ));
        if (!isset(gastro_kategorien()[$kategorie])) {
            $restFehler[] = __t('Bitte eine Kategorie wählen.', 'Please choose a category.');
        }
        if ($name === '') {
            $restFehler[] = __t('Bitte einen Namen angeben.', 'Please provide a name.');
        }
        if ($preis <= 0 || $preis > 999) {
            $restFehler[] = __t('Bitte einen gültigen Preis angeben.', 'Please provide a valid price.');
        }
        if ($restFehler === []) {
            try {
                $stmt = pdo()->prepare(
                    'INSERT INTO MenuItem
                        (Category, Name, NameEn, Description, DescriptionEn, Dietary,
                         Allergens, Price, InSeat, Active, SortOrder)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)'
                );
                $stmt->execute([
                    $kategorie, $name, $nameEn !== '' ? $nameEn : null,
                    $desc !== '' ? $desc : null, $descEn !== '' ? $descEn : null,
                    $dietList !== [] ? json_encode($dietList) : null,
                    $allergene !== '' ? $allergene : null, $preis, $inSeat,
                ]);
                audit('menuitem_angelegt', '#' . (int)pdo()->lastInsertId(), $name . ' · ' . $kategorie);
                umleitung(seite('admin_restaurant') . '&ok=1');
            } catch (Throwable $e) {
                error_log('[admin_restaurant] menuitem: ' . $e->getMessage());
                $restFehler[] = __t(
                    'Speichern fehlgeschlagen (Schema-Import ausführen).',
                    'Saving failed (run the schema import).'
                );
            }
        }
    }

    if ($aktion === 'menuitem_status') {
        $itemId = (int)($_POST['ID_MenuItem'] ?? 0);
        if ($itemId > 0) {
            $stmt = pdo()->prepare('UPDATE MenuItem SET Active = 1 - Active WHERE ID_MenuItem = ?');
            $stmt->execute([$itemId]);
            audit('menuitem_status', '#' . $itemId, 'Active toggled');
            umleitung(seite('admin_restaurant') . '&ok=1');
        }
    }
    if ($aktion === 'menueplan_speichern') {
        $kind  = (string)($_POST['kind'] ?? 'dinner');
        $titel = trim((string)($_POST['title'] ?? ''));
        $preis = (float)str_replace(',', '.', (string)($_POST['price'] ?? '0'));
        $gang  = max(1, min(9, (int)($_POST['courses'] ?? 2)));
        if (!in_array($kind, ['dinner', 'premiere', 'seasonal'], true) || $titel === '' || $preis <= 0) {
            $restFehler[] = __t('Menüplan-Angaben unvollständig.', 'Menu plan fields incomplete.');
        } else {
            try {
                $stmt = pdo()->prepare(
                    'INSERT INTO MenuPlan (Kind, Title, Description, Courses, Price, Active)
                     VALUES (?, ?, ?, ?, ?, 1)'
                );
                $stmt->execute([
                    $kind, $titel, trim((string)($_POST['description'] ?? '')) ?: null, $gang, $preis,
                ]);
                audit('menueplan_angelegt', '#' . (int)pdo()->lastInsertId(), $titel . ' · ' . $kind);
                umleitung(seite('admin_restaurant') . '&ok=1');
            } catch (Throwable $e) {
                error_log('[admin_restaurant] plan: ' . $e->getMessage());
                $restFehler[] = __t(
                    'Speichern fehlgeschlagen (Schema-Import ausführen).',
                    'Saving failed (run the schema import).'
                );
            }
        }
    }

    if ($aktion === 'reservierung_status') {
        $resId  = (int)($_POST['ID_TableReservation'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if ($resId > 0 && in_array($status, ['confirmed', 'cancelled'], true)) {
            $stmt = pdo()->prepare('UPDATE TableReservation SET Status = ? WHERE ID_TableReservation = ?');
            $stmt->execute([$status, $resId]);
            audit('tischreservierung_status', '#' . $resId, $status);
            umleitung(seite('admin_restaurant') . '&ok=1');
        }
    }
}

if (isset($_GET['ok'])) {
    $restOk = __t('Gespeichert.', 'Saved.');
}

$restKueche = gastro_kitchen_status();
$restItems = [];
$restPlaene = [];
$restReservierungen = [];
try {
    $restItems = pdo()->query(
        'SELECT ID_MenuItem, Category, Name, Price, InSeat, Active
           FROM MenuItem ORDER BY Category, SortOrder, ID_MenuItem LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
    $restPlaene = pdo()->query(
        'SELECT ID_MenuPlan, Kind, Title, Courses, Price, Active
           FROM MenuPlan ORDER BY Kind, ID_MenuPlan LIMIT 100'
    )->fetchAll(PDO::FETCH_ASSOC);
    $restReservierungen = pdo()->query(
        'SELECT r.ID_TableReservation, r.GuestName, r.GuestEmail, r.PartySize, r.Area,
                r.SlotStart, r.Kind, r.Status, r.RecordMode, t.Label AS TableLabel
           FROM TableReservation r
           LEFT JOIN DiningTable t ON t.ID_DiningTable = r.ID_DiningTable
          ORDER BY r.SlotStart DESC LIMIT 100'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('[admin_restaurant] query: ' . $e->getMessage());
    $restFehler[] = __t(
        'Gastronomie-Tabellen nicht verfügbar — app/sql/cinehausdb.sql importieren (Rev. 84 Block).',
        'Gastronomy tables unavailable — import app/sql/cinehausdb.sql (Rev. 84 block).'
    );
}

$renderView = true;
