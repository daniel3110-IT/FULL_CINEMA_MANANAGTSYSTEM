# Requirement Rev. 24 — Payment system, email & PDF invoices, test simulations

> **Status:** Implemented (Rev. 24, December 2026)
> **Source text of the client requirement:** `Bezahlsystem_emailerechnung_implementieren_offen.txt`
> **Languages:** English (main body), English summary at the end — convention 7 in `AGENT.md`

---

## 1. Goal and overview

This requirement covers three connected areas:

1. **Payment system (A):** integration of real payment services (PayPal, Stripe, credit card)
   with configuration via the admin panel → System, plus a fully
   simulated test environment via **ephemeral Docker containers**.
2. **Email & PDF (B):** dispatch of booking confirmations and invoices per
   email (configurable in the admin area), automatic **PDF creation**
   (booking confirmation + invoice with consecutive number ranges), optional
   mailcow integration, simulation operation also via Docker.
3. **Test data & hygiene (C):** CLI generation of 30 test records each for
   both areas; renaming of `logindaten.txt` → `test_credentials.md`.

All functions follow the project conventions (`AGENT.md`): no external
PHP dependencies, secrets only in `.env`/`test_credentials.md`, migration SQL as
root script + idempotent addition in `sql/cinehausdb.sql`, docs in English.

---

## 2. Area A — Payment system

### A1. Real payment systems

| Provider | Integration (concept) |
|---|---|
| PayPal | Orders-v2 API (REST via HTTP, client credentials from env); mode `live` only active with real keys |
| Stripe | PaymentIntents/Checkout REST (API key from env `STRIPE_SECRET_KEY`; key value never in DB/repo) |
| Credit card (Mastercard, Debit/Visa …) | Via payment gateway of the chosen provider (Stripe/PayPal accept cards); direct card is deliberately NOT integrated itself (PSD2/SDA compliance would be outside the project scope) |

- **Model per booking:** create reservation → payment order at the
  configured provider → status in new table `Zahlung` → on success
  create receipt (mail + PDF).
- **Configuration in the admin panel** (`?seite=admin_system`, section "Payment"):
  active provider (`keine|paypal|stripe|kreditkarte`), operating mode
  `simulation` or `live`, simulation base URLs, live keys ONLY as
  env variable names (pattern `ki_api_key_env`).

### A2. Test simulations via Docker (core requirement)

New project subfolder **`simulations/`** — basis for all future
test simulation systems (structure definition in `simulations/README.md`):

```
simulations/
  README.md                  structure + operation (EN)
  simctl.sh                  helper script: start/stop/status/list/logs/clean (ephemeral)
  _common/
    fake_data.py             common generation of fake data (cards, accounts, transactions)
  paypal/      Dockerfile · server.py · fake_data.json
  stripe/      Dockerfile · server.py · fake_data.json
  kreditkarte/ Dockerfile · server.py · fake_data.json
  mail/        Dockerfile · server.py · fake_data.json   (SMTP + HTTP API, Mailpit-like)
```

- **Technology:** simple Python stdlib servers (no pip dependencies in the image),
  one service per container; fake data is generated at container start.
- **Ephemerality (mandatory requirement):** containers are started ONLY on demand of the
  simulation (`docker run --rm -d …`, name `cinehaus-sim-<service>`)
  and deleted again after the user task (`docker rm -f`).
  No daemon operation "in stock".
- **Control from the web:** `admin_system.php` → section "Simulations":
  - Single toggle per simulator (in `Konfiguration.simulationen_aktiv`, JSON)
    on the general system configuration page,
  - Start/stop containers (only role `mgmt`, whitelist of the 4 services,
    no user input in commands, every call logged via `audit()`).
  - Fallback without Docker access of the webserver: `bash simulations/simctl.sh start <service>`
    on the host (documented).
- **Fake test data:** official sandbox conventions are replicated and
  documented (e.g. Stripe test cards `4242 4242 4242 4242`, PayPal sandbox
  buyer/merchant accounts, test BIN ranges for cards). Values and
  credentials of the simulations are collected exclusively in
  **`test_credentials.md`** (section "Simulators") — never in the repo.

### A3. Research results (summary)

- **Stripe:** offers official test mode + test card numbers (documented
  under dashboard.stripe.com/test-cards); payment flows simulatable incl. 3DS.
- **PayPal:** sandbox environment (developer.paypal.com) with sandbox buyer and
  merchant accounts; orders-v2 flow `create → approve → capture`.
- **Credit card:** test numbers per ISO/IEC-7812 Luhn checksum; real tests
  always run via the chosen gateway (no direct acquirer access).
- **Legal notice:** live operation mandatorily requires T&C, revocation
  office mandatory information and (for cards) PSD2 redirect — lies outside this
  implementation and is to be noted in the production checklist.

---

## 3. Area B — Email & PDF invoices

### B1. Number ranges and database

New tables/migration `kino/sql/rev24_zahlungen_rechnungen.sql`:

| Object | Purpose |
|---|---|
| `Benutzer.KundenNummer` (unique, `K-######`) | stable customer number per account |
| `Reservierung.BuchungsNummer` (unique, `B-YYYY-#####`) | booking reference |
| Table `Rechnung` | `RechnungsNummer` (`RE-YYYY-#####`), reference to the reservation, amount, tax, status, PDF path |
| Table `Zahlung` | provider, transaction ID, amount, status (`ausstehend/bestätigt/fehlgeschlagen/erstattet`), timestamp |
| `Konfiguration` keys | company data for receipts, prefixes, email sender, receipt switches |

Comparable systems (Shopware/WooCommerce/Billomat) use exactly this
trio: customer number (master data reference), booking/order number (process),
invoice number (contiguous, year-related, protected series) — was adopted so.
Statutory mandatory information of an invoice (§14 UStG: name/address of both
parties, VAT ID/tax number, date, invoice number, service + day, net/VAT/gross)
are included in the PDF.

### B2. Email dispatch

- New: `kino/includes/mail.php` — own dispatch layer (no libraries):
  - Mode **`php`**: PHP-internal `mail()`,
  - Mode **`smtp`**: simple SMTP client (`fsockopen`, AUTH LOGIN, STARTTLS
    if `openssl` available),
  - Mode **`simulation`**: HTTP POST to the mail simulator (section A2) —
    mails land in the web view of the container instead of being sent for real.
  - Settings in the admin panel → System → section "Email".
- Optional (documented, not core scope): integration of an existing
  mailcow instance (see `notes_existing_docker_systems.txt`) — mailcow provides
  SMTP+IMAP; integration happens via mode `smtp`.

### B3. PDF creation (invoice + booking confirmation)

- New: `kino/includes/pdf.php` — **pure PHP PDF writer** (conforming to "no
  external dependencies"); two layouts: `buchungsbestaetigung` and `rechnung`
  (with all §14 UStG fields from B1).
- Generated receipts are stored under `kino/receipts/` (gitignored); the
  file paths are stored in `Rechnung.PdfPfad`. Alternative/additional export via
  the REST API (endpoint `rechnungen`, see docs `docs/02_architecture_and_design/`).

### B4. CRM/data exchange

The REST API receives endpoints `zahlungen` and `rechnungen` (filter, JSON),
so external CRM/ERP systems can exchange receipts and confirmation data
(existing token/rate-limit concept applies unchanged).

---

## 4. Area C — Test data, trailers, i18n, rename

- **C1 Test data generator:** `kino/cli/seed_sim_test_data.php` generates **30
  records each** (payments/invoices + email receipts) and appends an
  overview of the simulator credentials to `test_credentials.md`
  (file is gitignored — conformant with that).
- **C2 Remove YouTube trailers:** all trailer buttons/embeds and
  admin fields are removed (`film.php`, `home.php`, `footer.php`, `consent.js`,
  `admin_films.php`). DB columns `Film.Trailer`/`TrailerEnUrl` remain for now
  (legacy data), but are no longer read/written anywhere.
- **C3 English translations:** `Film.TitelEn` + `Film.BeschreibungEn`
  (migration, admin maintenance, display with DE fallback if EN empty).
  UI strings keep running via `__t('DE','EN')`.
- **C4 Rename:** `logindaten.txt` → **`test_credentials.md`**; `.gitignore` and
  all references (AGENT.md, README, docs, tests/) adjusted.

---

## 5. Acceptance criteria

1. `php -l` error-free on all changed/new PHP files.
2. Migration `rev24_zahlungen_rechnungen.sql` runs idempotently (executable multiple times).
3. Booking → with active payment service + running simulator: payment status
   `bestätigt`, receipt visible in the mail simulator, PDF in `kino/receipts/`.
4. Simulators start/stop-able from `admin_system` (mgmt) or `simctl.sh`;
   after stop no container exists anymore (`docker ps` empty for `cinehaus-sim-*`).
5. No secrets in the repo; simulation credentials only in `test_credentials.md`.
6. Docs: this document + English summary + README highlight + current_state chapter.

---

## 6. English Summary

**Rev. 24 adds a payment system, email/PDF invoicing and a Docker-based
simulation environment to CINEHAUS.**

- **Payments (A):** provider abstraction for PayPal, Stripe and credit cards
  (cards are processed through the selected gateway; no direct acquirer
  integration by design), configurable under Admin → System. A new top-level
  `simulations/` folder contains one self-contained Docker mock per service
  (Python stdlib only): `paypal`, `stripe`, `kreditkarte`, `mail`. Containers
  are strictly ephemeral — created on demand (`docker run --rm`), removed after
  use — and can be started/stopped from the admin panel (mgmt role, whitelisted
  services, audit-logged) or via `simulations/simctl.sh`. All fake sandbox test
  data follows official conventions (Stripe test cards, PayPal sandbox accounts)
  and is recorded in the intentionally committed fictional-data file
  `test_credentials.md` (see Addendum below).
- **Email & PDF (B):** new number ranges (customer number `K-######`, booking
  number `B-YYYY-#####`, invoice number `RE-YYYY-#####`) with migration for
  `Benutzer`, `Reservierung` plus new tables `Zahlung` and `Rechnung`.
  `includes/mail.php` supports modes `php`, `smtp` (basic client) and
  `simulation` (HTTP to the mail mock). `includes/pdf.php` is a dependency-free
  pure-PHP PDF writer producing German-compliant invoices (§14 UStG fields) and
  booking confirmations, stored under gitignored `kino/receipts/`. Optional
  production path: any existing SMTP server such as mailcow.
- **Hygiene (C):** CLI seeder generates 30 payment/invoice and 30 email/receipt
  test records each; the YouTube trailer feature was removed entirely
  (public pages, consent JS, movie admin); film titles/descriptions gained
  optional English columns with German fallback; `logindaten.txt` was renamed
  and converted to `test_credentials.md` (committed, fictional data only — see
  Addendum below).
- **API:** new read endpoints `zahlungen` and `rechnungen` (OpenAPI updated),
  keeping the existing token/rate-limit model — this also enables CRM/ERP
  exchange of receipts and confirmation data.

---

## 7. Addendum (Rev. 24, second iteration) — file concept, flag switches, docs

1. **`testlogindaten.txt` → `test_credentials.md` (client request):** the file was
   converted to Markdown, **translated into English** and structured in tables so
   that the test data is directly recognizable below each other. It was
   **removed from `.gitignore`** and is from now on deliberately checked in.
   Security separation along the way: the Markdown file contains exclusively
   **fictional** test/demo/simulator data (test accounts with password "test",
   voucher codes, simulator ports/test cards). Real local credentials
   (DB password, admin/owner logins, legacy project remnants) were pulled beforehand into
   the gitignored `.env` as a `CINEHAUS_*` comment block — no data loss,
   no secrets in the repo.
2. **Language switch with flags (client request):** the DE/EN switch in the
   main navigation now shows **inline SVG flags** (DE = tricolour flag,
   EN = simplified Union Jack; coded in `includes/i18n.php::i18n_flagge()`,
   no external files/CDNs) plus **hint text directly at the switch**
   ("Switch language ℹ︎") and tooltips (`title`) on both links. Mobile: only
   flags + tooltips (CSS in `assets/css/cinehaus.css`).
3. **Doc extension:** `GUIDE_Test_Environment.md` received a complete
   overall checklist (section 0) incl. migration, seeds, simulator start and
   verification as well as detail section 4d for payment/email simulations;
   AGENT.md/README.md/simulations README switched to the new file concept.