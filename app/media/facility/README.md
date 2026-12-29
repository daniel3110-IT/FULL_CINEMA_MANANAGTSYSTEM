# app/media/facility/ — Facility Management Asset Storage (Rev. 108+)

> Storage for building operations assets: room diagrams, technical schematics,
> maintenance attachments and equipment photos. Backed by `facility_rooms`,
> `maintenance_tasks` and `facility_equipment` tables. Language: English.

## Folder taxonomy

| Folder | Purpose |
|---|---|
| `rooms/` | Room-level diagrams, photos, layout exports |
| `technical/` | Technical schematics (HVAC, electrical, network, projection) |
| `maintenance/` | Maintenance task attachments (photos, reports, work orders) |

## Naming conventions

| Type | Pattern | Example |
|---|---|---|
| Room photo | `room-<number>-<slug>.jpg` | `room-aud01-hall-interior.jpg` |
| Technical | `tech-<category>-<slug>.svg` | `tech-hvac-airflow-plan.svg` |
| Maintenance | `mtask-<id>-<slug>.jpg` | `mtask-0001-projector-lamp.jpg` |

Rules: kebab-case only, zero-padded numeric ids, no secrets or personal data.

## Related

- Site plan & floor plans: `app/maps/site-plan/` · `app/maps/floor-plans/` · `app/maps/parking/`
- Facility admin pages: `admin_facility`, `admin_maintenance`, `admin_equipment`, `admin_parking`
- Schema: `facility_rooms`, `maintenance_tasks`, `facility_equipment`, `parking_spaces`
