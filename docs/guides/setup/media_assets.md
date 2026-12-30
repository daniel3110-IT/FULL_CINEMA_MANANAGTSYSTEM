# Media & Test Assets — Production vs. Dev/Test (Rev. 66)

> **Audience:** developers (Dev/Test) and DevOps operators (production).
> **Added:** 2026-12-21 (Rev. 66 asset separation — test media moved to
> `dev_and_test/assets/dev_test_media/`; the misspelled asset folder name
> was corrected to `cinema_assets`).
> **Related:** [`quick_start.md`](quick_start.md) · [`seed_dev_test.md`](seed_dev_test.md) ·
> [`../operations/production_runbook.md`](../operations/production_runbook.md) ·
> [`../../dev_and_test/assets/dev_test_media/README.md`](../../dev_and_test/assets/dev_test_media/README.md)

---

## 1. Two environments, two media states

| Aspect | Production (clean) | Dev/Test (seeded) |
|---|---|---|
| Runtime dirs under `app/media/` and `app/assets/img/cinema_assets/{badges,halls}/` | `.gitkeep` only — **zero demo media** | populated (copied files, default) from the seed store |
| Seed store `dev_and_test/assets/dev_test_media/` | **never shipped** (excluded in `.dockerignore`, purged in `Dockerfile`) | source of truth for all demo media |
| Content | real operator uploads (posters, gallery, ads) + generated seat plans | 52 generated posters/backdrops, 19 badges, 9 seat plans, 86 demo posters, 3 gallery images |
| Seeding tool | not used | `python3 dev_and_test/tools_dev/seed_media_assets.py` |

**Rule (AGENTS.md §2e):** the only Dev/Test → production path is the
checksummed handover package — the seed store is never part of it.

---

## 2. Directory structure

```text
app/                                   ← web root (Apache DocumentRoot = app/)
├── assets/img/cinema_assets/          ← application-owned assets (corrected folder name, Rev. 66)
│   ├── logo/                          branding + favicons         (production, 4 files)
│   ├── chat/                          AI chat icon               (production, 1 file)
│   ├── content/                       generated illustrations     (production, 5 files)
│   ├── badges/                        .gitkeep → seeded in Dev/Test (19 badges via seed store)
│   └── halls/                         .gitkeep → seat plans per hall (generated per DB hall)
└── media/                             ← runtime uploads (operator)
    ├── movies/poster/                 originals + per-film placeholders + archiveposter/
    │                                  (keeps generic `coming_soon_placeholder.svg` + `special_placeholder.svg`)
    ├── movies/posters/                .gitkeep → seeded demo posters (Dev/Test)
    ├── movies/backdrops/              .gitkeep → seeded demo backdrops (Dev/Test)
    ├── gallery/                       .gitkeep → seeded demo gallery (Dev/Test)
    └── ads/                           .gitkeep (operator uploads)

dev_and_test/assets/dev_test_media/    ← Dev/Test seed store (never in production)
├── movies/posters/                    113 files (52 svg + 52 png + 9 legacy webp poster_10x_*.webp)
├── movies/backdrops/                  104 files (52 svg + 52 png)
├── movies/poster/                     86 files (75 *_original.* + 11 film placeholders)
├── gallery/                           3 demo svg
├── cinema_assets/badges/              19 svg (tiers, formats, FSK, catalog, member icons)
├── cinema_assets/halls/               9 svg seat plans (seeded halls 1–9)
├── cinema_assets/hall/                2 legacy png (archive, unused)
├── asset_manifest.json                SHA-256 manifest (sections posters/backdrops/badges)
└── README.md
```

---

## 3. Path constants (code)

`app/includes/media_paths.php` is the single source for web-relative roots
(required from `app/includes/header.php` and `app/includes/poster.php`):

| Constant | Value | Use |
|---|---|---|
| `CINEMA_ASSETS_WEB` | `assets/img/cinema_assets` | logo, chat icon, content, badges, halls |
| `MEDIA_MOVIES_POSTER_WEB` | `media/movies/poster` | runtime uploads (originals, placeholders) |
| `MEDIA_MOVIES_POSTERS_WEB` | `media/movies/placeholderposter` | generated demo posters (Dev/Test seed) |
| `MEDIA_MOVIES_BACKDROPS_WEB` | `media/movies/backdrops` | generated demo backdrops (Dev/Test seed) |
| `MEDIA_GALLERY_WEB` | `media/gallery` | public gallery uploads |
| `MEDIA_ADS_WEB` | `media/ads` | ads uploads |
| `DEV_TEST_MEDIA_ROOT` | `<repo>/dev_and_test/assets/dev_test_media` | seed store (exists only in Dev/Test) |

`poster_pfad()` (`app/includes/poster.php`) keeps the literal web prefixes
`media/movies/poster/` and `media/movies/placeholderposter/` (asserted by the media
static tests); the constant file is required for the constants above.

---

## 4. Dev/Test: seed, keep active, reset

```bash
# 1) DB seed chain (Mode B) — see seed_dev_test.md
php dev_and_test/tes_seed/seed_all.php

# 2) Media seeding — copy (default) or host-only symlinks
python3 dev_and_test/tools_dev/seed_media_assets.py            # copy seed files (Docker + host)
python3 dev_and_test/tools_dev/seed_media_assets.py --link     # symlinks (host-only, see note)
python3 dev_and_test/tools_dev/seed_media_assets.py --status   # store / linked / files / missing

# 3) Reset seeded media to the production-clean baseline (removes the seeded files)
python3 dev_and_test/tools_dev/seed_media_assets.py --clean
```

- **Idempotent:** existing files are never overwritten (operator uploads stay).
- **Generators (Tier-1, deterministic)** write straight into the seed store and
  update `asset_manifest.json`:
  `python3 app/tools/generate_ui_icons.py` · `generate_movie_posters.py` ·
  `generate_movie_backdrops.py` (same film → same bytes; `--out=DIR` for tmp runs).
- Verified state after seeding: `--status` shows `missing=0` in all six runtime dirs.
- Gates that read seeded media (run while seeded): `bash dev_and_test/tests/verify_rev64.sh`,
  `python3 -m unittest discover -s dev_and_test/tests -p 'test_phase4_media_static.py'`.

> **Docker caveat:** both Docker dev stacks mount only `app/` into the web
> container (`../../app:/var/www/html` · `./app:/var/www/html/app`). Per-file
> symlinks point outside `app/` (into `dev_and_test/...`) and do **not** resolve
> inside the container → `poster_pfad()` falls back to placeholders (letter
> cards). Use the default **copy** mode whenever the app runs in Docker;
> `--link` is host-only.

---

## 5. Production: clean media baseline (human operator, AI-free)

| Step | Command / check |
|---|---|
| 1 | Deploy `app/` (Dockerfile build or LAMP copy). The **Dockerfile purges every seeded media entry** after `COPY app/` (Rev. 66 block) and creates the runtime dirs. |
| 2 | LAMP copy only: run the same clean-up — remove `app/media/movies/placeholderposter/*`, `app/media/movies/backdrops/*`, `app/media/gallery/*`, `app/media/ads/*`, `app/assets/img/cinema_assets/badges/*`, `app/assets/img/cinema_assets/halls/*`; in `app/media/movies/poster/` keep only `coming_soon_placeholder.svg` and `special_placeholder.svg` (+ `.gitkeep`). |
| 3 | Confirm the baseline: `find app/media app/assets/img/cinema_assets/badges app/assets/img/cinema_assets/halls -type l` → **no symlinks**; the dirs contain `.gitkeep` only. |
| 4 | Operator uploads real posters (admin → Filme), gallery images (admin → Galerie) and ads. `php app/tools/generate_halls.php` writes `hall_<ID>.svg` for the operator's own halls. |
| 5 | Never copy `dev_and_test/` to the target host; `.dockerignore` also excludes it from the image build context. |

No demo poster, backdrop, badge or seat plan survives step 1–2 → a clean
production contains zero demo media; pages fall back to the code placeholder
(`ch-poster-ersatz`) until the operator uploads real posters.

---

## 6. Attaching original film posters (Rev. 109)

Runtime poster priority (`app/includes/poster.php` → `poster_pfad()`):
`poster_url` → `<slug>_original.<ext>` → `media/movies/placeholderposter/<slug>_poster.svg|png`
(generated) → `<slug>_placeholder.svg` → legacy `film_<ID>.<ext>` → coming-soon → none.

Only `<slug>_original.<ext>` counts as an **original poster** (real artwork).

| Way | How | Writes |
|---|---|---|
| Admin UI | Programm & Kinoplan → Filme → Film bearbeiten → "Poster-Datei hochladen" (JPG/PNG/WEBP/AVIF, max 5 MB) | `app/media/movies/poster/<slug>_original.<ext>` + `films.poster_url` |
| Local folder import (CLI) | `php dev_and_test/tes_seed/attach_posters.php [--dir=~/Downloads] [--dry-run] [--overwrite] [--report]` | same naming; matches downloaded files by film title/slug, copies ≤ 5 MB images, sets `poster_url` |
| Online fetch (CLI) | `php app/tools/fetch_posters.php [--alle] [--film=ID]` (Wikipedia keyless, TMDB with `TMDB_API_KEY`) | local original file + `poster_url` |

Status / gaps: `php dev_and_test/tes_seed/attach_posters.php --report` lists every film that
still has only a generated or placeholder poster (expected target filename per
film). As of Rev. 109 the 69 seeded films split into 26 originals and 43 generated
posters — the 43 are the visible letter-card posters; drop the downloaded images
into `~/Downloads` (file name = film title, e.g. `Parasite.jpg`) and re-run the CLI.

Notes:
- File-name matching is tolerant: umlauts are transliterated (`ä→ae`), separators
  (`_ - . space`) are ignored, trailing `poster` / `final` / counters are stripped.
- Existing originals are never replaced unless `--overwrite` is passed; unmatched
  files are listed so they can be renamed.

---

*Rev. 66 (2026-12-21) — new guide: asset separation, seed store, constants, prod/dev steps.*
*Rev. 109 — §6 original-poster attachment (Admin upload · `attach_posters.php` · `fetch_posters.php`).*
