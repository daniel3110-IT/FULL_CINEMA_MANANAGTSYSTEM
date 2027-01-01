# Data Model Overview

Revised 2027-01-01 from `app/sql/cinehausdb.sql`. Older documents use the German table names from
before the rename; the mapping is in
[02_schema_mapping_german_to_english.md](../10_cinemagsys_schema_migration/02_schema_mapping_german_to_english.md).

## 1. Core relations

```mermaid
erDiagram
    films ||--o{ screenings : shown_in
    halls ||--o{ screenings : hosts
    halls ||--o{ seats : contains
    seat_classes ||--o{ seats : prices
    specials ||--o{ screenings : event
    screenings ||--o{ reservations : booked_as
    members ||--o{ reservations : books
    reservations ||--o{ reservation_seats : seats
    reservations ||--o{ reservation_items : snacks
    reservations ||--o{ payments : paid_by
    reservations ||--o{ invoices : billed_by
    screenings ||--o{ seat_locks : holds
    pos_sessions ||--o{ pos_transactions : records
    pos_transactions ||--o{ pos_payments : paid_by
    reservations |o--o{ pos_transactions : sold_as
    members ||--o{ loyalty_points : earns
    members ||--o{ subscriptions : has
```

## 2. Groups

| Group | Main tables |
|---|---|
| Programme | `films`, `film_series`, `film_collections`, `cast_crew`, `specials`, `screenings`, `kdm_keys` |
| Halls | `halls`, `seats`, `seat_classes`, `seat_locks`, `hall_sensors` |
| Booking and money | `reservations`, `reservation_seats`, `reservation_items`, `payments`, `invoices`, `vouchers`, `pricing_rules` |
| Box office | `pos_sessions`, `pos_transactions`, `pos_payments` |
| Members | `members`, `subscriptions`, `loyalty_points`, `loyalty_tiers`, `member_rewards`, `watchlist`, `film_journal`, `group_bookings` |
| Food and shop | `menu_items`, `menu_plans`, `dining_tables`, `table_reservations`, `bar_drinks`, `bar_preorders`, `snacks`, `gastro_orders`, `gastro_recipes`, `gastro_stock`, `fanshop_items`, `fanshop_orders` |
| Staff | `employees`, `departments`, `shifts`, `time_entries`, `time_breaks`, `leave_requests`, `tip_pools` |
| Access | `roles`, `role_permissions`, `member_roles`, `login_attempts`, `audit_log` |
| Marketing | `marketing_campaigns`, `marketing_ads`, `promo_codes`, `campaign_analytics`, `newsletter_subscribers` |
| Displays and devices | `signage_screens`, `signage_playlist_items`, `devices`, `display_configs`, `device_tokens` |
| Facility | `facility_rooms`, `facility_equipment`, `maintenance_tasks`, `parking_spaces` |
| Integration | `service_instances`, `service_endpoints`, `sync_logs`, `idempotency_keys`, `webhooks`, `webhook_queue`, `mail_outbox` |
| Knowledge and AI | `wiki_articles`, `ai_chunks`, `ai_logs`, `chat_messages` |

## 3. Rules

- One operator: no tenant table and no tenant column.
- Money columns are `DECIMAL`.
- A seat is sold once per screening through a unique key on `reservation_seats`.
- A booking has the status `reserviert`, `abgeholt` or `storniert`. More states are planned (CI-02).
- Seat holds end after 5 minutes.

## 4. Known differences

`database/schema/` and the main schema do not contain the same tables, two tables are created by pages,
and some queries use columns that the main schema does not define. See CI-07 to CI-09 in the
[code improvements](../../roadmap/code-improvements/01-code-improvements.md).

## 5. Related

- [Core schemas](02_core_schemas.md)
- [Indexes and schema rules](03_indexing_and_schema_rules.md)
