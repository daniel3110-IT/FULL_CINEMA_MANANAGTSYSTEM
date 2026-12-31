# CINEHAUS — Dev/Test Media Seed Store (`dev_and_test/assets/dev_test_media/`)

> **Dev/Test ONLY.** Never copy this folder into a production deployment.
> Runtime directories under `app/` stay clean in production (`.gitkeep` only);
> the operator uploads real media there.

## 1. Layout

| Folder | Content | Files |
|---|---|---:|
| `movies/posters/` | Generated demo posters (`<slug>_poster.svg|png`, 52 films) + 9 legacy `poster_<id>_<slug>.webp` test posters (films 100–108) | 113 |
| `movies/backdrops/` | Generated demo backdrops (`<slug>_backdrop.svg|png`, 52 films) | 104 |
| `movies/poster/` | Demo film posters (`<slug>_original.*` – 75, `<slug>_placeholder.svg` – 11) | 86 |
| `gallery/` | Demo gallery illustrations (`Cinehaus_*.svg`) | 3 |
| `cinema_assets/badges/` | Generated UI badges (tiers, formats, FSK, catalog, member icons) | 19 |
| `cinema_assets/halls/` | Generated seat plans `hall_1..9.svg` (seeded demo halls) | 9 |
| `cinema_assets/hall/` | Legacy hall images `hall_black.png` / `hall_white.png` (unused archive) | 2 |
| `asset_manifest.json` | SHA-256 manifest of the generated sections (posters/backdrops/badges) | 1 |

## 2. Provisioning (keep the Dev/Test runtime populated)

```bash
python3 dev_and_test/tools_dev/seed_media_assets.py            # copy (default; Docker + host)
python3 dev_and_test/tools_dev/seed_media_assets.py --link     # host-only symlinks
python3 dev_and_test/tools_dev/seed_media_assets.py --clean    # production-clean baseline
python3 dev_and_test/tools_dev/seed_media_assets.py --status   # counters
```

The tool copies (default) or links (`--link`, host-only) every seed file into its runtime directory under `app/`
(`app/media/movies/{posters,backdrops,poster}`, `app/media/gallery`,
`app/assets/img/cinema_assets/badges`, `app/media/cinema_assets/halls`). Runtime `app/` stays the web
root; the demo files are never the source of truth.

## 3. Regenerating the generated sections (Tier-1, deterministic)

```bash
python3 app/tools/generate_ui_icons.py          # 19 badges
python3 app/tools/generate_movie_posters.py     # 52 x svg+png
python3 app/tools/generate_movie_backdrops.py   # 52 x svg+png
```

All three write into this store (default output), never into `app/`, and merge
their SHA-256 lists into `asset_manifest.json`.

See also: `docs/guides/setup/media_assets.md` (full model + production handover).
