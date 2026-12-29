# mockups/ — UI/UX Mockup Library (CINEHAUS)

> Design-to-code workspace for all UI work. **Rule:** inspect this folder and
> `docs/design/` **before** implementing any UI/frontend feature
> (`AGENT.md` §13, `AGENTS.md` §2i). English only · no secrets · no raw app code.

## 1. Folder structure

```
mockups/
├── README.md          # this file — conventions, screen inventory, breakpoints, mapping
├── wireframes/        # low-fidelity layout sketches (per screen family)
├── screens/           # high-fidelity screen mockups (final states)
├── components/        # reusable component mockups (cards, buttons, seat cells, …)
└── assets/            # images, icons, colour swatches used by mockups
```

## 2. Naming conventions

| Artefact | Pattern | Example |
|---|---|---|
| Wireframe | `<area>_<screen>_<state>.png` | `public_seatmap_default.png` |
| Screen | `<area>_<screen>_<viewport>.png` | `admin_pos_desktop.png` |
| Component | `cmp_<component>_<variant>.png` | `cmp_seat_occupied.png` |
| Asset | `<kind>_<name>.<ext>` | `icon_ticket.svg` |

`area` ∈ `public` · `admin` · `pos` · `control` · `signage` · `shared`
`viewport` ∈ `mobile` · `tablet` · `desktop` · `wide`

## 3. Screen inventory (route families)

### Public website
| Screen family | Key screens |
|---|---|
| Home | hero, programme teasers, news ticker |
| Programme / schedule | date tabs, collapsible day groups, live filter |
| Film detail | poster, metadata, showtimes, trailer link, ratings |
| Seat selection | interactive seat map per hall, class legend, couple-seat markers |
| Checkout / combo builder | snacks & menus, voucher, loyalty redeem, price summary |
| Account | profile tabs, bookings, vouchers, membership |
| Info pages | news, FAQ, gastronomy/bar, contact |

### Management suite (admin)
| Screen family | Key screens |
|---|---|
| Dashboard shell | accordion/collapsible navigation, permission-mapped sub-pages |
| Programme admin | films, screenings, halls, seat plans, specials |
| Booking admin | reservations, check-in/scan, cancellations |
| Pricing & loyalty | pricing rules, loyalty ledger |
| POS workspace | film select, seat map, cart, tender, receipts, Z-report |
| System & settings | configurations, integrations, POS/display registries |
| Infrastructure views | container status (read-only), simulation fleet, webhooks |

### Other app modes
| Mode | Screen |
|---|---|
| POS kiosk | touch-first sales flow (kiosk lock, offline fallback) |
| Control center | stack/container control views |
| Signage display | foyer split, box-office columns, auditorium door, concession board |

## 4. Responsive breakpoints

| Breakpoint | Width | Layout |
|---|---|---|
| Mobile | ≤ 640 px | single column, stacked programme list |
| Tablet | 641–1024 px | two columns, condensed admin shell |
| Desktop | 1025–1440 px | full layout, side panels |
| Wide | > 1440 px | POS/control layouts, signage previews |

## 5. Design-to-code implementation mapping

1. Approved mockup in `mockups/screens/` → implement with the existing `ch-*`
   design-system classes + CSS tokens only (no raw hex/px values in components).
2. Component mockups in `mockups/components/` → shared partials/components,
   no page-specific styles.
3. Every implemented screen links back: screen name → route (`?seite=…`) →
   template file (`app/views/…` or `app/pages/…`).
4. Design tokens & themes: `docs/design/corporate-design-system.md` and the
   UI design plan `docs/design/MOCKUP_AND_UI_DESIGN_PLAN.md`.
5. Accessibility is part of the mockup: keyboard path, focus states and ARIA
   labels are specified per interactive screen (seat map, tabs, dialogs).

## 6. Lifecycle

- `wireframes/` — drafts, may be rough and replaced freely.
- `screens/` — approved final states; changes need an updated mockup.
- When a UI feature is finished, its design notes move to `docs/completed/`
  (see `docs/completed/README.md`); the mockup files stay here as reference.
