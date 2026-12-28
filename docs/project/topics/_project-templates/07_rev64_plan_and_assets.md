# Rev. 64 Wave — Plan, Asset Generator & Backup Reference (S14–S19)

> **Dated:** 2026-12-20 · **Planner:** `qwen/qwen3.6-plus` (PLAN) · **Executor:** `deepseek/deepseek-v4.1-flash-1214` (ACT)
> **Scope note:** This wave is **sample-asset + safety + browse UX** only. A cinema
> *shows* films — there is **no rental / Ausleihe** (no `BenutzerAusleihe`, no
> `FilmAusleiheKonfig`, no streaming/courier logic; corrected 2026-12-20).
> **No schema changes** in this wave — `app/sql/cinehausdb.sql` stays at Rev. 63.

## 0. Pre-analysis register (10-`.md` budget, incl. external-audit chat exports)

Protocol: **max 10 Markdown files** per pre-analysis pass; chat exports count.
Second pass (2026-12-20, audit-inclusive) read **7 / 10** `.md` files:

| # | File | Content |
|---|---|---|
| 1 | `09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/07_CHAT_EXPORT_REV59-61.md` | external-audit chat export (sessions 1–6, standing constraints) |
| 2 | `…/external_analysis_2026-12-20_rev59-61/00_EXTERNAL_ANALYSIS_HANDOFF.md` | audit package entry point, scope, limitations |
| 3 | `…/external_analysis_2026-12-20_rev59-61/05_OPEN_ITEMS_AND_RISKS.md` | open verification tasks V-1…V-5, follow-ups F-1…F-8, risks |
| 4 | `…/external_analysis_2026-12-20_rev59-61/04_VERIFICATION_EVIDENCE_REV59-61.md` | gate runner contract, expected results, UNVERIFIED notes |
| 5 | `…/external_analysis_2026-12-20_rev59-61/03_SECURITY_POSTURE_REV61.md` | RBAC map, Dev/Test boundary, findings O-1…O-5 |
| 6 | `docs/reference/deepdrift_exports/Chat_Export_2026-12-19_Plan_Act.md` | Deepdrift 9-pillar audit chat export (B/S/DV/UI/Q findings, F-01…F-16) |
| 7 | `docs/reference/deepdrift_exports/Cost_Analysis_2026-12-19_Analysis_and_Plan.md` | cost analysis export (rate card, model routing) |

**Rev. 64 audit chat export (summarised transcript of this wave):**
[`09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev64/CHAT_EXPORT_REV64.md`](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev64/CHAT_EXPORT_REV64.md)
(outside the rev59-61 package, which keeps its 10-file cap).

**Constraints confirmed by the chat exports:** no Git commands by AI · production
stays AI-free/simulator-free · English docs (German UI labels kept) · FinOps
85/12/3, no frontier escalation · host-gate honesty (record `UNVERIFIED`) ·
host shell outage → file-redirection workaround + read-back · Deepdrift
≤ 10-`.md` rule per cycle folder (chat export sits outside the cap).

**Derived actions (applied in this wave):**
1. `dev_and_test/backups/` added to `.gitignore` — backup dumps/JSON exports
   (user data) stay outside the web root and are never committed
   (Deepdrift S-07/DV-11: secret-adjacent artifacts, backups under web root);
   guarded by `Rev64BackupScriptTest.test_backup_dir_gitignored`.
2. Poster dirs remain the existing `app/media/movies/posters/` (no 4th poster
   location — Deepdrift structure finding); backdrops/badges are new sibling
   dirs under `app/assets/img/`.
3. Audit gates re-used unchanged: `code_audit.py` (now MVC-wide since Rev. P2),
   `php_lint_fallback.py kino`, one-command runners `verify_rev63.sh` /
   `verify_rev64.sh` (mirroring `verify_rev59_61.sh` conventions).

## 1. FinOps routing (85 / 12 / 3 — 0 % frontier)

| Task class | Tier | Model |
|---|---|---|
| Discovery, ERD/state analysis, this plan | Medium ≤ 12 % | `qwen/qwen3.6-plus` |
| Backup/restore scripts, asset generators, PHP UI, tests, docs | Cheap ≤ 85 % | `deepseek/deepseek-v4.1-flash-1214` |
| Verification review (only if a gate fails) | Medium ≤ 12 % | `qwen/qwen3.6-plus` |
| Frontier (≤ 3 %) | — | **0 % — forbidden without written human Yes** |

## 2. Vertical slices

| Slice | Scope | Key files | Acceptance |
|---|---|---|---|
| **S14** | Open backup & rollback safety gate | `dev_and_test/tools_dev/backup_cinehaus.sh`, `restore_cinehaus.sh`, `backup_helper.py` | SQL dump + JSON exports + SHA256SUMS + asset manifest + metadata; restore is dry-run unless `--yes` and re-checks row counts |
| **S15** | Tier-1 deterministic poster/backdrop/badge generator | `app/tools/asset_catalog.py`, `generate_movie_posters.py`, `generate_movie_backdrops.py`, `generate_ui_icons.py`; `includes/poster.php` fallback step 2b | byte-identical re-runs; 52 posters + 52 backdrops + 19 badges; `app/assets/img/asset_manifest.json` |
| **S16** | Upcoming 2027 metadata + badge | `app/views/home.php` (Coming-2027 badge) | 10 upcoming films (IDs 413–422) carry 2027 premieres; badge shown for premiere year ≥ 2027 |
| **S17** | Klassiker browse page (no rental) | `app/includes/classics_filters.php`, `pages/klassiker.php`, `controllers/klassiker.php`, `views/klassiker.php`, `index.php` enum + alias `classics`, `header.php` nav | `?seite=klassiker` filters by search/genre/decade/year/director over `is_classic=1 AND Aktiv=1` |
| **S18** | Docs truth-sync | this file + `_New_Topics.md`, `Open_New_Topics.md`, `IMPLEMENTATION_STATUS.md`, `PROJEKT_ROADMAP.md`, `README.md` | wave tables match code |
| **S19** | Static tests + runner | `dev_and_test/tests/test_rev64_static.py`, `verify_rev64.sh` | unittest + lint + bash -n + generator dry-run green |

## 3. Asset generator (Tier 1 — code-first, stdlib only)

```bash
python3 app/tools/generate_movie_posters.py     # 52 x <slug>_poster.svg|png  (2:3, 800x1200)
python3 app/tools/generate_movie_backdrops.py   # 52 x <slug>_backdrop.svg|png (16:9, 1920x1080)
python3 app/tools/generate_ui_icons.py          # 19 SVG badges -> app/assets/img/cinema_assets/badges/
```

- **Source of truth (metadata):** `app/tools/asset_catalog.py` mirrors the Rev. 63
  seeds (`seed_movies_2026.php` 401–422, `seed_archive_collections.php` 501–530).
- **Slug:** mirrors PHP `film_slug()` (umlaut transliteration, `_`, max 60).
- **Palette:** genre keyword → deterministic gradient (Sci-Fi blue/violet, Horror
  dark red, Drama gold/indigo, …); fallback palette by film id.
- **Poster contents:** title (wrapped, shadowed), year · director, genre row,
  colour-coded FSK badge, format pills (3D/OV/OmU/DE), KLASSIKER/ARCHIV ribbon,
  PREMIERE dd.mm.2027 line for 2027 titles, CINEHAUS brand mark.
- **PNG** = stdlib raster motif (gradient + accent disc + vignette, no text);
  **SVG** carries the full typography.
- **Manifest:** every generator merges its section into
  `app/assets/img/asset_manifest.json` (file, bytes, sha256).
- **Display chain:** `poster_pfad()` → PosterUrl → `_original.*` → **generated
  `<slug>_poster.svg|png`** → `_placeholder.svg` → legacy `film_<id>.*` →
  coming-soon → code placeholder. No external hotlinks.
- **Flags:** `--id=N`, `--no-png`, `--out=DIR` (deterministic tmp output for tests).

## 4. Open backup & restore (S14)

```bash
bash dev_and_test/tools_dev/backup_cinehaus.sh            # -> dev_and_test/backups/rev64_<ts>/
bash dev_and_test/tools_dev/restore_cinehaus.sh --backup-dir=<dir>        # dry run
bash dev_and_test/tools_dev/restore_cinehaus.sh --backup-dir=<dir> --yes  # destructive
```

Backup folder (open formats only): `db_full.sql` (mariadb-dump/mysqldump),
`tables/<Table>.json` (15 seed-critical tables), `asset_manifest.json`,
`backup_metadata.json` (row counts), `SHA256SUMS` (verified on backup + restore).
Restore verifies checksums first (fail-closed), then imports and compares every
restored row count against the metadata.

## 5. Verification gates

```bash
python3 dev_and_test/tools_dev/php_lint_fallback.py kino
python3 dev_and_test/tools_dev/code_audit.py                 # <= 152 baseline findings
python3 -m unittest discover -s dev_and_test/tests -p 'test_rev64_static.py'
bash -n dev_and_test/tools_dev/backup_cinehaus.sh
bash -n dev_and_test/tools_dev/restore_cinehaus.sh
bash dev_and_test/tests/verify_rev64.sh                      # one-command runner
```

Host-bound checks (php -l, DB import, real backup run) stay **UNVERIFIED** where
the php CLI / MariaDB is missing — record honestly (never tick without evidence).
