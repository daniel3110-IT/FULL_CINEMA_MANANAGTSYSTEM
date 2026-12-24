<?php

/**
 * Controller: write_review (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/write_review.php.
 * Guestbook: write a review.
 * Changes vs. original: prepared statement, CSRF, validation, escaping.
 *
 * Rev. 46 (M4): film ratings – ?film=<ID_Film> shows the film-bound form
 * (1–5 stars + optional text). Logged-in users only; one rating per
 * user and film (idempotent via UQ_Gaestebuch_UserFilm), status 'pending'
 * until approval (Admin interface → Guestbook). Rate limit 5/10 min + audit().
 */

declare(strict_types=1);

$fehler = [];
$erfolg = false;

// Rev. 46 (M4): optionaler Film-Kontext (?film=ID_Film bzw. POST-Feld film).
$filmId = filter_var(
    $_POST['film'] ?? $_GET['film'] ?? 0,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$filmKontext = null;
if ($filmId !== false) {
    $stmt = pdo()->prepare('SELECT ID_Film, Titel, TitelEn, Aktiv FROM Film WHERE ID_Film = ?');
    $stmt->execute([(int)$filmId]);
    $filmKontext = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($filmKontext === null) {
        $filmId = false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);

    if ($filmKontext !== null) {
        // --- Film rating (M4): logged-in users only ---------------------
        $uid = benutzer_id();
        $text = trim((string)($_POST['text'] ?? ''));
        $bewertung = filter_var(
            $_POST['bewertung'] ?? 0,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 5]]
        );
        if ($uid === null) {
            $fehler[] = 'Bitte melden Sie sich an, um einen Film zu bewerten.';
        }
        if ($bewertung === false) {
            $fehler[] = 'Bitte eine Bewertung von 1 bis 5 Sternen wählen.';
        }
        if (mb_strlen($text) > 2000) {
            $fehler[] = 'Der Rezensionstext darf max. 2000 Zeichen lang sein.';
        }
        if (!$fehler) {
            // Rate-Limit: max. 5 Bewertungen je Konto in 10 Minuten.
            $limitStmt = pdo()->prepare(
                'SELECT COUNT(*) AS n FROM gaestebuch
                  WHERE ID_Benutzer = ? AND Erstellt > (NOW() - INTERVAL 10 MINUTE)'
            );
            $limitStmt->execute([$uid]);
            if ((int)($limitStmt->fetch(PDO::FETCH_ASSOC) ?: null)['n'] >= 5) {
                $fehler[] = 'Zu viele Bewertungen in kurzer Zeit – bitte später erneut versuchen.';
            }
        }
        if (!$fehler) {
            $b = benutzer();
            $name = trim((string)($b['Name'] ?? '')) !== '' ? (string)$b['Name'] : 'Mitglied';
            $mail = (string)($b['Email'] ?? '');
            // Idempotent: one rating per user and film (upsert).
            $stmt = pdo()->prepare(
                "INSERT INTO gaestebuch (name, mail, text, ID_Film, ID_Benutzer, Bewertung, Status)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending')
                 ON DUPLICATE KEY UPDATE name = VALUES(name), mail = VALUES(mail),
                   text = VALUES(text), Bewertung = VALUES(Bewertung),
                   Status = 'pending', Erstellt = NOW()"
            );
            $stmt->execute([$name, $mail, $text, (int)$filmKontext['ID_Film'], $uid, (int)$bewertung]);
            audit('film_bewertung', 'Film #' . (int)$filmKontext['ID_Film'], 'Bewertung ' . (int)$bewertung);
            $erfolg = true;
        }
    } else {
        // --- Classic guestbook entry (Rev. 4) – moderation: pending ------
        $name = trim((string)($_POST['name'] ?? ''));
        $mail = trim((string)($_POST['mail'] ?? ''));
        $text = trim((string)($_POST['text'] ?? ''));

        if ($name === '' || mb_strlen($name) > 150) {
            $fehler[] = 'Bitte einen Namen (max. 150 Zeichen) angeben.';
        }
        if (!filter_var($mail, FILTER_VALIDATE_EMAIL) || mb_strlen($mail) > 100) {
            $fehler[] = 'Bitte eine gültige E-Mail-Adresse angeben.';
        }
        if ($text === '' || mb_strlen($text) > 2000) {
            $fehler[] = 'Bitte einen Rezensionstext (max. 2000 Zeichen) angeben.';
        }

        if (!$fehler) {
            $stmt = pdo()->prepare(
                'INSERT INTO gaestebuch (name, mail, text) VALUES (?, ?, ?)'
            );
            $stmt->execute([$name, $mail, $text]);
            $erfolg = true;
        }
    }
}

// Rev. 46 (M4): prefill own rating for the film-bound form.
$eigeneBewertung = null;
if ($filmKontext !== null && benutzer_id() !== null) {
    try {
        $stmt = pdo()->prepare(
            'SELECT Bewertung, text, Status FROM gaestebuch
              WHERE ID_Film = ? AND ID_Benutzer = ? LIMIT 1'
        );
        $stmt->execute([(int)$filmKontext['ID_Film'], benutzer_id()]);
        $eigeneBewertung = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable) {
        $eigeneBewertung = null;
    }
}

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
