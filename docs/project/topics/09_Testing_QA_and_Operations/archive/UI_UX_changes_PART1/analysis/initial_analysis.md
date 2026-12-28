# Analysis — Redesign_UI_UX (initial deep-dive & planning)

> Status: **ANALYSIS / PLANNING** · 17.12.2026 · Author: `roles/design-ux/`
> Requirement: `requirement_admin_management_redesign.md`, `requirement_m2_ui_ux_redesign.md`, `requirement_m3_design_system_branding.md`
> Mode: **PLAN MODE** · Template: `template_analysis.md`

## 1. Current state & gap analysis

| Area | Current state (with evidence) | Gap to target |
|---|---|---|
| Design system | `ch-*` classes + tokens in `kino/assets/css/` (`04_design_system.md`, `DESIGN_SYSTEM.md`) | Tokens not yet a single audited source (M3) |
| Admin shell | `admin_panel` full-width grouped nav since Rev. 41; `$panelAktiv`/`$inAdminShell` contract | Visual consistency across 21 sub-pages; responsive/a11y gaps |
| Admin sub-pages | `kino/pages/admin_*.php` (controller/view split per Rev. 45 G8-02) | Mixed table/form patterns, inconsistent empty states |
| Management page | `management.php` controller+view; role-aware areas (`verwaltung_bereiche`) | Not aligned to a shared shell/visual language |
| Public UI | M2 refresh not started (`requirement_m2_ui_ux_redesign.md`) | Mobile-first breakpoints, contrast target |
| Tests | `dev_and_test/tests/e2e_admin_shell.sh` (17 admin-shell routes), `e2e_rbac.sh` | Extend for redesign (layout + keyboard) |

### Findings

- **F-1** Admin surface is large (21 `admin_*.php` pages + `management.php`) → any shell change has wide blast radius (`e2e_admin_shell.sh` is the safety net).
- **F-2** Design wants one shared shell for admin + management; today they are separate pages.
- **F-3** Project rules forbid frameworks/CDN and require `__t()`, `e()`, CSRF, `audit()`, RBAC — the redesign is presentation-only.
- **F-4** Layout verification should use a cheap vision tier, not a frontier model.

## 2. Effort, complexity & cost estimation

| Task | Complexity | Estimated effort | Notes |
|---|---|---|---|
| M3 design tokens + component catalogue | Mid | «≈ 1–2 days» | foundation first |
| Admin shell + navigation | Mid | «≈ 2–3 days» | shared across sub-pages |
| Admin sub-pages (6 groups) | Mid | «≈ 1–2 days / group» | vertical slices |
| Management page redesign | Mid | «≈ 1–2 days» | after admin, shared shell |
| M2 general public UI/UX | Mid | «≈ 2–4 days» | after admin/management |
| M1 photo gallery view | Low+Mid | «≈ 1–2 days» | separate requirement |

| Dimension | Assessment |
|---|---|
| Overall complexity | Mid (presentation-only, wide but safe blast radius) |
| Model tier | Mid vision for layout audits · High-End: **No** |
| Cost ceiling | «≈ $2–5 admin+management, ≈ $0.5–2 per page batch (FINOPS report §5)» |
| Risk | Regression across admin routes → mitigated by `e2e_admin_shell.sh` per slice |

## 3. Technical architecture & affected files

| Layer | Path | Change |
|---|---|---|
| Router | `kino/index.php` (`Seite` enum + alias map) | keep all routes |
| Shell | `kino/includes/header.php`, `kino/includes/footer.php` | admin shell layout + nav |
| Admin pages | `kino/pages/admin_*.php` + `kino/controllers/` + `kino/views/` | presentation changes |
| Management | `kino/pages/management.php` + controller + view | Phase 2 |
| Styles | `kino/assets/css/tokens.css`, components (`ch-*`) | tokens-first |
| Docs | `docs/architecture/guidelines/DESIGN_SYSTEM.md` | component catalogue sync |

### Dependencies & constraints

- FE↔BE contract intact (`docs/archive/architecture_v2/10_frontend_backend_contract.md`);
  no business logic in views, no DB access in presentation.
- No framework/bundler/CDN; CSS + ES modules only; icons/SVG in code.
- RBAC unchanged (`hat_recht()`, `requireRecht()`, `seiten_recht_map()`); admin portal stays German.

### Risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Shell change breaks a sub-page | Mid | High | slice per group + `e2e_admin_shell.sh` |
| Token drift (new color literals) | Mid | Mid | token audit in M3 gate |
| A11y regressions | Mid | Mid | keyboard walk-through + contrast check |
| Scope creep into backend | Mid | Mid | presentation-only rule + vertical slices |

## 4. Phased execution plan

| Phase | Steps | Exit condition |
|---|---|---|
| 0 | Foundations: M3 tokens + component catalogue | token audit clean |
| 1 | Admin Page (Verwaltungsseite) shell + nav + landing + 6 groups | all admin routes 200, a11y pass |
| 2 | Management Page (Managementseite) redesign | role-aware surface verified |
| 3 | General public UI/UX (M2) + gallery view (M1) | smoke green, no layout regression |

## 5. Open questions / decisions

- **Open:** KPI landing data source (statistics reuse vs lighter query)?
- **Open:** mobile-first breakpoints for management (tablets first)?
- **Decision:** admin/management share one shell (cookie for consistent visual language, 17.12.2026).
