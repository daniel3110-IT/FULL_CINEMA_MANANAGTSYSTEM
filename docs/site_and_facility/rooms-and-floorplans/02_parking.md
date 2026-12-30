# 02 — Parking (Parkplatzverwaltung)

> Source: `dev_and_test/tes_seed/seed_facility.php` (`parking_spaces`), site plan generator.
> DB table: `parking_spaces` (zone, space_number, level, space_type, is_occupied,
> reserved_until, hourly_rate, map_coordinates_json).
> Admin: route `admin_parking` (`views/admin_parking.php`).

## Parking zones (planned capacity)

| Zone | Type | Spaces | Level | Hourly rate |
|---|---|---|---|---|
| A | standard (outdoor) | 50 | 0 | 1.50 € |
| B | standard (outdoor) | 50 | 0 | 1.50 € |
| C | standard (outdoor) | 50 | 0 | 1.50 € |
| L1/L2 | multi-storey garage | ~70 | 1–2 | 1.50 € |
| DIS | disabled | 8 | 0 | free |
| EV | EV charging | 6 | 0 | 2.00 € |
| VIP | VIP reserved | 10 | 0 | free |
| MC | motorcycle | 12 | 0 | 1.00 € |
| — | bicycle racks | 30 | 0 | free |
| — | drop-off bays | 4 | 0 | — |

## Standard dimensions

| Type | Size per space | Notes |
|---|---|---|
| Standard | 2.50 × 5.00 m | Drive aisle 6.00 m |
| Disabled | 3.50 × 5.00 m | Extra manoeuvring space, near entrance |
| EV charging | 2.50 × 5.00 m | Type 2 / CCS (22 kW / 150 kW) |
| VIP | 3.00 × 5.50 m | Covered, near VIP entrance |
| Motorcycle | 1.50 × 2.50 m | Dedicated marked zone |
| Bicycle | 1.80 × 0.60 m | Covered racks |

## Garage (Parkhaus)

| Attribute | Value |
|---|---|
| Levels | 2 (L1 + L2) |
| Capacity | ~70 spaces total |
| Ramp gradient | 15 % |
| Clearance height | ≥ 2.20 m |
| Access | Ramp from east site edge (blue ramp marker in site plan) |

## Occupancy model (seed sample)

- Seed (`seed_facility.php`) creates 4 spaces per zone × 6 zones = **24 sample rows**
  (A, B, EV, VIP, DIS, MC), each with an `is_occupied` alternating flag.
- Live occupancy is computed per zone in `facility_parking_occupancy()` →
  `occupied / total`.

## Space types (enum `space_type`)

`standard` · `disabled` · `ev_charging` · `vip` · `motorcycle` · `compact`

## Related

- Admin overview: `admin_parking` (occupancy per zone + space list).
- Data access helpers: `app/includes/facility_lib.php`
  (`facility_list_parking()`, `facility_parking_occupancy()`).
- Map: `app/maps/site-plan/site-plan-overview.svg` (zones A/B, garage, DIS/EV/VIP/MC, bikes, drop-off).
