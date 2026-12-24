<?php

/**
 * Controller: admin_news (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_news.php.
 * Admin-Interface: News / Mini-CMS (Rev. 17).
 * - Rev. 30 (client order): also for role 'mitarbeiter' (create/post news);
 *   'mgmt' also qualifies (role hierarchy mgmt ⊇ mitarbeiter ⊇ kunde).
 * - CMS feature (client request): entries toggleable active/inactive + expiry date
 *   (GueltigBis) – expired news automatically disappear publicly.
 * - Bilingual content (DE required, EN optional with DE fallback).
 * - Changes are audited (AenderungsLog).
 */

declare(strict_types=1);

requireRolle('mitarbeiter');

$fehler = [];
$erfolg = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'speichern') {
        $id         = (int)($_POST['id'] ?? 0);
        $kategorie  = trim((string)($_POST['kategorie'] ?? 'Allgemein'));
        $titelDe    = trim((string)($_POST['titel_de'] ?? ''));
        $textDe     = trim((string)($_POST['text_de'] ?? ''));
        $titelEn    = trim((string)($_POST['titel_en'] ?? ''));
        $textEn     = trim((string)($_POST['text_en'] ?? ''));
        $publiziert = trim((string)($_POST['publiziert'] ?? ''));
        $gueltigBis = trim((string)($_POST['gueltig_bis'] ?? ''));
        $aktiv      = isset($_POST['aktiv']) ? 1 : 0;

        if ($titelDe === '' || $textDe === '') {
            $fehler[] = __t('Deutsche Titel- und Textfelder sind Pflicht (EN optional).', 'German title and text fields are required (EN optional).');
        }
        if ($publiziert !== '' && DateTime::createFromFormat('Y-m-d H:i', $publiziert) === false) {
            $fehler[] = __t('Publikationsdatum muss JJJJ-MM-TT HH:MM sein (oder leer = jetzt).', 'Publication date must be YYYY-MM-DD HH:MM (or empty = now).');
        }
        if ($gueltigBis !== '' && DateTime::createFromFormat('Y-m-d', $gueltigBis) === false) {
            $fehler[] = __t('Ablaufdatum muss JJJJ-MM-TT sein (oder leer = unbegrenzt).', 'Expiry date must be YYYY-MM-DD (or empty = unlimited).');
        }

        if (!$fehler) {
            $pubWert = $publiziert !== '' ? str_replace('T', ' ', $publiziert) . ':00'
                                          : date('Y-m-d H:i:s');
            $bisWert = $gueltigBis !== '' ? $gueltigBis : null;
            if ($id > 0) {
                $stmt = pdo()->prepare(
                    'UPDATE News SET Kategorie = ?, TitelDE = ?, TextDE = ?, TitelEN = ?,
                            TextEN = ?, PubliziertAm = ?, GueltigBis = ?, Aktiv = ?
                     WHERE ID = ?'
                );
                $stmt->execute([$kategorie, $titelDe, $textDe, $titelEn, $textEn, $pubWert, $bisWert, $aktiv, $id]);
                audit('news_geaendert', $titelDe, '#' . $id);
                $erfolg[] = __t('News aktualisiert.', 'News updated.');
            } else {
                $stmt = pdo()->prepare(
                    'INSERT INTO News (Kategorie, TitelDE, TextDE, TitelEN, TextEN,
                                       PubliziertAm, GueltigBis, Aktiv)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$kategorie, $titelDe, $textDe, $titelEn, $textEn, $pubWert, $bisWert, $aktiv]);
                audit('news_angelegt', $titelDe);
                $erfolg[] = __t('News angelegt.', 'News created.');
            }
        }
    }

    if ($aktion === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('UPDATE News SET Aktiv = 1 - Aktiv WHERE ID = ?');
        $stmt->execute([$id]);
        audit('news_aktiv_geaendert', '#' . $id);
        $erfolg[] = __t('Status geändert.', 'Status changed.');
    }

    // Rev. 23: Die RSS-Konfiguration (Master-Schalter + Quellen-Pflege: anlegen/
    // edit/delete/toggle) is now central under Admin interface → System →
    // General (admin_system.php). The old "rss_save" handler is dropped.

    if ($aktion === 'loeschen') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('SELECT TitelDE FROM News WHERE ID = ?');
        $stmt->execute([$id]);
        $zeile = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        if ($zeile !== null) {
            $stmt = pdo()->prepare('DELETE FROM News WHERE ID = ?');
            $stmt->execute([$id]);
            audit('news_geloescht', (string)$zeile['TitelDE'], '#' . $id);
            $erfolg[] = __t('News gelöscht.', 'News deleted.');
        }
    }
}
$eintraege = pdo()->query(
    'SELECT ID, Kategorie, TitelDE, TitelEN, PubliziertAm, GueltigBis, Aktiv
     FROM News ORDER BY PubliziertAm DESC LIMIT 100'
)->fetchAll(PDO::FETCH_ASSOC);

$bearbeiten = null;
if (isset($_GET['edit'])) {
    $stmt = pdo()->prepare('SELECT * FROM News WHERE ID = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $bearbeiten = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
}

/** Public status of an entry (CMS logic: active + not expired). */
function news_status(array $n): array
{
    if ((int)$n['Aktiv'] !== 1) {
        return ['inaktiv', 'storniert'];
    }
    if (
        ($n['GueltigBis'] ?? null) !== null
        && strtotime((string)$n['GueltigBis']) < strtotime(date('Y-m-d'))
    ) {
        return ['abgelaufen', 'storniert'];
    }
    return ['öffentlich (aktiv)', 'ok'];
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
