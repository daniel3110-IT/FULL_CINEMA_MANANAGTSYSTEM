# Initial Configuration — Operator Onboarding Checklist

> **Audience:** the cinema operator / website admin after a clean production
> installation (see [`production_runbook.md`](production_runbook.md)).
> **Goal:** configure the cinema from scratch through the Management Interface —
> no demo data, only real operator data.

All pages are reached via `https://<domain>/index.php?seite=<route>` after
logging in as a `mgmt` account.

---

## 1. Company profile & legal data

| Setting | Where | Notes |
|---|---|---|
| Company name / address / country | `admin_system` → company keys (`firma_name`, `firma_strasse`, `firma_ort`, `firma_land`) | printed on receipts, invoices, footer |
| Tax number / VAT id | `admin_system` (`firma_steuernr`, `firma_ust_id`) | used on §14 UStG invoices |
| IBAN | `admin_system` (`firma_konto_iban`) | optional payment note |
| Number prefixes | `admin_system` (`rechnung_prefix`, `buchung_prefix`, `kunden_prefix`) | e.g. `RE-YYYY-#####` |
| VAT rate | `admin_system` (`ust_satz_prozent`) | default 19 |
| Opening hours / location note | `admin_system` (`oeffnung_zeit_text`, `standort_info_text`) | shown in footer/receipts |
| Security switches | `admin_system` | headers ON; HSTS after HTTPS verified |

---

## 2. Halls & seating

1. Open the seating/hall management and define each auditorium with its
   seat plan (rows, seats, seat types, couple seats).
2. Mark hall formats (2D / 2D+3D / IMAX / lounge) so schedule validation and
   the seat map behave correctly.
3. Verify the seating chart page renders the configured halls.

---

## 3. Films & catalogue

| Step | Where |
|---|---|
| Create films (title, genre, FSK, length, price, format, language, premiere) | `admin_films` |
| Set the poster (upload or generated fallback), description DE/EN | `admin_films` |
| Archive retired films (soft delete; archive view) | `admin_films_archive` |
| Curated collections (optional) | `admin_collections` |
| Film series / cast-crew links (optional) | archive metadata fields |

---

## 4. Showtimes & scheduling

- Create screenings (`admin_schedule`): film + hall + date + time.
- Use the weekly Gantt timeline (`admin_timeline`) to spot conflicts.
- 3D / lounge validation is enforced by the schedule logic.
- The POS and the public program read the same `Auffuehrung` rows.

---

## 5. Pricing, loyalty & vouchers

| Topic | Page |
|---|---|
| Dynamic pricing rules (weekend / late-night / per film or hall) | `admin_pricing_rules` |
| Loyalty points & tiers, reward catalogue | `admin_loyalty`, `admin_loyalty_tiers` |
| Voucher code management | `admin_vouchers` |

- Ticket prices are computed server-side (`dynamischen_preis_berechnen()`) —
  never hardcode prices in templates.
- The loyalty tier discount is off by default (`loyalty_tier_rabatt_aktiv=0`).

---

## 6. Snacks & bar

- Manage categories and items in `admin_snacks` (drinks, popcorn, sweets,
  bar cocktails, non-alcoholic, finger food — with allergens and sizes).
- Every item has a price, size label, optional volume/weight and an `Aktiv` flag.
- Snack items appear in the POS “Snacks & Getränke” tab and the public snacks page.

---

## 7. Staff & roles

1. Create employee accounts in `admin_employees` (only admins can create staff).
2. Assign an RBAC role per employee (8 role catalogue: theatre management,
   program planning, box office, admission, concessions/bar, projectionists,
   marketing/events, accounting).
3. Staff log in with their username; roles gate the management interface.
4. Never give `mgmt` to daily staff — use the role catalogue.

---

## 8. POS terminals & payments

| Setting | Page |
|---|---|
| POS enabled / payment methods (cash, EC) | `admin_pos_config` / `admin_system` (`kasse_*` keys) |
| POS provider | `kasse_provider` (own / sumup / zettle / stripe) |
| Payment provider (online) | `admin_system` (`zahlung_anbieter`, `zahlung_modus`) |
| Email delivery | `admin_system` (`mail_modus`, SMTP settings) |
| Tax/discount behaviour | `admin_system` |

POS daily flow: open register (`Kasse öffnen` with opening float) → sell
seats/snacks → daily closing (`Tagesabschluss` / Z-Report) → accounting
(`admin_accounting`).

---

## 9. Optional integrations

| Integration | Where | Default |
|---|---|---|
| AI chat / RAG | `admin_ai`, `admin_knowledge` | off; endpoint configured in the admin panel |
| Nextcloud | `admin_nextcloud` | off (`nextcloud_aktiv=0`) |
| LDAP / SSO | `admin_employees` + LDAP config | local auth by default |
| Webhooks | `admin_webhooks` | off |

Integrations are switchable: `integration_enabled()` resolves
`integrations.json` → environment flag → OFF.

---

## 10. Verification after configuration

- [ ] Home page shows the configured program and premieres
- [ ] Seat map renders a configured showtime
- [ ] POS: showtimes listed, seat map works, test sale + receipt print
- [ ] `/api` endpoints respond with the configured API token
- [ ] Receipts/invoices render company data correctly
- [ ] Security headers present (`curl -I`)

---

*Rev. 65 (2026-12-21) — new operator onboarding guide.*
