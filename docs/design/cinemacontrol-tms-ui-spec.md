# CinemaControlSystem Center — TMS Control-Room UI Spec (Rev. 94)

> System 2 of the split stack: **CinemaControl Web Shell**, container
> `cinemagsys-cinema-control`, `CINEHAUS_APP_MODE=control`, port **:8100**.
> Route: `?seite=cinema_control`. Standalone dark shell (`ch-cc-*`) —
> **no public website header/navigation/footer**.

## 1. Industry benchmark findings (web research)

Sources: GDC TMS-2000WEB, OneCinema TMS, Dolby/Doremi TMS control rooms.

| Pattern | Benchmark observation | Adopted here |
|---|---|---|
| Multi-auditorium grid | Live tiles per hall with a colour-coded state dot/badge | 2–4 column responsive tile grid (`Rot`, `Blau`, `Grün`, `Gelb`) |
| State vocabulary | Playing / Standby / Warning / Fault colour coding | `PLAYING` green, `STANDBY` amber, `READY` blue, `WARNING` amber pulse, `FAULT` red |
| Progress display | Feature film elapsed/remaining time bar | Real-time progress bar with % + timecode |
| Hardware strip | Projector lamp/laser hours, sound processor format | Laser/Lamp status, Dolby Atmos / 7.1 + dB level |
| KDM tracker | Expiry countdown traffic lights | Color-coded KDM table (green > 7d, amber ≤ 7d, red expired) |
| Cue timeline | Sequential playback with automation cues | Ads → Trailers → Feature → Credits timeline with cue markers |
| Guarded actions | Emergency stop requires confirmation | Confirm overlay before `evac` / `compensate` |

## 2. Auditorium live-monitor card (upgrade)

Each hall card (`article.ch-cc-tile`) shows, top to bottom:

1. **Header** — hall name + state badge (`.ch-cc-badge--playing|standby|ready|warning|fault`).
2. **Active movie** + start time + timecode; **progress bar** (`role="progressbar"`,
   `aria-valuenow`) with percentage.
3. **Hardware row** — Projector (Laser/Lamp + hours), Sound (Dolby Atmos / 7.1 + dB),
   KDM (valid / expires in N days / expired).
4. **Occupancy** — Sold / Scanned counts.
5. **Controls** (unchanged behaviour, existing endpoint
   `?seite=cinema_control&api=action`):
   - `lighting`: Preset · Dimmed · Feature · Clean · Full
   - `curtain`: Open · Stop · Close
   - `masking`: 1.85 · 2.39 · 1.33 · Auto
   - `av`: DCP · HDMI1 · HDMI2 · Mic · Off
   - **Emergency Stop** — guarded (`data-cc-action="emergency"`), confirm overlay.

### RBAC filtering

- `technik` group / `super_admin` (`mgmt`): full control set.
- `read-only` manager (`hat_recht('cinema_control')` without `containers.manage`):
  cards render but hardware buttons are disabled with `aria-disabled="true"`.
- No `cinema_control` right → route stays guarded by `route_guard()` (403).

## 3. Auditorium quick-switch tabs

A horizontal tab strip above the grid (`Alle · Rot · Blau · Grün · Gelb`) filters the
visible cards client-side (JS toggle `data-cc-quick-hall`) and stores the last selection
in `localStorage`. Keeps the control room navigable with 10+ auditoriums.

## 4. Playlist & automation cue timeline (`_tab_timeline.php`)

- Horizontal sequential timeline per active hall:
  `Ads → Trailers → Feature → Credits` blocks proportional to duration.
- Automation cues embedded as markers: `lights:dim`, `curtain:open`, `masking:2.39`,
  `sound:atmos`, `lights:full` at their cue offsets.
- Pure markup/CSS; no external libraries.

## 5. DCP content & KDM license tracker (`_tab_dcp_kdm.php`)

- Table of ingested DCP packages: title, hall/server, ingestion date, size, status.
- KDM expiry warnings colour-coded: `ok` (green), `soon` (amber ≤ 7 days),
  `expired` (red).
- Data source: existing KDM/hall queries in `controllers/cinema_control.php`;
  missing data degrades to the existing `.ch-cc-empty` message.

## 6. Visual tokens

Reuse `docs/design/corporate-design-system.md`: pink-orange accent gradient for the active tab
underline and primary actions; operational state colours (`success/warning/error/info`).
Split new tabs into separate partials when they gain their own responsibility; code files have no line limit, Markdown files stay under 350 lines.
