# MOCKUP_AND_UI_DESIGN_PLAN.md — Mockup & UI Design Plan

> **Status:** active · **Date:** 2026-12-29 · **Language:** English
> **Scope:** `mockups/` scaffold + UI design workflow + the mandatory
> **≤ 15 simulation container budget** for UI test/simulation needs.
> **Related:** [`../../mockups/README.md`](../../mockups/README.md) ·
> [`corporate-design-system.md`](corporate-design-system.md) ·
> [`pos-kiosk-ui-spec.md`](pos-kiosk-ui-spec.md) ·
> [`cinemacontrol-tms-ui-spec.md`](cinemacontrol-tms-ui-spec.md) ·
> [`../reference/SYSTEM_OVERVIEW_AND_SITEMAP.md`](../reference/SYSTEM_OVERVIEW_AND_SITEMAP.md) ·
> [`../reference/deepdrift_reports/`](../reference/deepdrift_reports/) (sim consolidation report 03)

---

## 1. Purpose

Define how UI/UX work is planned, mocked up and implemented — and how the
simulation fleet stays bounded while serving UI test needs.

**Binding rules (also in `AGENT.md` §13 / `AGENTS.md` §2i):**
1. Inspect `mockups/` and `docs/design/` **before** implementing any
   UI/frontend feature.
2. `docs/` root and every Project_Reference root hold **≤ 2 `.md` files**.
3. Finished feature docs move to `docs/completed/` immediately on completion.
4. **Strict max 15 simulation containers in total** — merge new simulation
   functions into existing containers or reorganize by functional cohesion;
   never add a 16th container.

---

## 2. Mockup library — `mockups/`

```
mockups/
├── README.md          # naming conventions, screen inventory, breakpoints, mapping
├── wireframes/        # low-fidelity layout sketches (drafts)
├── screens/           # high-fidelity approved screen mockups
├── components/        # reusable component mockups
└── assets/            # images, icons, colour swatches
```

**Naming:** `<area>_<screen>_<state|viewport>.png` · `cmp_<component>_<variant>.png`
(`area` ∈ public · admin · pos · control · signage · shared).
Full conventions + screen inventory: [`../../mockups/README.md`](../../mockups/README.md).

**Design-to-code mapping:**
1. Approved screen mockup → implement with `ch-*` classes + CSS tokens only
   (no raw hex/px values in components).
2. Component mockup → shared partial/component, no page-specific styles.
3. Traceability: screen name → route (`?seite=…`) → template (`app/views/…`).
4. Design tokens source: [`corporate-design-system.md`](corporate-design-system.md)
   + `app/assets/css/` (`cinehouse.css`, `ch-*` design system).

---

## 3. UI screen families (overview)

| Area | Families |
|---|---|
| public | home, programme, film detail, seat map, checkout/combo builder, account, info pages |
| admin | dashboard shell, programme admin, booking admin, pricing/loyalty, POS workspace, system & settings, infrastructure views |
| pos | kiosk sales flow (kiosk lock, offline fallback) |
| control | stack/container control views |
| signage | foyer split, box-office columns, auditorium door, concession board |

Breakpoints: mobile ≤ 640 · tablet 641–1024 · desktop 1025–1440 · wide > 1440 px.
Accessibility is specified per interactive screen (keyboard path, focus states,
ARIA labels — seat map, tabs, dialogs).

---

## 4. Simulation container budget — max 15 containers (mandatory)

The UI relies on simulation scenarios (payment, chaos, accessibility, signage).
The fleet is **hard-capped at 15 containers in total** (dev/test infrastructure).

### 4.1 The rule

- **Never create a 16th simulation container.** New simulation capability is
  merged into an existing container, or containers are reorganized by
  functional cohesion.
- Shared support services (e.g. MQTT bus) count against the budget.
- Ephemeral host mocks count against the budget.

### 4.2 Functional-cohesion grouping (reference blueprint, 38 → 6)

| Group container | Absorbs (domain cohesion) |
|---|---|
| `sim-hardware-av` | cinema-control, screen masking, 3D rig, VIP seating, projector thermals, hall CCTV |
| `sim-pos-payments` | TSE printer, POS hardware, customer display, tip jar, cash recycler, pos-simulator, paypal/stripe/credit-card |
| `sim-gate-access` | NFC tap, gate turnstile, wallet pass |
| `sim-chaos-resilience` | webhook race, overflow trigger, chaos engine, split brain |
| `sim-foyer-media` | signage, trailer stream, PA intercom, captive WiFi, concessions IoT, dispenser, a11y (Greta/screenreader/contrast) |
| `sim-data-finance` | SEPA bank, DATEV validator, DSFinV-K validator, ticket bot, floor staff, year timelapse, mail |

### 4.3 Implementation pattern (when consolidating)

- One process per group runs all member sims in parallel (thread-per-sim
  worker pool + shared registry).
- Uniform HTTP contract: `GET /health`, `GET /state`, `POST /event`,
  `POST /reset`; personality via env (`SIM_NAME`, `SIM_PORT`, `SIM_GROUP`).
- Path routing per member: `/s/<name>/health|state|event|reset`; legacy root
  endpoints remain as aliases.
- One shared base image; state persisted in `dev_and_test/simulations/sim_state.json`.

**Sources of truth:** `DOCKER_AND_INFRASTRUCTURE.md` §3–§4 (root) ·
`docs/reference/deepdrift_reports/` report 03 (consolidation blueprint) ·
`dev_and_test/docker_containers/docker-compose.sim.yml` ·
`dev_and_test/cinema_containercontrol/container_registry.json`.

---

## 5. Workflow per UI slice

1. Read `mockups/` + `docs/design/` (+ the related topic under
   `docs/project/topics/05_Frontend_and_UI_UX/`).
2. Create/update wireframe (`mockups/wireframes/`) → approve → screen mockup
   (`mockups/screens/`).
3. Implement with `ch-*` classes + tokens only; no new framework/CDN.
4. Verify layout + accessibility (layout-regression, keyboard path, contrast).
5. UI simulation needs → reuse existing sim containers (≤ 15 budget).
6. On completion: move the feature's design/requirement docs to `docs/completed/`.
