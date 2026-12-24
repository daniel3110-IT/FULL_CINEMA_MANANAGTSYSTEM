# Screening & Programming

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** Product Manager

## Executive Summary
Programming covers film catalog, halls, screenings (`Auffuehrung`) and the merged
"Kinoplan & Zeitplan" admin workspace with conflict detection and inline editing.
The film archive (classics, franchises) is part of the same domain.

## 1. Domain Entities
| Entity | Key fields |
|---|---|
| `Film` | Titel, Genre, FSK, Laenge, Preis/LogenPreis DECIMAL(10,2), Aktiv, Format (2D/3D), Sprache, Premiere, PosterUrl, TitelEn/BeschreibungEn |
| `Saal` | Name, Typ (normal/imax/lounge), capacity from `Platz` |
| `Auffuehrung` | ID_Film, ID_Saal, Datum, Uhrzeit, ID_Special |
| `FilmReihe` | franchise grouping (archive) |
| `Special` | events/deals activity |

## 2. Admin Workspace (Rev. 58 merged)
- Route `admin_schedule` = collapsible **Kinoplan** + **Zeitplan** panels; `admin_timeline`
  redirects to `#zeitplan`.
- Features: week navigation, per-hall/date partial, inline **edit mode** (`modus=bearbeiten`)
  with server-side conflict check (excluding self), audit `vorstellung_geaendert`,
  persistent filters `saal[]`/`film`, multi-hall badges.
- Conflict rules: no two screenings overlap in the same hall (date + time window).

```mermaid
flowchart LR
    F[Film catalog] --> S[Auffuehrung create]
    H[Saal] --> S
    S --> C{time conflict in hall?}
    C -->|yes| ERR[reject + message]
    C -->|no| OK[persist + audit]
    OK --> P[Public program + seat map capacity]
```

## 3. Public Program Features
- `program` listing with date filters; `film` detail (poster, trailer link API-only);
  `archive` (`archiv`) with classics (`is_classic=1`) and film series filters; `specials`
  and `deals` promo pages.

## 4. Operational Notes
- Screening cache: statistics/`schedule` fragments via `query_cache_holen()` + tag
  `schedule` invalidated on every schedule write.
- Shift-aware bookings: `Reservierung.ID_Schicht` (guarded column, Rev. 56).
- Timezone: store date + time as local cinema time; no UTC conversion for display slots.

## Cross-References
- [Ticketing & seat engine](./01_ticketing_and_seat_engine.md) · [POS](./03_pos_and_concessions.md)
- [Dynamic pricing](../06_AI_and_Automation/02_dynamic_pricing_and_scheduling.md)
