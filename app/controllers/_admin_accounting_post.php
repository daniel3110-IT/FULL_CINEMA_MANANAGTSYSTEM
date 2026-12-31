<?php

/**
 * Partial: admin_accounting – POST actions (kasse_schliessen, rechnung_status).
 * Included by controllers/admin_accounting.php in the same scope
 * ($fehler, $erfolg, ... initialized there). Phase II S3-005 split.
 */

declare(strict_types=1);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf_token'] ?? null);
    $aktion = (string)($_POST['aktion'] ?? '');

    if ($aktion === 'kasse_schliessen') {
        $sessionIdPost = (int)($_POST['session_id'] ?? 0);
        $sessionOffen = $sessionIdPost > 0 ? pos_session_holen($sessionIdPost) : null;
        if ($sessionOffen === null || (string)$sessionOffen['status'] !== 'offen') {
            $fehler[] = __t('Keine offene Kasse vorhanden.', 'No open register session.');
        } else {
            // Rev. 68 (Slice 2): optional Ist-Bestand + Notiz from the Z-report form.
            $istRoh = trim((string)($_POST['ist_bestand'] ?? ''));
            $istBestand = $istRoh !== ''
                ? max(0.0, (float)str_replace(',', '.', $istRoh)) : null;
            $notiz = (string)($_POST['notiz'] ?? '');
            $abschluss = pos_session_schliessen($sessionIdPost, $benutzerId, false, $istBestand, $notiz);
            audit(
                'kasse_abgeschlossen',
                'KassenSession#' . $sessionIdPost,
                'Bar ' . number_format($abschluss['bar_summe'], 2, '.', '')
                    . ' / Karte ' . number_format($abschluss['karte_summe'], 2, '.', '')
                    . ($abschluss['differenz'] !== null
                        ? ' / Differenz ' . number_format((float)$abschluss['differenz'], 2, '.', '')
                        : '')
            );
            $meldungen[] = __t(
                'Tagesabschluss gespeichert – Kasse geschlossen.',
                'Daily closing saved – register closed.'
            )
                . ' Bar: ' . number_format($abschluss['bar_summe'], 2, ',', '.') . ' €'
                . ' · Karte: ' . number_format($abschluss['karte_summe'], 2, ',', '.') . ' €';
        }
    } elseif ($aktion === 'rechnung_status') {
        // Rev. 72 (Slice 6): invoice payment-status workflow (offen|bezahlt|storniert).
        $rid = (int)($_POST['rechnung_id'] ?? 0);
        $neu = (string)($_POST['neuer_status'] ?? '');
        if ($rid > 0 && in_array($neu, ['offen', 'bezahlt', 'storniert'], true)) {
            try {
                $upd = pdo()->prepare('UPDATE invoices SET status = ? WHERE id = ?');
                $upd->execute([$neu, $rid]);
                audit('rechnung_status', 'Rechnung#' . $rid, $neu);
                $meldungen[] = __t('Rechnungsstatus aktualisiert.', 'Invoice status updated.');
            } catch (PDOException) {
                $fehler[] = __t(
                    'Rechnungsstatus konnte nicht gespeichert werden.',
                    'Invoice status could not be saved.'
                );
            }
        } else {
            $fehler[] = __t('Ungültiger Rechnungsstatus.', 'Invalid invoice status.');
        }
    }
}
