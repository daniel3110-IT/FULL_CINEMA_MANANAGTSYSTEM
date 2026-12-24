# ADR-Rev84-02 — Halls 10–15 (D2)

- **Status:** Accepted (2026-12-24)
- **Decision:** additive INSERT IGNORE halls 10–15; 11–14 `lounge`, 15 `club` (guarded enum MODIFY); legacy 8/9 untouched; in-seat service resolved by hall TYPE (`lounge`/`club` ⇒ 8, 9, 11–15); seats via the existing rebuild pattern (class 4 for lounges/club).
- **Consequence:** no renumbering, no data loss; `gastro_inservice_hall_allowed()` reads `Saal.Typ`.
