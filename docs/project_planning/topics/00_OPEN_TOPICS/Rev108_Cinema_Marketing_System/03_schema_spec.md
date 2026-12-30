# 03 — Schema Specification (Rev. 108+)

> New tables appended to `app/sql/cinehausdb.sql` (guarded, idempotent
> `CREATE TABLE IF NOT EXISTS`). App user `cinehaus_app` is DML-only — schema via root.
> All identifiers English (AGENT.md §9). **Date:** 2026-12-28.

## Marketing tables

| Table | Purpose | Key columns |
|---|---|---|
| `marketing_campaigns` | campaign master | `status` enum, `start_date`/`end_date`, `priority`, `target_channel` json, `target_audience` json |
| `marketing_ads` | ads/banners | `type` enum, `media_path`, `assign_channel` json, `assign_location_ids` json, `enabled`, `impression_count`, `click_count` |
| `promo_codes` | promo codes | `code` unique, `type` enum, `value`, `usage_limit`, `usage_count`, `valid_from`/`valid_until` |
| `campaign_analytics` | lightweight metrics | UNIQUE(`ad_id`,`channel`,`date`): `impressions`, `clicks`, `conversions`, `reach_estimate` |
| `social_posts` | social scheduler | `platform` enum, `caption`, `hashtags`, `aspect_ratio`, `scheduled_at`, `status` |
| `email_campaigns` | newsletter builder | `subject_line`, `body_template`, `recipient_filter` json, `sent_count`/`open_count`/`click_count` |
| `messenger_broadcasts` | WhatsApp/messenger | `message_text` (≤1000), `media_path`, `deep_link`, `opt_in_required` |
| `text_overlays` | text-only editor | `base_template_path`, `label`, `text_fields` json, `output_format` enum |
| `event_marketing_links` | event ↔ marketing ↔ NC | `event_type` enum, `film_id`, `screening_date`, `campaign_id`, `nextcloud_folder_path`, channel flags |

## Facility tables

| Table | Purpose | Key columns |
|---|---|---|
| `facility_rooms` | rooms/spaces | `room_number` unique, `room_type` enum, `floor_level`, `building_section`, `area_sqm`, `capacity`, `coordinates_json`, `access_level` |
| `maintenance_tasks` | maintenance | `category` enum, `priority` enum, `frequency` enum, `assigned_to`, `status`, `scheduled_date` |
| `facility_equipment` | assets | `category` enum, `manufacturer`, `serial_number`, `warranty_until`, `next_inspection`, `status` |
| `parking_spaces` | parking | `zone`, `space_number`, `level`, `space_type` enum, `is_occupied`, `map_coordinates_json` |

## Permissions & roles seed

New permission keys in `seiten_recht_map()` (auth.php):
`marketing.manage`, `facility.manage`, `maintenance.manage`, `equipment.manage`,
`parking.manage`, `maps.view`, `events.market`.

Seeded departments/roles: `Marketing` (→ `marketing.manage`),
`Haustechnik` (→ `facility.manage`, `maintenance.manage`, `equipment.manage`,
`parking.manage`). `mgmt` role short-circuits every permission (R-1).

## Realistic dimension reference (for facility_rooms seed)

| Room type | Area (sqm) | Notes |
|---|---|---|
| Auditorium standard (AUD-01..06) | 450 | 120–180 seats, row pitch 1.10 m |
| Auditorium premium (AUD-07..10) | 280 | 60–90 seats, wider seats |
| Main foyer | 600 | ≥0.3 m² per visitor |
| Concession stand | 48 | counter + storage + prep |
| Ticket counter | 24 | 3–4 counters |
| Bar/lounge | 120 | seating + bar |
| Restaurant | 180 | kitchen +40 separate |
| Projection room | 48 | central for halls 1–6 |
| Server/network | 16 | climate + UPS |
| HVAC plant | 48 | ventilation/chiller |
| Electrical room | 30 | main distribution + UPS |
| Parking level (each) | 1200 | ~35 spaces/level |
