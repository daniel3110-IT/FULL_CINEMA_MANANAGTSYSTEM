# Rev. 83 — Phase 1 Deep Audit Report (condensed)

> **Measured:** 2026-12-24 (read-only inspection; shell outage → no runtime probes) · **Tier:** T3
> Methodology: targeted `read_files` on canonical paths (`app/index.php`, includes, compose
> files, operations runbooks, docs hub).

## 1. Repository & stack

- PHP 8.5 + Apache mod_php + MariaDB 11.4 (`cinemagsys`), **no framework/Composer/npm/CDN/build step**.
- `app/` monolith: front controller enum router + legacy alias map; **74 route cases**;
  MVC split (`pages → controllers → views`), legacy one-file pages remain (H-1 migration open).
- `app/api/`: v1 (X-API-Token, 23 endpoints, 300 req/min, token lockout) + **v2** (session member API,
  CSRF header, ownership checks, staff blocked server-side).
- `app/includes/`: RBAC (`route_guard`, `seiten_recht_map`, 8 staff roles, 31+ permissions,
  mgmt short-circuit), `auth_ldap` (LDAP-first, JIT provisioning, `PassHash='!ldap'`),
  `sso_bridge` (Rev. 72, HMAC handoff token), `sso_client` (Rev. 82 Authentik OIDC, PKCE),
  `integrations` (flag file → env → OFF), `erp_client`, `seats_lock`, `pricing_rules`, `loyalty`,
  `qr_ticket`, `webhooks`, i18n `__t(DE,EN)`, `assets.php` (filemtime CSS chain).
- `dev_and_test/`: `docker_containers/` (compose ~20 services + profiles `tools/identity/nextcloud/office/
  mail/sim/sso/sim-bus/erp` + `docker-compose.sim.yml` 33 sims), `tools_dev/` (Control Center GUI +
  `gui_tabs/`, `stack_model/executor/registry`, `docker_proxy` read-only :9736, Rev. 64 backup suite),
  `tests/` (quality_gate, smoke, e2e_rbac, static unittest suites), `bin/demo.sh`.
- `docs/project/topics/` = active hub (9 domains + `00_OPEN_TOPICS/`); `docs/reference/openapi/` (v2 target);
  `docs/guides/operations/` (production runbook, backup/recovery).

## 2. Route inventory (74 enum cases, `app/index.php`)

| Class | Count | Routes (abridged) |
|---|---:|---|
| Public + auth | 27 | home, program, archive, film, screening, seating_chart, seats, reservation, reservation_ticket, combo, snacks, specials, deals, vouchers, news, gallery, reviews, write_review, gruppenkino, member, account, accessibility, imprint, privacy, register, login, logout |
| Internal (admin/mgmt) | 41 | admin_panel, management + 36 shell routes (films, films_archive, schedule, timeline, reservations, users, employees, guestbook, news, gallery, snacks, specials, vouchers, receipts, accounting, accounting_config, time_tracking, statistics, pricing_rules, loyalty, loyalty_tiers, collections, ai, knowledge, api, api_view, webhooks, nextcloud, external_links, saas_links, portale, system, sso, pos_config, scan) + standalone: admin_containers, admin_pos, admin_pos_bon, cinema_control |
| JSON / utility | 6 | chat_status, chat_send, chat_vorschlaege, chat_kontakt, sso, sso_callback |

Requested-but-missing pages: public FAQ/Knowledge Base · Open-Air Cinema + Weather · Events/Rental
manager · Partner/QR-discount manager · Shift Scheduling (removed Rev. 57 — ADR-04 re-add) ·
ERP Sync Monitor · Operator Onboarding/Demo-Cleanup wizard · payroll export.

## 3. Auth / SSO findings

- One shared login endpoint (`?seite=login`), "Kunde/Mitarbeiter" tabs are cosmetic; ONE session
  cookie `CINEHAUSSESS` for public + admin + POS + Cinema Control → **no endpoint/session isolation**.
- LDAP: solid (no local fallback for LDAP accounts, empty-password rejected, Rev. 52 takeover fix).
  Authentik OIDC (PKCE+state) and HMAC SSO bridge exist as foundations for the target SSO.
- POS: permission `pos.use`, standalone window, but **no kiosk lockdown** (no allowlist, no kiosk
  session flag, back-navigation by URL possible) and light theme (Rev. 69; ADR-04 flips to dark).
- Target: three identity domains — see `07_AUTH_DOMAINS_SPEC.md`.

## 4. Container & service dependency findings

- One `cinehaus-web` container serves ALL four apps. Target: 5 app-modes (Option B, ADR-01).
- dev DB published on `127.0.0.1:3306`; phpMyAdmin direct; **Dolibarr + Invoice Ninja share the app
  DB server with `KINO_DB_USER`** → app DB no longer exclusive → split `erp-db` (MariaDB).

## 5. ERP (Dolibarr) findings

- 🔴 `cli/erp_sync.php` posts films+snacks to `/api/index.php/cinehaus/sync` — not a real Dolibarr
  endpoint; `erp_client.php` sends **no `DOLAPIKEY`** → cannot authenticate against real Dolibarr.
- Missing: employee sync, invoices/accounting push, concessions stock movements, time-tracking.
- Good: flag-gated (`erp_dolibarr`), never-throw contract, `erp-provision.sh`, simulator fleet.

## 6. Python tooling findings

- `cinehaus_control_gui.py` (customtkinter, dark blue theme): sidebar, per-container switches, live
  log console, presets, headless `--self-check`; `stack_executor.py` → docker CLI only;
  `stack_registry.json` (groups + `depends_on` + RAM estimates); `gui_tabs/` (Rev. 71).
- Gaps: rename → `CinemaControlSystem`; `.env` editor; collapsible console + command line; batch
  group start/stop; DB health/backup tab; remote Docker-context (Dev only, flag OFF); theme alignment.

## 7. Design system findings

- 🟢 Token architecture mature (`tokens.css` only hex source, `ch-*` components, dark + `[data-theme=
  "light"]`, `luxury.css` gold layer, POS token aliases, own `cinema_control.css`, SVG icons,
  generated hall seat maps, reduced-motion, breakpoints 600/720/960/1024).
- 🔴 **P0: `app/assets/css/tokens.css` contained TWO unresolved merge-conflict blocks** (dark and
  light `:root`) with the Rev. 71/72 POS/luxury tokens inside → repaired in **S1**.
- 🟡 Base palette was Netflix-red (`#e50914`) on ink-navy; gold only an overlay → swapped in **S2**.
- 🟡 POS light (Rev. 69) → dark in S6. Light palette cool blue-white → alabaster/ivory in S2.

## 8. Database findings (details: `06_DATABASE_STRATEGY.md`)

- MariaDB 11.4 confirmed as primary (no PG migration; PG only in Nextcloud/Authentik sidecars).
- Single idempotent schema file; InnoDB/utf8mb4_unicode_ci/UTC; guarded ALTERs; fixed ID-band seeds.
- `pdo()` per-request singleton, real prepares, utf8mb4 — no pooling; keep (no new deps).
- Rev. 64 open-format backup/restore suite exists (SHA256 fail-closed, dry-run restore, drills);
  legacy `cli/backup.php` coexists → converge. No scheduler; no GUI integration yet.
- Two-mode init complete (Mode A `install_clean.php`, Mode B `seed_all.php` + SQL bundle);
  `demo.sh` hard dev-guard. Gap: operator wizard UI.
- 🟡 `00_setup_db_and_users.sql` grants ALL PRIVILEGES to `cinehaus_app` vs documented DML-only.

## 9. Documentation findings

- Rev. 71 `00_EXECUTION_PLAN.md` has **6 dead SPEC links** (specs archived post-implementation).
- Stale tenant docs (`03_tenant_isolation_and_indexing.md` still marks `Mandant` ✅ although Rev. 57
  removed all multi-tenant code); stale route counts; `db.php` docblock vs AGENT.md `db()` shim note.

## 10. Findings summary (severity)

| Sev | Finding | Resolution |
|---|---|---|
| P0 | `tokens.css` merge-conflict markers | S1 (done) + `test_rev83_static.py` gate |
| P0 | Shared login/session across all domains | S8 three-domain split |
| P1 | POS kiosk lockdown missing | S8 kiosk flag + S10 allowlist |
| P1 | ERP sync stub (endpoint + DOLAPIKEY) | S17 real client + sim + monitor |
| P1 | DB not exclusive to Core API; ERP shares DB server | S9 erp-db split + S11–S16 gateway + lockdown |
| P1 | Dead spec links in 00_OPEN_TOPICS | S0 (pointer) + S23 sweep |
| P2 | Stale tenant/route docs · GET SSO token redemption · OIDC id_token verification | S8 hardening + S23 truth-sync |
| P2 | Divergent backup paths, no scheduler, no GUI DB tab | S9 convergence + S22 GUI tab |
| P2 | Missing pages (FAQ, Open-Air, Events, Partner/QR, Shifts, ERP monitor, wizard, payroll) | S17–S21 |
| P3 | `db()` shim doc drift | S23 truth-sync |
