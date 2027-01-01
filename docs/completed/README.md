# docs/completed/ — Completed Features & Milestones (lifecycle folder)

> **Lifecycle folder (completed):** finished features, requirements and
> milestone documentation live here. Active folders — `docs/project/`,
> `docs/processes/`, `docs/design/` — hold **only ongoing work**.
> **Back to:** [`../README.md`](../README.md)

## Rule (mandatory — `AGENT.md` §13, `AGENTS.md` §2i)

When a planned feature/task is **finished**:

1. Ensure its `completion_report.md` exists.
2. **Move** the feature's `.md` documentation / requirement folder here
   (requirements → `docs/completed/requirements/requirement_<name>/`;
   milestone doc sets → `docs/completed/milestones/<name>/`).
3. Mark it completed in the index (`docs/README.md`).

## Retention rule (2027-01-01 docs restructure)

- **The last 2 milestones keep their full documentation** —
  Rev. 120/121 gastronomy management and Rev. 114 device registration
  (see `milestones/`).
- Everything older is condensed into `SUMMARY.md` files under `docs/archive/`
  and the archived topic folders.

## Contents

### milestones/ — full-detail documentation of the 2 most recent milestones

| Milestone | Docs | Topic |
|---|---|---|
| `rev120-gastronomy-management/` | [`README.md`](milestones/rev120-gastronomy-management/README.md) | Rev. 120 · F-035 Gastronomie Management Control Center (module `restaurant`, KDS/inventory/POS handoff) |
| `rev121-gastro-refinements/` | [`README.md`](milestones/rev121-gastro-refinements/README.md) | Rev. 121 · F-036 gastronomy refinements + Dev/Test simulation |
| `rev114-device-registration-display-config/` | [`overview.md`](milestones/rev114-device-registration-display-config/overview.md) · [`schema.md`](milestones/rev114-device-registration-display-config/schema.md) · [`api.md`](milestones/rev114-device-registration-display-config/api.md) · [`admin-guide.md`](milestones/rev114-device-registration-display-config/admin-guide.md) | Rev. 114 · multi-instance device registration, live monitoring & Display Configurator |

### requirements/ (moved here 2026-12-29 — all have `completion_report.md`)

| Requirement | Topic |
|---|---|
| `requirement_gastro_shop_unification/` | Gastronomy & fanshop unification |
| `requirement_rev106_multi_service_expansion/` | Rev. 106 multi-service expansion |
| `requirement_rev112_integration_wave/` | Rev. 112 integration wave (AI toolbox, registries, posters) |
| `requirement_rev97_fullstack_pos_infra_schedule_ui/` | Rev. 97 full-stack fix & UI overhaul |
| `requirement_ui_ux_arch_refactor/` | UI/UX architecture refactor |
| `requirement_webadmin_rbac_and_main_test_account/` | Web-admin RBAC alignment + main test account seed |
| `requirement_phase_ii_remediation/` | Phase II remediation & redesign (S1–S7, 2026-12-31) |
| `requirement_rev123_hall_venue_management/` | Rev. F069 dynamic hall & venue management (P1, halls.manage) + F-039/F-036 wiring (2026-12-31) |

### plans/ and handoff archive

| Item | Topic |
|---|---|
| [`plans/management-center-audit-plan/`](plans/management-center-audit-plan/00_MASTER_EXECUTION_PLAN.md) | Management Center audit — master execution plan + LDAP/RBAC/menu mirror addendum (2026-12-30; outcome: audit suite in `docs/reference/audit/`) |
| [`rev120_gastro_handoff_archive.md`](rev120_gastro_handoff_archive.md) | Rev. 120 gastronomy handoff archive (historical handoff record) |

### Still active (remain in `docs/project/requirements/`)

- `requirement_mgmt_center_redesign/` (no completion report yet)
- `requirement_rev101_mgmt_center_ux_sso/` (no completion report yet)

