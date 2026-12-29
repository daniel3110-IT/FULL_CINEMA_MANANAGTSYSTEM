# 02 — Parking, RMV Transit & Urban Mobility Management (Kinogasse 1, 60311 Frankfurt)

> **Database Table:** `parking_spaces` (`zone`, `space_number`, `level`, `space_type`, `is_occupied`, `reserved_until`, `hourly_rate`, `map_coordinates_json`)
> **Admin Route:** `admin_parking` (`views/admin_parking.php`)

---

## 1. Urban Modal Split Concept (12,500 Visitors + 320+ Staff)

Because **Kinogasse 1 (60311 Frankfurt am Main)** sits in Frankfurt's dense urban core near major **RMV S-Bahn, U-Bahn, and tram corridors** (Hauptwache / Konstablerwache / Römer catchment), the mobility strategy shifts away from sprawling surface parking toward public transit and structured multi-storey parking:

- **RMV Rail, S-Bahn, U-Bahn & Tram (~68% / ~8,500 visitors):** Direct step-free pedestrian underpass/link from the East Mobility Hub to the nearby RMV rapid transit station (`<= 3 min` walk).
- **Coaches & Event Shuttles (~10% / ~1,250 visitors):** 8 recessed bus bays (`ZOB`) off Kinogasse handling 40+ buses/hour.
- **Private Cars & Ride-Share (~15% / ~1,875 visitors):** **1,000 structured visitor car spaces** (`680` in `L1–L5` above-ground garage + `240` in `UG -1..-2` underground visitor decks + `80` `DIS`/`EV`/`VIP` bays) at $2.5\text{–}3.0\text{ persons/car}$, plus dedicated Kiss & Ride / Taxi drop-off lane.
- **Bicycle, E-Scooter & Walking (~7% / ~875 visitors):** 420 covered double-tier bicycle racks and micro-mobility docks.

---

## 2. Parking Zones & Planned Capacity (4.5 ha Site)

| Zone | Type | Spaces | Level | Hourly Rate | Location |
|---|---|---|---|---|---|
| L1–L5 | 5-Storey Visitor Garage | 680 | 1–5 | 2.50 € | East Mobility Hub (`x: 192–228, y: 64–144`) |
| V-UG1..2 | Underground Visitor Decks | 240 | -1 to -2 | 2.50 € | Beneath East Mobility Hub |
| DIS | Disabled / Accessible (`DIN 18040`) | 35 | 0 | Free | Ground-level covered bays near Main Entrance & Arena |
| EV | EV Charging (22 kW / 150 kW) | 25 | 0 / L1 | 3.00 € | Near Main Entrance & Garage L1 |
| VIP | VIP Reserved (Covered) | 20 | 0 | Free | Direct access to VIP Elevator Core |
| **Subtotal** | **Total Visitor Car Spaces** | **1,000** | **-2 to 5** | — | **All Public & VIP Car Zones** |
| P-B1..P-B3 | 3-Storey Staff Garage | 210 | -1 to -3 | Employee | West Operations Wing (`x: 8–56, y: 118–156`) |
| MC | Motorcycle | 25 | 0 | 1.50 € | South-East Marked Zone |
| — | Bicycle Racks (Covered) | 420 | 0 | Free | South Plaza & East RMV Link |
| ZOB | Recessed Bus & Coach Bays | 8 | 0 | — | South-Center off Kinogasse (`x: 88–162, y: 146–162`) |

---

## 3. Standard Bay Dimensions & Zoom Rendering Thresholds

| Type | Size per Space | Semantic Zoom Rule (`visitor_map.php` / `employee_map.php`) |
|---|---|---|
| Standard | `2.50 × 5.00 m` | Aggregated zone polygons at viewport width `> 120 m`; individual stall rects rendered at viewport width `<= 120 m` |
| Disabled (`DIN 18040`) | `3.50 × 5.00 m` | Always rendered as individual accessible bays with tactile path connectors (`<= 180 m` zoom) |
| EV Charging | `2.50 × 5.00 m` | Individual charger icons + live availability badge (`is_occupied`) at viewport width `<= 150 m` |
| VIP | `3.00 × 5.50 m` | Rendered in `vip` / `employee` view modes at viewport width `<= 150 m` |
| Bicycle | `1.80 × 0.60 m` | Covered shelter blocks with capacity counter |
