# Rev. 114 — Multi-Instance Device Registration, Live Monitoring & Display Configurator

**Status:** implemented (Rev. 114) · **Language:** English · **Scope:** POS terminals + digital displays

## 1. Purpose

Multiple POS terminals (`pos-0001`, `pos-0002`, …) and multiple displays
(`disp-0001`, `disp-0002`, …) run concurrently on the same host/container/browser
without state collisions. Every instance is first **paired** through a locked
registration screen, approved by an admin under *System & Infrastruktur →
Geräte-Registrierung*, and finally receives a **sequential auto-ID** and a
direct **launch URL**.

Displays are configured per instance (or via reusable **Master Configurations**
for multi-display rollouts) in the *Marketing & Events → Display-Konfigurator*:
orientation, layout mode, per-tile content modules and a scene playlist with
auto-rotation intervals.

## 2. Component overview

```
┌─────────────────────────── Admin UI (Management Center) ──────────────────────────┐
│  admin_device_registration           admin_display_config                        │
│  (System & Infrastruktur)            (Marketing & Events)                        │
│  • pending pairing requests          • individual display config                  │
│  • approve → sequential ID           • master configs (1..N display rollout)      │
│  • rename / reset / delete          • orientation, layouts, modules, scenes       │
└──────────────────┬───────────────────────────────────────┬────────────────────────┘
                   │                                       │
                   ▼                                       ▼
        app/includes/device_registry.php  (single service layer, PDO)
                   │
        ┌──────────┴────────────────────────────────────────────────────┐
        ▼                                                               ▼
   MariaDB (cinemagsys)                                   Public device API
   device_counters · devices                              ?seite=api_device_public
   master_configs · display_configs                       register|status|heartbeat|config
                                                                  ▲
                   ┌──────────────────────────────────────────────┴───────────┐
                   ▼                                                          ▼
             /pos  (pos.php)                                          /display (display.php)
             pairing lock → device=pos-…                              pairing lock → device=disp-…
             device_pairing.js: poll + 15s heartbeat                   device_pairing.js + renderer
```

### 2.1 Navigation placement

| Area | Entry |
|---|---|
| Services & Launcher → Section 1 | *Launch new instance*: `/pos` and `/display` (pairing mode) |
| Services & Launcher → Section 2 | *Registered & active devices*: all `pos-xxxx` / `disp-xxxx` with status + launch links |
| System & Infrastruktur → tab "Geräte & Hardware" (Rev. 115) | `admin_device_registration` (per-type menu entries POS + DISPLAY) — pending keys, approve, rename, reset, delete; bulk approve / purge stale (>24h) |
| System & Infrastruktur → tab "Geräte & Hardware" (Rev. 115) | `admin_display_config` — individual config + master configurations (moved from Marketing & Events) |

### 2.2 Multi-instance isolation

- **Query parameter:** `?device=pos-0001` / `?device=disp-0001` selects the instance.
- **Tab-scoped `sessionStorage`** (`cinehaus_device_id`, `cinehaus_device_type`) —
  no shared cookies; parallel browser tabs run different devices concurrently.
- **Heartbeat worker:** `POST ?seite=api_device_public&action=heartbeat`
  with `{device_id}` every **15 s** (started by `device_pairing.js`).
- **Online rule:** `last_seen_at` ≤ 30 s → Online; older → Offline
  (`device_decorate_online()` in `device_registry.php`).

### 2.3 Unified pairing flow (POS & Display)

1. Browser opens `/pos` (or `/display`) without `device`.
2. Server calls `device_register_pending('POS'|'DISPLAY')` → row with
   `status='pending'`, unique 8-char `registration_key`; redirect to `?key=…` (reload-safe).
3. The locked screen shows the key; `device_pairing.js` polls
   `action=status&key=…` every 3 s.
4. Admin opens *Geräte-Registrierung*, matches the key, optionally names the
   device, clicks **Approve & register**.
5. `device_approve_by_key()` (transaction): reserves the next number in
   `device_counters` (`FOR UPDATE`), builds `pos-0001` / `disp-0001`, sets
   `status='registered'` + `launch_url`.
6. The client poll returns `registered` + `device_id` → redirect to
   `/pos?device=pos-0001` (→ `admin_pos` workspace) or `/display?device=disp-0001`.
7. Registered clients start the 15 s heartbeat.

**Rev. 115 bulk operations:** the pending list carries *Alle genehmigen*
(approve every pending pairing) and *Veraltete entfernen (>24h)* (delete
pending keys older than 24 h). Both are CSRF-protected, gated by
`devices.manage` and audited (`device_bulk_approve` / `device_purge_stale`).
The POS registration menu entry is visible again (`menu_entry => true`).

### 2.4 Display configuration model

- `display_configs.individual_scenes_json` — scenes used when no master is assigned.
- `display_configs.active_master_config_id` — when set, the referenced
  `master_configs.scenes_json` + `orientation` win (UI badge: *Master-Konfiguration*
  with a *Vom Master trennen* button).
- Scene JSON format:

```json
[
  {
    "id": "scene_default",
    "name": "Default Schedule",
    "durationSeconds": 30,
    "layoutMode": "fullscreen",
    "tiles": [{ "position": 0, "moduleType": "cinema_schedule_detail", "config": {} }]
  }
]
```

- **Layout modes:** `fullscreen`, `50_50_h`, `50_50_v`, `70_30`, `3_tile`, `2x2`.
- **Content modules:** `cinema_schedule_detail`, `cinema_schedule_compact`,
  `advertisement`, `cinema_promo`, `interactive_touch_plan`.
- **InteractiveModuleRegistry** (`device_display_renderer.js`): plugin registry
  (`register(name, handler)`, `get(name)`, `list()`) for the touch plan module —
  built-in plugin `schedule_navigator`; future plugins (trailer preview on tap,
  seat-map preview, QR ticket booking) register cleanly.

### 2.5 Related files

| File | Role |
|---|---|
| `app/sql/cinehausdb.sql` | 4 tables + permission seeds (Rev. 114 block at EOF) |
| `app/includes/device_registry.php` | PDO service: IDs, approval transaction, heartbeat, config helpers |
| `app/pages/api_device_public.php` | Public JSON API (register/status/heartbeat/config) |
| `app/pages/pos.php` | Public POS pairing shell + unlock redirect |
| `app/pages/display.php` | Display pairing gate + registered renderer shell |
| `app/controllers/admin_device_registration.php` + `views/…` | Device Registration page |
| `app/controllers/admin_display_config.php` + `views/…` | Display Configurator page |
| `app/assets/js/device_pairing.js` | Pairing poll + heartbeat worker |
| `app/assets/js/display_configurator.js` | Scene builder + tabs for the configurator |
| `app/assets/js/device_display_renderer.js` | Scene rendering + InteractiveModuleRegistry |
| `app/views/admin_launcher.php` | Launcher Sections 1 + 2 |
| `app/includes/auth.php` | RBAC map: `admin_device_registration` → `devices.manage`; `admin_display_config` → `displays.configure` |
| `app/includes/management_nav.php` | Nav entries (System & Infrastruktur, Marketing, POS & Display group) |

### 2.6 Legacy compatibility

- Rev. 107 signage (`signage_screens` + `display_engine.js`) stays intact for
  `?seite=display&screen=<slug>`.
- Rev. 112 JSON-file registries (`dev_and_test/registry/*.json`,
  `admin_pos_registry`, `admin_display_registry`) remain as routes for old
  bookmarks but are no longer in the navigation.

### 2.7 Extending device types (extensible registry)

Single source: **`device_type_definitions()`** in `app/includes/device_registry.php`
(`label`, `menu_label`, `icon`, `prefix`, `launch_route`). Adding one entry
(e.g. `'KIOSK'`) automatically provides:

- its own tab in **Geräte-Registrierung** plus `?tab=<TYPE>` deep-link
- a **System & Infrastruktur** menu entry (e.g. “Kassensystem (POS-Terminal)
  Registrierung”, “Displays Registrierung” — one per type, listed under each other)
- the sequential ID prefix (`pos-0001` / `disp-0001` / …) and launch URL
  (`/?seite=<launch_route>&device=<id>`)

The two per-type menu entries share the ONE tabbed Device Registration page
(tabs: POS first, Displays below, more types follow).

