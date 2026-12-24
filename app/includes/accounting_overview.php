<?php

/**
 * Rev. 69 (Slice 5): accounting aggregates for Management -> Buchungen / Rechnungswesen.
 *
 * - accounting_alle_buchungen(): unified booking list (web guest / web member / POS).
 * - accounting_mitglied_umsatz(): CINEHAUS membership revenue (monthly + annual, member-attributed).
 *
 * Read-only helpers; every query degrades gracefully (empty/zeroed) when optional
 * tables are not migrated.
 */

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

/**
 * Unified booking list: website guest + website member + POS transactions (newest first).
 * @return list<array<string,mixed>>
 */
function accounting_alle_buchungen(int $limit = 150): array
{
    $zeilen = [];

    // Website bookings = reservations that have no POS transaction (guest or member).
    try {
        $web = pdo()->query(
            "SELECT r.ID_Reservierung, r.BuchungsNummer, r.Name, r.Mail, r.Anzahl,
                    r.GesamtPreis, r.Status,
                    re.ID_Rechnung, re.RechnungsNummer, re.Datum, re.PdfPfad, re.Status AS RechnungStatus,
                    CASE WHEN r.ID_Benutzer IS NULL THEN 'guest' ELSE 'member' END AS kundentyp
               FROM Reservierung r
               LEFT JOIN Rechnung re ON re.ID_Reservierung = r.ID_Reservierung
              WHERE r.ID_Auffuehrung IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM KassenTransaktion kt WHERE kt.ID_Reservierung = r.ID_Reservierung)
              ORDER BY r.ID_Reservierung DESC
              LIMIT " . max(1, $limit)
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $web = [];
    }
    foreach ($web as $w) {
        $zeilen[] = [
            'quelle' => (string)$w['kundentyp'] === 'member' ? 'web_member' : 'web_guest',
            'zeit' => !empty($w['Datum']) ? ((string)$w['Datum'] . ' 00:00:00') : '',
            'buchung' => (string)($w['BuchungsNummer'] ?? ('#' . (int)$w['ID_Reservierung'])),
            'kunde' => trim((string)($w['Name'] ?? '') . ' ' . (string)($w['Mail'] ?? '')),
            'typ' => 'web',
            'zahlungsart' => '',
            'betrag' => (float)($w['GesamtPreis'] ?? 0),
            'status' => (string)($w['RechnungStatus'] ?? $w['Status'] ?? ''),
            'pdf_link' => (!empty($w['PdfPfad']) && !empty($w['ID_Rechnung']))
                ? '../receipt_preview.php?id=' . (int)$w['ID_Rechnung']
                : '',
        ];
    }

    // POS transactions (tickets, snacks, combos).
    try {
        $pos = pdo()->query(
            'SELECT t.ID_KassenTransaktion, t.Typ, t.BetragBrutto, t.ErstelltAm,
                    z.Zahlungsart, z.ID_KassenZahlung, z.Status, r.BuchungsNummer
               FROM KassenTransaktion t
               JOIN KassenZahlung z ON z.ID_KassenTransaktion = t.ID_KassenTransaktion
               LEFT JOIN Reservierung r ON r.ID_Reservierung = t.ID_Reservierung
              ORDER BY t.ID_KassenTransaktion DESC
              LIMIT ' . max(1, $limit)
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $pos = [];
    }
    foreach ($pos as $p) {
        $zeilen[] = [
            'quelle' => 'pos',
            'zeit' => (string)($p['ErstelltAm'] ?? ''),
            'buchung' => (string)($p['BuchungsNummer'] ?? ('POS#' . (int)$p['ID_KassenTransaktion'])),
            'kunde' => 'Kassensystem',
            'typ' => (string)$p['Typ'],
            'zahlungsart' => (string)$p['Zahlungsart'],
            'betrag' => (float)$p['BetragBrutto'],
            'status' => (string)$p['Status'],
            'pdf_link' => '../pos_bon_pdf.php?zahlung=' . (int)$p['ID_KassenZahlung'],
        ];
    }

    usort($zeilen, static fn(array $a, array $b): int => strcmp($b['zeit'], $a['zeit']));
    return array_slice($zeilen, 0, max(1, $limit));
}

/**
 * CINEHAUS membership program revenue analytics (monthly + annual recurring).
 *
 * @return array{aktive_mitglieder:int, abos_monat:int, abos_jahr:int,
 *               monat_summe:float, jahr_summe:float, mrr:float, arr:float,
 *               mitglied_gesamt_umsatz:float, mitglied_snack_umsatz:float,
 *               mitglied_ticket_umsatz:float}
 */
function accounting_mitglied_umsatz(): array
{
    $out = [
        'aktive_mitglieder' => 0,
        'abos_monat' => 0,
        'abos_jahr' => 0,
        'monat_summe' => 0.0,
        'jahr_summe' => 0.0,
        'mrr' => 0.0,
        'arr' => 0.0,
        'mitglied_gesamt_umsatz' => 0.0,
        'mitglied_snack_umsatz' => 0.0,
        'mitglied_ticket_umsatz' => 0.0,
    ];

    // Active subscriptions (aktiv / gekuendigt = still paid until period end).
    try {
        $stmt = pdo()->query(
            "SELECT Typ, COUNT(*) AS n, COALESCE(SUM(Preis), 0) AS s
               FROM MitgliedAbo
              WHERE Status IN ('aktiv', 'gekuendigt') AND GueltigBis >= CURDATE()
              GROUP BY Typ"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ((string)$row['Typ'] === 'monat') {
                $out['abos_monat'] = (int)$row['n'];
                $out['monat_summe'] = round((float)$row['s'], 2);
            } elseif ((string)$row['Typ'] === 'jahr') {
                $out['abos_jahr'] = (int)$row['n'];
                $out['jahr_summe'] = round((float)$row['s'], 2);
            }
        }
        $countStmt = pdo()->query(
            "SELECT COUNT(DISTINCT ID_Benutzer) FROM MitgliedAbo
              WHERE Status IN ('aktiv', 'gekuendigt') AND GueltigBis >= CURDATE()"
        );
        $out['aktive_mitglieder'] = (int)$countStmt->fetchColumn();
    } catch (PDOException) {
        // MitgliedAbo not migrated — zeroed analytics.
    }
    $out['mrr'] = round($out['monat_summe'] + $out['jahr_summe'] / 12.0, 2);
    $out['arr'] = round($out['monat_summe'] * 12.0 + $out['jahr_summe'], 2);

    // Member-attributed booking revenue (bookings by users with a membership).
    try {
        $stmt = pdo()->query(
            "SELECT COALESCE(SUM(r.GesamtPreis), 0)
               FROM Reservierung r
               JOIN Benutzer b ON b.ID_Benutzer = r.ID_Benutzer
              WHERE b.Mitgliedschaft IN ('monat', 'jahr')"
        );
        $out['mitglied_gesamt_umsatz'] = round((float)$stmt->fetchColumn(), 2);
    } catch (PDOException) {
        $out['mitglied_gesamt_umsatz'] = 0.0;
    }
    try {
        $stmt = pdo()->query(
            "SELECT COALESCE(SUM(rp.Anzahl * rp.Einzelpreis), 0)
               FROM Res_position rp
               JOIN Reservierung r ON r.ID_Reservierung = rp.ID_Reservierung
               JOIN Benutzer b ON b.ID_Benutzer = r.ID_Benutzer
              WHERE b.Mitgliedschaft IN ('monat', 'jahr')"
        );
        $out['mitglied_snack_umsatz'] = round((float)$stmt->fetchColumn(), 2);
    } catch (PDOException) {
        $out['mitglied_snack_umsatz'] = 0.0;
    }
    $out['mitglied_ticket_umsatz'] = round(
        max(0.0, $out['mitglied_gesamt_umsatz'] - $out['mitglied_snack_umsatz']),
        2
    );

    return $out;
}
