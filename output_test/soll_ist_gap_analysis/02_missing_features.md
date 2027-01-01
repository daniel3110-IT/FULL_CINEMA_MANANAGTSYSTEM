# 02 — Missing / Unfinished Features vs `/docs` (factual findings)

> Audit date: 2027-01-01 · read-only E2E audit · evidence paths relative to `output_test/`

## 1. Feature areas called out in the audit brief

| Area | Soll (docs / enum) | Ist (live audit) | Verdict |
|---|---|---|---|
| **Group management / group bookings** | Public `gruppenkino` route + `konto` tab (`account` controller comment Rev. 81); enum has NO dedicated admin group-booking route (grep: only `admin_groups_roles` = RBAC groups/roles) | `?seite=gruppenkino` 200 (public); member view embeds it in `account`; `admin_groups_roles` exists (LDAP/RBAC group management, not group bookings); no admin page found for group bookings | PARTIAL — group booking exists only on customer side; no backoffice management page in route inventory |
| **Maintenance functions** | `admin_maintenance` route (Rev. 108 facility management) | 200; UI = "Neue Aufgabe" form (Titel, Kategorie=cleaning, Priorität=medium, Datum) + empty list "Keine Aufgaben." (screenshot 0080). Working but minimal; empty dataset | EXISTS (minimal, empty data) |
| **Ticket cancellations / refunds** | `account` controller: cancel only at Status='reserviert' and ≥ 30 min before screening (server check); `Res_beinh_Platz` freed on cancel | Cancellation path exists in customer `account` (view/controller); no dedicated admin refund route in the enum (`admin_reservations` only); no refund workflow page in the 100-route admin inventory | PARTIAL — customer cancel exists; no admin refund UI observed |
| **Shift scheduling** | Rev. 83 (S20) `admin_shifts` (permission employees.manage) | 200 — 3 collapsed accordion sections (Neue Schicht anlegen / Geplante Schichten / Abdeckung); no visible entries | EXISTS (contents collapsed; depth UNVERIFIED) |
| **Deactivation / locking mechanisms** | Device registration + display config (Rev. 114: `admin_device_registration`, `admin_display_config`; pending pairings, bulk approve/purge); lockout (5 fails/email, 20/IP/15 min) | Routes 200 (screenshots 0088/0089); IP lockout observed live (see 03 report); no explicit user deactivation route in admin inventory beyond `admin_users` (CRUD not verified) | EXISTS for devices; user deactivation UNVERIFIED |
| **Home-page ad slots / management controls** | `renderMarketingAds()` on home/program/specials/gastronomie/bar/galerie (audit playbook §8); `admin_ads` management route | `admin_ads` 200; live home HTML (222,999 bytes) contains **no ad markup** (0 hits for marketing/ad/ch-ad/ad-slot/data-ad); `renderMarketingAdFootnote()` returns '' when `marketing_active_ads_for_context('web', null)` is empty | GAP — no active web ads rendered on home; ad slot effectively invisible in the current environment |
| **Guest/table reservations, gastro** | Rev. 120/121 gastronomy mgmt (`admin_gastro_control`, `admin_restaurant`, `admin_bar`, `admin_floors`) | All routes 200 in super_admin sweep | EXISTS (pages load) |

## 2. Phase II master-plan status (docs baseline vs live)

`docs/project/features/phase_ii_master_plan/STATUS.md` (single source of truth)
lists Wave 1 (F-137a, F-166, F-153, F-158, F-137b) done ✅ and **all of Wave 2–6 as
open ⬜** (21 of 26 slices): S2-A/B/C (schema, migration runner, GDPR toolkit),
S3-A..F (error boundary, structured logs, route metadata registry, API v2, envelope
sunset, rate-limit matrix), S4-A..C (token lint, UI kit docs, accessibility baseline),
S5-A..F (module registry v2, feature flags, i18n coverage, page cache, performance
budgets, PHPStan ramp), S6-A..C (session hardening, parity checklist, backup drills).

## 3. Other route-level gaps found in the 100-route admin inventory

1. `admin_craft` broken (404 super_admin / 405 staff) — F-03.
2. `?seite=pos` 404 on POS surface :8099 (works on :8081) — F-04.
3. `?seite=display` 404 on display surface :8101 (root/key URL works) — F-05.
4. `?seite=logout` 404 on :8099 and :8100 — F-06.
5. `my_account` / `employee_profile` → 404 on public :8081 (management-only) — F-15.
6. Routes `film`, `screening`, `seats` → 400 without params — F-17.

## 4. Backoffice / master-data gaps (cross-reference to 03 report)

- Invoice Ninja: local email login has no admin account (F-07) — **resolved via Authentik
  OIDC SSO (`sso_super_admin`)**: data present (clients, products, invoices RE-2026-0014…);
  residual: "Untitled Company", `/vendors` → "Vendor Portal".
- Nextcloud: data present (WebDAV 26 entries incl. Cinehaus/, Theaterleitung/,
  Vertrieb Events/, Geschäftsführung/, Technik/).
- Dolibarr: admin login OK; product API returns rows (id 133…).
