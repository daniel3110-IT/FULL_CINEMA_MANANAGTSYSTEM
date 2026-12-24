# Requirement Rev. 30 — Employee Management, On-Site Management Interface & POS Integration

> **Status:** implemented (core) in Rev. 30 — Dec 2026. Source: client order
> `Neu_Kunde_Anfforderung.txt` (follow-up to Rev. 25). Decoded requirements,
> research, separate **Kalkulation** (estimate) and acceptance criteria.

## Table of contents

- [1. Decoded client requirements](#1-decoded-client-requirements)
- [2. Research](#2-research) — [2.1 POS/cash register](#21-pos--cash-register-integration-ec-card--cash--dec-2026) · [2.2 Touch-monitor](#22-touch-monitor--on-site-operation-via-web) · [2.3 Additional functions](#23-additional-employee-management-functions-r6) · [2.4 RSS feeds](#24-rss-feed-research-client-feed-list-dec-2026)
- [3. Implementation (Rev. 30)](#3-implementation-rev-30)
- [4. Kalkulation (separate estimate, R10)](#4-kalkulation-separate-estimate-r10)
- [5. Acceptance criteria (Rev. 30 core)](#5-acceptance-criteria-rev-30-core)

## 1. Decoded client requirements

| # | Requirement (decoded) | Rev. 30 scope |
|---|---|---|
| R1 | Administrators need **no email** — login with **username only**. | ✅ `Benutzer.Email` nullable; staff login via username; creation form without mandatory email. |
| R2 | Admins **create employee accounts** (username, password, …) sharing admin-area functions; admins do everything, employees e.g. post news + handle visitor service. | ✅ `Mitarbeiter` table + `admin_mitarbeiter` page (mgmt only); hierarchy `mgmt ⊇ mitarbeiter ⊇ kunde`; `admin_news` + `admin_reservierungen` opened for employees. |
| R3 | Admins & employees as **own table**; employees subordinate; **admins are employees too**; employees **only created by admins**; employee management for admins. | ✅ `Mitarbeiter` (Rolle `admin`/`mitarbeiter`, `ID_ErstelltVon` = creating admin); page `admin_mitarbeiter` (requireRolle('mgmt')). |
| R4 | **Management page for cinema management**: on-site film/seat/row selection + pay, snacks/bar buy + pay, touch-monitor operation via web. | ◐ `management` page (ordered, extensible area list) shipped; on-site POS page **planned Rev. 31** (§2.1–2.2). |
| R5 | **EC card (Girocard) + cash at checkout**; integrable **cash register/POS**, configurable via admin (research). | ✅ Config shipped (`kasse_aktiv`, `kasse_zahlarten`, `kasse_provider`, `kasse_terminal_env`); research §2.1; terminal wiring Rev. 31. |
| R6 | Research **2–3 more employee management functions**. | ✅ §2.3: Z-report/cash close, live hall occupancy, snack inventory (+ check-in option). |
| R7 | Management interface + admin pages reachable **via website after staff login**, as an **ordered extensible list**, via a **button at any time**. | ✅ `management` page (data-driven from `verwaltung_bereiche`) + nav button for all staff. |
| R8 | **Extend the API.** | ◐ Design §3.3; endpoints `mitarbeiter`/`kasse` planned Rev. 31 (OpenAPI 1.6.0). |
| R9 | **Chat functions for navigation** (employees & admins) with separate instruction MD files. | ✅ §3.4: two instruction files created; runtime wiring Rev. 31. |
| R10 | New client orders as a **separate calculation (Kalkulation)**. | ✅ §4. |

## 2. Research

### 2.1 POS / cash-register integration (EC card + cash) — Dec 2026

On-site sales need a terminal accepting **Girocard/EC** + **cash** plus a
**TSE** (mandatory in DE since 2025, KassenSichV/UStG §146a). Options for
`kasse_provider`:

| Option | EC/Girocard | Cash drawer | API | Notes |
|---|---|---|---|---|
| **SumUp** | ✅ | via drawer | REST + webhooks | cheap entry (~€19/mo + device), good DE coverage |
| **Zettle (PayPal)** | ✅ | ✅ | REST | fits the Rev. 24 provider abstraction |
| **Stripe Terminal** | ✅ (Girocard weak) | ❌ | REST | card-only alternative |
| **Bank terminal (Worldline/Ingenico)** | ✅ full | ✅ | vendor-specific | most robust for Girocard; bank contract needed |
| **eigen (default)** | via gateway | via gateway | – | CINEHAUS UI + certified payment gateway connector |

**Decision (configurable, Admin → System):** `kasse_provider = eigen|sumup|zettle|stripe`;
terminal key referenced **by env-var name only** (`kasse_terminal_env`).
Payment methods: `kasse_zahlarten = ["bar","ec"]` (extensible).

### 2.2 Touch-monitor / on-site operation via web

No special hardware needed: management pages render **touch-optimised** (large
`ch-btn` targets, kiosk mode via `?modus=touch`) so any browser on a
tablet/monitor works. Planned Rev. 31: dedicated on-site sales page (film →
seat/row pick → pay; snacks/bar → cart → pay) reusing seat plan + Snack
catalogue + `Zahlung` pipeline (simulation mode via `simulations/`).

### 2.3 Additional employee management functions (R6)

1. **Tages-ENDA/Z-Report:** daily totals per payment type from `Zahlung`,
   CSV/PDF export, audit-logged. Low effort, high value.
2. **Live-Saalbelegung:** real-time occupancy per hall from `Res_beinh_Platz`
   (read-only big-screen view) for front-of-house.
3. **Snack-Warenwirtschaft:** stock counts + low-stock alerts (new table
   `Warenbestand`). Medium effort.
4. *(Option)* **Besuchenden-Check-in:** booking-number entry at the door
   (`Reservierung.BuchungsNummer`), status → `abgeholt`.

### 2.4 RSS feed research (client feed list, Dec 2026)

Verified live, integrated in `cinehausdb.sql` (`rss_quellen`):
DE: Serienjunkies.de (`/rss/news.xml`), KINO.de (`/rss/movienews`),
KINOFANS.com (`/category/news/feed/`), Filmdienst (`/rss/magazin`).
EN: Variety (`/feed/`), The Hollywood Reporter (`/feed/`), Deadline (`/feed/`).
**FILMSTARTS.de offers NO public RSS feed** (all common paths return 404,
checked Dec 2026) — German coverage carried by the four DE feeds. Legacy
tagesschau feed + Rev. 25 extra list (`rss_quellen_zusatz`) removed
("alt löschen").

## 3. Implementation (Rev. 30)

### 3.1 Data model (migration: everything is in `kino/sql/cinehausdb.sql`)
- `Benutzer.Email` → **nullable** (staff log in with username; customers unchanged).
- `Benutzer.Rolle` enum extended: `kunde | mitarbeiter | mgmt`.
- New table **`Mitarbeiter`**: `ID_Benutzer` (FK, unique), `PersonalNummer`
  (unique, `P-######`), `Rolle enum('admin','mitarbeiter')`, `Abteilung`,
  `Notiz`, `ID_ErstelltVon` (creating admin, FK SET NULL), `Erstellt`.
  Admins are rows with role `admin` ("admins are employees too").

### 3.2 Roles & pages
- `includes/auth.php`: `hat_rolle()` hierarchy `mgmt ⊇ mitarbeiter ⊇ kunde`;
  new helper `ist_personal()`.
- New pages: `management` (staff hub, ordered extensible list) and
  `admin_mitarbeiter` (mgmt only: create/toggle/role-change employees,
  legacy admin accounts can be synced into the employee table).
- `admin_news` + `admin_reservierungen` relaxed to `requireRolle('mitarbeiter')`.
- `header.php`: Management button for all staff + nav entry "Mitarbeiter" (Haus).
- Test data: `kino/sql/cinehausdb.sql` (one SQL import) + `kino/cli/seed_all.php`
  (one seed command); former per-revision SQL files deprecated.

### 3.3 API extension design (R8, Rev. 31)
- `GET /api?endpunkt=mitarbeiter` (mgmt token): staff list without hashes.
- `POST /api?endpunkt=mitarbeiter`: create employee (username, password, role).
- `GET /api?endpunkt=kasse` (mgmt): daily payment totals (Z-Report basis).
- OpenAPI 1.5.0 → 1.6.0; rate limit + `ApiZugriff` logging as usual.

### 3.4 Staff chat instruction files (R9)
- `docs/02_architecture_and_design/ki_chat_instructions_admins.md`
- `docs/02_architecture_and_design/ki_chat_instructions_employees.md`
They define chat behaviour for navigation help, function instructions and
change requests per role. Runtime wiring (role-aware system prompts) Rev. 31.

## 4. Kalkulation (separate estimate, R10)

Person-days (1 dev ≈ €650/day; AI-assisted ≈ 30 % — see
`docs/04_status_and_history/effort_estimate_ai_vs_developers.md`):

| Work package | Dev days | AI-assisted | Status |
|---|---|---|---|
| SQL consolidation (one file, test data, docs) | 1.5 | 0.5 | ✅ Rev. 30 |
| Roles/employees: schema + auth + admin page + nav | 3 | 1 | ✅ Rev. 30 |
| Management interface (list + button) | 1.5 | 0.5 | ✅ Rev. 30 |
| RSS feed replacement + verification | 0.5 | 0.2 | ✅ Rev. 30 |
| Staff chat instruction files | 1 | 0.3 | ✅ Rev. 30 |
| On-site POS page (seats, snacks, pay, touch mode) | 6 | 2 | ◐ Rev. 31 |
| POS terminal connectors + TSE | 5 | 2 | ◐ Rev. 31/32 |
| API `mitarbeiter`/`kasse` + OpenAPI 1.6.0 | 2 | 0.7 | ◐ Rev. 31 |
| Z-Report + occupancy + inventory (R6) | 4 | 1.5 | ◐ Rev. 31+ |
| **Total remaining** | **17.5** | **≈ 6.2** | |

Cost range for the remaining scope (dev rate €650/day): **€9,800–11,400**
(dev) or **≈ €4,000** AI-assisted; POS hardware ~€100–400 + service ~€5–15/mo
extra.

## 5. Acceptance criteria (Rev. 30 core)

1. `sudo mariadb -u root < kino/sql/cinehausdb.sql` builds/upgrades the FULL
   schema (no other SQL file needed); `php kino/cli/seed_all.php` seeds all
   account-based test data.
2. A staff account can be created without email and logs in with the username.
3. Only `mgmt` opens `admin_mitarbeiter`; employees appear in `Mitarbeiter`
   with creator reference; admins appear as role `admin`.
4. An employee opens news + reservations pages; every other admin page stays
   mgmt-only (403).
5. The Management button is visible for all staff and opens the ordered area
   list; the list is config-driven (`verwaltung_bereiche`) and extensible.
6. RSS section shows the new DE/EN feeds; legacy tagesschau feed removed.