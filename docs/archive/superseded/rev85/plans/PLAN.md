# PLAN.md — CINEHAUS Slices 1–7 (Plan → Act Handoff)

> **Generated:** 2026-12-22 (PLAN MODE) · **Executed in:** ACT MODE
> **Project:** FULL_CINEMA_MANANAGTSYSTEM — PHP 8.5 / MariaDB 11.4 / Apache (no framework, no bundler, no CDN)
> **FinOps:** 85/12/3 token split · Stay-in-ACT (no PLAN re-entry) · 15–20 turns → handoff snapshot
> **Status source of truth:** `docs/reference/status_history/` (never delete prior entries)

## Constraints (binding)
- Dev/Test only; secrets only as ENV-variable names in DB (never values).
- FE↔BE boundary: server-side truth; POS prices recomputed in PHP.
- 350-line cap per file — split before extending.
- No framework/CDN/bundler additions.
- Schema changes only in `app/sql/cinehausdb.sql` (guarded ALTER via information_schema).

## Slice → File Map

| Slice | Scope | Primary Files |
|---|---|---|
| 1 | POS: remove CINEHAUS-Bot widget; fix Bar + Karte payment flows | `app/assets/js/chat.js`, `app/views/admin_pos.php`, `app/assets/js/pos_workspace.js`, `app/views/_pos_bar_modal.php`, `app/includes/pos_payment.php`, `app/includes/pos_payment_client.php`, `app/includes/pos_booking.php`, `app/controllers/admin_pos.php` |
| 2 | Admin↔Mgmt restructure: Nextcloud → "Externe Portale" (Mgmt, LDAP-only visible, registry pattern); "Nextcloud" → "Externe Services" (Admin, LDAP+Mail+Nextcloud); live bank + payment provider self-service | `app/includes/admin_nav.php`, `app/includes/management_nav.php`, `app/views/admin_system.php`, `app/controllers/admin_system.php`, `app/views/admin_nextcloud.php`, `app/controllers/admin_nextcloud.php`, `app/views/admin_saas_links.php`, `app/includes/external_links.php`, `app/views/admin_external_links.php`, `app/controllers/admin_external_links.php`, `app/sql/cinehausdb.sql` |
| 3 | Bidirectional LDAP SSO (session bridge + logout), Docker stack SSO service, Control GUI "2. Identity & Groupware" | `app/includes/auth.php`, `app/includes/ldap_client.php`, new `app/includes/sso_bridge.php`, `app/controllers/login.php`, `dev_and_test/docker_containers/**`, `dev_and_test/tools_dev/cinehaus_control_gui.py` |
| 4 | Luxury UI/UX + iconography overhaul (tokens, icons, POS polish) | `app/assets/css/tokens.css`, `app/assets/css/pos.css`, `app/assets/css/pos_workspace.css`, `app/assets/css/layout.css`, `app/assets/css/components.css`, `app/includes/icon.php` (icon helper), views |
| 5 | Mgmt: modern interactive Statistiken (charts, tooltips, filters, expanded KPIs) | `app/views/admin_statistics.php`, `app/controllers/admin_statistics.php`, new `app/assets/js/statistics.js` + css, `app/includes/accounting_overview.php` |
| 6 | Mgmt: expanded Buchungen/Rechnungswesen (multi-filter, invoice mgmt, payment status, summaries, exports) | `app/views/admin_accounting.php`, `app/controllers/admin_accounting.php`, `app/includes/accounting_overview.php`, `app/views/_accounting_bookings.php`, `app/views/_accounting_members.php` |
| 7 | Docs + status history sync (preserve all prior entries) | `docs/reference/status_history/*`, `README.md`, `EXECUTION_PLAN.md`, `dev_and_test/README.md`, `docs/guides/setup/*` |

## Verification per slice (gate)
1. `php -l` on changed PHP files (or re-read when CLI unavailable)
2. `node --check` on changed JS (or re-read when CLI unavailable)
3. `python3 dev_and_test/tools_dev/code_audit.py` → exit 0
4. Targeted grep for removed/renamed symbols (zero dangling references)
5. Existing smoke tests: `bash dev_and_test/tests/smoke.sh` (if stack running)

## Bug handling
- 3 consecutive failures on one command → STOP, log root cause in `BUG_FIX_LOG.md`, re-plan micro-step inside ACT.

---

## Rev. 80 Addendum — Admin/Management/Membership/Time Tracking/POS Refactor (22.12.2026, ACT MODE)

| # | Slice | Scope | Key files |
|---|---|---|---|
| A | Admin-Interface | "Externe Buchhaltung" merged into "Externe Services" (accordion, all `<details>` collapsed by default; + sync trigger, DATEV mapping, service logs). POS simulator_mode normalized to `deaktiviert`/`dev`/`aktiviert` with error-safe persistence. Role selection grid (full-width responsive). | `app/includes/admin_nav.php`, `app/controllers/admin_nextcloud.php`, `app/views/admin_nextcloud.php`, `app/controllers/admin_pos_config.php`, `app/views/admin_pos_config.php`, `app/views/admin_employees.php`, `app/assets/css/components.css` |
| B | Management | Buchungen/Rechnungswesen: sort bar (datum/betrag/status/zahlungsart/quelle), grouping (periode/zahlart, collapsible accordion), JSON + DATEV exports; all sections collapsible. Zeiterfassung nav entry removed (moved to Mein Konto). | `app/controllers/admin_accounting.php`, `app/views/admin_accounting.php`, `app/views/_accounting_bookings.php`, `app/views/_accounting_members.php`, `app/views/_accounting_invoices.php`, `app/includes/management_nav.php` |
| C | Mein Konto | Tabbed interface: Profil (+ saved payment methods PayPal/Kreditkarte/SEPA), Buchungen & Reservierungen (collapsible + status badges + storno), CINEHAUS-Mitgliederprogramm (kunde only, voluntary, collapsible history), Mitarbeiterrabatte (staff only), Zeiterfassung (staff only, Tag/Woche/Monat/Jahr). "Sitzpräferenz speichern" removed from profile. | `app/controllers/account.php`, `app/includes/account_actions.php`, `app/views/account.php` + `app/views/account/*.php` partials, `app/views/member/profile.php`, `app/sql/cinehausdb.sql` (Zahlungsinfo + staff discount config) |
| D | Mein CineClub | Strict active-membership gate (`hat_aktive_mitgliedschaft()` / `requireCineClub()`); nav link hidden for non-members; "Gruppenkino" tab removed. | `app/includes/auth.php`, `app/includes/header.php`, `app/controllers/member.php`, `app/views/member.php` |
| E | Gruppenkino | Public route `?seite=gruppenkino` — guest (session code, POS redemption), logged-in (join/reserve/pay), universal main-nav link. | `app/index.php`, `app/pages/gruppenkino.php`, `app/controllers/gruppenkino.php`, `app/views/gruppenkino.php`, `app/includes/header.php` |
| F | Kassensystem | Collapsible film-select bar (`<details id="pos-filmselect-toggle">`, sessionStorage persistence). | `app/views/admin_pos.php`, `app/assets/css/pos.css`, `app/assets/js/pos_workspace.js` |
| G | Docs | `PLAN.md`, `TASKS.md`, `EXECUTION_PLAN.md`, `README.md`, `development_history.md`, `current_state.md`, `ARCHITECTURE.md` synced. | docs |

**Verification:** `python3 dev_and_test/tools_dev/code_audit.py` run at end; PHP syntax via structural re-read (no PHP CLI in agent shell).


---

## Rev. 84 Addendum — CineHouse Enterprise Expansion (PLAN 2026-12-24 · APPROVED)

> **Wave:** Rev. 84 · **Baseline:** Rev. 83 (78 enum routes; `verify_rev83.sh` PASS=11/FAIL=0;
> 56 static tests OK). **Scope:** master-task Modules 0–6. Public brand **CineHouse**;
> technical identifiers stay `cinehaus` (D4).
> **Approval:** 2026-12-24, user "all okay" → D1–D8 all option A (§2c gate satisfied).
> **Wave register:** `docs/project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md`.
> Existing time tracking / shifts / payroll export / RAG / Nextcloud / SSO are EXTENDED, not rebuilt.

### Activated roles (template library, `roles/_routing_matrix.md` §1/§2, T3)

| Role | Used for |
|---|---|
| `architecture/senior-principal-software-architect` | boundaries, routes/API, ledger isolation, hall model |
| `architecture/senior-principal-system-architect` | Talk/AI decoupling, NFRs, core-only gate |
| `engineering/senior-software-engineer` | PHP MVC slices, guarded schema blocks, CLIs |
| `engineering/senior-ai-engineer` | RBAC-scoped RAG management assistant |
| `engineering/local-ai-runtime-engineer` | LM Studio endpoint routing (PROJECT_PROFILE) |
| `design-ux/lead-designer` + `design-ux/senior-ui-ux-designer` | brand tokens, luxury pages, layout regression |
| `quality-docs/security-hardening-auditor` | RBAC matrix, sim isolation, fail-closed review |
| `quality-docs/senior-documentation-specialist` | docs / ADR / knowledge sync (S7) |
| `strategy-management/senior-coordinator` | slice sequencing, PLAN→ACT handoff |

**Skills:** `spec-writing`, `testing`, `localization-i18n`, `cross-platform-scripting`,
`local-inference-routing`, `finops`.
**Blueprints:** `architecture/decoupling-core-integrations` (core runs with Nextcloud/AI OFF),
`architecture/rbac-auth`, `architecture/database-migrations` (adapted: single guarded
`app/sql/cinehausdb.sql` per project AGENT.md §10; DML-only app user + ID-banded seeds kept),
`api/api-contract`, `frontend/frontend-architecture`, `backend/backend-architecture`,
`ai-local/local-llm-adapter`, `security/audit-trail`, `testing/layout-regression`,
`quality/quality-gate-sweep`.
**Workflows:** `05-vertical-slice-protocol` (8-gate loop), `01-discovery-specification`,
`03-testing-verification`, `06-open-topics-tracker`, `00-handoff-snapshot`.

### Decisions D1–D8 — APPROVED (option A each, 2026-12-24)

| # | Approved resolution |
|---|---|
| D1 | Module-1 palette: base `#090A0F`/`#12141D`; cinema CTAs/tabs/brand mark = crimson `#FF2A5F`→`#FF8C00` gradient; gastronomy/bar keep champagne `#D4AF37`, amber `#E09F3E`, burgundy `#4A1525`, glass blur(16px)+1px gold border. Overrides Rev83 ADR-02 partially → ADR-Rev84-01. |
| D2 | Additive halls 10–15: 10 standard, 11–14 `lounge`, 15 new enum value `club` (guarded MODIFY). Legacy 8/9 untouched. In-seat eligibility by hall TYPE (`lounge`/`club` ⇒ 8,9,11–15). Seats via `app/tools/generate_halls.php`, seat class 4. |
| D3 | Reuse CineClub engine (`MitgliedAbo`, `hat_aktive_mitgliedschaft()`, `requireCineClub()`); "CineHouse Premium Membership" = UI copy only. Hall 15 gate reuses membership check. |
| D4 | Keep `cinehaus` technical prefix (containers/DB/sessions/compose). CineHouse = public brand only. No rename wave (AGENT.md §10). Record ADR. |
| D5 | Management AI local endpoint = LM Studio `http://localhost:1234/v1` via existing `llm_bridge` chain (only declared capability). Cloud fallback OFF unless separately §2c-approved. |
| D6 | Guarded `RecordMode` enum('prod','dev','sim') DEFAULT 'prod' on 8 ledger tables: `Reservierung`, `Zahlung`, `Rechnung`, `KassenTransaktion`, `MitarbeiterZeiterfassung`, `Schicht`, `TableReservation`, `BarPreorder`. Session `account_mode` stamps writes; reports/exports filter prod-only by default. |
| D7 | Public routes = enum `?seite=gastronomie` / `?seite=bar` + alias-map entries `restaurant`, `lounge-bar` (router has no RewriteRules; same pattern as `gruppenkino`). |
| D8 | Extend existing DATEV/CSV export stack: `accounting_timelog_export.php`, `cli/payroll_export.php`, `accounting_datev_mapping` config. No new dependencies. |

### Slice → file map (binding order; every sub-slice = full 8-gate loop)

| Slice | Scope | Primary files (N = new) |
|---|---|---|
| S0 | Persist plan addenda + wave register + ledger note | `PLAN.md`, `TASKS.md`, `HANDOFF_CHECKLIST.md`, N `docs/project/topics/00_OPEN_TOPICS/Rev84_CineHouse_Expansion/00_EXECUTION_PLAN.md`, `docs/reference/finops/ledger.md` |
| S1 | Brand & tokens (Module 1): base canvas, brand gradient, CineHouse SVG mark (Tier-1 generator), glass/shimmer/reveal, serif display + sans body | `app/assets/css/tokens.css`, `luxury.css`, N `cinehouse.css`, N `app/assets/js/reveal.js`, `app/tools/icon_generator.php`, `app/includes/header.php`, `footer.php`, `cinehaus.css` import chain |
| S2a | Gastronomy schema+lib: N tables `MenuItem`, `MenuPlan`, `DiningTable`, `TableReservation` (area restaurant/bar/lounge); halls 10–15 (D2); N `includes/gastronomy.php` (server-side combo pricing, in-seat hall-type check, pre/post-show slots from `Auffuehrung`); ID-banded seeds | `app/sql/cinehausdb.sql`, N `app/includes/gastronomy.php`, `app/tools/generate_halls.php`, N `dev_and_test/tests/test_rev84_gastronomy.py` |
| S2b | Public `gastronomie` (+alias `restaurant`): hero+kitchen status, menu tabs+dietary/allergen pills, cinema-dinner combos (hall upgrade validated server-side), premiere menus, in-seat menu, showtime-synced reservation widget (CSRF+audit+MailOutbox) | N `app/pages|controllers|views/gastronomie.php`, `app/index.php` (enum/titel/alias), `app/includes/app_mode.php`, `header.php` nav, N `app/assets/js/gastronomie.js` |
| S2c | `admin_restaurant` (menu/reservations/kitchen status; `restaurant.manage`) + API v2 `/gastronomy/menu`, `/gastronomy/reservations` | N `app/pages|controllers|views/admin_restaurant.php`, `app/includes/auth.php` map, `management_nav.php`, `app/api/index.php`, `app/api/openapi.yaml`, `docs/reference/openapi/cinehaus-api-v2.yaml`, `dev_and_test/tests/rbac_matrix.csv` |
| S3a | Bar schema+lib: N `BarDrink`, `BarPreorder`; occupancy via config+derivation; N `includes/bar.php` (pre-order ownership/time-window validation, Quiet/Lively/Peak, lounge slots reuse `TableReservation`) | `app/sql/cinehausdb.sql`, N `app/includes/bar.php`, N `dev_and_test/tests/test_rev84_bar.py` |
| S3b | Public `bar` (+alias `lounge-bar`): walk-in destination, occupancy meter, signature drinks+cellar, lounge booking, queue-free pre-order, VIP bridge (staff-hidden, members no CTA — AGENT §9.4) | N `app/pages|controllers|views/bar.php`, `app/index.php`, `app_mode.php`, N `app/assets/js/bar.js` |
| S3c | `admin_bar` (`bar.manage` mgmt; `bar.preorders` → role 5 concessions_bar): drinks CRUD, occupancy override, pre-order queue, lounge board; POS read-only pickup queue; API v2 `/bar/drinks`, `/bar/occupancy`, `/bar/preorders` | N `app/pages|controllers|views/admin_bar.php`, `auth.php`, `management_nav.php`, `app/views/admin_pos.php`, API files |
| S4a | Payroll rules: N `Holiday`, `TipPool`; guarded ALTER `MitarbeiterZeiterfassung`+`CostCenter` (kino/gastronomie/bar), `Schicht`+`Zone`; config `payroll_surcharge_*`; N `includes/payroll_rules.php` pure functions (night 23–06/weekend/holiday %, tip split by net hours, cost centers) | `app/sql/cinehausdb.sql`, N `app/includes/payroll_rules.php`, N `dev_and_test/tests/test_rev84_payroll.py` |
| S4b | Workforce UI: terminal/mobile clock in/out + mandatory break (>6h ⇒ ≥30min) in `time_tracking.php`; `admin_shifts` zone planning + coverage grid (Halls 1–10 / Lounges 11–14 / Club 15 / Restaurant / Bar) | `app/controllers|views/admin_time_tracking.php`, `admin_shifts.php`, `app/includes/time_tracking.php`, `app/views/account/zeiterfassung.php` |
| S4c | Exports: CSV+DATEV with surcharges/tips/cost centers, `RecordMode='prod'` filter | `app/includes/accounting_timelog_export.php`, `dev_and_test/tes_seed/payroll_export.php`, `app/controllers/admin_accounting.php`, `app/views/_accounting_timelogs.php` |
| S5a | Isolation schema: guarded `Benutzer.AccountMode` enum prod/dev/sim; `RecordMode` on 8 ledger tables (D6); N `OpsZone` (foyer, halls, lounges, club, kitchen, bar) + seeds | `app/sql/cinehausdb.sql`, N `dev_and_test/tests/test_rev84_modes.py` |
| S5b | Session mode + env banners (dev blue / sim amber / prod none) in public+admin+POS+control shells; write paths stamp `RecordMode` | `app/includes/auth.php`, `header.php`, `admin_panel_shell.php`, `app/views/admin_pos.php` |
| S5c | Sim guardrails: sim ⇒ payment simulator only, MailOutbox flagged, exports/statistics prod-only; isolation test (sim write ∉ prod export) | `app/includes/pos_payment.php`, `app/includes/accounting_overview.php`, `app/controllers/admin_statistics.php` |
| S5d | N `admin_floors` zone board (occupancy, on-shift staff, open pre-orders, handover; `floors.view`/`floors.manage`) | N `app/pages|controllers|views/admin_floors.php`, `auth.php`, `management_nav.php`, `rbac_matrix.csv` |
| S5e | N `cli/seed_mode_accounts.php` (dev fixtures + sim training; verify free ID bands vs `database/seeds/dev_test/seed_manifest.json`; synthetic 50000–79999 taken) + fictional `test_credentials.md` entries | N `dev_and_test/tes_seed/seed_mode_accounts.php`, `test_credentials.md` |
| S6a | Flag `talk` default OFF (integrations.json/example + `CINEHAUS_INTEGRATION_TALK` compose passthrough); N `includes/talk_client.php` `{ok,data,error}`, ≤5s, rooms via `NextcloudClient::ocs('apps/spreed/api/v4/room')` | N `app/includes/talk_client.php`, `app/includes/integrations.php`, `dev_and_test/docker_containers/integrations.example.json`, `docker-compose.yml` |
| S6b | N `admin_talk` (`talk.use`: mgmt + roles 1/3/5/6): room cards, embed/link A/V, handover deep-links, OFF/unreachable fallback panel; `externe_portale.php` registry entry | N `app/pages|controllers|views/admin_talk.php`, `auth.php`, `management_nav.php`, `app/includes/externe_portale.php` |
| S6c | Guarded `WikiArtikel.Visibility` enum public/staff/mgmt/accounting DEFAULT public; `rag_suche()` filters by caller `hat_recht()` | `app/sql/cinehausdb.sql`, `app/includes/rag.php`, N `dev_and_test/tests/test_rev84_ai_rbac.py` |
| S6d | N `admin_ai_chat` + `chat_mgmt_endpoint.php` (send/status, CSRF, session-bound; enum cases per `ChatSend` pattern); permission-gated context builders (org/roles, shift coverage, cost-center summaries); `llm_bridge` LM Studio first (D5); KiLog + audit; N `mgmt_chat.js` (mgmt shell only, hidden when llm OFF/health down, no core-page probe) | N `app/pages|controllers|views/admin_ai_chat.php`, N `app/controllers/chat_mgmt_endpoint.php`, N `app/assets/js/mgmt_chat.js`, `app/includes/ai.php`, `app/index.php` |
| S6e | Leakage/decoupling tests: staff↛payroll, kunde↛mgmt chat, sim↛prod; flag OFF ⇒ no widget; extend core-only e2e | N `dev_and_test/tests/test_rev84_ai_rbac.py`, `dev_and_test/tests/e2e_core_only.sh`, `rbac_matrix.csv` |
| S7 | Docs & truth-sync (Module 0 close-out) — atomic steps in TASKS.md S7 | `docs/**`, `README.md`, `AGENT.md` facts, N `docs/architecture/adr/`, N `docs/architecture/knowledge/`, wave folder |

### Verification (every sub-slice; T3 gates)

```bash
python3 dev_and_test/tools_dev/code_audit.py                     # exit 0
python3 dev_and_test/tools_dev/php_lint_fallback.py app          # no PHP CLI on this workstation
python3 -m unittest discover -s dev_and_test/tests -p 'test_rev84_*.py'
bash dev_and_test/tests/verify_rev83.sh                          # baseline regression PASS=11
python3 ../00_AI_PROJECT_TEMPLATES/scripts/audit/secret_scanner.py  # secret gate (template path)
wc -l <touched files>                                            # <=350 cap
# operator (Dev host, stack up): smoke.sh · e2e_core_only.sh · e2e_rbac.sh · e2e_admin_shell.sh
# schema: sudo mariadb -u root < app/sql/cinehausdb.sql (idempotent re-run = zero changes)
```

### FinOps & session rules
- PLAN `qwen/qwen3.6-plus` · ACT `deepseek/deepseek-v4.1-flash-1214` (ledger §2); no frontier escalation.
- No mode switch inside a chat (user rule): ACT runs in a fresh chat from `HANDOFF_CHECKLIST.md`.
- 3 consecutive failures → STOP + `BUG_FIX_LOG.md` + escalate (§2d). No Git write commands (§11c).
- Schema: single guarded file, root import only; app user DML-only. Seeds idempotent, ID-banded.
- New tables/columns/config keys ENGLISH (AGENT §9.1); existing German identifiers stay.
- UI bilingual `__t()` DE primary; staff never see membership CTAs (§9.4).
