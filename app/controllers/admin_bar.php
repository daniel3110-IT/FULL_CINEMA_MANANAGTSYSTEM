<?php

/**
 * Controller: admin_bar (Rev. 84 S3c) — bar & lounge management.
 *
 * Drinks active toggle, occupancy override (auto|quiet|lively|peak) and the
 * queue-free pre-order pickup queue (status workflow). RBAC: admin_bar =>
 * bar.manage (mgmt short-circuit; seeded for Theaterleitung + Bar & Snacks).
 * All writes: CSRF + validation + audit.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bar.php';

$barAdminFehler = [];
$barAdminOk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'getraenk_status') {
        $drinkId = (int)($_POST['ID_BarDrink'] ?? 0);
        if ($drinkId > 0) {
            $stmt = pdo()->prepare('UPDATE BarDrink SET Active = 1 - Active WHERE ID_BarDrink = ?');
            $stmt->execute([$drinkId]);
            audit('bar_getraenk_status', '#' . $drinkId, 'Active toggled');
            umleitung(seite('admin_bar') . '&ok=1');
        }
    }

    if ($aktion === 'auslastung_override') {
        $wert = (string)($_POST['override'] ?? '');
        if (!in_array($wert, ['', 'quiet', 'lively', 'peak'], true)) {
            $barAdminFehler[] = __t('Ungültiger Auslastungswert.', 'Invalid occupancy value.');
        } else {
            $stmt = pdo()->prepare(
                "UPDATE Konfiguration SET Wert = ? WHERE Schlüssel = 'bar_occupancy_override'"
            );
            $stmt->execute([$wert]);
            audit('bar_auslastung_override', 'bar_occupancy_override', $wert === '' ? 'auto' : $wert);
            umleitung(seite('admin_bar') . '&ok=1');
        }
    }

    if ($aktion === 'vorbestellung_status') {
        $preId  = (int)($_POST['ID_BarPreorder'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if ($preId > 0 && in_array($status, ['prepared', 'delivered', 'cancelled'], true)) {
            $stmt = pdo()->prepare('UPDATE BarPreorder SET Status = ? WHERE ID_BarPreorder = ?');
            $stmt->execute([$status, $preId]);
            audit('bar_vorbestellung_status', '#' . $preId, $status);
            umleitung(seite('admin_bar') . '&ok=1');
        }
    }
}

if (isset($_GET['ok'])) {
    $barAdminOk = __t('Gespeichert.', 'Saved.');
}

$barAdminAuslastung = bar_occupancy();
$barAdminOverride = trim((string)konfiguration('bar_occupancy_override', ''));
$barAdminDrinks = [];
$barAdminPreorders = [];
try {
    $barAdminDrinks = pdo()->query(
        'SELECT ID_BarDrink, Category, Name, Abv, Price, Active
           FROM BarDrink ORDER BY Category, SortOrder, ID_BarDrink LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
    $barAdminPreorders = pdo()->query(
        'SELECT p.ID_BarPreorder, p.GuestName, p.GuestEmail, p.PickupSlot, p.Total,
                p.Status, p.RecordMode, p.CreatedAt, a.Datum, a.Uhrzeit
           FROM BarPreorder p
           LEFT JOIN Auffuehrung a ON a.ID_Auffuehrung = p.ID_Auffuehrung
          ORDER BY p.CreatedAt DESC LIMIT 100'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('[admin_bar] query: ' . $e->getMessage());
    $barAdminFehler[] = __t(
        'Bar-Tabellen nicht verfügbar — app/sql/cinehausdb.sql importieren (Rev. 84 Block).',
        'Bar tables unavailable — import app/sql/cinehausdb.sql (Rev. 84 block).'
    );
}

$renderView = true;
