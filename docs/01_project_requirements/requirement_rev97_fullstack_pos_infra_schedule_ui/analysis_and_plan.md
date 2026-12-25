# Rev. 97 — Full-Stack Fix & UI/UX Architectural Overhaul
## Analysis & Implementation Plan

Status: ACT MODE executed · 2026-12-25

---

## 1. Activated roles (TEMPLATE LIBRARY LOCAL routing)

| Task area | Persona |
|---|---|
| Docker / Authentik SSO | `engineering/senior-infrastructure-engineer.md` + `quality-docs/security-hardening-auditor.md` |
| POS payment repair | `engineering/senior-software-engineer.md` |
| Schedule seeding | `engineering/senior-software-engineer.md` + `skills/cross-platform-scripting/SKILL.md` |
| UI/UX overhaul | `design-ux/senior-ui-ux-designer.md` + `blueprints/testing/layout-regression.md` |
| QA verification | `quality-docs/lead-senior-audit-specialist.md` + `workflows/03-testing-verification.md` |

---

## 2. Slice 1 — Infrastructure / Docker / Authentik SSO

Root causes and fixes:
- Authentik access tokens expired after 1 h → blueprint `01_oidc_cinehaus.yaml` and
  `02_oidc_nextcloud.yaml` now use `access_token_validity: hours=4`.
- PHP session cookie `lifetime: 0` and 30-min inactivity timeout logged users out
  on reload → `includes/auth.php`: cookie + GC + timeout set to 14400 s.
- Silent token refresh: `sso_client.php` gained `refreshToken()`; the callback
  stores `sso_refresh_token` + `sso_token_exp`; `session_start_secure()` renews
  the access token when it is within 60 s of expiry.
- Nextcloud `session_lifetime` 4 h + user_oidc auto redirect in
  `bin/nc-oidc-provision.sh` (fixes the `?direct=1` loop).
- Dolibarr: `DOLI_INSTALL_AUTO: "1"` in `docker-compose.yml` (first-boot install
  without manual wizard), Rev. 94 URL root/volume/healthchecks confirmed.
- Invoice Ninja: `bin/erp-provision.sh` now generates a real random
  `INVOICE_NINJA_APP_KEY` when the .env still has the all-zero placeholder.

## 3. Slice 2 — POS cash/card checkout fix

Root causes:
- Empty `amount_given` (`pos-gegeben` blank) → `pos_zahlung_bar` rejected cash.
- `submitPayment()` read a payform field chain that silently aborted.
- Totals showed `— €` before the first price recalculation.

Fixes:
- `includes/pos_booking.php`: cash default (gegeben = summe when <= 0) for seat and
  snack checkouts; all DECIMAL writes as strict dot-decimal `number_format()`.
- `controllers/admin_pos_api.php`: new JSON endpoint `api=checkout` returning
  `{success, change, receipt_id}` or `{success:false, error}`; auto-opens a
  register session if none exists.
- `assets/js/pos_workspace.js` split (heavy 448-line file):
  core in `pos_workspace.js` (~300 lines), new `pos_checkout.js` (fetch JSON +
  toast notifications), new `pos_numpad.js` (numpad/live search/chips).
- `views/admin_pos.php`: empty total now `0,00 €`.

## 4. Slice 3 — 1-year screening schedule generator

- New `includes/schedule_generator.php` — 365 days × all halls, active +
  archive films (films.is_active = 0), chained showtimes 11:00 → 23:30 with
  duration + 20 min buffer (zero overlap), IMAX/3D hall format rules respected,
  lounge halls get active specials, per hall/date skip = idempotent.
- New `cli/seed_schedule_1year.php` — `php app/cli/seed_schedule_1year.php [--tage=365] [--dry-run]`.
- `controllers/admin_schedule.php` + `views/admin_schedule.php`: POST
  `generate_1year` action + button "1-Jahres-Spielplan erzeugen".

## 5. Slice 4 — POS UI redesign

- New `assets/css/pos_redesign.css` — 100 % viewport width, 70/30 split
  (25 % + 45 % catalog / 30 % cart+numpad+payment), search bar, chips, numpad,
  toast, table selector.
- `views/admin_pos.php`: catalog head (live search + category chips
  All · Tickets · Drinks & Bar · Snacks & Food · Shop), numpad partial in the
  cart column, kiosk tab removed.
- `views/_pos_numpad.php` — 0-9, comma, 00, C, Qty ×, Cash Given / Change €,
  Custom Price €.
- `views/_pos_snacks.php` — unified Gastronomie catalog (drinks/food groups).
- `views/_pos_restaurant.php` — table selector (Table 1-12 vs Counter) and
  reuses the unified catalog panel (parameterised `$posSnackPanel`).
- New standalone kiosk route: enum `Seite::Kiosk`, `pages/kiosk.php`,
  `controllers/kiosk.php`, `views/kiosk.php`, RBAC `pos.use`, app-mode
  allowlists + POS shell includes updated.

## 6. Slice 5 — Management Center & CinemaControl UI

- The 8 sidebar groups in `includes/management_nav.php` already match the
  required list (Start · Auswertung · Programmierung · Vertrieb & Kasse ·
  Admin — Benutzer & Rechte · Admin — System & Infrastruktur ·
  Admin — Inhalte & Katalog · Admin — KI & Logs).
- `includes/admin_panel_shell.php`: nav filter now auto-expands matching
  groups and hides non-matching groups (persisted sidebar accordion already
  existed, incl. Alle aufklappen/zuklappen).
- `views/cinema_control.php` + `assets/css/cinema_control_ui.css`: collapsible
  grouped module switcher (Management Center parity).

## 7. Verification commands

```bash
php -l app/includes/schedule_generator.php
php -l app/cli/seed_schedule_1year.php
php -l app/controllers/admin_pos_api.php
bash dev_and_test/tests/quality_gate.sh
php app/cli/seed_schedule_1year.php --dry-run
curl -fsS http://localhost:8092/ -o /dev/null
curl -fsS http://localhost:8093/ -o /dev/null
```
