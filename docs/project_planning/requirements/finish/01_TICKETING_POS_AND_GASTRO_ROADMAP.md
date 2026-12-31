# Future Roadmap 01 — Ticketing, POS & Gastronomy (F-001 … F-034)

> Part of the Phase I future roadmap (6 files, 200 specs) · 2026-12-30 · English only
> Scope: ticketing, seat inventory, POS kiosk, cash register, gastronomy, payments, receipts
> Legend: Prio P1 next wave · P2 near-term · P3 later — Effort S (<1 slice) · M (1–2 slices) · L (epic)
> Roadmap items extend the product; they do NOT change runtime behaviour until scheduled in a wave.

| ID | Feature | Scope (1-line spec) | Area | Perm | Prio | Effort |
|---|---|---|---|---|---|---|
| F-001 | Unified 3-click checkout | Seat → snack overlay → pay in one wizard; single POST contract (ticket+snack basket) | POS :8099 + Public | pos.use | P1 | M |
| F-002 | Hold countdown UI | Visible 5-min `Sitzsperre` timer per held seat + auto-refresh + expire toast | Seats UI | public | P1 | S |
| F-003 | Live seat-map sync | Cross-terminal seat state via polling/SSE so two POS terminals never diverge | POS | pos.use | P2 | M |
| F-004 | Multi-terminal drawer locks | Shared cash-register session across terminals with explicit drawer ownership | POS | pos.use | P2 | M |
| F-005 | Blind cash close (X/Z) | Blind count with denomination grid, variance log, Z-report PDF | POS/Accounting | pos.use | P1 | M |
| F-006 | Shift handover protocol | Count + signature + float transfer between cashiers (re-build; Rev. 57 removed shifts) | Management | shifts.manage | P1 | M |
| F-007 | TSE archive viewer | Search/export TSE receipt records; DSFinV-K export via data sim validator | Accounting | finance.view | P2 | M |
| F-008 | Receipt reprint with audit | Reprint marks original vs copy and writes `audit()` row | POS | pos.use | P2 | S |
| F-009 | Partial refunds/voids | Line-level refund/void with manager override + reason code | POS | pos.manage | P1 | M |
| F-010 | Voucher redemption at POS | Scan/manual voucher code apply in POS checkout (fixed + percent) | POS | pos.use | P1 | S |
| F-011 | Loyalty redeem at POS | Points redemption at the counter (parity with public combo checkout) | POS | pos.use | P2 | S |
| F-012 | Tier discount at POS | Auto-apply member-tier discount when toggle active (`loyalty_tier_rabatt_aktiv`) | POS | pos.use | P2 | S |
| F-013 | Combo stock validation | Combo builder checks ingredient/SKU stock before sale | POS | pos.use | P2 | M |
| F-014 | Price-chain explainer | POS shows base + rule surcharges with rule names (dynamic pricing transparency) | POS | pos.use | P2 | S |
| F-015 | Format surcharge matrix | Editable 2D/3D/IMAX/premium surcharge grid linked to pricing rules | Management | pricing.manage | P2 | M |
| F-016 | Group booking fast-path | Gruppenkino request → POS quick-basket with group pricing | POS/Public | pos.use | P2 | M |
| F-017 | Gift card issue/load | Sell + load stored-value gift cards at POS with balance ledger | POS | pos.use | P3 | L |
| F-018 | Snack stock decrement | Sale decrements stock with low-stock threshold alert | POS | pos.use | P2 | S |
| F-019 | Kitchen/bar display queue | KDS-lite queue view for gastronomy orders with bump/recall | Gastro | gastro.manage | P2 | M |
| F-020 | Bar preorder pickup | BarPreorder → pickup state with code display | Gastro | gastro.manage | P2 | S |
| F-021 | Restaurant table billing | TableReservation ↔ POS bill, split/merge bills | Gastro | gastro.manage | P3 | L |
| F-022 | Tip presets + pool ledger | Tip presets at payment + TipPool ledger report | POS | pos.use | P2 | S |
| F-023 | Recipe costing | Portion/recipe cost sheet with margin per snack item | Gastro | gastro.manage | P3 | M |
| F-024 | POS offline queue | Local persistence of failed sales with replay on reconnect | POS | pos.use | P3 | L |
| F-025 | Payment adapter registry | Explicit adapter list (sim/prod) per provider with health chip | Payments | pos.manage | P2 | M |
| F-026 | NFC/wallet at kiosk | Wallet pass + NFC tap path via gate bundle sim | POS/Gate | pos.use | P3 | M |
| F-027 | FSK age check | Age gate at POS/kiosk for FSK-16/18 screenings | POS/Public | pos.use | P1 | S |
| F-028 | QR scan at POS | Scan reservation QR to admit/collect at counter | POS | tickets.scan | P2 | S |
| F-029 | Kiosk accessibility mode | Large targets, high contrast, screen-reader landmarks, audio hints | Kiosk | public | P1 | M |
| F-030 | Kiosk timeout + unlock PIN | Idle timeout returns to attract screen; staff PIN unlocks | Kiosk | pos.use | P1 | S |
| F-031 | Cash recycler reconciliation | Compare drawer count vs recycler sim state, variance log | POS | pos.use | P3 | S |
| F-032 | Cancellation→refund→notify | Admin storno triggers refund path + customer notification | POS/Mgmt | reservations.manage | P1 | M |
| F-033 | Seat-hold stress gate | Concurrency test: two buyers, one seat — exactly one wins | QA | – | P1 | S |
| F-034 | POS metrics export | Daily POS metrics CSV/API for accounting + dashboard | POS | pos.use | P2 | S |

## Umbrella Feature F-035 — Gastronomie Management Control Center (integrated extension)

> Added 2026-12-31 · implemented in Rev. 120 inside `app/modules/restaurant/` (module version 1.1.0, routes 3 → 7)

| Aspect | Implementation |
|---|---|
| Module | `app/modules/restaurant/` — integrated sub-application (no separate `gastronomy_management` module) |
| Routes | `admin_gastro_control` (HTML), `gastro_kds_api`, `gastro_inventory_api`, `gastro_pos_handoff_api` (JSON) |
| Permissions | `gastro.manage` (ops page + KDS), `gastro.admin` (inventory/costing), `pos.use` (POS handover) |
| Tables | `gastro_orders`, `gastro_recipes`, `gastro_stock` + guarded ALTERs (`table_reservations.table_state`, `bar_preorders.pickup_code`, `menu_items.cost_price/margin_pct`) |
| Roll-up | F-001 (KDS snack ingestion), F-007 (TSE stays in POS), F-013/F-018 (stock alerts), F-019 (KDS-lite), F-020 (bar pickup), F-021 (table → POS bill, split/merge), F-022 (tips stay in POS), F-023 (recipe costing) |
| Entry point | Management Center → Gastronomie & Shop → "Gastronomie Steuerung" (mega-nav, `requires: gastro.manage`) + route `?seite=admin_gastro_control`; the launcher tile inside Services & Launcher → Interne Dienste & Apps was removed per client order (2026-12-31) |
| Guard | `module_enabled('restaurant')` / `module_enabled('bar')` — fail-safe when `bar` is off; POS unaffected when `restaurant` is off |
| Docs | `docs/features/rev120-gastronomy-management/README.md` |

## Feature F-036 — Gastronomie Management Refinements (additive, Rev. 121)

> Added 2026-12-31 · additive refinement of F-035 inside `app/modules/restaurant/`

| Aspect | Implementation |
|---|---|
| Floor ergonomics | area/state quick-filters, elapsed time + guest badges, table notes, split/merge preparation (`split_count`), open-order count |
| KDS / BarPreorder | elapsed-time + aging indicators, rush flagging (`kds_rush`, priority 99), instant counter-order ingestion (unchanged) |
| Inventory / POS | recipe line count, margin warnings (< 30 %), stock severity (critical/low), `stock_warnings` in POS handover |
| Telemetry | CinemaControlSystem-style header counters: table states, KDS open/ready, pending bar pickups, low-stock |
| Schema | `table_reservations.split_count` + 2 indexes (guarded root DDL) |
| Dev/Test sim | `dev_and_test/simulations/gastro_sim_runner.php` (+ scenarios): table life cycle, KDS/bar orders, inventory depletion — env-guarded, no container |
| Docs | `docs/features/rev121-gastro-refinements/README.md` |

## Delivery guardrails
- Each item runs the full vertical-slice loop (`workflows/05-vertical-slice-protocol.md`): analyze → specify → plan → implement → unit → integration → layout → regression.
- No new runtime dependencies (no framework/Composer/npm/CDN); payments stay behind the adapter abstraction; DB code via `pdo()->prepare()`.
- Re-builds flagged in-scope: F-006/F-007/F-038/F-045 relate to features removed in Rev. 57 — they return as NEW slices, never as resurrection of deleted code.
- Anything touching pricing/legal texts escalates per `AGENT.md` §10 before implementation.

