# app/media — Centralized Media Root (target structure)

> Wave `refactor_media_data_separation` (2026-12-29). Additive target skeleton.
> Legacy folders (`movies/`, `gallery/`, ...) stay until slice P1 moves them.

## 1. Target hierarchy

```
app/media/
├── images/    photos, vectors, graphics, cinema logos, posters
├── videos/    trailers, cinema commercials, previews
└── audio/     sound effects, background music, announcements
```

| Subfolder | Content | Legacy source (P1 move) |
|---|---|---|
| `images/posters/` | operator originals + per-film posters | `media/movies/poster/` |
| `images/placeholders/` | generated placeholder posters | `media/movies/placeholderposter/` |
| `images/backdrops/` | generated backdrops | `media/movies/backdrops/` |
| `images/gallery/` | public gallery uploads | `media/gallery/` |
| `images/logos/` | cinema logo + favicons | `assets/img/cinema_assets/logo/` |
| `images/icons/` | chat icon, content icons | `assets/img/cinema_assets/{chat,icons}/` |
| `images/content/` | generated illustrations | `assets/img/cinema_assets/content/` |
| `images/badges/` | tier/format/FSK badges | `assets/img/cinema_assets/badges/` |
| `images/hall-plans/` | per-hall seat plan SVGs | `assets/img/cinema_assets/halls/` |
| `images/vectors/` | VectorCraft graphics | `assets/img/vector/`, `media/templates/vectors/` |
| `images/photocraft/` | PhotoCraft imagery | `assets/img/photocraft/` |
| `images/floorplan/` | floor-plan graphics | `assets/images/floorplan/` |
| `images/ads/` · `images/mascots/` · `images/events/` · `images/facility/` | misc runtime media | `media/{marketing/ads,marketing/mascots,events,facility}/` |
| `videos/trailers/` · `videos/commercials/` · `videos/previews/` | video media | new |
| `audio/effects/` · `audio/music/` · `audio/announcements/` | audio media | new |

`interactive-map/` (SPA assets) stays under `app/assets/interactive-map/` until P1.

## 2. Ownership rules

- Operators upload real media; Dev/Test demo media is seeded from
  `dev_and_test/demo_data/media/` (mirror via `dev_and_test/sync_demo_media.py`).
- Production containers keep this tree clean (Dockerfile purge block — updated in P1).
- Path constants live in `app/includes/media_paths.php` (single source).

Full mapping + pending move checklist:
`docs/project_planning/refactor_media_data_separation/02_MEDIA_REORGANIZATION.md`.
