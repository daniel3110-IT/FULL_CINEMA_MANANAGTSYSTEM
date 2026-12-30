# SPEC_massive_seed_data_engine.md — Massive Seed Data Engine (Rev. 71)

> **Baseline:** 2026-12-22 · **Wave:** Rev. 71 · **Language:** English · **Tier:** T3
> **Anchors:** `dev_and_test/tes_seed/seed_all.php`, `dev_and_test/tes_seed/seed_synthetic.php`,
> `database/seeds/dev_test/`, single schema `app/sql/cinehausdb.sql`.
> **Status:** PLAN — specification approved in Plan Mode, implementation in Act Mode.

## 1. Goal

An idempotent, high-speed seeding pipeline (`dev_and_test/tes_seed/seed_massive.php`) that generates
5,000–8,000 realistic customer/member accounts plus staff, franchise catalog, and
concessions/ERP/accounting data — without breaking the existing `seed_all.php` chain.

## 2. Invocation & flags

```bash
php dev_and_test/tes_seed/seed_massive.php --target=5000          # default scale
php dev_and_test/tes_seed/seed_massive.php --target=8000          # max scale
php dev_and_test/tes_seed/seed_massive.php --dry-run              # validate, no DB writes
php dev_and_test/tes_seed/seed_massive.php --reset --target=5000  # wipe own bands, then reseed
php dev_and_test/tes_seed/seed_massive.php --only=customers,staff # module subset
```

- CLI-only (`PHP_SAPI !== 'cli'` → 403 exit, same pattern as `seed_all.php`).
- Fixed ID bands (no collision with existing test data):

| Entity                            | ID band |
| --------------------------------- | ------- |
| `Benutzer` customers              | 1000    |
| `Benutzer` staff                  | 60      |
| `Reservierung` bookings           | 500     |
| `Vouchers` / `KassenTransaktion`  | 3000    |
| `Auffuehrung` extra screenings    | 2500    |
| `Film and Film` franchise catalog | 60+     |

- Deterministic PRNG (seeded `mt_srand(71)`) → reproducible datasets across runs.
- Chunked inserts (≤1,000 rows per prepared statement batch) → fast + low memory.
- Progress line every 1,000 rows: `[seed_massive] customers 3000/5000 (ETA 00:12)`.

## 3. Module: Customers & Members (5,000–8,000)

Per account (generated deterministically):

| Field | Generator |
|---|---|
| Name / Email | DE/AT/CH name pool + unique email (`<slug>+<id>@example.org`, fictional) |
| Password | `passwort_hashen()` (argon2id) on a fixed fictional demo password |
| Rolle | `kunde` |
| CineClub tier | weighted bronze 55 % / silver 25 % / gold 15 % / platinum 5 % |
| CinePass Unlimited | ~8 % flatrate subscribers (existing membership table if present) |
| CineCoins | 10–5,000 balance correlated with tier |
| Punch-card | digital stamp count 0–10 (derived loyalty columns) |
| Ü18 token | age-verification flag for ~35 % of adults |
| Bookings | 0–40 `Reservierung` rows over 2019–2026, mixed statuses |
| Reservations | 0–3 active holds referencing future `Auffuehrung` |
| Vouchers | ~15 % single-purpose, ~5 % multi-purpose |
| Refunds | ~7 % with compensation history (`Belege`/audit trail) |

## 4. Module: Staff & LDAP Directory (800–1,200)

- `Benutzer` Rolle `mitarbeiter` (ID band 80000–84999), mapped to the new roles in
  `SPEC_rbac_roles_and_ldap.md` §2 via `MitarbeiterRolle`.
- POS PIN (4-digit, hashed), RFID card ID (hex), shift schedule rows, tip-pool
  share, time-tracking records (if a matching table exists; else documented skip).
- LDAP DN convention `uid=<first>.<last>,ou=people,dc=cinehaus,dc=local` — matches
  the existing LDIF template pattern; groups `cn=<role>` in `ou=groups`.

## 5. Module: Movie & Franchise Catalog (200+ films)

Seeded into `Film` + `Auffuehrung` (multi-week schedule across all halls):

- Franchises: **The Hobbit** (3), **Harry Potter** (8), **Dune** (2), **Avatar** (2),
  **Lord of the Rings** (3), plus classic 4:3 archive films.
- Per film: title (DE/EN), FSK 0/6/12/16/18, runtime, format (`2D`/`3D`), language
  (`DE`/`OV`), premiere date, trailer playlist link (existing `Trailer` field).
- KDM rows (`KDM` table, `SPEC_cinema_control_center.md` §4.3): valid/expiring/expired
  mix for traffic-light testing.
- Schedule: 4–8 weeks × halls × day slots → `Auffuehrung` rows (ID 90000+), realistic
  weekday/weekend distribution.

## 6. Module: Concessions, ERP & Accounting

- **Snack/menu catalog** (500+ items where the schema allows): name, price, VAT split
  (7 % food / 19 % alcohol+merch), LMIV allergens (JSON/text column), recipe/ingredient
  links, stock thresholds.
- **B2B accounts**: schools, clubs, companies with monthly collective invoices.
- **Invoices**: ZUGFeRD / DATEV SKR03 & SKR04 export-ready monthly settlements
  (generated rows + export files under `app/receipts/` in Dev/Test only).
- **Payment provider payouts**: settlement rows matching `KassenZahlung` sums.
- ERP container seeding (Dolibarr/Invoice Ninja/Inkvoice) is covered in
  `SPEC_nextcloud_and_erp_integration.md` §4 — this module feeds the source rows.

## 7. Schema additions (single guarded file)

All new columns/tables appended to `app/sql/cinehausdb.sql` with `IF NOT EXISTS` /
`information_schema` guards (no second SQL file, `AGENT.md` §10). Existing columns are
reused where present; gaps documented in the implementation slice.

## 8. Files

| Path | Purpose |
|---|---|
| `dev_and_test/tes_seed/seed_massive.php` | orchestrator + flags + progress/ETA |
| `dev_and_test/tes_seed/seed_massive/` | per-module generators (customers, staff, catalog, erp) |
| `dev_and_test/tests/test_rev71_seed_static.py` | band/determinism/idempotency tests |
| `docs/guides/setup/seed_dev_test.md` | usage section appended |

## 9. Acceptance criteria

- AC1: `--target=5000` creates exactly 5,000 customer accounts in band 50000–79999.
- AC2: Re-running without `--reset` is idempotent (no duplicates, no errors).
- AC3: `--dry-run` performs zero writes and reports planned counts.
- AC4: `--reset` removes only the fixed bands and reseeds cleanly.
- AC5: Runtime for 5,000 accounts ≤ 60 s on the dev host (chunked inserts).
- AC6: Franchise catalog + KDMs + multi-week schedules present; KDM has all states.
- AC7: `php -l` clean; `code_audit.py` exits 0; static tests green.

## 10. Risks

- Some target entities (CineCoins, punch-cards, ERP invoices) may lack dedicated
  columns → implementation reuses existing loyalty/accounting columns or documents a
  guarded additive column in §7; no destructive change.
- Large writes during dev runs: guarded by `--dry-run` and chunk size; `--reset`
  is the only destructive path (explicit flag + confirmation line).
