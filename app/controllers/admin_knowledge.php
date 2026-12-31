<?php

/**
 * Controller: admin_knowledge (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_knowledge.php.
 * Admin interface: knowledge base "Wiki" (Rev. 9, Phase P11 – RAG for the cinema bot).
 * - Create/edit/delete articles (verified content: opening hours,
 *   Hausordnung, Tickets, FAQ …).
 * - "Index now" splits the article into chunks and creates embeddings
 *   (ki_embedding → KiChunk); the chat uses the hits as fact context.
 * - Every change is audited; saving with PRG redirect.
 * Note: indexing requires a reachable AI runtime (Admin interface → AI).
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/rag.php';
require_once __DIR__ . '/../includes/cms_pair_gate.php';   // Phase II S2-009 (F-072/073)

$fehler = [];
$erfolg = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'speichern') {
        $id         = (int)($_POST['id'] ?? 0);
        $titel      = trim((string)($_POST['titel'] ?? ''));
        $titelEn    = trim((string)($_POST['titel_en'] ?? ''));
        $kategorie  = trim((string)($_POST['kategorie'] ?? '')) ?: 'Allgemein';
        $inhalt     = trim((string)($_POST['inhalt'] ?? ''));
        $inhaltEn   = trim((string)($_POST['inhalt_en'] ?? ''));
        $sprache    = in_array((string)($_POST['sprache'] ?? 'de'), ['de', 'en', 'both'], true)
                        ? (string)$_POST['sprache'] : 'de';
        $aktiv      = isset($_POST['aktiv']) ? 1 : 0;
        $indexieren = isset($_POST['indexieren']) && $_POST['indexieren'] === '1';

        if (mb_strlen($titel) < 3 || mb_strlen($titel) > 200) {
            $fehler[] = __t(
                'Der Titel muss zwischen 3 und 200 Zeichen lang sein.',
                'The title must be between 3 and 200 characters.'
            );
        }
        if (mb_strlen($inhalt) < 20) {
            $fehler[] = __t(
                'Der Inhalt ist zu kurz (mindestens 20 Zeichen).',
                'The content is too short (minimum 20 characters).'
            );
        }
        // Phase II S2-009 (F-072/073): DE/EN pair gate — complete or empty,
        // mandatory when the article is published or claims English content.
        $chPaarFehler = cms_pair_fehler(
            ['title_en' => $titelEn, 'content_en' => $inhaltEn],
            $aktiv === 1 || in_array($sprache, ['en', 'both'], true),
            'Wiki'
        );
        if ($chPaarFehler !== null) {
            $fehler[] = $chPaarFehler;
        }
        if ($fehler === []) {
            if ($id > 0) {
                $stmt = pdo()->prepare(
                    'UPDATE wiki_articles SET title = ?, title_en = ?, category = ?, '
                    . 'content = ?, content_en = ?, language = ?, is_active = ? WHERE wiki_id = ?'
                );
                $stmt->execute([$titel, $titelEn, $kategorie, $inhalt, $inhaltEn, $sprache, $aktiv, $id]);
                audit('wiki_artikel_geaendert', '#' . $id, $titel);
            } else {
                $stmt = pdo()->prepare(
                    'INSERT INTO wiki_articles (title, title_en, category, content, content_en, language, is_active) '
                    . 'VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$titel, $titelEn, $kategorie, $inhalt, $inhaltEn, $sprache, $aktiv]);
                $id = (int)pdo()->lastInsertId();
                audit('wiki_artikel_anglegt', '#' . $id, $titel);
            }
            if ($indexieren && $aktiv === 1) {
                try {
                    $anzahl = rag_artikel_indexieren($id);
                    audit('wiki_indexiert', '#' . $id, $anzahl . ' Chunks');
                    umleitung(seite('admin_knowledge') . '&gespeichert=1&indexiert=' . $anzahl);
                } catch (RuntimeException $ex) {
                    $fehler[] = __t(
                        'Artikel gespeichert, aber Indexierung fehlgeschlagen: ',
                        'Article saved, but indexing failed: '
                    )
                              . $ex->getMessage() . __t(
                                  ' (Endpunkt/Modell unter Admin-Interface → KI prüfen, dann „Jetzt indexieren“).',
                                  ' (Check endpoint/model in Admin Interface → AI, then click "Index now").'
                              );
                }
            }
            if ($fehler === []) {
                umleitung(seite('admin_knowledge') . '&gespeichert=1');   // PRG
            }
        }
    }

    if ($aktion === 'indexieren') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $anzahl = rag_artikel_indexieren($id);
            audit('wiki_indexiert', '#' . $id, $anzahl . ' Chunks');
            $erfolg[] = __t(
                'Artikel',
                'Article'
            ) . ' #' . $id . ' ' . __t(
                'indexiert',
                'indexed'
            ) . ' (' . $anzahl . ' ' . __t(
                'Chunks',
                'chunks'
            ) . ').';
        } catch (RuntimeException $ex) {
            $fehler[] = $ex->getMessage();
        }
    }

    if ($aktion === 'indexieren_alle') {
        // Rev. 45: fail fast with an actionable message if no dedicated embedding
        // model is configured (chat models usually cannot create embeddings).
        if (trim(ki_config('ki_embedding_modell')) === '') {
            $fehler[] = __t(
                'Kein Embedding-Modell konfiguriert (Admin-Interface → KI → „Embedding-Modell (RAG)“). ',
                'No embedding model configured (Admin Interface → AI → “Embedding model (RAG)”). '
            )
                      . __t(
                          'Bitte zuerst ein Embedding-Modell eintragen und dann erneut indexieren.',
                          'Please enter an embedding model first, then index again.'
                      );
            $aktion = '';
        } else {
            // Rev. 11: pre-test (one short embedding) so that with an unreachable
            // runtime / unloaded model a CLEAR cause is shown instead of
            // artikelweiser Wiederholung desselben Fehlers.
            try {
                ki_embedding('Verbindungstest Wissensbasis');
            } catch (RuntimeException $ex) {
                $fehler[] = __t(
                    'Embedding nicht möglich – Indexierung abgebrochen: ',
                    'Embedding not possible – indexing aborted: '
                ) . $ex->getMessage();
                $aktion = '';
            }
        }
    }

    if ($aktion === 'indexieren_alle') {
        $gesamt = 0;
        $fehlgeschlagen = 0;
        $rest = pdo()->query('SELECT wiki_id FROM wiki_articles WHERE is_active = 1');
        while ($zeile = $rest->fetch(PDO::FETCH_ASSOC)) {
            try {
                $gesamt += rag_artikel_indexieren((int)$zeile['wiki_id']);
            } catch (RuntimeException $ex) {
                // Rev. 11: no longer abort – run through all articles and
                // Fehler einzeln sammeln (teilweiser Erfolg bleibt nachvollziehbar).
                $fehler[] = __t('Artikel', 'Article') . ' #' . $zeile['wiki_id'] . ': ' . $ex->getMessage();
                $fehlgeschlagen++;
            }
        }
        if ($fehler === []) {
            audit('wiki_alle_indexiert', 'wiki_articles', $gesamt . ' Chunks');
            $erfolg[] = __t(
                'Alle aktiven Artikel indexiert',
                'All active articles indexed'
            ) . ' (' . $gesamt . ' ' . __t(
                'Chunks',
                'chunks'
            ) . ').';
        } elseif ($gesamt > 0) {
            $erfolg[] = $gesamt . ' ' . __t('Chunks indexiert, aber', 'chunks indexed, but') . ' ' . $fehlgeschlagen
                      . ' ' . __t('Artikel fehlgeschlagen (Details oben).', 'articles failed (details above).');
        }
    }

    if ($aktion === 'loeschen') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('SELECT title FROM wiki_articles WHERE wiki_id = ?');
        $stmt->execute([$id]);
        $artikel = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        $stmt = pdo()->prepare('DELETE FROM wiki_articles WHERE wiki_id = ?');
        $stmt->execute([$id]);
        audit('wiki_artikel_geloescht', '#' . $id, (string)($artikel['title'] ?? ''));
        umleitung(seite('admin_knowledge') . '&geloescht=1');   // Chunks via FK CASCADE
    }

    // Rev. 44: Upload .md file(s) for initial knowledge base seeding
    if ($aktion === 'md_import') {
        // Rev. 47 (H-4): counters are read by the redirect below, so they must
        // exist even when the upload selection was empty.
        $importiert = 0;
        $fehlgeschlagen = 0;
        if (empty($_FILES['md_dateien']['name'][0])) {
            $fehler[] = __t('Bitte mindestens eine .md-Datei auswählen.', 'Please select at least one .md file.');
        } else {
            $anzahlDateien = count($_FILES['md_dateien']['name']);
            for ($i = 0; $i < $anzahlDateien; $i++) {
                $dateiName = $_FILES['md_dateien']['name'][$i];
                $tmpName   = $_FILES['md_dateien']['tmp_name'][$i];
                $fehlerCode = $_FILES['md_dateien']['error'][$i];

                if ($fehlerCode !== UPLOAD_ERR_OK) {
                    $fehler[] = __t(
                        'Datei',
                        'File'
                    ) . ' "' . e($dateiName) . '": ' . __t(
                        'Upload fehlgeschlagen (Fehlercode',
                        'upload failed (error code'
                    ) . ' ' . $fehlerCode . ').';
                    $fehlgeschlagen++;
                    continue;
                }

                $dateiExt = strtolower(pathinfo($dateiName, PATHINFO_EXTENSION));
                if ($dateiExt !== 'md' && $dateiExt !== 'markdown') {
                    $fehler[] = __t(
                        'Datei',
                        'File'
                    ) . ' "' . e($dateiName) . '": ' . __t(
                        'Nur .md-Dateien sind erlaubt.',
                        'Only .md files are allowed.'
                    );
                    $fehlgeschlagen++;
                    continue;
                }

                $inhalt = file_get_contents($tmpName);
                if ($inhalt === false) {
                    $fehler[] = __t(
                        'Datei',
                        'File'
                    ) . ' "' . e($dateiName) . '": ' . __t(
                        'Konnte nicht gelesen werden.',
                        'Could not be read.'
                    );
                    $fehlgeschlagen++;
                    continue;
                }

                $titel = pathinfo($dateiName, PATHINFO_FILENAME);
                $titel = str_replace(['_', '-'], ' ', $titel);
                $titel = ucwords(trim($titel));
                if (mb_strlen($titel) < 3) {
                    $titel = $dateiName;
                }

                $stmt = pdo()->prepare(
                    'INSERT INTO wiki_articles (title, category, content, language, is_active) VALUES (?, ?, ?, ?, 1)'
                );
                $sprache = 'de';  // default for uploaded files
                if ($stmt->execute([$titel, 'Importiert', $inhalt, $sprache])) {
                    $wikiId = (int)pdo()->lastInsertId();
                    $importiert++;
                    audit('wiki_md_importiert', '#' . $wikiId, $dateiName);
                } else {
                    $fehler[] = __t(
                        'Datenbankfehler beim Import von',
                        'Database error while importing'
                    ) . ' "' . e($dateiName) . '".';
                    $fehlgeschlagen++;
                }
            }

            if ($importiert > 0) {
                $erfolg[] = $importiert . ' ' . __t('Artikel importiert.', 'articles imported.');
                if ($fehlgeschlagen > 0) {
                    $erfolg[] = $fehlgeschlagen . ' ' . __t('Datei(en) fehlgeschlagen.', 'file(s) failed.');
                }
                // Check if embedding model is configured for auto-indexing
                $embedModell = trim(ki_config('ki_embedding_modell'));
                if ($embedModell === '') {
                    $fehler[] = __t(
                        'Embedding-Modell nicht konfiguriert (Admin-Interface → KI). ',
                        'Embedding model not configured (Admin Interface → AI). '
                    )
                              . __t(
                                  'Bitte zuerst dort eintragen und dann manuell indexieren.',
                                  'Please enter it there first, then index manually.'
                              );
                }
            } elseif ($fehler === []) {
                $fehler[] = __t('Keine Artikel konnten importiert werden.', 'No articles could be imported.');
            }
        }
        umleitung(seite('admin_knowledge') . ($importiert > 0 ? '&gespeichert=1' : ''));
    }
}

$bearbeitenId = (int)($_GET['bearbeiten'] ?? 0);
$bearbeiten = null;
if ($bearbeitenId > 0) {
    $stmt = pdo()->prepare('SELECT wiki_id, title, title_en, category, content, content_en, language, is_active FROM '
        . 'wiki_articles WHERE wiki_id = ?');
    $stmt->execute([$bearbeitenId]);
    $bearbeiten = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null) ?: null;
}

$artikelUebersicht = pdo()->query(
    'SELECT w.wiki_id, w.title, w.title_en, w.category, w.language, w.is_active, w.updated_at,
            (SELECT COUNT(*) FROM ai_chunks c WHERE c.wiki_id = w.wiki_id) AS chunks,
            (SELECT c.model FROM ai_chunks c WHERE c.wiki_id = w.wiki_id
              ORDER BY c.ai_chunk_id DESC LIMIT 1) AS modell
     FROM wiki_articles w
     ORDER BY w.category, w.title'
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: display flags from the query string (view reads no request data).
$gespeichertFlag = isset($_GET['gespeichert']);
$indexiertAnzahl = isset($_GET['indexiert']) ? (int)$_GET['indexiert'] : null;
$geloeschtFlag = isset($_GET['geloescht']);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
