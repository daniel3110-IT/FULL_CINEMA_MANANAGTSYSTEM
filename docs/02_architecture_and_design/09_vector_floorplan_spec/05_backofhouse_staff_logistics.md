# 5. Back-of-House, Staff & Logistics — Vector Specification

> Layer: `layer-05-tech-projection-backofhouse` · 2026-12-27
> Top service band: y 80..300 · service corridor y 300..340 (links all BOH zones).

## 5.1 Zone geometry table

| Zone ID | Label (DE) | x | y | w | h | Fill token |
|---|---|---:|---:|---:|---:|---|
| `zone-loading-dock` | Anlieferung & Laderampe | 60 | 80 | 260 | 220 | `--ch-zone-boh` |
| `zone-storage-dry` | Trockenlager Concessions | 330 | 80 | 230 | 220 | `--ch-zone-boh` |
| `zone-cold-storage` | Kühlraum Getränke | 570 | 80 | 190 | 220 | `--ch-zone-boh` |
| `zone-freezer` | Tiefkühlraum | 770 | 80 | 150 | 220 | `--ch-zone-boh` |
| `zone-staff-break` | Pausenraum | 930 | 80 | 180 | 220 | `--ch-zone-boh` |
| `zone-staff-lockers` | Umkleiden & Spinde | 1120 | 80 | 150 | 220 | `--ch-zone-boh` |
| `zone-staff-restrooms` | Personal-WC | 1280 | 80 | 130 | 220 | `--ch-zone-sanitary` |
| `zone-admin-office` | Theaterleitung / Büro | 1420 | 80 | 170 | 220 | `--ch-zone-boh` |
| `zone-cash-safe` | Kassenbüro & Tresorraum | 1600 | 80 | 140 | 220 | `--ch-zone-boh` |
| `zone-firstaid-security` | Erste Hilfe & Security | 1750 | 80 | 150 | 220 | `--ch-zone-safety` |

## 5.2 Delivery & Storage chain (`zone-loading-dock` → storage)

- **Rear loading dock:** `dock-ramp-01` (60×60 px, roller-shutter symbol) at
  (60, 96); truck bay hatch `door-loading-01` (60, 200, 14×70).
- **Level access chain (no stairs):** dock → `zone-storage-dry` via
  `door-storage-dry-1` (320, 230, 14×60) → `zone-cold-storage` via
  `door-cold-storage-1` (560, 250, 14×40) → `zone-freezer` via
  `door-freezer-1` (760, 250, 14×40).
- **Concessions feed:** `zone-storage-dry` has the rear pass-through
  `door-concessions-pass` into the snack-bar backend (see `01_…md` §1.4);
  `door-storage-dry-2` (440, 300, 60×14) opens to the service corridor.
- **Storage fixtures:** pallet racks `rack-dry-01..03` (40×120 px, 3 rows in
  dry storage) · `rack-cold-01/02` (30×120) · `rack-freezer-01` (30×100).
- **HACCP note:** cold chain zones draw a 2 px `--ch-exit` border
  (`data-zone-state="cold-chain"`), temperature logger icon `icon-temp-log-01`.

## 5.3 Administration & security

- **Manager's office** (`zone-admin-office`): desk `desk-admin-01` (70×26) at
  (1450, 130), 3 chairs `chair-admin-01..03`, filing cabinet `cabinet-admin-01`.
- **Secure cash-counting / safe room** (`zone-cash-safe`): safe `safe-cash-01`
  (36×36 px, `--ch-fire` rim) at (1690, 120), counting desk `desk-count-01`
  (54×20) at (1620, 190), camera icon `icon-cctv-cash-01`. Access only through
  `door-cash-safe-1` (1660, 300, 40×14) with key-card symbol.
- **First aid & security room** (`zone-firstaid-security`): treatment bed
  `bed-firstaid-01` (40×70) at (1765, 120), AED cabinet `icon-aed-01` (14×14,
  `--ch-fire`), security console `desk-security-01` (50×20) at (1850, 230) with
  CCTV monitor wall `screen-cctv-01` (44×12).

## 5.4 Staff facilities

- **Break room** (`zone-staff-break`): 3 tables `table-staff-01..03` (28×28)
  + chairs `chair-staff-01..08`, kitchenette `counter-staff-kitchen-01` (90×18)
  at (950, 120), lockers are next door.
- **Locker rooms / Umkleiden** (`zone-staff-lockers`): 2 locker banks
  `lockers-staff-01/02` (60×36) + bench `bench-staff-01` (70×12).
- **Staff restrooms** (`zone-staff-restrooms`): 2 cubicles `wc-staff-01/02`,
  2 basins `basin-staff-01/02`.
- **Staff entrance:** `door-staff-entry-01` (1240, 300, 60×14) from the service
  corridor; no staff path crosses the public foyer.

## 5.5 Service corridor & logistics flow

- `zone-service-corridor` (60..2340, y 300..340, h 40 px = 1.0 m) — dashed outline,
  arrows `path-service-flow-01..04` (west → east) showing goods flow
  dock → storage → concessions and dock → staff/admin.
- Vertical connectors: `path-service-down-01` (x≈900, y 340→740 along the
  concession/bar back walls) feeding the bar kitchen (`zone-bar-kitchen`).
- **MVStättV:** service corridor is NOT part of public egress; exits only via
  `exit-loading-01` (60, 210) — marked green with the fire-corridor link.
