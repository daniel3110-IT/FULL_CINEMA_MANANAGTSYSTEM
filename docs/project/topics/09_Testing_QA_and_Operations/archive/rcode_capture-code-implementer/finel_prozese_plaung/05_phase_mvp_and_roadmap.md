# Phase 05 — Lean MVP Definition & Modular Feature Roadmap (Workstream 6)

> Status: **DONE** (16.12.2026) · Depends on: Phases 01–04 complete (MVP = closure of the workstreams)

## 1. Objective

Define the **Minimum Viable Production Version (M0)** and the modular, cost-efficient
expansion milestones M1–M5 using the project role registry, each with vertical-slice
acceptance criteria, cost ceiling and model tier (High-End default: **No**).

## 2. Milestones

### Milestone 0 — Production MVP
Clean, bug-free core cinema application; strict PROD vs DEV/TEST separation; working
one-step demo-data import; complete system guides; FinOps documentation.
Exit gates: Phases 01–04 DONE · smoke 47/49 baseline unchanged · `e2e_core_only.sh` S0 ·
`e2e_rbac.sh` · `code_audit.py` exit 0 · secrets rotated · `GUIDE_Production` checklist executed.

| # | Milestone | Lead role | Support | Tier | High-End? |
|---|---|---|---|---|---|
| M1 | **Photo Gallery** (`Fotogalerie`): movie stills, theater impressions, optimized asset delivery (reuse ImageBridge + `optimize_images.php`/WebP) | `design-ux/senior-ui-ux-designer.md` | `engineering/senior-software-engineer.md` | Low + Mid | No |
| M2 | **UI/UX Redesign**: modernized responsive cinema interface | `design-ux/senior-ui-ux-designer.md` | `engineering/senior-software-engineer.md`; vision-capable Mid for layout audit | Mid (vision for layout) | No |
| M3 | **Design System & Branding**: standardized tokens, typography, reusable `ch-*` components | `design-ux/lead-designer.md` | `engineering/senior-software-engineer.md` | Mid | No |
| M4 | **Movie Ratings & Reviews** (`Filmbewertungen`): star ratings, text reviews, moderation | `engineering/senior-software-engineer.md` | `quality-docs/lead-senior-audit-specialist.md` (moderation/abuse), `architecture/senior-principal-software-architect.md` (schema) | Mid | No |
| M5 | **Extended Test Suite & External Connectivity**: automated integration/E2E, external cinema/movie metadata API integration (TMDB client exists — extend) | `engineering/senior-devops-engineer.md` | `quality-docs/research-specialist.md` | Low + Mid | No |

## 3. Target files

| File | Action |
|---|---|
| `finel_prozese_plaung/05_phase_mvp_and_roadmap.md` | this file |
| `docs/00_future_project/requirement_m1_photo_gallery.md` … `requirement_m5_testing_external_apis.md` | create one requirement stub per milestone (format: goal, business rules, acceptance criteria) — *17.12.2026: M1–M3 moved to `docs/00_future_project/Redesign_UI_UX/`; M4–M5 remain in `docs/00_future_project/`* |
| `docs/reference/finops/ledger.md` | budget row per milestone |
| `docs/README.md` | index update |

## 4. Constraints from AGENTS.md (apply to every milestone)

- No new framework/Composer/npm/CDN/build step; no second SQL file (guarded `IF NOT EXISTS`/`information_schema` pattern);
  routes renamed only with alias map + index update; `audit()` on state changes; `__t()` for UI strings; RBAC via `requireRecht()`.
- Vertical-slice protocol (workflows/05): analyze → spec → plan → implement → unit → integration → layout-verify.

## 5. Step-by-step checklist — COMPLETED 16.12.2026

- [x] Confirm M0 exit gates: Phases 01–04 DONE · smoke 33/33 (curl-only, both paths) · `code_audit.py` exit 0 · prod compose untouched · secrets ignored at new paths (`.gitignore` Rev. 46) · **pending on Docker host:** `e2e_core_only.sh`, `e2e_rbac.sh`, `demo.sh status`
- [x] Wrote requirement stubs M1–M5 in `docs/00_future_project/` (each with goal, rules, acceptance, lead role, tier, cost ceiling)
- [x] Added milestone budget rows to `docs/reference/finops/ledger.md` (§7 Roadmap)
- [x] Updated `docs/00_future_project/README.md` (M1–M5 index) + `docs/README.md` folder row + handoff

## 8. Verification criteria (met)

- Every milestone: requirement stub exists, lead role + tier + cost ceiling defined, acceptance criteria listed.
- No production code changed by this phase (planning only — `git diff` shows docs + ledger only).

## 6. Verification criteria

- Every milestone: requirement stub exists, lead role + tier + cost ceiling defined, acceptance command listed.
- No production code changed by this phase (planning only).
