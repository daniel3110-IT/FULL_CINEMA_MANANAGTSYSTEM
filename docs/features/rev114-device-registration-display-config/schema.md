# Rev. 114 — Database Schema

All 4 tables live in `app/sql/cinehausdb.sql` (Rev. 114 block at EOF, idempotent
`CREATE TABLE IF NOT EXISTS`). Import as root: `sudo mariadb -u root < app/sql/cinehausdb.sql`.

## 1. `device_counters` — sequential ID generator

| Column | Type | Notes |
|---|---|---|
| `device_type` | VARCHAR(10) **PK** | `'POS'` or `'DISPLAY'` |
| `last_number` | INT UNSIGNED | last assigned number, default 0 |

Seeded with `('POS', 0)` and `('DISPLAY', 0)` via `INSERT IGNORE`.

**Atomic allocation** (`device_reserve_next_number()` in `device_registry.php`):
inside the approval transaction → `SELECT last_number … FOR UPDATE` → `+1` →
`UPDATE`. A missing row is auto-created (`INSERT IGNORE … 0`), so upgraded
databases work without manual seeding.

ID format: `pos-0001` / `disp-0001` — prefix (`device_prefix()`) +
4-digit zero-padded counter.

## 2. `devices`

| Column | Type | Notes |
|---|---|---|
| `id` | VARCHAR(20) **PK** | `pos-0001`, `disp-0001`; pending rows use `pending-<key>` |
| `device_type` | ENUM('POS','DISPLAY') | indexed (`idx_device_type`) |
| `name` | VARCHAR(100) NULL | optional friendly name (set at approval or rename) |
| `registration_key` | VARCHAR(64) **UNIQUE** | 8-char pairing key (alphabet without ambiguous chars) |
| `status` | ENUM('pending','registered') | default `pending`; indexed (`idx_device_status`) |
| `launch_url` | VARCHAR(255) NULL | built on approval: `/?seite=admin_pos&device=pos-0001` or `/?seite=display&device=disp-0001` |
| `last_seen_at` | DATETIME NULL | heartbeat timestamp (15 s interval) |
| `created_at` / `updated_at` | DATETIME | defaults + `ON UPDATE CURRENT_TIMESTAMP` |

**Online rule:** `time() - strtotime(last_seen_at) <= 30` → Online
(`device_decorate_online()`); older or NULL → Offline.

Lifecycle:

```
/pos or /display (no device)
   └─ device_register_pending()  → status=pending, id=pending-<key>
        └─ admin approve (device_approve_by_key, transaction)
              ├─ device_counters +1 (FOR UPDATE)
              ├─ id = pos-0001 / disp-0001
              ├─ status = registered, launch_url set
              └─ client poll → redirect ?device=…
reset (device_reset_registration) → pending-<newkey>, launch_url=NULL, last_seen_at=NULL
delete (device_delete) → row removed (display_configs cascade)
```

## 3. `master_configs`

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED **PK** AUTO_INCREMENT | |
| `name` | VARCHAR(100) | required |
| `description` | TEXT NULL | |
| `orientation` | INT | degrees: 0 / 90 / 180 / 270 |
| `scenes_json` | TEXT | JSON array of scene definitions |
| `created_at` / `updated_at` | DATETIME | |

Reusable templates for multi-display rollout. CRUD in `admin_display_config`
(`master_save`, `master_delete`); assign `master_assign` writes
`display_configs.active_master_config_id` for 1..N displays.

## 4. `display_configs`

| Column | Type | Notes |
|---|---|---|
| `display_id` | VARCHAR(20) **PK** | FK → `devices.id` (`ON DELETE CASCADE`) |
| `active_master_config_id` | BIGINT UNSIGNED NULL | FK → `master_configs.id` (`ON DELETE SET NULL`); NULL = individual config active |
| `orientation` | INT | 0 / 90 / 180 / 270 |
| `individual_scenes_json` | TEXT | scenes used when no master assigned |
| `updated_at` | DATETIME | |

Effective config resolution (public API `action=config`):
`active_master_config_id` set → master's `orientation` + `scenes_json` win
(`config_source: "master"`), otherwise the individual scenes apply
(`config_source: "individual"`).

## 5. Scene JSON format

```json
[
  {
    "id": "scene_default",
    "name": "Default Schedule",
    "durationSeconds": 30,
    "layoutMode": "fullscreen",
    "tiles": [
      { "position": 0, "moduleType": "cinema_schedule_detail", "config": {} }
    ]
  }
]
```

Validated server-side in `dispconfig_sanitize_scenes()` (controller):
unknown layout → `fullscreen`; unknown module → `cinema_schedule_detail`;
`durationSeconds` clamped to ≥ 5; empty tile list → default schedule tile.

| Field | Values |
|---|---|
| `layoutMode` | `fullscreen`, `50_50_h`, `50_50_v`, `70_30`, `3_tile`, `2x2` |
| `moduleType` | `cinema_schedule_detail`, `cinema_schedule_compact`, `advertisement`, `cinema_promo`, `interactive_touch_plan` |

Tile slot counts: fullscreen 1 · 50/50 2 · 70/30 2 · 3_tile 3 · 2x2 4.

## 6. Permission seeds

```sql
INSERT IGNORE INTO role_permissions (role_id, permission) VALUES
  (1,'devices.manage'),(1,'displays.configure'),
  (5,'devices.view'),(5,'displays.view'),
  (15,'devices.view');
```

RBAC route map (`app/includes/auth.php` → `seiten_recht_map()`):

| Route | Permission |
|---|---|
| `admin_device_registration` | `devices.manage` |
| `admin_display_config` | `displays.configure` |

Global admins (`mgmt`) short-circuit all checks (R-1).

## 7. Migration notes

- Tables are additive and idempotent; existing `signage_screens` (Rev. 107)
  and the JSON registries (Rev. 112) are untouched and keep working.
- No column changes to existing tables.
- DB app user stays DML-only — schema import runs as root only.

## 8. Applying to an existing database (python3 helper)

Existing databases created before Rev. 114 miss the 4 tables. One project
command applies only the Rev. 114 block (idempotent):

```bash
# apply the 4 tables + permission seeds (auto-detects the DB channel)
python3 dev_and_test/tools_dev/rev114_apply_schema.py

# only verify that device_counters/devices/master_configs/display_configs exist
python3 dev_and_test/tools_dev/rev114_apply_schema.py --check

# print the copy-ready SQL block for the phpMyAdmin SQL tab
python3 dev_and_test/tools_dev/rev114_apply_schema.py --sql-print
```

Channels (first working wins):

1. `docker exec` into the running DB container — `cinemagsys-db` (full dev
   stack, `MARIADB_ROOT_PASS` from `dev_and_test/docker_containers/.env`) or
   `cinemagsys-quick-db` (quick dev stack, `KINO_DB_ROOT_PASS` from `.env`).
2. Direct TCP via `pymysql` using the repo `.env` DB credentials
   (works when the DB port is exposed, e.g. the `db-debug` override).
3. Manual instructions + SQL block for phpMyAdmin / `sudo mariadb -u root < app/sql/cinehausdb.sql` /
   `bash dev_and_test/docker_containers/bin/db-ensure-schema.sh`.

No desktop icon or web-server restart is needed: PHP reads the tables directly.
