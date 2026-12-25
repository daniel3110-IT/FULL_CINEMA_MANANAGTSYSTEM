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
        $drinkId = (int)($_POST['id'] ?? 0);
        if ($drinkId > 0) {
            $stmt = pdo()->prepare('UPDATE bar_drinks SET is_active = 1 - is_active WHERE id = ?');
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
                "UPDATE configurations SET value = ? WHERE key_name = 'bar_occupancy_override'"
            );
            $stmt->execute([$wert]);
            audit('bar_auslastung_override', 'bar_occupancy_override', $wert === '' ? 'auto' : $wert);
            umleitung(seite('admin_bar') . '&ok=1');
        }
    }

    if ($aktion === 'vorbestellung_status') {
        $preId  = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if ($preId > 0 && in_array($status, ['prepared', 'delivered', 'cancelled'], true)) {
            $stmt = pdo()->prepare('UPDATE bar_preorders SET status = ? WHERE id = ?');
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
        'SELECT id, category, name, abv, price, is_active
           FROM bar_drinks ORDER BY category, sort_order, id LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
    $barAdminPreorders = pdo()->query(
        'SELECT p.id, p.guest_name, p.guest_email, p.pickup_slot, p.total,
                p.status, p.record_mode, p.created_at, a.date, a.screening_time
           FROM bar_preorders p
           LEFT JOIN screenings a ON a.screening_id = p.screening_id
          ORDER BY p.created_at DESC LIMIT 100'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('[admin_bar] query: ' . $e->getMessage());
    $barAdminFehler[] = __t(
        'Bar-Tabellen nicht verfügbar — app/sql/cinehausdb.sql importieren (Rev. 84 Block).',
        'Bar tables unavailable — import app/sql/cinehausdb.sql (Rev. 84 block).'
    );
}

$renderView = true;
