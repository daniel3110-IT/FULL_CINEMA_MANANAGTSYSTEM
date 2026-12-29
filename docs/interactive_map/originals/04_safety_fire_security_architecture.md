# 04 — Safety, Fire Protection & Security Architecture (`MVStättV` & `DIN 18040`)

---

## 1. Regulatory Escape Width Calculations (`§ 7 MVStättV` — 12,500 Total Capacity)

| Sector | Simultaneous Capacity | Statutory Ratio (`§ 7 MVStättV`) | Minimum Required Exit Width | Planned Structural Provision |
|---|---|---|---|---|
| **Main Cinema Complex (`EG`–`3. OG`)** | **7,500 visitors** | $1.20\text{ m}$ per $200$ persons | **$45.0\text{ m}$** | 10 `F90` stairwells (`2.40 m` each) + 14 ground exits (`2.40 m` each) = **$48.0\text{ m}$** |
| **Outdoor Open-Air Arena & Park** | **5,000 visitors** | $1.20\text{ m}$ per $600$ persons | **$10.0\text{ m}$** | 6 perimeter emergency gates (`2.40 m` clear width each) = **$14.4\text{ m}$** |
| **Combined Site Total** | **12,500 visitors** | Combined peak evacuation | **$55.0\text{ m}$** | **$62.4\text{ m}$** total clear exit width to assembly points |

---

## 2. Employee-Only Security Layers (`employee_map.php` Exclusive)

In `visitor_map.php`, all four security overlays, coordinates, and toggle controls are **omitted server-side**. In `employee_map.php`, each layer is individually toggleable:

1. **Access Controls & Gates (`gate`):**
   - `gate_west` (`x: 28, y: 162`): West Operations Gate (Admin, Warehouse 3 HGV docks, Staff Garage `P-B1..P-B3`).
   - `gate_zob` (`x: 125, y: 162`): Recessed Bus Hub (`ZOB`) signal-controlled entry/exit off Kinogasse.
   - `gate_east` (`x: 215, y: 162`): East Visitor Garage (`L1–L5`), `DIS`/`EV`/`VIP` bays, and RMV underpass access.
2. **Acoustic, Light & Fire Locks (`lock`):**
   - Double-door acoustic and light traps ($D_w \ge 65\text{ dB}$) at all 18 public auditoria, 2 Member Club auditoria, and 4 Luxury Lounges.
   - Fire-rated `T90` badge-controlled locks along the `UG -1` logistics tunnel connecting West Warehouse, Admin, and Main Building.
3. **Vertical Cores (`core` — Elevators & `F90` Stairwells):**
   - **Main Cinema Building:** 10 independent `F90` safety stairwells + 6 public barrier-free elevators + 2 heavy freight lifts.
   - **East Visitor Garage (`L1–L5`):** 4 corner/core `F90` stairwells + 4 high-capacity barrier-free elevators.
   - **West Operations (Admin, Warehouse, Staff Garage):** 4 `F90` stairwells + 2 passenger elevators + 2 heavy freight elevators.
4. **Escape & Evacuation Routes (`escape` — `MVStättV` & `DIN 14090`):**
   - Maximum escape travel distance `<= 30 m` from any seat or public point to a protected exit or `F90` stairwell.
   - Continuous `DIN 14090` fire service access perimeter around the Main Building and Northern Open-Air Arena.
   - Direct northern evacuation paths to the **Northern Park Assembly Zone** (`>= 2,500 m²` at `0.5 m²/person` for 5,000 outdoor + indoor overflow).

---

## 3. Barrier-Free Accessibility (`DIN 18040`)

- Step-free tactile routes from the RMV U-/S-Bahn underpass, recessed bus hub (`ZOB`), 35 `DIS` parking bays, and visitor garage elevators.
- **65+ dedicated wheelchair and companion positions** (`>= 1%` of 5,900 indoor seats) plus step-free viewing decks at the Open-Air Arena.
