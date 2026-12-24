# ADR-Rev84-06 — dev/sim ledger isolation (D6)

- **Status:** Accepted (2026-12-24)
- **Decision:** guarded `RecordMode enum('prod','dev','sim')` on 8 ledger tables (`Reservierung`, `Zahlung`, `Rechnung`, `KassenTransaktion`, `MitarbeiterZeiterfassung`, `Schicht`, `TableReservation`, `BarPreorder`) + `Benutzer.AccountMode` stamped into `$_SESSION['account_mode']` at login; `record_mode()` stamps writes; exports filter prod-only by default; sim accounts force the payment simulator.
- **Consequence:** shadow sandbox tables rejected (doubled query surface). Dev/sim fixture accounts: IDs 88001–88002 (`cli/seed_mode_accounts.php`).
