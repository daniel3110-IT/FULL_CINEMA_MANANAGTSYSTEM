# Part B — Media & Directory Reorganization

> Wave: `refactor_media_data_separation` · Slice S6 (skeleton, done) + P1 (destructive move, pending)

## 1. Target hierarchy (client order)

```
app/media/
├── images/        photos, vectors, graphics, cinema logos, posters
├── videos/        trailers, cinema commercials, previews
└── audio/         sound effects, background music, announcements
```

## 2. Current state at wave start (measured 2026-12-29)

| Old path | Content | Files (top level) |
|---|---|---|
| `app/media/movies/poster/` | operator originals + per-film placeholders + archiveposter/ | 89 |
| `app/media/movies/placeholderposter/` | generated placeholder posters | 127 |
| `app/media/movies/backdrops/` | generated backdrops | 105 |
| `app/media/gallery/` | public gallery | 4 |
| `app/media/marketing/ads/` | ads (banners, posters, videos) | subdirs |
| `app/media/marketing/mascots/` | mascot art | subdirs |
| `app/media/events/` · `facility/` · `scenes/` · `tickets/` · `templates/vectors/` | misc runtime media | 1–4 each |
| `app/media/studio/` | Media Studio module (cli, presets, src, workflows) | 34 |
| `app/assets/img/cinema_assets/{logo,chat,content,badges,halls,icons}/` | app-owned brand assets | — |
| `app/assets/img/{photocraft,vector,icons}/` | generated craft assets | — |
| `app/assets/images/floorplan/` | floor-plan graphics | — |
| `app/assets/interactive-map/{css,js}` | interactive map SPA assets | — |

## 3. Mapping (applied by pending slice P1)

| Old | New |
|---|---|
| `app/media/movies/poster/*` | `app/media/images/posters/` |
| `app/media/movies/placeholderposter/*` | `app/media/images/placeholders/` |
| `app/media/movies/backdrops/*` | `app/media/images/backdrops/` |
| `app/media/gallery/*` | `app/media/images/gallery/` |
| `app/media/marketing/ads/*` | `app/media/images/ads/` + `app/media/videos/ads/` (video files) |
| `app/media/marketing/mascots/*` | `app/media/images/mascots/` |
| `app/media/events/*` | `app/media/images/events/` |
| `app/media/facility/*` | `app/media/images/facility/` |
| `app/media/templates/vectors/*` | `app/media/images/vectors/` |
| `app/assets/img/cinema_assets/logo/*` | `app/media/images/logos/` |
| `app/assets/img/cinema_assets/chat/*` | `app/media/images/icons/` |
| `app/assets/img/cinema_assets/content/*` | `app/media/images/content/` |
| `app/assets/img/cinema_assets/badges/*` | `app/media/images/badges/` |
| `app/assets/img/cinema_assets/halls/*` | `app/media/images/hall-plans/` |
| `app/assets/img/cinema_assets/icons/*` | `app/media/images/icons/` |
| `app/assets/img/photocraft/*` | `app/media/images/photocraft/` |
| `app/assets/img/vector/*` | `app/media/images/vectors/` |
| `app/assets/images/floorplan/*` | `app/media/images/floorplan/` |
| `app/assets/interactive-map/*` | `app/media/interactive-map/` |
| (new) | `app/media/videos/{trailers,commercials,previews}/` |
| (new) | `app/media/audio/{effects,music,announcements}/` |

## 4. Slice S6 — additive skeleton (DONE in this session)

Created (no existing paths touched):

```
app/media/images/{logos,posters,placeholders,backdrops,gallery,badges,icons,
                  content,vectors,photocraft,hall-plans,floorplan,ads,mascots,
                  events,facility}/.gitkeep
app/media/videos/{trailers,commercials,previews}/.gitkeep
app/media/audio/{effects,music,announcements}/.gitkeep
app/media/README.md                          (structure + mapping map + ownership)
```

## 5. Slice P1 — pending destructive move (exact checklist)

Blockers (why P1 did not run in this session): static tests assert the literal web
prefixes `media/movies/poster/` and `media/movies/placeholderposter/`
(`app/includes/poster.php` + `test_phase4_media_static.py`), `media_paths.php`
constants feed header/poster/views, the `Dockerfile` purge block lists the old
directories, and `seed_media_assets.py` MAPPINGS point at the old runtime dirs.
All of those must flip in ONE slice with a green runtime gate.

P1 file checklist (in this order):

1. `app/includes/media_paths.php` — flip the constants (`MEDIA_IMAGES_POSTER_WEB` etc.).
2. `app/includes/poster.php` — replace the literal prefixes with constants.
3. `app/includes/header.php` — asset URLs (`cinema_asset_url()` usages).
4. `app/views/**` — grep `assets/img/` and `media/movies/` and re-point.
5. `Dockerfile` — purge block + `mkdir` list.
6. `.dockerignore` — any media excludes.
7. `dev_and_test/tools_dev/seed_media_assets.py` — MAPPINGS.
8. `dev_and_test/tests/test_phase4_media_static.py` — asserted prefixes.
9. `docs/guides/setup/media_assets.md` — structure section.
10. Physical `git mv`-equivalent (`mv`) of the trees per §3 mapping.

Verification command set: see `07_VERIFICATION_AND_SLICE_LOG.md` §3.
