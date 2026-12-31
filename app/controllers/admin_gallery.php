<?php

/**
 * Controller: admin_gallery (Rev. 48, M1 – Fotogalerie) – Logik/State;
 * Ausgabe: app/views/admin_gallery.php.
 *
 * Admin interface of the photo gallery (mgmt role only):
 * - Upload → app/media/gallery/<slug>_<nnn>.<ext> (lokal, keine Hotlinks)
 * - Title/description DE/EN, sorting, active switch, delete (incl. file)
 * - Every change is audited (AenderungsLog); CSRF on all forms.
 */

declare(strict_types=1);

requireRolle('mgmt');
require_once __DIR__ . '/../includes/gallery.php';
require_once __DIR__ . '/../includes/cms_pair_gate.php';   // Phase II S2-009 (F-072)
require_once __DIR__ . '/../includes/media_pool.php';   // Phase II S2-009 (F-070)

$fehler = [];
$erfolg = [];

// Rev. 52 (S-05): kein SVG-Upload mehr (Stored-XSS-Vektor im Galerie-Bild).
$erlaubteMimes = [
    'image/jpeg'    => 'jpg',
    'image/png'     => 'png',
    'image/webp'    => 'webp',
    'image/avif'    => 'avif',
];

/** Next free file name `<slug>_<nnn>.<ext>` inside the gallery folder. */
function galerie_naechster_dateiname(string $slug, string $ext): string
{
    $max = 0;
    $muster = '/^' . preg_quote($slug, '/') . '_(\d{3,})\.[A-Za-z0-9]+$/';
    $dateien = is_dir(GALERIE_ORDNER) ? (scandir(GALERIE_ORDNER) ?: []) : [];
    foreach ($dateien as $datei) {
        if (preg_match($muster, $datei, $treffer) === 1) {
            $max = max($max, (int)$treffer[1]);
        }
    }
    return $slug . '_' . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT) . '.' . $ext;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');
    $eintraege = galerie_eintraege_lesen();

    if ($aktion === 'hinzufuegen') {
        $titelDe = trim((string)($_POST['titel_de'] ?? ''));
        $titelEn = trim((string)($_POST['titel_en'] ?? ''));
        $textDe  = trim((string)($_POST['text_de'] ?? ''));
        $textEn  = trim((string)($_POST['text_en'] ?? ''));

        if ($titelDe === '' || mb_strlen($titelDe) > 120) {
            $fehler[] = __t('Bitte einen Titel (1–120 Zeichen) angeben.', 'Please enter a title (1–120 characters).');
        }
        if (mb_strlen($titelEn) > 120) {
            $fehler[] = __t('Englischer Titel zu lang (max. 120 Zeichen).', 'English title too long (max. 120 characters).');
        }
        if (mb_strlen($textDe) > 500 || mb_strlen($textEn) > 500) {
            $fehler[] = __t('Beschreibung zu lang (max. 500 Zeichen).', 'Description too long (max. 500 characters).');
        }
        // Phase II S2-009 (F-072): DE/EN pair gate — new uploads are published.
        $chPaarFehler = cms_pair_fehler(
            ['title_en' => $titelEn, 'text_en' => $textEn],
            true,
            __t('Fotogalerie', 'Photo gallery')
        );
        if ($chPaarFehler !== null) {
            $fehler[] = $chPaarFehler;
        }

        $datei = $_FILES['bild_datei'] ?? null;
        $ext = null;
        if (!is_array($datei) || (int)($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $fehler[] = __t('Bitte eine Bilddatei auswählen.', 'Please choose an image file.');
        } elseif ((int)$datei['error'] !== UPLOAD_ERR_OK) {
            $fehler[] = __t(
                'Upload fehlgeschlagen (Datei zu groß oder Übertragungsfehler).',
                'Upload failed (file too large or transfer error).'
            );
        } elseif ((int)$datei['size'] > 5 * 1024 * 1024) {
            $fehler[] = __t('Bilddatei zu groß (max. 5 MB).', 'Image file too large (max. 5 MB).');
        } else {
            $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file((string)$datei['tmp_name']);
            $ext = $erlaubteMimes[$mime] ?? null;
            if ($ext === null) {
                $fehler[] = __t(
                    'Nur Bilddateien erlaubt (JPG, PNG, WEBP, AVIF).',
                    'Only image files allowed (JPG, PNG, WEBP, AVIF).'
                );
            } elseif (!is_uploaded_file((string)$datei['tmp_name'])) {
                $fehler[] = __t('Ungültiger Upload.', 'Invalid upload.');
            }
        }

        if ($fehler === [] && !is_dir(GALERIE_ORDNER)) {
            if (!mkdir(GALERIE_ORDNER, 0775, true) && !is_dir(GALERIE_ORDNER)) {
                $fehler[] = __t('Galerie-Ordner konnte nicht angelegt werden.', 'Gallery folder could not be created.');
            }
        }
        if ($fehler === [] && $ext !== null && is_array($datei)) {
            $neuerName = galerie_naechster_dateiname(galerie_slug($titelDe), $ext);
            if (!move_uploaded_file((string)$datei['tmp_name'], GALERIE_ORDNER . '/' . $neuerName)) {
                $fehler[] = __t('Die Datei konnte nicht gespeichert werden.', 'The file could not be saved.');
            } else {
                $sortierung = 1;
                foreach ($eintraege as $e) {
                    $sortierung = max($sortierung, (int)$e['sortierung'] + 1);
                }
                $eintraege[] = [
                    'id'         => $neuerName,
                    'datei'      => $neuerName,
                    'titel_de'   => $titelDe,
                    'titel_en'   => $titelEn,
                    'text_de'    => $textDe,
                    'text_en'    => $textEn,
                    'sortierung' => $sortierung,
                    'aktiv'      => true,
                ];
                galerie_eintraege_speichern($eintraege);
                audit('galerie_bild_angelegt', $neuerName, $titelDe);
                umleitung(seite('admin_gallery') . '&gespeichert=1');
            }
        }
    }

    if ($aktion === 'speichern') {
        $id         = (string)($_POST['id'] ?? '');
        $titelDe    = trim((string)($_POST['titel_de'] ?? ''));
        $titelEn    = trim((string)($_POST['titel_en'] ?? ''));
        $textDe     = trim((string)($_POST['text_de'] ?? ''));
        $textEn     = trim((string)($_POST['text_en'] ?? ''));
        $sortierung = max(0, min(9999, (int)($_POST['sortierung'] ?? 0)));
        $aktiv      = isset($_POST['aktiv']);

        if ($titelDe === '' || mb_strlen($titelDe) > 120) {
            $fehler[] = __t('Bitte einen Titel (1–120 Zeichen) angeben.', 'Please enter a title (1–120 characters).');
        }
        if (mb_strlen($titelEn) > 120) {
            $fehler[] = __t('Englischer Titel zu lang (max. 120 Zeichen).', 'English title too long (max. 120 characters).');
        }
        if (mb_strlen($textDe) > 500 || mb_strlen($textEn) > 500) {
            $fehler[] = __t('Beschreibung zu lang (max. 500 Zeichen).', 'Description too long (max. 500 characters).');
        }
        // Phase II S2-009 (F-072): DE/EN pair gate — complete pair before publish.
        $chPaarFehler = cms_pair_fehler(
            ['title_en' => $titelEn, 'text_en' => $textEn],
            $aktiv,
            __t('Fotogalerie', 'Photo gallery')
        );
        if ($chPaarFehler !== null) {
            $fehler[] = $chPaarFehler;
        }
        if ($fehler === []) {
            $gefunden = false;
            foreach ($eintraege as $i => $e) {
                if ($e['id'] !== $id) {
                    continue;
                }
                $eintraege[$i]['titel_de']   = $titelDe;
                $eintraege[$i]['titel_en']   = $titelEn;
                $eintraege[$i]['text_de']    = $textDe;
                $eintraege[$i]['text_en']    = $textEn;
                $eintraege[$i]['sortierung'] = $sortierung;
                $eintraege[$i]['aktiv']      = $aktiv;
                $gefunden = true;
                break;
            }
            if (!$gefunden) {
                $fehler[] = __t('Eintrag nicht gefunden.', 'Entry not found.');
            } else {
                galerie_eintraege_speichern($eintraege);
                audit('galerie_eintrag_geaendert', $id, $titelDe);
                umleitung(seite('admin_gallery') . '&gespeichert=1');
            }
        }
    }

    if ($aktion === 'aktiv_toggle') {
        $id = (string)($_POST['id'] ?? '');
        $gefunden = false;
        foreach ($eintraege as $i => $e) {
            if ($e['id'] !== $id) {
                continue;
            }
            $eintraege[$i]['aktiv'] = !$e['aktiv'];
            galerie_eintraege_speichern($eintraege);
            audit('galerie_aktiv_geaendert', $id, 'Aktiv=' . ($eintraege[$i]['aktiv'] ? '1' : '0'));
            $gefunden = true;
            umleitung(seite('admin_gallery') . '&gespeichert=1');
        }
        if (!$gefunden) {
            $fehler[] = __t('Eintrag nicht gefunden.', 'Entry not found.');
        }
    }

    if ($aktion === 'loeschen') {
        $id = (string)($_POST['id'] ?? '');
        $rest = [];
        $geloescht = false;
        foreach ($eintraege as $e) {
            if ($e['id'] === $id) {
                $geloescht = true;
                $pfad = GALERIE_ORDNER . '/' . basename($e['datei']);
                if (is_file($pfad)) {
                    @unlink($pfad);                 // file lives inside the gallery folder only
                }
                audit('galerie_bild_geloescht', $e['datei'], $e['titel_de']);
                continue;
            }
            $rest[] = $e;
        }
        if (!$geloescht) {
            $fehler[] = __t('Eintrag nicht gefunden.', 'Entry not found.');
        } else {
            galerie_eintraege_speichern($rest);
            umleitung(seite('admin_gallery') . '&gespeichert=1');
        }
    }
}

$eintraege = galerie_eintraege_lesen();
foreach ($eintraege as $i => $e) {
    $eintraege[$i]['datei_vorhanden'] = is_file(GALERIE_ORDNER . '/' . $e['datei']);
}

$bearbeiten = null;
if (isset($_GET['edit'])) {
    $editId = (string)$_GET['edit'];
    foreach ($eintraege as $e) {
        if ($e['id'] === $editId) {
            $bearbeiten = $e;
            break;
        }
    }
}

// PRG success feedback (controller → view variable, like admin_ai/admin_system).
$gespeichertFlag = !empty($_GET['gespeichert']);

// Phase II S2-009 (F-070): media pool browser reads app/media (read-only).
$mediaPool = media_pool_ordner();

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
