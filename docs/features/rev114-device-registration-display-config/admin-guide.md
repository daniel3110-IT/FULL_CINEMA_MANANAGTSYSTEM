# Rev. 114 — Admin Guide: Device Registration & Display Configurator

## 1. Prerequisites

1. Schema import (as root): `sudo mariadb -u root < app/sql/cinehausdb.sql`
   — creates `device_counters`, `devices`, `master_configs`, `display_configs`
   and the `devices.manage` / `displays.configure` permission seeds.
   On an existing database run `python3 dev_and_test/tools_dev/rev114_apply_schema.py`
   instead — it applies only the Rev. 114 block (docker exec / pymysql / manual).
2. Staff account with role `mgmt` (global admin) or the permissions
   `devices.manage` (Device Registration) / `displays.configure` (Display Configurator).

## 2. Register a new POS terminal

1. Open **Management Center → Services & Launcher → Section 1 – Launch new instance**
   and click **Neues POS-Terminal** (opens `/pos` in pairing mode).
   Alternatively open `/pos` directly in a new browser tab.
2. The terminal shows a **locked registration screen** with an 8-character
   **registration key** (e.g. `ABCD2345`). The screen polls for approval.
3. In the Management Center open **System & Infrastruktur → Geräte-Registrierung**.
4. The key appears under **Ausstehende Kopplungsanfragen**. Optionally type a
   device name and click **Genehmigen & registrieren**.
5. The device receives the next sequential ID (e.g. `pos-0001`), the terminal
   screen redirects to `/pos?device=pos-0001` and unlocks the regular POS
   workspace (`admin_pos`).
6. The terminal now sends a heartbeat every 15 s → status shows **Online**.

## 3. Register a new display

Same flow with `/display`:
1. **Services & Launcher → Neues Display** (or open `/display`).
2. Note the registration key shown on the locked screen.
3. **System & Infrastruktur → Geräte-Registrierung → Genehmigen & registrieren**
   → ID `disp-0001`, `disp-0002`, …
4. The display redirects to `/display?device=disp-0001` and renders the
   configured scenes (default: fullscreen cinema schedule).

## 4. Device Registration page (`admin_device_registration`)

**Pending pairing requests** — every unapproved key with device type + creation
time; inline approve form (optional name).

**Registered devices** — list of all `pos-xxxx` / `disp-xxxx` with:
- live badge **Online/Offline** (heartbeat ≤ 30 s = Online),
- last seen timestamp, name, registration key,
- **Instanz starten** direct launch link (`?seite=admin_pos&device=pos-0001` /
  `?seite=display&device=disp-0001`),
- actions: **Umbenennen** (rename), **Registrierung zurücksetzen** (back to
  pending with a NEW key; the client must re-pair), **Löschen** (delete).

## 5. Display Configurator (`admin_display_config`)

Open **Marketing → Display-Konfigurator**. Two tabs:

### 5.1 Displays (individual)

For each registered display a card shows the live status and either:
- **Individuelle Konfiguration** badge — edit orientation (0°/90°/180°/270°)
  and the scene playlist below, or
- **Master-Konfiguration #N** badge — the display follows a master template;
  the individual editor stays available but inactive; click
  **Vom Master trennen** to return to the individual configuration.

**Scene playlist editor** (per display and per master template):
- **Szene hinzufügen / Szene entfernen** — multiple scenes per config.
- Per scene: `Name`, `Dauer (Sekunden)` (= `durationSeconds` auto-rotation
  interval), `Layout` and one **module dropdown per tile**.
- Layout → tile slots: Vollbild 1 · 50/50 horizontal 2 · 50/50 vertikal 2 ·
  70/30 Fokus 2 · 3-Kachel-Dashboard 3 · 2×2 Raster 4.
- Content modules per tile:
  - `cinema_schedule_detail` — which movie runs when, in which auditorium (poster optional)
  - `cinema_schedule_compact` — compact master timetable (all halls, films, showtimes)
  - `advertisement` — external/general ads (posters, promo videos, banners)
  - `cinema_promo` — in-house cinema promotions (campaigns, trailers, events, snack deals)
  - `interactive_touch_plan` — touch-optimised schedule & hall navigator
    (extensible via `InteractiveModuleRegistry` plugins)
- **Display-Konfiguration speichern** persists the scenes JSON
  (`display_configs.individual_scenes_json`).

### 5.2 Master configurations (multi-display rollout)

- **Neue Master-Konfiguration**: name, description, orientation, scene playlist
  → **Master-Konfiguration speichern** (reusable template in `master_configs`).
- Each existing master card shows: name, `#ID`, orientation, scene count,
  number of assigned displays and the assigned display IDs list.
- **Displays zuweisen (1 bis N)**: tick one or more displays and click
  **Zuweisen** → `display_configs.active_master_config_id` is set for all
  selected displays (overrides their active configuration).
- **Bearbeiten** loads the template into the form; **Löschen** removes it
  (assigned displays fall back to their individual configuration).

## 6. Services & Launcher

- **Section 1 – Launch new instance:** `/pos` and `/display` links start new
  instances in pairing mode.
- **Section 2 – Registered & active devices:** dedicated group listing all
  registered POS and display instances with Online/Offline badge, last seen
  timestamp and direct launch links (`/pos?device=pos-0001`,
  `/display?device=disp-0001`).

## 7. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| Device shows **Offline** | No heartbeat for > 30 s — check the instance tab is open; the heartbeat runs every 15 s from `device_pairing.js` |
| Client stays on pairing screen | Key not approved yet — approve under *Geräte-Registrierung*; the client polls every 3 s |
| `unknown_key` after reset | Registration reset generates a NEW key — reload `/pos` or `/display` to get the fresh key screen |
| Display renders default scene | No saved config yet or config invalid — save in *Display-Konfigurator*; master config wins when assigned |
| Master edit not visible on display | Display still assigned to the master and config refresh runs every 30 s |
| 403 on admin pages | Missing permission — grant `devices.manage` / `displays.configure` to the role (mgmt short-circuits) |
| Old registry pages missing from menu | Rev. 112 registries are superseded; routes stay for old bookmarks |
