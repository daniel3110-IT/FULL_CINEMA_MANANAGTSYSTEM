<?php

/**
 * Controller: admin_loyalty_tiers (Rev. 63) — CineClub tier + reward catalog
 * management (mgmt / loyalty.manage). View: views/admin_loyalty_tiers.php.
 * Also hosts the opt-in toggle for the checkout tier discount
 * (`loyalty_tier_rabatt_aktiv`, default OFF).
 */

declare(strict_types=1);

requireRolle('mgmt');

$meldung = isset($_GET['meldung']) ? (string)$_GET['meldung'] : null;
$status = (string)($_GET['status'] ?? '');

$weiter = static function (bool $ok, string $msg): void {
    umleitung(seite('admin_loyalty_tiers') . '&status=' . ($ok ? 'ok' : 'fehler')
        . '&meldung=' . rawurlencode($msg));
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'tier_speichern') {
        $id = (int)($_POST['id_stufe'] ?? 0);
        $bez = mb_substr(trim((string)($_POST['bezeichnung'] ?? '')), 0, 60);
        $min = max(0, (int)($_POST['min_punkte'] ?? 0));
        $rab = (float)str_replace(',', '.', (string)($_POST['rabatt_prozent'] ?? '0'));
        $rab = max(0.0, min(100.0, $rab));
        $zeilen = preg_split('/\r\n|\r|\n/', (string)($_POST['vorteile'] ?? '')) ?: [];
        $vorteile = [];
        foreach ($zeilen as $z) {
            $z = trim($z);
            if ($z !== '') {
                $vorteile[] = mb_substr($z, 0, 200);
            }
        }
        $aktiv = !empty($_POST['aktiv']) ? 1 : 0;
        if ($id < 1 || $bez === '') {
            $weiter(false, 'Ungültige Stufe.');
        }
        pdo()->prepare(
            'UPDATE loyalty_tiers SET label = ?, min_points = ?, discount_percent = ?,
                    perks = ?, is_active = ? WHERE id = ?'
        )->execute([
            $bez, $min, $rab, json_encode($vorteile, JSON_UNESCAPED_UNICODE) ?: '[]', $aktiv, $id,
        ]);
        audit('treue_stufe_geaendert', 'TreueStufe#' . $id, $bez);
        $weiter(true, 'Stufe gespeichert.');
    }

    if ($aktion === 'praemie_speichern') {
        $id = (int)($_POST['id_praemie'] ?? 0);
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 80);
        $besch = mb_substr(trim((string)($_POST['beschreibung'] ?? '')), 0, 255);
        $kosten = max(1, (int)($_POST['punkte_kosten'] ?? 1));
        $typ = (string)($_POST['typ'] ?? 'rabatt');
        if (!in_array($typ, ['freiticket', 'snack', 'rabatt', 'vip'], true)) {
            $weiter(false, 'Ungültiger Prämien-Typ.');
        }
        $wertRoh = trim((string)($_POST['wert'] ?? ''));
        $wert = $wertRoh === '' ? null : max(0.0, (float)str_replace(',', '.', $wertRoh));
        $aktiv = !empty($_POST['aktiv']) ? 1 : 0;
        if ($name === '') {
            $weiter(false, 'Name fehlt.');
        }
        if ($id > 0) {
            pdo()->prepare(
                'UPDATE loyalty_rewards SET name = ?, description = ?, points_cost = ?, type = ?,
                        value = ?, is_active = ? WHERE reward_id = ?'
            )->execute([
                $name, $besch !== '' ? $besch : null, $kosten, $typ, $wert, $aktiv, $id,
            ]);
            audit('treue_praemie_geaendert', 'TreuePraemie#' . $id, $name);
            $weiter(true, 'Prämie gespeichert.');
        }
        pdo()->prepare(
            'INSERT INTO loyalty_rewards (name, description, points_cost, type, value, is_active)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$name, $besch !== '' ? $besch : null, $kosten, $typ, $wert, $aktiv]);
        audit('treue_praemie_erstellt', 'loyalty_rewards', $name);
        $weiter(true, 'Prämie angelegt.');
    }

    if ($aktion === 'praemie_loeschen') {
        $id = (int)($_POST['id_praemie'] ?? 0);
        $stmt = pdo()->prepare('SELECT COUNT(*) FROM member_rewards WHERE reward_id = ?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $weiter(false, 'Prämie hat eingelöste Gutscheine – bitte nur deaktivieren.');
        }
        pdo()->prepare('DELETE FROM loyalty_rewards WHERE reward_id = ?')->execute([$id]);
        audit('treue_praemie_geloescht', 'TreuePraemie#' . $id);
        $weiter(true, 'Prämie gelöscht.');
    }

    if ($aktion === 'toggle_rabatt') {
        $neu = !empty($_POST['rabatt_aktiv']) ? '1' : '0';
        pdo()->prepare(
            'INSERT INTO configurations (`key_name`, `value`, `description`)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)'
        )->execute([
            'loyalty_tier_rabatt_aktiv', $neu,
            'Rev. 63: Stufen-Rabatt (TreueStufe.RabattProzent) im Checkout aktiv',
        ]);
        audit('tier_rabatt_toggle', 'configurations', 'loyalty_tier_rabatt_aktiv=' . $neu);
        $weiter(true, $neu === '1' ? 'Stufen-Rabatt aktiviert.' : 'Stufen-Rabatt deaktiviert.');
    }
}

// --- GET data -----------------------------------------------------------------
$stufen = pdo()->query(
    'SELECT id, key_name, label, min_points, discount_percent, perks, is_active
       FROM loyalty_tiers ORDER BY sort_order, min_points'
)->fetchAll(PDO::FETCH_ASSOC);
$praemien = pdo()->query(
    'SELECT reward_id, name, description, points_cost, type, value, is_active
       FROM loyalty_rewards ORDER BY points_cost, reward_id'
)->fetchAll(PDO::FETCH_ASSOC);
$rabattAktiv = konfiguration('loyalty_tier_rabatt_aktiv', '0') === '1';

$renderView = true;
