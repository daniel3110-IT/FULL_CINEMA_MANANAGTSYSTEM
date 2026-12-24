# Performance-Review (G3-13 / B-13)

> **Stand:** 15.12.2026 · **Methode:** Bezug auf G1-04-Report + statischer
> N+1-Heuristik-Scan über `kino/**/*.php`.

## 1. Indizes (verifiziert in G1-04)

- Archiv-Indizes vorhanden: `IDX_Film_classic` (`is_classic`),
  `IDX_Film_serie` (`series_id`), `IDX_Film_jahr` (`Erscheinungsjahr`).
- Weitere vorhandene Indizes (Auszug): `IDX_Reservierung_Auffuehrung`,
  `IDX_Auffuehrung_Film`, `IDX_Auffuehrung_Special`, `IDX_Snack_Kategorie`,
  `IDX_MailOutbox_Status`, `IDX_Zahlung_Status_Zeit`, `IDX_Rechnung_Reservierung`,
  `IDX_News_Aktiv_Gueltig`, `IDX_Gaestebuch_Film`; Unique-Keys u. a. `UQ_Sitz_belegt`,
  `UQ_Gutschein_Code`, `UQ_Rechnung_Nummer`, `UQ_Benutzer_Email`.
- Details: [`db_fk_index_report.md`](db_fk_index_report.md).

## 2. N+1-Heuristik (statischer Scan)

Scan: jede Zeile mit `foreach`/`while`/`for`, gefolgt von `->query(`/`->prepare(`/
`->execute(` innerhalb der nächsten 12 Zeilen. Treffer wurden manuell gesichtet:

- **Kein bestätigter Lese-N+1-Hotspot** gefunden.
- Treffer sind überwiegend legitime Batch-/Seed-Schleifen (z. B.
  `kino/cli/seed_*.php`, `kino/cli/backup.php`, `kino/cli/csv_export.php`),
  Retry-Schleifen (`numbers.php`, `voucher.php`, `admin_vouchers.php`) oder
  UPDATE/INSERT-Loops in Admin-Handlern (`admin_ai.php`, `admin_nextcloud.php`,
  `admin_employees.php`).
- Unkritisch: `while ($x = $res->fetch_assoc())`-Schleifen über bereits geladene
  Result-Sets (`seats.php`, `admin_reservations.php`) sind kein N+1.

## 3. Umgesetzte Änderungen

- Keine Code-Änderungen in G3-13 (keine belegte N+1-Stelle; Indizes bereits vorhanden).
- Empfehlung für Folge-Review: `admin_statistics.php`-Aggregatqueries bei
  wachsender Datenmenge beobachten (mehrere `COUNT/SUM`-Queries pro Request).

## 4. Abnahme G3-13

- [x] Befundliste erstellt (dieses Dokument + G1-04).
- [x] Keine unnötigen Änderungen vorgenommen; Indizes nachgewiesen.
