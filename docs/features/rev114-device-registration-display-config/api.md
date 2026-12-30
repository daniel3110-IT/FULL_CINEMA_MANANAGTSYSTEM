# Rev. 114 — API Endpoints

## 1. Public device API (`?seite=api_device_public`)

Zero-auth JSON API used by the POS/Display browser clients (implemented in
`app/pages/api_device_public.php`, dispatched before the layout by
`app/index.php`). No session, no token — the pairing key / device ID scope
the payload; responses never contain customer data.

| Action | Method | Input | Response |
|---|---|---|---|
| `register` | POST | JSON `{device_type: "POS"\|"DISPLAY"}` | `{ok, registration_key, device_type}` |
| `status` | GET | `?key=<registration_key>` | `{ok, status: "pending"\|"registered", device_id: "disp-0001"\|null}` |
| `heartbeat` | POST | JSON `{device_id: "pos-0001"}` | `{ok: true\|false}` (false = unknown/unregistered) |
| `config` | GET | `?device=disp-0001` | `{ok, display_id, orientation, config_source, active_master_config_id, scenes: [...]}` |

### Examples

```
POST index.php?seite=api_device_public&action=register
{"device_type":"DISPLAY"}
→ 200 {"ok":true,"registration_key":"ABCD2345","device_type":"DISPLAY"}

GET  index.php?seite=api_device_public&action=status&key=ABCD2345
→ 200 {"ok":true,"status":"pending","device_id":null}
→ 404 {"ok":false,"error":"unknown_key"}

POST index.php?seite=api_device_public&action=heartbeat
{"device_id":"disp-0001"}
→ 200 {"ok":true}

GET  index.php?seite=api_device_public&action=config&device=disp-0001
→ 200 {"ok":true,"display_id":"disp-0001","orientation":0,
       "config_source":"master","active_master_config_id":3,
       "scenes":[{"id":"scene_default","name":"Default Schedule",
                  "durationSeconds":30,"layoutMode":"fullscreen",
                  "tiles":[{"position":0,"moduleType":"cinema_schedule_detail","config":{}}]}]}
```

### Error codes

| HTTP | Body `error` | Cause |
|---|---|---|
| 400 | `missing_key` / `missing_device` / `missing_device_id` | required parameter absent |
| 400 | `unknown_action` | action not in register/status/heartbeat/config |
| 404 | `unknown_key` | registration key not found |
| 404 | `unknown_display` | device unknown or not a DISPLAY |
| 405 | `method_not_allowed` | GET used on a POST-only action (or vice versa) |
| 500 | `server_error` | unexpected server exception (details to error_log only) |

## 2. Client-side endpoints (browser flow)

| URL | Purpose |
|---|---|
| `index.php?seite=pos` | New POS instance → creates pending device + redirect `?key=…` |
| `index.php?seite=pos&key=<key>` | Locked pairing screen showing the key (polls `action=status` every 3 s) |
| `index.php?seite=pos&device=pos-0001` | Registered POS → redirect to `index.php?seite=admin_pos&device=pos-0001` |
| `index.php?seite=display` | New display → creates pending device + redirect `?key=…` |
| `index.php?seite=display&key=<key>` | Locked pairing screen showing the key |
| `index.php?seite=display&device=disp-0001` | Registered display → renderer + heartbeat |
| `index.php?seite=display&screen=<slug>` | Legacy Rev. 107 signage flow (unchanged) |

Heartbeat cadence: **15 s** (`HEARTBEAT_MS` in `device_pairing.js`).
Online threshold: `last_seen_at` ≤ **30 s** else Offline.

## 3. Admin endpoints (session + CSRF)

All admin mutations are classic POST forms with `csrf_token` + `csrf_verify()`,
gated by `route_guard()` via `seiten_recht_map()`.

### 3.1 Device Registration — `?seite=admin_device_registration` (`devices.manage`)

| `aktion` | Fields | Effect |
|---|---|---|
| `approve` | `registration_key`, `name?` | `device_approve_by_key()` → sequential ID via `device_counters` transaction |
| `rename` | `device_id`, `name` | `device_rename()` |
| `reset` | `device_id` | `device_reset_registration()` → pending + new key |
| `delete` | `device_id` | `device_delete()` |

### 3.2 Display Configurator — `?seite=admin_display_config` (`displays.configure`)

| `aktion` | Fields | Effect |
|---|---|---|
| `display_save` | `display_id`, `orientation`, `scenes_json` | individual config upsert (`dispconfig_sanitize_scenes()` validated) |
| `display_detach` | `display_id` | `display_config_detach_master()` → individual config active |
| `master_save` | `master_id` (0=new), `master_name`, `master_description`, `master_orientation`, `master_scenes_json` | `master_config_save()` |
| `master_delete` | `master_id` | `master_config_delete()` (FK → NULL) |
| `master_assign` | `master_id`, `display_ids[]` | `master_config_assign()` → 1..N displays |

Every state change writes `audit('<aktion>', '<objekt>', '<detail>')`
(`device_approve`, `device_rename`, `device_reset`, `device_delete`,
`display_config_save`, `display_config_detach`, `master_config_save`,
`master_config_delete`, `master_config_assign`).

## 4. Token-protected REST API v1

No changes to `app/api/index.php` in Rev. 114 — the public device API above is
the documented contract for the pairing/heartbeat flow.
