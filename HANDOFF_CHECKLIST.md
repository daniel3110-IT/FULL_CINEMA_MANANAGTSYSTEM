# HANDOFF_CHECKLIST — Marketing Module Consolidation & F-103…F-114 (PLAN → ACT)

> Milestone: Mgmt marketing consolidation (Part A) + 12 new marketing features (F-103…F-114)
> Date: 2026-12-31 · Produced in PLAN MODE · Target: fresh ACT MODE session (`deepseek/deepseek-v4.1-flash-1214`)
> Blueprint: `PLAN.md` · Checklist: `TASKS.md` · Roadmap: `docs/project_planning/future_roadmap/03_CONTENT_CMS_MEDIA_AND_MARKETING_ROADMAP.md`

## Purpose
Guarantee that PLAN MODE delivered a complete, self-sufficient blueprint so ACT MODE executes the
whole milestone without switching back. Handoff artifacts: `PLAN.md`, `TASKS.md`, this file.

## Preconditions (PLAN MODE exit gate) — all satisfied

- [x] Scope frozen and written in `PLAN.md` (§2 consolidation, §2.3 route map, §3 data model, §4 API contract)
- [x] All affected file paths enumerated (5 modify + create list; see Handoff Block below)
- [x] Interfaces defined: request/response shapes, error envelope `{error:{code,message}}`, HTTP codes (PLAN §4)
- [x] Acceptance criteria written as testable statements (AC lines in `TASKS.md` T0.1 … T3.11)
- [x] Verification commands listed exactly (each TASK `V:` line + Master Verification in `TASKS.md`)
- [x] Risks & edge cases documented with mitigations (PLAN §7; QR w/o Composer, AI offline, tab size/leaks, secrets)
- [x] Task list ordered & atomic; each task names its files (`TASKS.md` Slice 0 → P1 → P2 → P3)
- [x] Roadmap updated in PLAN MODE: `03_CONTENT_CMS_MEDIA_AND_MARKETING_ROADMAP.md` (consolidation + F-103…F-114)
- [x] Prior-milestone handoff archived: `docs/completed/rev120_gastro_handoff_archive.md`

## Required Handoff Artifacts (in repo root)
1. `PLAN.md` — architecture, RBAC, fallbacks, ERD + DDL (T-1…T-11), state machines, API contract, i18n, media rules, risks.
2. `TASKS.md` — Handoff Block + Slice 0 (T0.1–T0.9) → P1 (T1.1–T1.10) → P2 (T2.1–T2.11) → P3 (T3.1–T3.11) + DoD.
3. `HANDOFF_CHECKLIST.md` — this completed exit gate.

## Handoff Block (copy-paste into the fresh ACT MODE chat)

```
=== ACT MODE HANDOFF ===
Milestone: Marketing Module Consolidation (Part A) + F-103…F-114 · 2026-12-31
Repo: FULL_CINEMA_MANANAGTSYSTEM · Blueprint: PLAN.md · Checklist: TASKS.md

Stack: PHP 8.5 · MariaDB 11.4 (single idempotent app/sql/cinehausdb.sql, root import) ·
Apache 2.4 mod_php · vanilla JS/CSS (ch-* design system) · no framework/Composer/npm/CDN ·
front-controller monolith (app/index.php → Seite enum → core/router/dispatch.php) ·
page delegator → controller → view · dev stack: dev_and_test/docker_containers (web :8081)

Load first (only these):
  AGENTS.md · AGENT.md · PLAN.md · TASKS.md
  app/core/router/seite_enum.php · app/core/router/route_metadata.php · app/core/router/dispatch.php
  app/core/auth/rbac_map.php · app/includes/marketing_lib.php · app/includes/marketing_ads_lib.php
  app/pages/admin_marketing.php · app/controllers/admin_marketing.php · app/views/admin_marketing.php
  app/sql/cinehausdb.sql (marketing block) · docs/project_planning/future_roadmap/03_CONTENT_CMS_MEDIA_AND_MARKETING_ROADMAP.md

Modify (5): seite_enum.php (+17 cases) · route_metadata.php (+17 titles) · rbac_map.php (+16 marketing.manage) ·
            dispatch.php (+16 shell routes + api_public_banners JSON block) · cinehausdb.sql (Rev. Marketing-Unified block)
Create: 16× page+controller+view trios · pages/api_public_banners.php · views/marketing_tab_{overview,campaigns,ads,promos,brand}.php ·
        includes/marketing_helpers.php · includes/qr_lib.php (F-107) · dev_and_test/tes_seed/marketing_trigger_cron.php (F-109)

Order: TASKS.md top-to-bottom — Slice 0 (shell/RBAC/schema/helpers) → P1 (F-077, F-103, F-113) →
       P2 (F-104, F-105, F-107, F-111, F-112) → P3 (F-106, F-108, F-109, F-110, F-114) → Master Verification.

Verify (copy-paste ready):
  find app dev_and_test/tes_seed -name "*.php" -newer PLAN.md -exec php -l {} \; 2>&1 | grep -v "No syntax errors"
  bash dev_and_test/tests/quality_gate.sh
  python3 dev_and_test/tools_dev/code_audit.py
  grep -rn "app/media/" app/pages app/views app/controllers | grep -v "media_pool\|_ref\|poster_url\|media_path\|thumbnail_path" | wc -l   # expect 0
  sudo mariadb -u root < app/sql/cinehausdb.sql   # root only; run twice (idempotent)
  bash dev_and_test/tests/smoke.sh http://localhost:8081   # baseline 47/49

DoD: gates green · zero hardcoded media paths · __t() on every admin string · marketing.manage on every
new route (+ darf_schreiben on writes) · audit() on every mutation · schema idempotent (11 new tables) ·
API banner route public · AI copywriter via docs/toolbox/ai_toolbox only (offline → fallback:true) ·
no regressions on existing marketing routes.
=== END HANDOFF ===
```

## ACT MODE Entry Rules

- Execute `TASKS.md` top-to-bottom; do not re-plan architecture.
- All self-correction (syntax, imports, linters, runtime bugs) happens inside ACT MODE.
- Only permitted return to PLAN MODE: milestone is 100% complete, or context is stale beyond ~60 % usage.
- If a task is impossible as specified, log the deviation in `PLAN.md` §7 ("Deviations") and apply the
  minimal compliant fix; never silently redesign.
- Hard rules that apply to every task: files < 350 lines (`wc -l` split before extending);
  `pdo()->prepare()` only; `declare(strict_types=1)`; 4 spaces; ≤120 cols; `csrf_token()`/`csrf_verify()`
  on every form; `audit()` on every state change; `__t('DE','EN')` on every visible admin string;
  zero hardcoded `app/media/...` paths (resolve via `marketing_resolve_media_path()`);
  no framework/Composer/npm/CDN; no Git write commands (AGENT.md §11c).
- Decoupling: Stalwart mail / social APIs / AI toolbox / Nextcloud are optional — every feature
  must degrade gracefully per PLAN §2.5 (core cinema & admin never break when an integration is offline).
- Protected pipeline: any AI copy/media generation goes ONLY through `docs/toolbox/ai_toolbox/`
  ($15 cap, 3 named models: flux.2-pro · seedream-5-5 · qwen-image-3-pro).
- Circuit breaker: 3 consecutive failures on one gate → stop, report failing line + evidence,
  present options, wait for human approval (AGENTS.md §2d).

## Acceptance Criteria Standard

- Every AC line in `TASKS.md` is observable (command output, DB row, HTTP code, rendered page).
- Each AC maps to at least one `V:` command or documented manual check.
- No subjective criteria without a measurable proxy (e.g. "renders" = route returns 200 as mgmt).

## Verification Commands Standard

- Non-interactive only (no pagers/prompts); determinism over cleverness.
- Canonical order: `php -l` per file → slice verification → Master Verification block.
- Hosts without php/docker: record gates as `UNVERIFIED (host gate)` until run in the dev container
  (same convention as Rev. 120/121).

## Supporting Artefacts (already in place)

- Roadmap updated (PLAN MODE): `docs/project_planning/future_roadmap/03_CONTENT_CMS_MEDIA_AND_MARKETING_ROADMAP.md`
  — title `(F-069 … F-114)`, rev note, re-homed F-078/F-082/F-095/F-098/F-099, new F-103…F-114 rows,
  "Mgmt marketing consolidation (2026-12-31)" section with the 5 sub-tab mapping.
- Prior handoff archived: `docs/completed/rev120_gastro_handoff_archive.md` (verbatim Rev. 120/121
  PLAN + TASKS + HANDOFF_CHECKLIST; durable docs remain under `docs/features/rev120-*` and `rev121-*`).

## Sign-off (complete before switching to ACT MODE)

- [x] `PLAN.md` frozen (architecture, RBAC, ERD/DDL T-1…T-11, state machines, API contract, i18n, media, risks)
- [x] `TASKS.md` complete and ordered (Slice 0 → P1 → P2 → P3 → Master Verification → DoD)
- [x] All file paths verified to exist (modify list) or marked CREATE in the task that creates them
- [x] Verification commands syntax-checked against repo conventions (`dev_and_test/...` canonical paths)
- [x] Risks and edge cases documented with mitigations (PLAN §7)
- [x] No open questions remain that block execution

## Notes / Known Limits at Plan Time

- Discovery was targeted (grep + line-range reads): `seite_enum.php`, `route_metadata.php`, `dispatch.php`,
  `rbac_map.php`, `cinehausdb.sql` marketing block, `marketing_lib.php`, `marketing_ads_lib.php`,
  `admin_marketing.*`, `current_state.md`, `Future Roadmap 03`.
- ACT MODE must re-read the 5 modify targets before editing (line numbers shift per Rev.).
- `admin_specials` (F-095) and `admin_signage` (F-098) are deep-linked, not rebuilt — confirm their
  permission gates when wiring tab links.
- Existing `marketing_validate_promo_code()` / `marketing_track_impression()` / `marketing_track_click()`
  are reused unchanged; F-103/F-105 build on top of them.
- No application source files were created or modified in PLAN MODE (only roadmap + 3 handoff files).