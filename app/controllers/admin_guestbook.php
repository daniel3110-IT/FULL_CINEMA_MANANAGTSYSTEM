<?php

/**
 * Controller: admin_guestbook (G8-02 Phase 3) – Logik/State; Ausgabe: app/views/admin_guestbook.php.
 * Admin interface: moderate guestbook (Rev. 4, FR-4, optional).
 * - mgmt only: delete entries (hate-comment protection).
 * - Deletions are audited.
 */

declare(strict_types=1);

requireRolle('mgmt');

$erfolg = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    if (($_POST['aktion'] ?? '') === 'loeschen') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('SELECT name FROM reviews WHERE id = ?');
        $stmt->execute([$id]);
        $g = ($stmt->fetch(PDO::FETCH_ASSOC) ?: null);
        $stmt = pdo()->prepare('DELETE FROM reviews WHERE id = ?');
        $stmt->execute([$id]);
        audit('gaestebuch_geloescht', '#' . $id, (string)($g['name'] ?? ''));
        $erfolg[] = __t('Eintrag gelöscht.', 'Entry deleted.');
    }
    // Rev. 10: moderate contact requests from the chat widget.
    if (($_POST['aktion'] ?? '') === 'kontakt_bearbeitet') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare("UPDATE contact_requests SET status = 'bearbeitet' WHERE id = ?");
        $stmt->execute([$id]);
        audit('kontakt_anfrage_bearbeitet', '#' . $id, '');
        $erfolg[] = __t('Anfrage als bearbeitet markiert.', 'Request marked as handled.');
    }
    if (($_POST['aktion'] ?? '') === 'kontakt_loeschen') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = pdo()->prepare('DELETE FROM contact_requests WHERE id = ?');
        $stmt->execute([$id]);
        audit('kontakt_anfrage_geloescht', '#' . $id, '');
        $erfolg[] = __t('Kontaktanfrage gelöscht.', 'Contact request deleted.');
    }
    // Rev. 46 (M4): Film-Bewertungen moderieren (pending → approved/rejected).
    if (in_array($_POST['aktion'] ?? '', ['bewertung_freigeben', 'bewertung_ablehnen'], true)) {
        $id = (int)($_POST['id'] ?? 0);
        $status = ($_POST['aktion'] ?? '') === 'bewertung_freigeben' ? 'approved' : 'rejected';
        $stmt = pdo()->prepare('UPDATE reviews SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        audit('bewertung_' . ($status === 'approved' ? 'freigegeben' : 'abgelehnt'), '#' . $id, '');
        $erfolg[] = $status === 'approved'
            ? __t('Bewertung freigegeben.', 'Review approved.')
            : __t('Bewertung abgelehnt.', 'Review rejected.');
    }
}

// Rev. 46 (M4): moderation columns; fallback for very old DBs without a status column.
$eintraege = [];
try {
    $eintraege = pdo()->query(
        'SELECT id, name, mail, text, film_id, rating, status, created_at
           FROM reviews ORDER BY id DESC LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    $eintraege = pdo()->query(
        'SELECT id, name, mail, text FROM reviews ORDER BY id DESC LIMIT 200'
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($eintraege as &$zeile) {
        $zeile['film_id'] = null;
        $zeile['rating'] = null;
        $zeile['status'] = 'approved';
        $zeile['created_at'] = null;
    }
    unset($zeile);
}

// Rev. 10: contact requests from the cinema bot chat (handover "human").
$kontaktAnfragen = pdo()->query(
    'SELECT id, created_at, name, email, message, status
     FROM contact_requests ORDER BY id DESC LIMIT 50'
)->fetchAll(PDO::FETCH_ASSOC);

// G8-02 Phase 3: render the view only when the controller did not abort early.
$renderView = true;
