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
            'UPDATE TreueStufe SET Bezeichnung = ?, MinPunkte = ?, RabattProzent = ?,
                    Vorteile = ?, Aktiv = ? WHERE ID_Stufe = ?'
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
                'UPDATE TreuePraemie SET Name = ?, Beschreibung = ?, PunkteKosten = ?, Typ = ?,
                        Wert = ?, Aktiv = ? WHERE ID_Praemie = ?'
            )->execute([
                $name, $besch !== '' ? $besch : null, $kosten, $typ, $wert, $aktiv, $id,
            ]);
            audit('treue_praemie_geaendert', 'TreuePraemie#' . $id, $name);
            $weiter(true, 'Prämie gespeichert.');
        }
        pdo()->prepare(
            'INSERT INTO TreuePraemie (Name, Beschreibung, PunkteKosten, Typ, Wert, Aktiv)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$name, $besch !== '' ? $besch : null, $kosten, $typ, $wert, $aktiv]);
        audit('treue_praemie_erstellt', 'TreuePraemie', $name);
        $weiter(true, 'Prämie angelegt.');
    }

    if ($aktion === 'praemie_loeschen') {
        $id = (int)($_POST['id_praemie'] ?? 0);
        $stmt = pdo()->prepare('SELECT COUNT(*) FROM MitgliedPraemie WHERE ID_Praemie = ?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            $weiter(false, 'Prämie hat eingelöste Gutscheine – bitte nur deaktivieren.');
        }
        pdo()->prepare('DELETE FROM TreuePraemie WHERE ID_Praemie = ?')->execute([$id]);
        audit('treue_praemie_geloescht', 'TreuePraemie#' . $id);
        $weiter(true, 'Prämie gelöscht.');
    }

    if ($aktion === 'toggle_rabatt') {
        $neu = !empty($_POST['rabatt_aktiv']) ? '1' : '0';
        pdo()->prepare(
            'INSERT INTO Konfiguration (`Schlüssel`, `Wert`, `Beschreibung`)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `Wert` = VALUES(`Wert`)'
        )->execute([
            'loyalty_tier_rabatt_aktiv', $neu,
            'Rev. 63: Stufen-Rabatt (TreueStufe.RabattProzent) im Checkout aktiv',
        ]);
        audit('tier_rabatt_toggle', 'Konfiguration', 'loyalty_tier_rabatt_aktiv=' . $neu);
        $weiter(true, $neu === '1' ? 'Stufen-Rabatt aktiviert.' : 'Stufen-Rabatt deaktiviert.');
    }
}

// --- GET data -----------------------------------------------------------------
$stufen = pdo()->query(
    'SELECT ID_Stufe, Schluessel, Bezeichnung, MinPunkte, RabattProzent, Vorteile, Aktiv
       FROM TreueStufe ORDER BY Sortierung, MinPunkte'
)->fetchAll(PDO::FETCH_ASSOC);
$praemien = pdo()->query(
    'SELECT ID_Praemie, Name, Beschreibung, PunkteKosten, Typ, Wert, Aktiv
       FROM TreuePraemie ORDER BY PunkteKosten, ID_Praemie'
)->fetchAll(PDO::FETCH_ASSOC);
$rabattAktiv = konfiguration('loyalty_tier_rabatt_aktiv', '0') === '1';

$renderView = true;
