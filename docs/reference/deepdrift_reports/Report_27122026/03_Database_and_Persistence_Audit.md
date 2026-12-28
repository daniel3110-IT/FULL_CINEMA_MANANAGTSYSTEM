# 03 — Database & Persistence Layer Audit

> **Wave:** Deepdrift Audit · **Date:** 2026-12-27 · **Baseline:** Rev. 107 (measured) · **Tier:** T3 · **Language:** English.
> **Scope:** schema, tables, relationships, constraints, indexes, migrations, model↔query mismatches. No code changes.
> **Source of truth:** `app/sql/cinehausdb.sql` — one idempotent file, root import only (`AGENT.md:62`).

## 1. Schema file (measured)

| Metric | Value | Evidence |
|---|---|---|
| File size | **3,654 lines** | `wc -l app/sql/cinehausdb.sql` |
| Tables | **91** `CREATE TABLE` statements (94 grep hits − 3 comment lines) | `grep -n 'CREATE TABLE'` |
| Database | `cinemagsys`, utf8mb4_unicode_ci | `app/sql/cinehausdb.sql:29-31` |
| Foreign keys | **77** `FOREIGN KEY` occurrences | `grep -c 'FOREIGN KEY'` |
| Index keyword lines | **19** containing `INDEX` | `grep -c INDEX` |
| Unique keys (sample) | `uq_member_email`, `uq_member_ldap_uid`, `uq_invoice_number`, `uq_group_booking_code`, `uk_imdb_id`, `uk_endpoint`, `uk_fanshop_sku`, … | schema scan |
| AUTO_INCREMENT columns | **74** | schema scan |
| Static seed data | embedded (films 1–10 `:132-167`, halls 1–9 `:202-211`, seat_classes `:241-245`, specials 1–9 `:286-305`) | schema lines cited |

## 2. Table inventory (91, grouped)

```
Program:        films, halls, seat_classes, specials, screenings, seats, film_series, cast_crew,
                film_cast_crew, special_cast_crew, film_collections, collection_films,
                imdb_records, showtime_editions
Booking:        reservations, reservation_items, reservation_seats, vouchers, snacks, seat_locks,
                group_bookings, group_participants, group_seats
People & IAM:   members, login_attempts, audit_log, roles, role_permissions, member_roles,
                departments, department_permissions, organizations, leave_requests, shifts,
                shift_handovers, time_entries, time_breaks
Money & POS:    payments, invoices, subscriptions, pos_sessions, pos_transactions, pos_payments,
                mail_outbox, tax_rates, tip_pools, loyalty_points, loyalty_tiers, loyalty_rewards,
                member_rewards
Member center:  member_preferences, watchlist, seat_preferences, film_journal
Content & AI:   configurations, ai_logs, chat_messages, reviews, wiki_articles, ai_chunks, news,
                contact_requests
Integrations:   webhooks, webhook_queue, webhook_logs, api_access_logs, api_idempotency,
                service_instances, service_endpoints, service_sync_logs, external_links
Gastronomy:     menu_items, menu_plans, dining_tables, table_reservations, bar_drinks,
                bar_preorders, holidays, ops_zones
Signage/craft:  signage_screens, brand_craft_assets, signage_playlist_items,
                signage_screen_playlists, signage_admission_state
Fan shop:       fanshop_items, fanshop_orders, fanshop_order_items
Venue tech:     kdm_keys, hall_sensors, document_templates
```

## 3. Persistence layer (verified)

| Component | Behaviour | Evidence |
|---|---|---|
| Connection | PDO singleton `pdo()`; `mysql:` DSN, `ERRMODE_EXCEPTION`, `utf8mb4`, `EMULATE_PREPARES=false` | `app/db.php:17-41,25-30` |
| Legacy shim | **removed** (Rev. 45 G3-01) — docblock states it; no `db()` function exists | `app/db.php:6-10`; docs still claim it (`AGENT.md:35,123`) |
| Output escape | `e()` = `htmlspecialchars(ENT_QUOTES\|ENT_SUBSTITUTE)` | `app/db.php:47-50` |
| CSRF | `csrf_token()` / `csrf_verify()` (hash_equals) | `app/db.php:53-74` |
| Config read | `konfiguration($key, $default)` reads DB `configurations` table | `app/db.php:87` |
| Query style | `pdo()->prepare(…)->execute([…])` everywhere; `PDO::FETCH_ASSOC` | `app/api/index.php:242-245`, `app/db.php:6-11` |
| Error handling | DB failure → generic 500 message + `error_log` only | `app/db.php:31-38` |
| ORM | none (raw PDO by design) | no model layer in tree |

**Finding DB-01 (MEDIUM):** no ORM/model layer exists (by design), but every model↔query mismatch must therefore be verified by grep — see §7.

## 4. Relationships & constraints (verified samples)

| Kind | Evidence | Note |
|---|---|---|
| FK special→film | `fk_special_film` … `ON DELETE SET NULL` (`app/sql/cinehausdb.sql:277-284`) | guarded creation |
| FK sample set | `fk_audit_log_member`, `fk_group_booking_screening`, `fk_group_participant_member`, `fk_invoice_reservation`, `fk_bar_preorder_screening`, `fk_film_cast_crew_film`, `fk_collection_film_film`, `fk_department` relations (`fk_dr_department`) | 77 `FOREIGN KEY` occurrences total |
| Unique keys | `uq_member_email`, `uq_member_ldap_uid`, `uq_member_membership_id`, `uq_invoice_number`, `uq_group_booking_code`, `uk_imdb_id`, `uk_endpoint`, `uk_fanshop_sku`, `uk_template_locale`, `uk_organization_customer_number` | collision guards |
| Indexes (sample) | `idx_api_access_log_created_at`, `idx_audit_log_created_at`, `idx_bar_preorder_status`, `idx_film_year`, `idx_imdb_film`, `idx_craft_target`, `idx_hall_sensor_created_at` | lowercase `idx_*` naming |

**Finding DB-07 (LOW):** 77 FKs across 91 tables is thin — several junction/log tables rely on app-level integrity. Fix: document intentional FK omissions in `docs/project/topics/03_Database_and_DataModels/`, add FKs opportunistically with the guarded pattern.

## 5. Migration & idempotency discipline (verified)

| Pattern | Example | Verdict |
|---|---|---|
| `CREATE TABLE IF NOT EXISTS` | all 91 tables | ✅ fresh-install safe |
| Guarded column `ALTER` via `information_schema.COLUMNS` | `app/sql/cinehausdb.sql:59-71` (trailer_en_url, poster_url) | ✅ |
| Guarded enum extension (`MODIFY`) | `:183-188` (halls.type), `:262-268` (specials.category) | ✅ |
| Guarded FK add via `TABLE_CONSTRAINTS` | `:277-284` | ✅ |
| `INSERT IGNORE` fixed-ID seeds | films `:132-138,158-167`; halls `:202-211`; seat_classes `:241-245`; specials `:286-305` | ✅ fixed bands |
| Backfill `UPDATE … WHERE … IS NULL` | `:140-146` (format/language), `:150-155,315-324` (trailers), `:214-228` (hall names/types) | ✅ idempotent |
| One-schema-file rule | `AGENT.md:41,62`; `docs/architecture/guidelines/CODING_GUIDELINES.md:31` | ✅ enforced (no second migration file found) |

**Finding DB-04 (MEDIUM):** guarded `ALTER`s hardcode the schema name `TABLE_SCHEMA = 'cinemagsys'` (e.g. `:61`, `:68`, `:77`, `:186`, `:264`, `:279`) — a DB rename breaks every guard. Fix: replace with `TABLE_SCHEMA = DATABASE()` in a future schema slice (verify by re-import on a renamed clone).

## 6. Legacy naming & the Rev. 91 rename

- Table/column names were migrated German→English (database `cinemagsys`, `Benutzer`→`members`); mapping documented in `docs/project/topics/10_cinemagsys_schema_migration/02_schema_mapping_german_to_english.md` (`docs/README.md:75-78`).
- German legacy columns/table names remain for backward compatibility by policy (`AGENT.md:175`); new identifiers must be English.
- **Finding DB-06 (LOW):** `AGENT.md:54` still names `IDX_Reservierung_Status_GeaendertAm`; the index list is now lowercase `idx_*` and the rename wave (§Rev. 91) superseded German names — update the reference.

## 7. Model↔query mismatch scan (sample-verified)

| Query site | Table/columns used | Exists in schema? |
|---|---|---|
| `app/api/index.php:71` insert | `api_access_logs(ip_address, endpoint, success)` | ✅ table + log-index present |
| `app/api/index.php:123` insert | `audit_log(member_id, action, object, detail)` | ✅ (FK `fk_audit_log_member`) |
| `app/api/index.php:242-245` | `films(film_id, title, genre, age_rating, duration, price, loge_price, format, language, premiere_date)` | ✅ matches `films` DDL `:37-56` |
| `app/api/index.php:344-352` | `halls(hall_id,name,type)` + `seats(hall_id,seat_type)` | ✅ columns exist (`halls` `:174-180`) |
| `app/api/index.php:294-299` | `bar_drinks(…)`, `table_reservations(area,slot_start,status)`, `bar_preorders(status,created_at)` | ✅ tables exist (Rev. 84 block) |
| `app/api/index.php:324-334` | `menu_items`, `menu_plans` | ✅ |
| `app/api/index.php:494-499` | `payments(id,reservation_id,provider,mode,transaction_id,amount,currency,status,created_at)` + join `reservations` | ✅ |
| Column-level verify beyond the above sample | — | UNVERIFIED (no live DB at audit time) |

## 8. Findings register

| ID | Sev | Finding | Evidence | Fix |
|---|---|---|---|---|
| DB-01 | MEDIUM | No model layer → mismatches only grep-detectable | `app/db.php:6-11` | keep query helpers + add a schema-contract static test (grep-based) |
| DB-02 | MEDIUM | Docs table/file-size counts stale (89/3,616 vs 91/3,654) | `SYSTEM_OVERVIEW_AND_SITEMAP.md:25`; `docs/README.md:167` | sync figures (report 07) |
| DB-03 | MEDIUM | Static demo/test data is embedded in the schema import | `app/sql/cinehausdb.sql:132-167,202-211,241-245,286-305` | document that production uses `app/cli/install_clean.php` (Mode A, `AGENT.md:45`); verify clean-install trims demo rows |
| DB-04 | MEDIUM | Guarded ALTERs hardcode `'cinemagsys'` in `information_schema` | `:61,68,77,186,264,279` | use `DATABASE()` |
| DB-05 | LOW | Only 19 index lines for 91 tables | schema scan | periodic `EXPLAIN` review; UNVERIFIED (host gate) |
| DB-06 | LOW | `IDX_Reservierung_Status_GeaendertAm` doc reference is pre-rename | `AGENT.md:54` | update name or drop |
| DB-07 | LOW | Sparse FK coverage (77) on junction/log tables | `grep -c 'FOREIGN KEY'` | document omissions; add guarded FKs |

