# Rev. 84 — CineHouse Enterprise Expansion (wave register)

> **Baseline:** 2026-12-24 · Rev. 83 (78 enum routes; `verify_rev83.sh` PASS=11/FAIL=0; 56 static tests OK)
> **Tier:** T3 · **Language:** English code/docs, bilingual DE/EN UI · **Phase:** PLAN approved, ACT pending
> **Approval:** user "all okay" (2026-12-24) → decisions D1–D8 all option A (AGENTS.md §2c).
> **Master plan:** root `PLAN.md` Rev. 84 addendum · **Atomic steps:** root `TASKS.md` Rev. 84 section
> **Handoff:** root `HANDOFF_CHECKLIST.md` Rev. 84 section · **Slice gates:** `workflows/05-vertical-slice-protocol.md`

## 1. Module → slice mapping

| Master-task module | Slice(s) |
|---|---|
| M0 Deep analysis & docs sync | PLAN (done) + S7 (close-out) |
| M1 Luxury branding & UI/UX (CineHouse) | S1 |
| M2 Public gastronomy & restaurant | S2a/S2b/S2c |
| M3 Public luxury bar & lounge | S3a/S3b/S3c |
| M4 Workforce time tracking & accounting | S4a/S4b/S4c |
| M5 Multi-floor ops & dev/sim accounts | S5a–S5e |
| M6 Nextcloud Talk & RBAC management AI | S6a–S6e |

## 2. Decisions (APPROVED 2026-12-24, option A each)

| # | Resolution |
|---|---|
| D1 | Module-1 palette (base #090A0F/#12141D; cinema crimson #FF2A5F→#FF8C00 gradient; gastro/bar champagne #D4AF37/amber #E09F3E/burgundy #4A1525 + glass blur 16px). Partial override of Rev83 ADR-02 → ADR-Rev84-01 |
| D2 | Additive halls 10–15 (11–14 lounge, 15 `club`); legacy 8/9 untouched; in-seat by hall type; seats via generate_halls.php class 4 |
| D3 | Reuse CineClub membership engine; "CineHouse Premium Membership" = UI copy; Hall 15 gate = requireCineClub() |
| D4 | Keep `cinehaus` technical prefix; CineHouse = public brand only; no rename wave |
| D5 | Management AI local = LM Studio (PROJECT_PROFILE) via llm_bridge; cloud fallback OFF unless §2c-approved |
| D6 | `RecordMode` enum(prod/dev/sim) on 8 ledger tables + session account_mode stamp + prod-only exports |
| D7 | Enum routes ?seite=gastronomie / ?seite=bar + aliases restaurant, lounge-bar (no RewriteRules) |
| D8 | Extend existing CSV/DATEV export stack; no new dependencies |

## 3. Slice status (updated after every sub-slice)

| Slice | Scope | Status |
|---|---|---|
| S0 | Persist plan addenda + wave register + ledger note | DONE (static gates green) |
| S1 | Brand tokens + CineHouse mark + glass/shimmer/reveal | DONE (static gates green) |
| S2a | Gastronomy schema + halls 10–15 + gastronomy.php + seeds | DONE (static gates green) |
| S2b | Public gastronomie (+restaurant alias) MVC + widget | DONE (static gates green) |
| S2c | admin_restaurant + restaurant.manage + API v2 | DONE (static gates green) |
| S3a | Bar schema + bar.php + occupancy | DONE (static gates green) |
| S3b | Public bar (+lounge-bar alias) MVC + VIP bridge | DONE (static gates green) |
| S3c | admin_bar + bar.manage/bar.preorders + POS queue + API v2 | DONE (static gates green) |
| S4a | Holiday/TipPool + CostCenter/Zone ALTERs + payroll_rules.php | DONE (static gates green) |
| S4b | Clock-in/out + mandatory breaks + zone shift planning | DONE (static gates green) |
| S4c | CSV/DATEV exports (surcharges/tips/cost centers, prod-only) | DONE (static gates green) |
| S5a | AccountMode + RecordMode + OpsZone schema | DONE (static gates green) |
| S5b | Session mode + env banners + write stamping | DONE (static gates green) |
| S5c | Sim guardrails + isolation tests | DONE (static gates green) |
| S5d | admin_floors zone board + floors.* permissions | DONE (static gates green) |
| S5e | seed_mode_accounts.php + fictional credentials | DONE (static gates green) |
| S6a | talk flag + talk_client.php (never-throw, <=5s) | DONE (static gates green) |
| S6b | admin_talk + fallback + portal registry | DONE (static gates green) |
| S6c | WikiArtikel.Visibility + RBAC-filtered rag_suche | DONE (static gates green) |
| S6d | admin_ai_chat + chat_mgmt_endpoint + mgmt_chat.js | DONE (static gates green) |
| S6e | Leakage/decoupling tests + core-only e2e extension | DONE (static gates green) |
| S7 | Docs/ADR/PROJECT_KNOWLEDGE/truth-sync + final sweep | DONE (static gates green) |

## 4. Gates (every sub-slice)

```bash
python3 dev_and_test/tools_dev/code_audit.py
python3 dev_and_test/tools_dev/php_lint_fallback.py app
python3 -m unittest discover -s dev_and_test/tests -p 'test_rev84_*.py'
bash dev_and_test/tests/verify_rev83.sh
python3 ../00_AI_PROJECT_TEMPLATES/scripts/audit/secret_scanner.py
wc -l <touched files>   # <=350
# operator: smoke.sh · e2e_core_only.sh · e2e_rbac.sh · sudo mariadb -u root < app/sql/cinehausdb.sql
```

## 5. Guardrails

- Single guarded schema file; root import only; DML-only app user; ID-banded idempotent seeds.
- English identifiers for new tables/columns/config (AGENT §9.1); German legacy stays.
- Files <=350 lines (split OPEN_TOPICS_STATUS.md 607 ln before registering); diff-only edits.
- Core cinema/POS runs with Nextcloud/Talk/AI OFF (decoupling blueprint; e2e_core_only gate).
- Staff never see membership CTAs (§9.4); sim/dev data never in prod exports (D6).
- No new deps/framework/CDN; no Git writes (§11c); Dev/Test only (§2e); secrets only .env.
- 3-failure circuit breaker → BUG_FIX_LOG.md + escalate (§2d).

## 6. Progress log

| Date | Slice | Result |
|---|---|---|
| 2026-12-24 | PLAN | Analysis + plan complete; D1–D8 approved (option A); staged in /tmp for ACT S0 |
| 2026-12-24 | S0 | Plan persisted (PLAN/TASKS/HANDOFF addenda + wave register + ledger note) |
| 2026-12-24 | S1 | Brand layer DONE — 12 tests OK (tokens, cinehouse.css, reveal.js, brand mark; Rev83 token fixture updated per D1) |
| 2026-12-24 | S2 | Gastronomy DONE — schema/halls 10–15/lib/public MVC/admin_restaurant/API `gastronomie` (32→ tests total OK) |
| 2026-12-24 | S3 | Bar DONE — BarDrink/BarPreorder, occupancy, pre-order, VIP bridge, admin_bar, API `bar`, cocktail icon (49 tests OK) |
| 2026-12-24 | S4 | Payroll DONE — Holiday/TipPool, CostCenter/Zone, break rule, payroll_rules, CSV/DATEV + CLI surcharges (62 tests OK) |
| 2026-12-24 | S5 | Modes DONE — AccountMode/RecordMode, OpsZone, env banner, sim guard, prod-only exports, admin_floors, seed CLI (75 tests OK) |
| 2026-12-24 | S6 | Talk + Mgmt-AI DONE — talk_client, admin_talk, Visibility-RAG, mgmt_ai, admin_ai_chat, chat_mgmt_* (87 tests OK) |
| 2026-12-24 | S7 | Docs + ADR + PROJECT_KNOWLEDGE + split OPEN_TOPICS_STATUS (592→23+292+301) + completion report |
| 2026-12-24 | FIX | admin_pos split (386→251) + POS pickup queue (S3c deviation resolved); legacy fixture syncs (rev63/rev65/rev69/phase1/p2); registry `erp-db`; full suite 20F+15E → 11F+15E (rest = missing assets/CI/PHP CLI/tax refactor) |
| 2026-12-24 | FIX+ | Extended fix round: tax_calculator single source, 9 posters generated (cwebp), `.github/workflows/ci.yml` restored, simulator test path synced — **full suite 476 tests ALL OK** |
| 2026-12-24 | EXT | Talk deviations closed (portal entry + talk_handover_rooms channels), verify_rev84.sh (PASS=11), icon wave (weather/qr/led), snack EN wiring — **full suite 481 tests ALL OK** |
